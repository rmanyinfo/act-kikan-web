<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Common\Yoyaku\YoyakuPrintRepository;
use App\Services\Common\CellReport;
use App\Services\Common\Ryokin\HanteiService;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Services\Common\Yoyaku\YoyakuPrint;

/**
 * No.8 施設予約の「変更取消申出」（区切り6c）：事業計画変更・取消申込書（現行 btnPrtKeikakuHT）／ご利用変更・取消申込書（現行 btnHTMout）
 *
 *   現行 FormHenToriMouOut（SyoriKBN 0：事業計画、1：ご利用）
 *   ・開くとき：画面の一覧を f_yoyakuhenko に出力書式 0 で書き（HenkoDataOutput(0)）、すぐ読んで「変更後」にし、その行を消していた。
 *     Web 版は書かずに、画面の一覧から同じ「変更後」を作る（DB に残るものは同じ）
 *   ・「変更前」：これまでに書類を出したときの f_yoyakuhenko（日時と出力書式）を選ぶ。初めは最後のもの
 *   ・印刷：返信期限日が休館日なら止める。ご利用はキャンセル料・確認書・請求書を選んでいないと止める。
 *     書類を作り、「変更後」の全部の行を出力書式 2（事業計画）・4（ご利用）で f_yoyakuhenko に書く
 *
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
 */
class No008YoyakuHenTori
{
    private const T = 'templates/Yoyaku/';

    /** 出力書式 → 候補に付ける名前（現行 InitComboBox） */
    private const SYOSIKI = [1 => '計画書', 2 => '変更申', 3 => '申込書', 4 => '利変申', 5 => '確認書', 6 => '変確認'];

    /** SyoriKBN → [テンプレート（＝シート名）, 1ページ目の行数, 2ページ目からの行数, 出力書式] */
    public const SYORI = [
        0 => ['事業計画変更取消申込書', 7, 20, 2],
        1 => ['ご利用変更取消申込書', 6, 20, 4],
    ];

    private const YOUBI = ['日', '月', '火', '水', '木', '金', '土'];

    public function __construct(
        private readonly YoyakuPrintRepository $repo,
        private readonly RyokinMasterRepository $master,
    ) {
    }

    /**
     * 開いたときの値（現行 FormHenToriMouOut_Load：InitComboBox・RGridset・GamenSet の読むところ）
     *
     * @param list<array<string, mixed>> $grid 画面の予約詳細の一覧（No008ShisetuYoyakuController::syosaiDisp の行）
     * @return array<string, mixed>
     */
    public function open(int $yn, int $yr, array $grid): array
    {
        $k = $this->repo->shoruiKyotu($yn, $yr);
        if ($k === null) {
            throw new KikanMessageException('施設予約', '予約登録されていないと変更取消申込書は出力できません。', 404);
        }
        // 変更前の候補。現行は出力書式が 1～6 でないとき、前の候補の名前をそのまま付けていた（変数を入れ直さないため）
        $items = [];
        $suffix = '';
        foreach ($this->repo->htmHenkoList($yn, $yr) as $r) {
            $suffix = self::SYOSIKI[(int) $r['出力書式']] ?? $suffix;
            $items[] = ['ymdhms' => (string) $r['変更年月日'], 'label' => $r['変更年月日'] . $suffix];
        }
        return [
            'items' => $items,
            'aft' => $this->aftFromGrid($grid),
        ] + $this->amounts($yn, $yr, $k);
    }

    /**
     * 請求済額・支払済額の表示（現行 GamenSet）
     *
     * @param array<string, mixed> $k 予約共通
     * @return array{seikyuSG: string, siharaiSG: string}
     */
    public function amounts(int $yn, int $yr, array $k): array
    {
        $sum = $this->repo->htmSeikyuSum($yn, $yr);
        // 後納区分・入金金額（現行は列名 kounou・nyukin で読んでいた。同じ値）
        $seikyu = $sum !== 0 ? number_format($sum) . '円' : 'なし';
        if ((int) ($k['後納区分'] ?? 0) === 1) {
            $seikyu = 'なし（後納）';
        }
        $nyukin = (int) ($k['入金金額'] ?? 0);

        return ['seikyuSG' => $seikyu, 'siharaiSG' => $nyukin !== 0 ? number_format($nyukin) . '円' : 'なし'];
    }

