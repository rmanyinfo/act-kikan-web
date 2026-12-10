<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Repositories\Common\Yoyaku\YoyakuPrintRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\CellReport;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Services\Common\Yoyaku\YoyakuPrint;

/**
 * No.8 施設予約の書類（区切り6b）
 *
 *   事業計画書・予約申込書・仮予約確認書（現行 OutPutJigyouKeikaku → KaiPageJigyouKeikaku）
 *     1ページ目に明細 7 行、2ページ目から「…(2)」のシートに 35 行
 *   予約確認書・変更確認書（現行 OutPutYoyakuKakunin → KaiPageYoyakuKakunin）
 *     1ページ目に明細 7 行、2ページ目から「…(2)」のシートに 29 行
 *
 *   書いたあと（現行 btnPrtKeikaku・btnPrtMoushikomi・btnPrtKakunin・btnPrtHenkou・btnPrtKKakunin）：
 *     予約共通の出力日・段階を書き、変更申込書用データ（f_yoyakuhenko）を画面の一覧の行ごとに足す（record）
 *
 * 現行の書き方のくせもそのまま：
 *   ・申込書などの「**ページ数」は最初 "1/2"（半角）で、明細があると "1／2"（全角）に書き直される
 *   ・申込書などの「**利用日」は最後に半角空白が付く（"2026年12月3日(木) "）。確認書は付かない
 *   ・確認書の「**催事名称」は、明細のあるページの頭で画面の催事名に書き直される
 *
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
 */
class No008YoyakuShorui
{
    private const T = 'templates/Yoyaku/';

    /** 種類 → [テンプレート（＝シート名）, 締日を書くか（Shime）, 確認書の出力日を使うか（Ykakunin）, 変更申込書用データの出力区分（hen_out）] */
    public const KINDS = [
        'keikaku' => ['事業計画書ご案内', false, false, 1],
        'moushikomi' => ['ご予約申込書送付ご案内', false, false, 3],
        'kkakunin' => ['仮予約確認書送付ご案内', true, false, null],
        'kakunin' => ['ご予約確認書送付ご案内', false, true, 5],
        'henkou' => ['ご予約変更確認書送付ご案内', false, false, 6],
    ];

    /** 事業計画書の回答期限（現行 PrintDataForm の rad16・rad6・rad1 → No 1・2・3） */
    private const KIGEN = [
        1 => 'なお，「ご予約申込書」はご利用の１年６ヶ月前に改めてお送りいたします。',
        2 => 'なお，「ご予約申込書」はご利用の６ヶ月前に改めてお送りいたします。',
        3 => 'なお，「ご予約申込書」はご利用の１年前に改めてお送りいたします。',
    ];

    private const YOUBI = ['日', '月', '火', '水', '木', '金', '土'];

    public function __construct(
        private readonly YoyakuPrintRepository $repo,
        private readonly No008ShisetuYoyakuRepository $no008,
        private readonly YoyakuSyosaiKoshinRepository $koshin,
    ) {
    }

    /**
     * 書類を作る
     *
     * @param array{yoyano:string, tanto:string, yusen:?array{cd:string,nm:string}, webNum:?string, saiji:string,
     *   startDate:string, endDate:string, ykakuninDate:string, shimeDate:string, kigen:int} $h 画面の値
     *   yusen は「優先」に印があるときだけ（現行 ChkUsen・cmbYusen）、webNum は「Web申込」に印があるときだけ（chkWebReg・txtWebNum）
     */
    public function build(string $kind, int $yn, int $yr, array $h, DateTimeImmutable $now): Spreadsheet
    {
        [$tmpl, $shime, $ykakunin] = self::KINDS[$kind];
        $k = $this->repo->shoruiKyotu($yn, $yr);
        if ($k === null) {
            throw new KikanMessageException('施設予約', '該当するデータがありません。', 404);
        }
        $rows = $this->repo->shoruiSyosai($yn, $yr);
        $x = new CellReport(resource_path(self::T . $tmpl . '.xlsx'));
        if (in_array($kind, ['kakunin', 'henkou'], true)) {
            $this->kakunin($x, $tmpl, $k, $rows, $h, $ykakunin, $now);
        } else {
            $this->jigyou($x, $tmpl, $k, $rows, $h, $shime, $kind === 'keikaku' ? $h['kigen'] : 0, $now);
        }

        return $x->finish();
    }

