<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No042SsMonRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.42 提携企業別月間集計（現行 基幹システム/Act.SS.Mon の FormSSMon「サポートサービス提携企業別月間集計」）
 *
 *   GET  /api/ichiran/no042/init    提携企業名のコンボ（cmbTkigyoInit）
 *   GET  /api/ichiran/no042/read    表示（read_support）
 *   POST /api/ichiran/no042/output  提携企業別明細出力（OutputTukiAll・OutputTukiBet）・提携企業別集計出力（OutputTkigyoBet）
 *
 * 帳票は現行と同じく、画面の一覧（datResult。並べ替える前の順）から作る。
 * 2026-12-04 古屋さん依頼「サポート：No.42 提携企業別月間集計」
 */
class No042SsMonController extends Controller
{
    private const TPL_MEISAI = '提携企業別明細集計';

    private const TPL_SYUKEI = '提携企業別月間実績集計';

    /** 現行 datResultInit の列（CD・手数料・提供施設は一覧では隠す） */
    public const COLS = ['提携企業', 'CD', '発注No', '発注日', '提供日', '時刻', '団体名', '担当者名', 'サービス名', '単価', '数量', '金額', '手数料', '提供施設', '提供場所', '備考', '利用終了日'];

    public function __construct(
        private readonly No042SsMonRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    /**
     * 現行 cmbTkigyoInit：「すべて」と、備品（大分類 89〜90）の提携企業コードごとに「コード:名前」
     *   ・同じコードは 1 つだけ（現行 Distinct）。名前が見つからないコードは、前のコードの名前のまま足す（現行どおり。名前は空のときだけ足さない）
     */
    public function init(): JsonResponse
    {
        $names = $this->tkigyoNames();
        $items = ['すべて'];
        $seen = [];
        $nm = '';
        foreach ($this->repo->bihinTkigyo() as $r) {
            $cd = (string) ($r['tkigyo'] ?? '');
            if (isset($seen[$cd])) {
                continue;
            }
            $seen[$cd] = true;
            if (array_key_exists($cd, $names)) {
                $nm = $names[$cd];
            }
            if ($nm !== '') {
                $items[] = $cd . ':' . $nm;
            }
        }

        return response()->json(['tkigyo' => $items]);
    }

    /**
     * 現行 read_support
     *   ・対象月の 1 日〜31 日（数の比べ）。利用終了日か提供日。段階 M を除く。業種（顧客コードの頭 2 桁が 12 なら財団）
     *   ・取消（torflg = 1）は出さない
     *   ・発注No は「予約年度＋予約連番 5 桁」-「残りの数を 3 桁」。発注番号が 0 なら空
     *   ・提携企業名・提供施設は、見つからないときは前の行の名前のまま（現行どおり）。サービス名・提供場所は空
     *   ・データ数・発注数（発注No の種類の数。空も 1 つ）・サービス料合計
     */
    public function read(Request $request): JsonResponse
    {
        $v = $request->validate([
            'ym' => ['required', 'regex:/^\d{6}$/'], 'tekikyo' => ['required', 'in:0,1'], 'gyosyu' => ['required', 'in:0,1,2'],
        ]);
        $ym = (int) $v['ym'];
        $src = $this->repo->supports($ym * 100 + 1, $ym * 100 + 31, $v['tekikyo'] === '1', (int) $v['gyosyu']);

        $serv = [];
        foreach ($this->repo->codes('BIHSYB') as $r) {
            $serv[(string) $r['cd']] ??= (string) $r['nihong'];
        }
        $heya = [];
        foreach ($this->repo->heya() as $r) {
            $heya[$r['sisecd'] . "\t" . $r['heyacd']] ??= (string) $r['heyanm'];
        }
        $sise = [];
        foreach ($this->repo->shisetu() as $r) {
            $sise[(string) $r['sisecd']] ??= (string) $r['sisenm'];
        }
        $tki = $this->tkigyoNames();

        $rows = [];
        $servgkSum = 0;
        $hsisnm = '';
        $tkigyo = '';
        foreach ($src as $r) {
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            if ((int) self::val($s('torflg')) === 1) {
                continue;
            }
            $hacyno = (int) $s('hacyuno');
            if ($hacyno !== 0) {
                $len = strlen((string) (int) $s('ynendo')) + 5;
                $h = (string) $hacyno;
                $strHacyno = substr($h, 0, $len) . '-' . sprintf('%03d', (int) substr($h, $len));
            } else {
                $strHacyno = '';
            }
            $servgk = (int) $s('servgk');
            $servgkSum += $servgk;
            $hsiscd = $s('hsiscd');
            if (array_key_exists($hsiscd, $sise)) {
                $hsisnm = $sise[$hsiscd];
            }
            $tkigyocd = $s('tkigyo');
            if (array_key_exists($tkigyocd, $tki)) {
                $tkigyo = $tki[$tkigyocd];
            }
            $rows[] = [
                '提携企業' => $tkigyo, 'CD' => $tkigyocd, '発注No' => $strHacyno,
                '発注日' => self::itoDS(self::otoi($s('hacymd'))), '提供日' => self::itoDS(self::otoi($s('tsymd'))), '時刻' => self::itoTS(self::otoi($s('tstime'))),
                '団体名' => $s('kokkj'), '担当者名' => $s('renkj'), 'サービス名' => $serv[$s('cdsvn')] ?? '',
                '単価' => number_format((int) $s('tanka')), '数量' => number_format((int) $s('suryo')), '金額' => number_format($servgk),
                '手数料' => $s('tesugk'), '提供施設' => $hsisnm, '提供場所' => $heya[$hsiscd . "\t" . $s('hheycd')] ?? '',
                '備考' => $s('biko'), '利用終了日' => self::itoDS((int) self::val($s('endymd'))),
            ];
        }

        return response()->json([
            'rows' => $rows,
            // 現行 LoadDataTable が 1（0 件）のとき「サポートサービスは登録されていません」
            'none' => count($src) === 0,
            'lbDetakensu' => number_format(count($rows)),
            'lbHacysu' => number_format(count(array_unique(array_column($rows, '発注No')))),
            'lbServgk' => number_format($servgkSum),
        ]);
    }

    /** 現行 PrintDataForm の「印刷」（プリンタ・Excel・PDF） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'kind' => ['required', 'in:meisai,syukei'], 'format' => ['required', 'in:html,xlsx'], 'rows' => ['present', 'array'],
            'tkigyo' => ['present', 'nullable', 'string', 'max:200'], 'gyosyu' => ['present', 'nullable', 'string', 'max:50'],
            'siteym' => ['required', 'integer', 'between:0,999999'], 'dtp' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);
        $rows = KanriService::rows($v['rows']);
        $gyosyu = (string) ($v['gyosyu'] ?? '');
        try {
            if ($v['kind'] === 'syukei') {
                $tpl = self::TPL_SYUKEI;
                $book = $this->syukei($rows, $gyosyu, $v['dtp']);
            } else {
                $tpl = self::TPL_MEISAI;
                // 現行：コンボの「:」の後ろが提携企業名。「:」が無ければ全て
                $text = (string) ($v['tkigyo'] ?? '');
                $i = mb_strpos($text, ':');
                $book = $i !== false && $i + 1 > 1
                    ? $this->meisai($rows, (int) $v['siteym'], $gyosyu, mb_substr($text, $i + 1))
                    : $this->meisai($rows, (int) $v['siteym'], $gyosyu, null);
            }
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $tpl . '.xlsx');
    }

    /**
     * 現行 OutputTukiAll（$name が null：提携企業ごとに改ページ）・OutputTukiBet（$name の提携企業だけ）
     *   ・1 ページ 24 行。ページ数は 行数 ÷ 24 ＋ 1（行数がちょうど 24 のときだけ 1）。24 の倍数（48 など）のときは最後のページが空（現行どおり）
     *   ・数量・金額・手数料の合計は、その提携企業の最後のページに書く
     *   ・提携企業の行は、一覧の中で最初に続いているところだけ（現行 printdataMake）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function meisai(array $rows, int $siteym, string $gyosyu, ?string $name): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_MEISAI . '.xlsx'));
        $x->pageStart(self::TPL_MEISAI);
        if ($name === null) {
            // 現行 viw.ToTable(True, "提携企業")：出てきた順の重なりなし
            $names = array_values(array_unique(array_map(fn ($r) => (string) ($r['提携企業'] ?? ''), $rows)));
            foreach ($names as $p => $nm) {
                if ($p !== 0) {
                    $x->pageEnd();
                    $x->pageStart(self::TPL_MEISAI);
                }
                $list = self::printdataMake($rows, $nm);
                $this->meisaiPages($x, $list, $siteym, $gyosyu, $list[0]['tkigyo'], false);
            }
        } else {
            $list = self::printdataMake($rows, $name);
            $this->meisaiPages($x, $list, $siteym, $gyosyu, $name, true);
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 1 つの提携企業のページ（現行 OutputTukiAll・OutputTukiBet の中の For i）
     *
     * @param list<array<string, mixed>> $list
     */
    private function meisaiPages(CellReport $x, array $list, int $siteym, string $gyosyu, string $tkigyo, bool $guard): void
    {
        $def = 24;
        $count = count($list);
        $suryo = 0;
        $goukei = 0;
        $tesugk = 0;
        foreach (self::pages($count, $def) as $i => [$start, $end, $pages]) {
            if ($i >= 1) {
                $x->pageEnd();
                $x->pageStart(self::TPL_MEISAI);
            }
            $x->text('**総頁数', ($i + 1) . ' / ' . $pages);
            $x->text('**指定年月', self::ymText($siteym));
            $x->text('**提携企業名', $tkigyo);
            $x->text('**業種', $gyosyu);
            if ($guard && $count === 0) {
                continue; // 現行 OutputTukiBet の If intRowcount <> 0
            }
            for ($j = $start, $y = 0; $j < $end; $j++, $y++) {
                $p = $list[$j];
                $suryo += $p['suryo'];
                $goukei += $p['servgk'];
                $tesugk += $p['tesugk'];
                $x->text('**発注№', $p['hacyno'], 0, $y);
                $x->text('**提供月日', self::mdText($p['tsymd']), 0, $y);
                $x->text('**提供時刻', self::hashTime($p['tstime']), 0, $y);
                $x->text('**回収時刻', '', 0, $y);
                $x->text('**団体名', $p['kokkj'], 0, $y);
                $x->text('**サービス名', $p['servnm'], 0, $y);
                $x->text('**単価', number_format($p['tanka']), 0, $y);
                $x->text('**数量', (string) $p['suryo'], 0, $y);
                $x->text('**金額', number_format($p['servgk']), 0, $y);
                $x->text('**提供施設', $p['sisnm'], 0, $y);
                $x->text('**提供場所', $p['heynm'], 0, $y);
                $x->text('**備考', $p['biko'], 0, $y);
                $x->text('**利用終了日', self::mdText($p['riyo']), 0, $y);
            }
        }
        $x->text('**合計数量1', (string) $suryo);
        $x->text('**合計数量2', (string) $suryo);
        $x->text('**金額合計', number_format($goukei));
        $x->text('**手数料合計', number_format($tesugk));
    }

    /**
     * 現行 OutputTkigyoBet・create_Printdata
     *   ・行は提携企業（コード TKIGYO）の全部（0 件の企業も）。1 ページ 26 行（テンプレートは 16 行。今は 10 社なので 1 ページ）
     *   ・発注回数は発注No が空でない行の数。合計金額はサービス料＋手数料
     *   ・合計は各ページに、そのページまでの合計を書く（現行どおり）
     *   ・指定年月は出力したときの画面の対象月（表示したときのものではない）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function syukei(array $rows, string $gyosyu, string $dtp): Spreadsheet
    {
        $list = [];
        foreach ($this->tkigyoNames() as $nm) {
            $list[] = ['tkigyo' => $nm, 'hacycount' => 0, 'servgk' => 0, 'tesugk' => 0, 'goukei' => 0];
        }
        foreach ($rows as $r) {
            $servgk = self::parseThousands((string) ($r['金額'] ?? ''));
            $tesugk = self::parseThousands((string) ($r['手数料'] ?? ''));
            $cnt = (string) ($r['発注No'] ?? '') === '' ? 0 : 1;
            $nm = (string) ($r['提携企業'] ?? '');
            foreach ($list as &$t) {
                if ($t['tkigyo'] === $nm) {
                    $t['hacycount'] += $cnt;
                    $t['servgk'] += $servgk;
                    $t['tesugk'] += $tesugk;
                    $t['goukei'] += $servgk + $tesugk;
                    break;
                }
            }
            unset($t);
        }

        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_SYUKEI . '.xlsx'));
        $x->pageStart(self::TPL_SYUKEI);
        $count = count($list);
        $sum = ['hacycount' => 0, 'servgk' => 0, 'tesugk' => 0, 'goukei' => 0];
        foreach (self::pages($count, 26) as $i => [$start, $end, $pages]) {
            if ($i >= 1) {
                $x->pageEnd();
                $x->pageStart(self::TPL_SYUKEI);
            }
            $x->text('**総頁', ($i + 1) . ' / ' . $pages);
            $x->text('**指定年月', substr($dtp, 0, 4) . '年' . substr($dtp, 5, 2) . '月');
            $x->text('**業種', $gyosyu);
            if ($count === 0) {
                continue;
            }
            for ($j = $start, $y = 0; $j < $end; $j++, $y++) {
                $t = $list[$j];
                foreach ($sum as $k => $_) {
                    $sum[$k] += $t[$k];
                }
                $x->text('**提携企業名', $t['tkigyo'], 0, $y);
                $x->text('**発注回数', number_format($t['hacycount']), 0, $y);
                $x->text('**サービス料額', number_format($t['servgk']), 0, $y);
                $x->text('**手数料額', number_format($t['tesugk']), 0, $y);
                $x->text('**合計金額', number_format($t['goukei']), 0, $y);
            }
            $x->text('**発注合計', number_format($sum['hacycount']));
            $x->text('**サービス料合計', number_format($sum['servgk']));
            $x->text('**手数料合計', number_format($sum['tesugk']));
            $x->text('**金額合計', number_format($sum['goukei']));
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行のページの分け方（行数 $count・1 ページ $def 行）
     *   ページ数：行数が $def でなければ 行数 ÷ $def ＋ 1、ちょうど $def なら 1
     *
     * @return list<array{int, int, int}> [始め, 終わり（含まない）, ページ数]
     */
    private static function pages(int $count, int $def): array
    {
        $pages = $count !== $def ? intdiv($count, $def) + 1 : 1;
        $out = [];
        for ($i = 0; $i < $pages; $i++) {
            if ($i === 0 && $i === $pages - 1) {
                $out[] = [0, $count !== $def ? $count % $def : $count, $pages];
            } elseif ($i === 0) {
                $out[] = [0, $def, $pages];
            } elseif ($i < $pages - 1) {
                $out[] = [$i * $def, $i * $def + $def, $pages];
            } else {
                $out[] = [$i * $def, $i * $def + $count % $def, $pages];
            }
        }

        return $out;
    }

    /**
     * 現行 printdataMake：一覧の上から、その提携企業の行が続いているところだけ
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function printdataMake(array $rows, string $name): array
    {
        $out = [];
        $flg = false;
        foreach ($rows as $r) {
            $nm = (string) ($r['提携企業'] ?? '');
            if ($nm === $name) {
                $flg = true;
                $g = fn (string $k) => (string) ($r[$k] ?? '');
                $out[] = [
                    'tkigyo' => $name, 'hacyno' => $g('発注No'),
                    'tsymd' => self::otoi(str_replace('/', '', $g('提供日'))), 'tstime' => self::otoi(str_replace(':', '', $g('時刻'))),
                    'kokkj' => $g('団体名'), 'servnm' => $g('サービス名'), 'tanka' => self::otoi($g('単価')), 'suryo' => self::otoi($g('数量')),
                    'servgk' => self::otoi($g('金額')), 'sisnm' => $g('提供施設'), 'heynm' => $g('提供場所'), 'biko' => $g('備考'),
                    'riyo' => self::otoi(str_replace('/', '', $g('利用終了日'))), 'tesugk' => self::otoi($g('手数料')),
                ];
            } elseif ($flg) {
                break;
            }
        }

        return $out;
    }

    /** @return array<string, string> 提携企業コード → 名前（現行 GetCodeList2 の TKIGYO。同じコードは最初の行） */
    private function tkigyoNames(): array
    {
        $names = [];
        foreach ($this->repo->codes('TKIGYO') as $r) {
            $names[(string) $r['cd']] ??= (string) $r['nihong'];
        }

        return $names;
    }

    /** 現行 _intSiteym.ToString("0000年00月") */
    private static function ymText(int $ym): string
    {
        $s = sprintf('%06d', $ym);

        return substr($s, 0, -2) . '年' . substr($s, -2) . '月';
    }

    /**
     * 現行 CDate(値.ToString("0000/00/00")).ToString("M月dd日")
     *   日付にならないと現行は例外で止まる。Web版はメッセージを出して止める
     */
    private static function mdText(int $ymd): string
    {
        $y = intdiv($ymd, 10000);
        $m = intdiv($ymd, 100) % 100;
        $d = $ymd % 100;
        if (! checkdate($m, $d, $y) || $y < 1) {
            throw new \RuntimeException('日付にできない値があるため、出力できませんでした。（' . sprintf('%04d/%02d/%02d', $y, $m, $d) . '）');
        }

        return $m . '月' . sprintf('%02d', $d) . '日';
    }

    /** 現行 値.ToString("##:##")（930 → 9:30、0 → :） */
    private static function hashTime(int $n): string
    {
        $s = $n === 0 ? '' : (string) abs($n);
        $r = substr($s, -2);
        $l = strlen($s) > 2 ? substr($s, 0, -2) : '';

        return ($n < 0 ? '-' : '') . $l . ':' . $r;
    }

    /** 現行 ItoDS：「yyyy/MM/dd」。日付でなければ空 */
    private static function itoDS(int $v): string
    {
        $w = sprintf('%08d', $v);
        if (strlen($w) !== 8 || ! ctype_digit($w)) {
            return '';
        }
        $y = (int) substr($w, 0, 4);
        $m = (int) substr($w, 4, 2);
        $d = (int) substr($w, 6, 2);

        return $y >= 1 && checkdate($m, $d, $y) ? substr($w, 0, 4) . '/' . substr($w, 4, 2) . '/' . substr($w, 6, 2) : '';
    }

    /** 現行 ItoTS：「HH:mm」。時刻でなければ空 */
    private static function itoTS(int $v): string
    {
        $w = sprintf('%04d', $v);
        if (strlen($w) !== 4 || ! ctype_digit($w)) {
            return '';
        }

        return (int) substr($w, 0, 2) <= 23 && (int) substr($w, 2, 2) <= 59 ? substr($w, 0, 2) . ':' . substr($w, 2, 2) : '';
    }

    /** 現行 Integer.Parse(値, AllowThousands)（空は 0） */
    private static function parseThousands(string $s): int
    {
        if ($s === '') {
            return 0;
        }
        $t = str_replace(',', '', trim($s));
        if (! preg_match('/^\d+$/', $t)) {
            throw new \RuntimeException('数にできない値があるため、出力できませんでした。');
        }

        return (int) $t;
    }

    /** 現行 OtoI：CInt(Val(値の文字から「,」を除いたもの)) */
    private static function otoi(mixed $value): int
    {
        $n = self::val(str_replace(',', '', (string) ($value ?? '')));
        if (abs($n) > 2147483647) {
            return 0;
        }

        return (int) round($n, 0, PHP_ROUND_HALF_EVEN);
    }

    /** VB の Val：前から読める数だけ（空白は飛ばす。読めなければ 0） */
    private static function val(string $s): float
    {
        $s = str_replace([' ', "\t", "\n", "\r"], '', $s);

        return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?/', $s, $m) ? (float) $m[0] : 0.0;
    }
}