    /** @return list<array<string, mixed>> 変更前の行（現行 cmbsyosaiBEF_SelectedIndexChanged → f_henkoRead） */
    public function bef(int $yn, int $yr, int $ymdhms): array
    {
        return array_map(static fn (array $r): array => [
            'eda' => sprintf('%03d', (int) $r['枝番']), 'sisenm' => (string) ($r['使用施設'] ?? ''), 'heyanm' => (string) ($r['使用部屋'] ?? ''),
            'siyou' => (string) ($r['使用日'] ?? ''), 'youbi' => (string) ($r['曜日'] ?? ''), 'jikan' => (string) ($r['時間帯'] ?? ''),
            'sta' => (string) ($r['開始時刻'] ?? ''), 'end' => (string) ($r['終了時刻'] ?? ''), 'can' => (string) ($r['キャン中'] ?? ''),
            'tor' => (string) ($r['取消'] ?? ''), 'jkbn' => (string) $r['時間区分'], 'sisecd' => (string) ($r['施設コード'] ?? ''),
            'heyacd' => (string) ($r['部屋コード'] ?? ''), 'inji' => (bool) $r['印字'], 'out' => (int) $r['出力書式'],
        ], $this->repo->htmHenkoRead($yn, $yr, $ymdhms));
    }

    /**
     * 画面の一覧から「変更後」を作る（現行 HenkoDataOutput(0) → f_henkoRead と同じ形。書けない行は入らない。枝番の順）
     *
     * @param list<array<string, mixed>> $grid
     * @return list<array<string, mixed>>
     */
    private function aftFromGrid(array $grid): array
    {
        $out = [];
        foreach ($grid as $g) {
            $r = self::henkoRow($g);
            if ($r === null) {
                continue;
            }
            $out[] = [
                'eda' => sprintf('%03d', $r['yoyeda']), 'sisenm' => $r['sisenm'], 'heyanm' => $r['heyanm'], 'siyou' => $r['siyoub'],
                'youbi' => $r['youbcd'], 'jikan' => $r['siyouh'], 'sta' => (string) $r['statim'], 'end' => (string) $r['endtim'],
                'can' => $r['canflg'], 'tor' => (string) $r['torflg'], 'jkbn' => $this->repo->htmHeyaJikan($r['sisecd'], $r['heyacd']),
                'sisecd' => $r['sisecd'], 'heyacd' => $r['heyacd'], 'naiyo' => '', 'inji' => false,
            ];
        }
        usort($out, static fn (array $a, array $b): int => (int) $a['eda'] <=> (int) $b['eda']);

        return $out;
    }

    /**
     * 画面の一覧の1行 → f_yoyakuhenko の1行（現行 HenkoDataOutput。列の長さを超える・時刻が数でない行は、現行では文が失敗して入らなかった）
     *
     * @param array<string, mixed> $g
     * @return array<string, mixed>|null
     */
    public static function henkoRow(array $g): ?array
    {
        $r = [
            'yoyeda' => (int) $g['eda'], 'sisecd' => (string) $g['sisecd'], 'heyacd' => (string) $g['heyacd'], 'sisenm' => (string) $g['sisenm'],
            'heyanm' => (string) $g['heyanm'], 'siyoub' => (string) $g['siyou'], 'youbcd' => (string) $g['youbi'], 'siyouh' => $g['h1'] . $g['h2'],
            'statim' => (string) $g['sta'], 'endtim' => (string) $g['end'], 'canflg' => (string) $g['can'], 'torflg' => (int) $g['torflg'],
        ];
        $len = ['sisecd' => 2, 'heyacd' => 4, 'sisenm' => 30, 'heyanm' => 30, 'siyoub' => 10, 'youbcd' => 1, 'siyouh' => 2, 'canflg' => 2];
        if (! is_numeric($r['statim']) || ! is_numeric($r['endtim'])) {
            return null;
        }
        foreach ($len as $c => $n) {
            if (mb_strlen($r[$c]) > $n) {
                return null;
            }
        }
        $r['statim'] = (int) $r['statim'];
        $r['endtim'] = (int) $r['endtim'];

        return $r;
    }

    /** 返信期限日が休館日か（現行 ModuleSyukubiHantei.MAIN_SEC(…, "97", 日) の DAYKBN = 3） */
    public function kyukan(int $ymd): bool
    {
        return HanteiService::syukubi($this->master->calendar('97', intdiv($ymd, 100)), '97', $ymd)['DAYKBN'] === 3;
    }

