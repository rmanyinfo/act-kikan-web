<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Repositories\Ichiran\No040SsSyunyuRepository;
use App\Services\Common\CellReport;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.40 サポートサービス収入確定・支払の、条件の読み取り・採番・ダミー予約・一覧の行・帳票（2026-12-09 ソース整理：No040SsSyunyuController から中身はそのまま移した）
 */
final class No040SsSyunyuService
{
    public const T = '収入確定';

    public const TPL_CHECK = 'チェック表';

    public const TPL_NIKKEI = '収入日計表';

    public function __construct(
        private readonly No040SsSyunyuRepository $repo,
    ) {
    }

    /**
     * 画面の条件（対象月・状態のチェック）
     *
     * @param array<string, mixed> $q
     * @return array{0:string,1:list<int>}
     */
    public function cond(array $q): array
    {
        $ym = (string) ($q['ym'] ?? '');
        if (preg_match('/^\d{6}$/', $ym) !== 1) {
            throw new KikanMessageException(self::T, '処理対象月を選択してください。');
        }
        $kak = [];
        foreach ([0, 1, 2, 3] as $k) {
            if (filter_var($q["k{$k}"] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $kak[] = $k;
            }
        }
        if ($kak === []) {
            throw new KikanMessageException(self::T, '処理対象を選択してください。');
        }

        return [$ym, $kak];
    }

    /**
     * 書く処理の条件：表示したときの条件と、表示していた予約番号
     *
     * @return array{0:string,1:list<int>,2:array<string,true>}
     */
    public function writeCond(Request $request): array
    {
        $request->validate(['nos' => ['present', 'array'], 'nos.*' => ['string']]);
        [$ym, $kak] = $this->cond($request->all());
        $nos = [];
        foreach ((array) $request->input('nos', []) as $n) {
            $nos[(string) $n] = true;
        }

        return [$ym, $kak, $nos];
    }

    /**
     * 提携企業別の、選んだ提携企業の行（現行 SetSiharaiDatai：その提携企業の行は、状態・支払日にかかわらず全部）
     *
     * @param list<int>          $kak
     * @param array<string,true> $nos
     * @return list<array<string, mixed>>
     */
    public function teikeiOf(string $ym, array $kak, array $nos, string $tki): array
    {
        return array_values(array_filter($this->repo->teikeibetu($ym, $kak),
            static fn ($r) => (string) $r['tkigyo_cd'] === $tki && isset($nos[(string) $r['予約番号']])));
    }

    /**
     * 採番（現行：予約番号 YOYANO と入金番号 NYUNO を 1 つずつ進める。入金番号の年度も予約番号の採番の使用年＝現行どおり）
     *
     * @return array{0:int,1:int,2:int,3:int}
     */
    public function saiban(int $today): array
    {
        $yb = $this->repo->saibanLock('YOYANO');
        if ($yb === null) {
            throw new KikanMessageException(self::T, '採番できませんでした', 500);
        }
        $yn = (int) substr((string) $yb['siyouy'], 2, 2);
        $yr = (int) $yb['newno'] + 1;
        $this->repo->saibanUpdate('YOYANO', $yr, $today);
        $nb = $this->repo->saibanLock('NYUNO');
        if ($nb === null) {
            throw new KikanMessageException(self::T, '採番できませんでした', 500);
        }
        $nr = (int) $nb['newno'] + 1;
        $this->repo->saibanUpdate('NYUNO', $nr, $today);

        return [$yn, $yr, $yn, $nr];
    }

    /**
     * ダミーの請求明細・予約詳細・予約共通（＋変更履歴）・請求・入金（現行 SyunyuKakutei・Siharai の 1 行分。順も現行どおり）
     *
     * @param array{meisai:array<string,mixed>,syosai:array<string,mixed>,kyotu:array<string,mixed>,seikyu:array<string,mixed>,nyukin:array<string,mixed>} $x 確定と支払で違う値
     */
    public function dummy(int $yn, int $yr, int $nn, int $nr, int $gokei, int $opecd, int $today, array $x): void
    {
        $this->repo->insertRow('meisai_Insert', 'f_seikyumeisai', [
            'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'recno' => 1, 'mei1' => ' ', 'siryo' => $gokei,
            'bisykb' => '1', 'hsiscd' => '09', 'hheycd' => '9400',
        ] + $x['meisai']);
        $siyoub = (int) $x['syosai']['siyoub'];
        $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $siyoub));
        // 現行：曜日は使用日の DayOfWeek＋1（日曜 1〜土曜 7）
        $this->repo->syosaiInsert($yn, $yr, $siyoub, $dt ? (int) $dt->format('w') + 1 : 1, $opecd, $gokei, (int) $x['syosai']['entymd']);
        $st = (int) $x['kyotu']['staymd'];
        $this->repo->insertRow('kyotu_Insert', 'f_yoyakukyotu', [
            'ynendo' => $yn, 'yrenbn' => $yr, 'maxeda' => 1, 'saiji' => 3, 'dankai' => '5', 'mokucd' => 99, 'gyocd' => 99,
            'kokcd' => '999998', 'kokkj' => 'サポートサービス預り金', 'kokkn' => 'サポートサービスアズカリキン', 'kounou' => 1, 'tantcd1' => $opecd,
            'seiinf' => 'S', 'seieda' => 1, 'nyukin' => $gokei, 'bihinr' => 0, 'zatur' => 0, 'gokeir' => $gokei, 'seisum' => $gokei,
            'yoyakb' => $st, 'sinseb' => $st, 'kyokab' => $st, 'jisflg' => 1, 'jisymd' => $st, 'jiyokn' => 1, 'kenkn1' => 'サポートサービスアズカリキン',
        ] + $x['kyotu']);
        // 現行 InsertYoyakuKyotuTrn：予約変更履歴に「予約番号」の 1 行
        $this->repo->insertRow('henko_Insert', 'f_yoyakuhenkorireki', [
            'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 0, 'chgymd' => $today, 'chgcd' => $opecd, 'chgnm' => '予約番号', 'chgkbn' => 'X',
            'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => sprintf('%02d%05d', $yn, $yr), 'wsid' => '', 'rewymd' => 0, 'entymd' => $today,
        ]);
        $this->repo->insertRow('seikyu_Insert', 'f_seikyu', [
            'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'seisyu' => 'S', 'seikbn' => 0, 'bunkbn' => 0, 'bunkok' => '',
            'seikj' => 'サポートサービス預り金', 'seikn' => 'サポートサービスアズカリキン', 'bihinr' => $gokei, 'gokeir' => $gokei,
            'bihins' => $gokei, 'gokeis' => $gokei, 'seiflg' => 1, 'bihinn' => 0, 'gokein' => 0, 'sazukin' => $gokei, 'nyusta' => 3, 'entymd' => $today,
        ] + $x['seikyu']);
        $this->repo->insertRow('nyukin_Insert', 'f_nyukin', [
            'nnendo' => $nn, 'nrenbn' => $nr, 'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'nyukbn' => 0, 'nyuho' => 1,
            'bihkin' => 0, 'gokkin' => 0, 'sazukin' => $gokei,
        ] + $x['nyukin']);
    }

    /** 対象月の末日（yyyymmdd） */
    public static function monthEnd(string $ym): int
    {
        $y = (int) substr($ym, 0, 4);
        $m = (int) substr($ym, 4, 2);

        return (int) ($ym . (new \DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t'));
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    public static function yRow(array $r): array
    {
        return [
            '状態' => (string) $r['状態'], '予約番号' => (string) $r['予約番号'], '利用終了日' => (string) $r['利用終了日'], '顧客名' => (string) ($r['顧客名'] ?? ''),
            'サポートサービス料' => (int) $r['サポートサービス料'], '預り金' => (int) $r['預り金'], '手数料' => (int) $r['手数料'],
            'kakflg' => (int) $r['kakflg'], 'ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn'],
        ];
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    public static function tRow(array $r): array
    {
        return [
            '状態' => (string) $r['状態'], '予約番号' => (string) $r['予約番号'], '利用終了日' => (string) $r['利用終了日'], '提携企業名' => (string) ($r['提携企業名'] ?? ''),
            '顧客名' => (string) ($r['顧客名'] ?? ''), 'サポートサービス料' => (int) $r['サポートサービス料'], '預り金' => (int) $r['預り金'], '手数料' => (int) $r['手数料'],
            '支払日' => (string) ($r['支払日'] ?? ''), 'kakflg' => (int) $r['kakflg'], 'ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn'],
            'tkigyo_cd' => (string) ($r['tkigyo_cd'] ?? ''),
        ];
    }

    /** 対象月の末日を「yyyy年MM月dd日」（帳票の **処理年月） */
    public static function shoriYmd(string $ym): string
    {
        $e = (string) self::monthEnd($ym);

        return substr($e, 0, 4) . '年' . substr($e, 4, 2) . '月' . substr($e, 6, 2) . '日';
    }

    /** 現行 CInt(…).ToString("###,0") */
    public static function money(mixed $v): string
    {
        return number_format((int) $v);
    }

    /**
     * 現行のページの分け方（OutputCheck・OutputNikkeiRiyou・OutputNikkeiGyou 共通）
     *   ページ数は 行数 ÷ 1 ページの行数 ＋ 1（ちょうど割り切れると最後のページが空。現行どおり）
     *
     * @return list<array{0:int,1:int}> ページごとの [始め, 終わり（含まない）]
     */
    public static function pages(int $count, int $def): array
    {
        $pages = intdiv($count, $def) + 1;
        $r = [];
        for ($i = 0; $i < $pages; $i++) {
            if ($i === 0 && $i === $pages - 1) {
                $r[] = [0, $count % $def];
            } elseif ($i === 0) {
                $r[] = [0, $def];
            } elseif ($i < $pages - 1) {
                $r[] = [$i * $def, $i * $def + $def];
            } else {
                $r[] = [$i * $def, $i * $def + $count % $def];
            }
        }

        return $r;
    }

    /**
     * 現行 OutputCheck（チェック表.xlsx。1 ページ 39 行。最後のページの行の下に合計。**page は書かない＝現行どおり）
     *
     * @param list<array<string, mixed>> $rows 予約別の表示中の行
     */
    public function checkReport(array $rows, string $ym, string $login): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_CHECK . '.xlsx'));
        $sum = ['s' => 0, 'a' => 0, 't' => 0];
        foreach ($rows as $r) {
            $sum['s'] += (int) ($r['サポートサービス料'] ?? 0);
            $sum['a'] += (int) ($r['預り金'] ?? 0);
            $sum['t'] += (int) ($r['手数料'] ?? 0);
        }
        $y = 0;
        foreach (self::pages(count($rows), 39) as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart(self::TPL_CHECK);
            $y = 0;
            $x->text('**処理年月', self::shoriYmd($ym));
            $x->text('**出力日', date('y.m.d'));
            $x->text('**職員名称', $login);
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $x->text('**状態', (string) ($r['状態'] ?? ''), 0, $y);
                $x->text('**確定', (int) ($r['kakflg'] ?? 0) === 2 ? '済' : '未', 0, $y);
                $x->text('**予約番号', (string) ($r['予約番号'] ?? ''), 0, $y);
                $x->text('**利用終了日', (string) ($r['利用終了日'] ?? ''), 0, $y);
                $x->text('**顧客名', (string) ($r['顧客名'] ?? ''), 0, $y);
                $x->text('**サポートサービス料', self::money($r['サポートサービス料'] ?? 0), 0, $y);
                $x->text('**預り金', self::money($r['預り金'] ?? 0), 0, $y);
                $x->text('**手数料', self::money($r['手数料'] ?? 0), 0, $y);
                $y++;
            }
        }
        $x->text('**顧客名', '　合　　計', 0, $y);
        $x->text('**サポートサービス料', number_format($sum['s']), 0, $y);
        $x->text('**預り金', number_format($sum['a']), 0, $y);
        $x->text('**手数料', number_format($sum['t']), 0, $y);
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 NikkeiHyou_dataset の利用者別（予約別の確定済の行と、最後に合計の行）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function riyouRows(array $rows): array
    {
        $out = [];
        $s = $a = $t = 0;
        foreach ($rows as $r) {
            if ((int) ($r['kakflg'] ?? 0) !== 2) {
                continue;
            }
            $out[] = ['予約番号' => (string) ($r['予約番号'] ?? ''), '利用終了日' => (string) ($r['利用終了日'] ?? ''), '顧客名' => (string) ($r['顧客名'] ?? ''),
                'サポートサービス料' => (int) ($r['サポートサービス料'] ?? 0), '預り金' => (int) ($r['預り金'] ?? 0), '手数料' => (int) ($r['手数料'] ?? 0)];
            $s += (int) ($r['サポートサービス料'] ?? 0);
            $a += (int) ($r['預り金'] ?? 0);
            $t += (int) ($r['手数料'] ?? 0);
        }
        $out[] = ['予約番号' => '', '利用終了日' => '', '顧客名' => '　合計　　', 'サポートサービス料' => $s, '預り金' => $a, '手数料' => $t];

        return $out;
    }

    /**
     * 現行 NikkeiHyou_dataset の業者別（提携企業別の確定済の行。提携企業が変わるところに小計、最後に小計と合計）
     *   確定済の行が 1 つも無いときも「小計（）」と合計の 2 行（現行どおり）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function gyouRows(array $rows): array
    {
        $out = [];
        $cd = '';
        $nm = '';
        $s = $a = $t = 0;
        $gs = $ga = $gt = 0;
        $sub = function () use (&$out, &$nm, &$s, &$a, &$t, &$gs, &$ga, &$gt) {
            $out[] = ['予約番号' => '', '利用終了日' => '', '業者名' => '', '顧客名' => '　小計（' . $nm . '）', 'サポートサービス料' => $s, '預り金' => $a, '手数料' => $t];
            $gs += $s;
            $ga += $a;
            $gt += $t;
            $s = $a = $t = 0;
        };
        foreach ($rows as $r) {
            if ((int) ($r['kakflg'] ?? 0) !== 2) {
                continue;
            }
            if ((string) ($r['tkigyo_cd'] ?? '') !== $cd && $cd !== '') {
                $sub();
            }
            $cd = (string) ($r['tkigyo_cd'] ?? '');
            $nm = (string) ($r['提携企業名'] ?? '');
            $out[] = ['予約番号' => (string) ($r['予約番号'] ?? ''), '利用終了日' => (string) ($r['利用終了日'] ?? ''), '業者名' => $nm, '顧客名' => (string) ($r['顧客名'] ?? ''),
                'サポートサービス料' => (int) ($r['サポートサービス料'] ?? 0), '預り金' => (int) ($r['預り金'] ?? 0), '手数料' => (int) ($r['手数料'] ?? 0)];
            $s += (int) ($r['サポートサービス料'] ?? 0);
            $a += (int) ($r['預り金'] ?? 0);
            $t += (int) ($r['手数料'] ?? 0);
        }
        $sub();
        $out[] = ['予約番号' => '', '利用終了日' => '', '業者名' => '', '顧客名' => '　合計　　', 'サポートサービス料' => $gs, '預り金' => $ga, '手数料' => $gt];

        return $out;
    }

    /**
     * 現行 OutputNikkeiRiyou・OutputNikkeiGyou（収入日計表.xlsx。1 ページ 40 行。**Page は「何ページ/全ページ」）
     *
     * @param list<array<string, mixed>> $rows riyouRows・gyouRows で作った行
     */
    public function nikkeiReport(string $sheet, array $rows, string $ym, string $login, bool $gyou): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_NIKKEI . '.xlsx'));
        $pages = self::pages(count($rows), 40);
        foreach ($pages as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart($sheet);
            $x->text('**処理年月', self::shoriYmd($ym));
            $x->text('**出力日', date('y.m.d'));
            $x->text('**職員名称', $login);
            $x->text('**Page', ($i + 1) . '/' . count($pages));
            $y = 0;
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $x->text('**予約番号', (string) $r['予約番号'], 0, $y);
                $x->text('**利用終了日', (string) $r['利用終了日'], 0, $y);
                if ($gyou) {
                    $x->text('**業者名', (string) $r['業者名'], 0, $y);
                }
                $x->text('**顧客名', (string) $r['顧客名'], 0, $y);
                $x->text('**サポートサービス料', self::money($r['サポートサービス料']), 0, $y);
                $x->text('**預り金', self::money($r['預り金']), 0, $y);
                $x->text('**手数料', self::money($r['手数料']), 0, $y);
                $y++;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }
}