    /** 全体のページ数（現行：明細が 1ページ目の行数以下なら 1） */
    private static function pages(int $n, int $first, int $next): int
    {
        return $n - $first <= 0 ? 1 : intdiv($n - $first - 1, $next) + 2;
    }

    /**
     * 事業計画書・予約申込書・仮予約確認書（現行 OutPutJigyouKeikaku）
     *
     * @param array<string, mixed>       $k
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>       $h
     */
    private function jigyou(CellReport $x, string $sheet, array $k, array $rows, array $h, bool $shime, int $no, DateTimeImmutable $now): void
    {
        $pp = self::pages(count($rows), 7, 35);
        $s = static fn (string $c): string => (string) ($k[$c] ?? '');
        $x->pageStart($sheet);
        $x->cell('**顧客情報', $s('顧客名') . ' 　' . $s('連絡者名') . '　様');
        $x->cell('**年', (int) $now->format('Y'));
        $x->cell('**月', (int) $now->format('n'));
        $x->cell('**日', (int) $now->format('j'));
        $kigen = $now->modify('+7 days');
        $x->cell('**期限月', (int) $kigen->format('n'));
        $x->cell('**期限日', (int) $kigen->format('j'));
        if (isset(self::KIGEN[$no])) {
            $x->cell('**回答期限', self::KIGEN[$no]);
        }
        if ($h['webNum'] !== null) {
            $x->cell('**Web申込番号', 'WEB：' . $h['webNum']);
        }
        if ($h['yusen'] !== null) {
            $x->cell('**優先', self::yusenMuko($h['yusen']['cd']) ? '' : '※優先' . $h['yusen']['nm']);
        }
        if ($shime) {
            $x->cell('**締月', (int) substr($h['shimeDate'], 4, 2));
            $x->cell('**締日', (int) substr($h['shimeDate'], 6, 2));
        }
        // 現行 String.Format("{0000}/{1:000}", 文字, 文字)：文字には書式が効かないので "1/2"
        $x->cell('**ページ数', "1/{$pp}");
        $x->cell('**合計枚数', (string) $pp);
        $x->cell('**郵便番号', '〒' . $s('郵便番号'));
        $x->cell('**住所', $s('県') . ' ' . $s('市区') . ' ' . $s('町村番地') . ' ' . $s('方書'));
        $x->cell('**顧客名漢字', $s('顧客名'));
        $x->cell('**顧客名カナ', $s('顧客名カナ'));
        $x->cell('**連絡者漢字', $s('連絡者名'));
        $x->cell('**連絡者カナ', $s('連絡者名カナ'));
        $x->cell('**代表者漢字', $s('代表者名'));
        $x->cell('**代表者カナ', $s('代表者名カナ'));
        $x->cell('**役職', $s('役職'));
        $x->cell('**所属', $s('所属'));
        if ($h['tanto'] !== '') {
            $x->cell('**担当者', $h['tanto']);
        }
        $x->cell('**顧客TEL', $k['電話番号'] ?? null);
        $x->cell('**顧客FAX', $k['FAX番号'] ?? $k['fax番号'] ?? null);
        $x->cell('**顧客携帯', $k['携帯番号'] ?? null);
        $x->cell('**メールアドレス', $k['メールアドレス1'] ?? null);
        $x->cell('**催事名称', $k['催物名'] ?? null);
        $x->cell('**利用期間', self::kikan($s('開始日'), $s('終了日'), $h));
        $moku = $this->mokuteki($k['目的コード'] ?? null);
        if ($moku !== null) {
            $x->cell('**利用目的', $moku);
        }

        $p = 1;
        $y = 0;
        $max = 7;
        foreach ($rows as $row) {
            if ($p >= 2) {
                $max = 35;
            }
            // 改頁判定・見出し（現行 KaiPageJigyouKeikaku）
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart($sheet . '(2)');
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**ページ数', "{$p}／{$pp}");
                $x->cell('**担当者', $h['tanto']);
            }
            $x->cell('**予約番号', $h['yoyano']);
            $x->cell('**顧客番号', $k['顧客コード'] ?? null);
            $x->cell('**利用日', self::riyoubi($row['処理日付'], ' '), 0, $y);
            $x->cell('**利用時間', self::jikan($row), 0, $y);
            $x->cell('**利用施設', ($row['使用施設'] ?? '') . ' ' . ($row['使用部屋'] ?? ''), 0, $y);
            $y++;
        }
    }

    /**
     * 予約確認書・変更確認書（現行 OutPutYoyakuKakunin）
     *
     * @param array<string, mixed>       $k
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>       $h
     */
    private function kakunin(CellReport $x, string $sheet, array $k, array $rows, array $h, bool $ykakunin, DateTimeImmutable $now): void
    {
        $pp = self::pages(count($rows), 7, 29);
        $s = static fn (string $c): string => (string) ($k[$c] ?? '');
        $x->pageStart($sheet);
        if ($ykakunin) {
            // 予約確認書：出力日の小窓で選んだ日（現行 YkakuninDate）
            $x->cell('**年', (int) substr($h['ykakuninDate'], 0, 4));
            $x->cell('**月', (int) substr($h['ykakuninDate'], 4, 2));
            $x->cell('**日', (int) substr($h['ykakuninDate'], 6, 2));
        } else {
            $x->cell('**年', (int) $now->format('Y'));
            $x->cell('**月', (int) $now->format('n'));
            $x->cell('**日', (int) $now->format('j'));
        }
        $x->cell('**ページ数', "1／{$pp}");
        if ($s('連絡者名') !== '') {
            $x->cell('**顧客名', $s('顧客名'));
            $x->cell('**連絡者名', $s('連絡者名') . '　様');
        } else {
            $x->cell('**顧客名', $s('顧客名') . '　様');
            $x->cell('**連絡者名', '　');
        }
        $yusen = $h['yusen'] === null ? null : (self::yusenMuko($h['yusen']['cd']) ? '' : '【優先】' . $h['yusen']['nm']);
        if ($yusen !== null) {
            $x->cell('**優先', $yusen);
        }
        $x->cell('**送付枚数', (string) $pp);
        $x->cell('**催事名称', $k['催物名'] ?? null);
        $x->cell('**FAX', $k['FAX番号'] ?? $k['fax番号'] ?? null);

        $p = 1;
        $y = 0;
        $max = 7;
        foreach ($rows as $row) {
            if ($p >= 2) {
                $max = 29;
            }
            // 改頁判定・見出し（現行 KaiPageYoyakuKakunin）
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart($sheet . '(2)');
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**ページ数', "{$p}／{$pp}");
                $x->cell('**担当者', $h['tanto']);
                $x->cell('**催事名称', $h['saiji']);
                if ($yusen !== null) {
                    $x->cell('**優先', $yusen);
                }
            }
            $x->cell('**予約番号', $h['yoyano']);
            $x->cell('**顧客番号', $k['顧客コード'] ?? null);
            $x->cell('**利用日', self::riyoubi($row['処理日付'], ''), 0, $y);
            $x->cell('**利用時間', self::jikan($row), 0, $y);
            $x->cell('**利用施設', ($row['使用施設'] ?? '') . ' ' . ($row['使用部屋'] ?? ''), 0, $y);
            $y++;
        }
    }

    /** 優先理由コード 90〜99 は書類に出さない（現行どおり） */
    private static function yusenMuko(string $cd): bool
    {
        return in_array($cd, ['90', '91', '92', '93', '94', '95', '96', '97', '98', '99'], true);
    }

    /** 利用期間（現行：予約共通の開始日が 0000/00/00 なら画面の利用開始日・終了日） */
    private static function kikan(string $sta, string $end, array $h): ?string
    {
        if ($sta === '0000/00/00') {
            [$sta, $end] = [$h['startDate'], $h['endDate']];
        }
        $a = self::date($sta);
        $b = self::date($end);

        return $a === null || $b === null ? null : $a->format('Y年n月j日') . '～' . $b->format('Y年n月j日');
    }

    private static function date(string $s): ?DateTimeImmutable
    {
        $s = str_replace('-', '/', trim($s));
        $d = DateTimeImmutable::createFromFormat('!Y/m/d', $s);

        return $d === false || $d->format('Y/m/d') !== $s ? null : $d;
    }

    /** 利用日 "2026年12月3日(木)"（現行 {0:yyyy年M月d日(ddd)}） */
    private static function riyoubi(mixed $ymd, string $tail): ?string
    {
        $d = DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', (int) $ymd));
        if ($d === false || $d->format('Ymd') !== sprintf('%08d', (int) $ymd)) {
            return null;
        }

        return $d->format('Y年n月j日') . '(' . self::YOUBI[(int) $d->format('w')] . ')' . $tail;
    }

    /** @param array<string, mixed> $row 利用時間 "9:00～17:00"（現行 {0:0:00}～{1:0:00}） */
    private static function jikan(array $row): string
    {
        return YoyakuPrint::hm((int) ($row['開始時刻'] ?? 0)) . '～' . YoyakuPrint::hm((int) ($row['終了時刻'] ?? 0));
    }

    /** 利用目的の名前（現行 MokutekiCombo：目的コードを数で比べる） */
    private function mokuteki(mixed $cd): ?string
    {
        if (! is_numeric($cd)) {
            return null;
        }
        foreach ($this->no008->codes('MOKUCD', false) as $c) {
            if (is_numeric($c['cd']) && (int) $c['cd'] === (int) $cd) {
                return (string) $c['nihong'];
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- 出したあとに書く

    /** 確認の止め（現行 OutputCheck：段階 3 で「決裁中」に印があるときだけ、使用目的・催物名を確かめる） */
    public function outputCheck(int $yn, int $yr, bool $chkMou1): void
    {
        $k = $this->no008->kyotu($yn, $yr);
        if ($k === null || ! ((string) $k['dankai'] === '3' && $chkMou1)) {
            return;
        }
        if ((int) $k['mokucd'] === 0) {
            throw new KikanMessageException('施設予約', '使用目的を選択して、登録処理を行ってください。', 422);
        }
        if ((string) ($k['moyonm'] ?? '') === '') {
            throw new KikanMessageException('施設予約', '催物名を入力して、登録処理を行ってください。', 422);
        }
    }

    /**
     * 出力日・段階を書き、変更申込書用データを足す（1つのトランザクション）
     *
     * @param list<array<string, mixed>> $grid 画面の予約詳細の一覧（No008ShisetuYoyakuController::syosaiDisp の行）
     * @param array<string, mixed>       $h
     */
    public function record(string $kind, int $yn, int $yr, int $opecd, array $grid, array $h, DateTimeImmutable $now): void
    {
        $today = (int) $now->format('Ymd');
        $this->repo->tx(function () use ($kind, $yn, $yr, $opecd, $grid, $h, $now, $today) {
            $o = $this->repo->shoruiKyotuForUpdate($yn, $yr);
            if ($o === null) {
                throw new KikanMessageException('施設予約', '予約段階の更新に失敗しました。');
            }
            $p = [
                'yn' => $yn, 'yr' => $yr, 'jigyob' => (int) $o['jigyob'], 'sinseb' => (int) $o['sinseb'], 'kyokab' => (int) $o['kyokab'],
                'chgkyb' => (int) $o['chgkyb'], 'kyokno' => (int) $o['kyokno'], 'kypymd' => (int) $o['kypymd'], 'kysymd' => (int) $o['kysymd'],
                'dankai' => (string) $o['dankai'], 'up_ymsflg' => 0,
            ];
            // 段階は文字で比べる（現行 mdtYoyakuKyotuBF.dankai < "3"）
            $lt = static fn (string $v): bool => strcmp((string) $o['dankai'], $v) < 0;
            $rireki = false;
            switch ($kind) {
                case 'keikaku':
                    $p['jigyob'] = $today;
                    $p['dankai'] = $lt('2') ? '2' : $p['dankai'];
                    break;
                case 'moushikomi':
                    $p['sinseb'] = $today;
                    $p['dankai'] = $lt('3') ? '3' : $p['dankai'];
                    break;
                case 'kakunin':
                    $p['kyokab'] = (int) $h['ykakuninDate'];
                    if ($lt('4')) {
                        $p['dankai'] = '4';
                        $p['up_ymsflg'] = 1;
                    } else {
                        // 段階が変わらず日付が変わったときは変更履歴を書く（現行 DayChg_FLG → InsertYoyakuHenkoRirekiKyotuTrn）
                        $rireki = (int) $o['kyokab'] !== $p['kyokab'];
                    }
                    break;
                case 'henkou':
                    $p['chgkyb'] = $today;
                    $p['kyokno'] = (int) $o['kyokno'] + 1;
                    break;
                case 'kkakunin':
                    $p['kypymd'] = $today;
                    $p['kysymd'] = (int) $h['shimeDate'];
                    break;
            }
            $this->repo->shoruiUpdate($p);
            if ($rireki) {
                $this->koshin->henkoRirekiInsert([
                    'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 0, 'chgymd' => $today, 'chgcd' => $opecd, 'chgnm' => '確認書年月日', 'chgkbn' => 'X',
                    'maesuj' => 0, 'maekbn' => (string) (int) $o['kyokab'], 'atosuj' => 0, 'atokbn' => (string) $p['kyokab'],
                    'wsid' => '', 'rewymd' => 0, 'entymd' => $today,
                ]);
            }
            $out = self::KINDS[$kind][3];
            if ($out !== null) {
                $this->henkoData($out, $yn, $yr, $opecd, $grid, $now);
            }
        });
    }

    /**
     * 変更申込書用データ（現行 HenkoDataOutput：画面の一覧の行ごとに f_yoyakuhenko へ足す）
     *   現行は SQL の文字をつないで1行ずつ足し、失敗した行（列の長さを超える・時刻が空など）は飛ばしていた。Web版も入らない行は足さない
     *
     * @param list<array<string, mixed>> $grid
     */
    private function henkoData(int $out, int $yn, int $yr, int $opecd, array $grid, DateTimeImmutable $now): void
    {
        $ymdhms = (int) $now->format('YmdHis');
        foreach ($grid as $g) {
            $r = [
                'hen_ymdhms' => $ymdhms, 'hen_out' => $out, 'hen_ope' => $opecd, 'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => (int) $g['eda'],
                'sisecd' => (string) $g['sisecd'], 'heyacd' => (string) $g['heyacd'], 'sisenm' => (string) $g['sisenm'], 'heyanm' => (string) $g['heyanm'],
                'siyoub' => (string) $g['siyou'], 'youbcd' => (string) $g['youbi'], 'siyouh' => $g['h1'] . $g['h2'],
                'statim' => (string) $g['sta'], 'endtim' => (string) $g['end'], 'canflg' => (string) $g['can'], 'torflg' => (int) $g['torflg'], 'inji' => 'false',
            ];
            $len = ['sisecd' => 2, 'heyacd' => 4, 'sisenm' => 30, 'heyanm' => 30, 'siyoub' => 10, 'youbcd' => 1, 'siyouh' => 2, 'canflg' => 2];
            $ng = ! is_numeric($r['statim']) || ! is_numeric($r['endtim']);
            foreach ($len as $c => $n) {
                $ng = $ng || mb_strlen($r[$c]) > $n;
            }
            if ($ng) {
                continue;
            }
            $r['statim'] = (int) $r['statim'];
            $r['endtim'] = (int) $r['endtim'];
            $this->repo->yoyakuhenkoInsert($r);
        }
    }
}