    /**
     * 書類を作る（現行 OutPutHenkouTorikesi）
     *
     * @param list<array<string, mixed>> $aft 変更後（画面の行：印字・印字内容は画面で直したもの）
     * @param list<array<string, mixed>> $bef 変更前
     * @param array{syubetu:string, cancel:string, kakunin:string, seikyu:string, seikyuSG:string, siharaiSG:string, htt:string,
     *   kigen:string, opecd:int, loginName:string, yoyano:string} $h
     */
    public function build(int $syori, int $yn, int $yr, array $aft, array $bef, array $h, DateTimeImmutable $now): Spreadsheet
    {
        [$sheet, $first, $next] = self::SYORI[$syori];
        $k = $this->repo->shoruiKyotu($yn, $yr);
        if ($k === null) {
            throw new KikanMessageException('変更取消', '該当するデータがありません。', 404);
        }
        $rows = array_values(array_filter($aft, static fn (array $r): bool => $r['inji'] === true));
        $n = count($rows);
        $pp = $n - $first <= 0 ? 1 : intdiv($n - $first - 1, $next) + 2;
        $x = new CellReport(resource_path(self::T . $sheet . '.xlsx'));
        $x->pageStart($sheet);
        if ($syori === 1) {
            $x->cell('**キャンセル料', $h['cancel']);
            $x->cell('**確認書', $h['kakunin']);
            $x->cell('**請求書', $h['seikyu']);
            $x->cell('**請求済額', $h['seikyuSG']);
            $x->cell('**支払済額', $h['siharaiSG']);
        }
        $x->cell('**説明', $h['htt'] === '' ? null : str_replace("\r\n", "\n", $h['htt']), 0, 0, false);
        $x->cell('**発行日', $now);
        $s = static fn (string $c): string => (string) ($k[$c] ?? '');
        $x->cell('**団体名', $s('顧客名'));
        $x->cell('**団体連絡者名', $s('顧客名') . '　' . $s('連絡者名') . '　様');
        $x->cell('**FAX', $k['FAX番号'] ?? $k['fax番号'] ?? null);
        $x->cell('**EMAIL', $k['メールアドレス1'] ?? null);
        $kigen = DateTimeImmutable::createFromFormat('!Ymd', $h['kigen']);
        $x->cell('**期日', $kigen === false ? null : $kigen);
        // 担当（担当者コード1 を 5 桁の文字にして読む）。本人でなければオペレーターにログインした人の名前
        $tcd = (int) ($k['担当者コード1'] ?? 0);
        $tanto = $this->repo->htmTanto(sprintf('%05d', $tcd));
        if ($tanto !== null) {
            $x->cell('**担当', $tanto);
            if ($tcd !== $h['opecd']) {
                $x->cell('**オペレーター', $h['loginName']);
            }
        }

        // 使用日・施設・部屋・開始時刻の順（現行は文字の列として並べていた。開始時刻 "1300" は "900" より前）
        usort($rows, static fn (array $a, array $b): int => [(string) $a['siyou'], (string) $a['sisecd'], (string) $a['heyacd'], (string) $a['sta']]
            <=> [(string) $b['siyou'], (string) $b['sisecd'], (string) $b['heyacd'], (string) $b['sta']]);
        $p = 1;
        $y = 0;
        $max = $first;
        foreach ($rows as $row) {
            if ($p >= 2) {
                $max = $next;
            }
            // 変更前は「枝番 − 1」番目の行（現行 rowCnt。並びの位置でなく枝番で選ぶ）
            $i = (int) $row['eda'] - 1;
            // 改頁判定・見出し（現行 KaiPageYoyakuKakunin）
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart($sheet . '(2)');
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**ページ数', "{$p}／{$pp}");
                $x->cell('**予約番号', $h['yoyano']);
                $x->cell('**顧客番号', (string) ($k['顧客コード'] ?? ''));
                $x->cell('**変更取消', $h['syubetu']);
                $x->cell('**担当', $tanto ?? '');
            }
            $x->cell('**変更前', $i >= 0 && $i < count($bef) ? self::maeText($bef[$i]) : '', 0, $y);
            $x->cell('**変更後', self::atoText($row), 0, $y);
            $y++;
        }

        return $x->finish();
    }

    /** @param array<string, mixed> $b 変更前の欄（現行 WK_部屋B・WK_時間B。キャン中のときは残る時間帯、全部キャンセルなら空） */
    private static function maeText(array $b): string
    {
        $t = self::maeJikan($b);
        if ($t === '左記取消') {
            return '';
        }

        return self::hiduke($b['siyou']) . '　' . $t . "\n" . self::heya($b);
    }

    private static function maeJikan(array $b): string
    {
        $can = (string) $b['can'];
        if ($can === '') {
            return YoyakuPrint::hm((int) $b['sta']) . '～' . YoyakuPrint::hm((int) $b['end']);
        }
        $j = (string) $b['jikan'];
        $sta = YoyakuPrint::hm((int) $b['sta']);
        $end = YoyakuPrint::hm((int) $b['end']);
        // 現行の表（キャン中 × 時間帯）。「???」は現行のまま
        $t = [
            'A' => ['A' => '左記取消', 'P' => '???', 'N' => '???', 'AP' => "13:00～{$end}", 'PN' => '???', 'Z' => "13:00～{$end}"],
            'P' => ['A' => '???', 'P' => '左記取消', 'N' => '???', 'AP' => "{$sta}～{$b['jkbn']}", 'PN' => "18:00～{$end}", 'Z' => '???'],
            'N' => ['A' => '???', 'P' => '???', 'N' => '左記取消', 'AP' => '???', 'PN' => "{$sta}～17:00", 'Z' => "{$sta}～17:00"],
            'AN' => ['A' => '???', 'P' => '???', 'N' => '???', 'AP' => '???', 'PN' => '???', 'Z' => '13:00～17:00'],
            'AP' => ['A' => '???', 'P' => '???', 'N' => '???', 'AP' => '左記取消', 'PN' => '???', 'Z' => "18:00～{$end}"],
            'PN' => ['A' => '???', 'P' => '???', 'N' => '???', 'AP' => '???', 'PN' => '左記取消', 'Z' => "9:00～{$b['jkbn']}"],
            'Z' => ['A' => '???', 'P' => '???', 'N' => '???', 'AP' => '???', 'PN' => '???', 'Z' => '左記取消'],
        ];
        if (! isset($t[$can])) {
            return '???????';
        }

        return $t[$can][$j] ?? '?????';
    }

    /** @param array<string, mixed> $r 変更後の欄（印字内容が空なら日付・時刻・部屋、「左記取消」ならそれだけ、ほかは日付・印字内容・部屋） */
    private static function atoText(array $r): string
    {
        $naiyo = (string) ($r['naiyo'] ?? '');
        if ($naiyo === '左記取消') {
            return '左記取消';
        }
        $t = $naiyo === '' ? YoyakuPrint::hm((int) $r['sta']) . '～' . YoyakuPrint::hm((int) $r['end']) : $naiyo;

        return self::hiduke($r['siyou']) . '　' . $t . "\n" . self::heya($r);
    }

    /** 「2026年12月3日(木)」（現行 {0:yyyy年M月d日(ddd)}。使用日は "2026/12/03"） */
    private static function hiduke(mixed $s): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y/m/d', trim((string) $s));
        if ($d === false) {
            return '';
        }

        return $d->format('Y年n月j日') . '(' . self::YOUBI[(int) $d->format('w')] . ')';
    }

    /** 部屋の表示（施設名・「コングレス」「展示　」を外し、研修交流２～４ は ２～４ にして「施設　部屋」） */
    private static function heya(array $r): string
    {
        $sise = (string) $r['sisenm'];
        $h = (string) $r['heyanm'];
        if ($sise !== '') {
            $h = str_replace($sise, '', $h);
        }
        $h = str_replace(['コングレス', '展示　', '研修交流２', '研修交流３', '研修交流４'], ['', '', '２', '３', '４'], $h);

        return $sise . '　' . $h;
    }

    /**
     * 変更後の全部の行を書く（現行 HenkoDataOutput(2・4)。印字は行ごと）
     *
     * @param list<array<string, mixed>> $aft
     */
    public function record(int $syori, int $yn, int $yr, int $opecd, array $aft, DateTimeImmutable $now): void
    {
        $out = self::SYORI[$syori][3];
        $ymdhms = (int) $now->format('YmdHis');
        $this->repo->tx(function () use ($aft, $out, $ymdhms, $yn, $yr, $opecd) {
            foreach ($aft as $a) {
                $r = self::henkoRow([
                    'eda' => $a['eda'], 'sisecd' => $a['sisecd'], 'heyacd' => $a['heyacd'], 'sisenm' => $a['sisenm'], 'heyanm' => $a['heyanm'],
                    'siyou' => $a['siyou'], 'youbi' => $a['youbi'], 'h1' => $a['jikan'], 'h2' => '', 'sta' => $a['sta'], 'end' => $a['end'],
                    'can' => $a['can'], 'torflg' => $a['tor'],
                ]);
                if ($r === null) {
                    continue;
                }
                $this->repo->yoyakuhenkoInsert($r + [
                    'hen_ymdhms' => $ymdhms, 'hen_out' => $out, 'hen_ope' => $opecd, 'ynendo' => $yn, 'yrenbn' => $yr, 'inji' => $a['inji'] ? 'true' : 'false',
                ]);
            }
        });
    }
}
