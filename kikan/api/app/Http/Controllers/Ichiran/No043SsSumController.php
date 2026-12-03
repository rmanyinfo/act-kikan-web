<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No043SsSumRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.43 サポートサービス実績集計（現行 基幹システム/Act.SS.SumStart の FormSSSum「サポートサービス実績集計」）
 *
 *   GET  /api/ichiran/no043/read    集計（btnTeikyo・btnRiyo → read_Supports）
 *   POST /api/ichiran/no043/output  印刷・Excel・PDF（OutputRiyosyukei「利用エリア別実績集計」・OutputTkigyosyukei「提携企業 メニュー別」）
 *   POST /api/ichiran/no043/csv     CSV（create_CSVRiyoAll・create_CSVTkigyoAll）
 *
 * 帳票・CSV は現行と同じく、画面の一覧（datResult）と備品マスタ（大分類 89〜90）から作る。
 * 2026-12-04 古屋さん依頼「サポート：No.43 サポートサービス実績集計」
 */
class No043SsSumController extends Controller
{
    private const TPL_RIYO = '利用エリア別実績集計';

    private const TPL_TKIGYO = '提携企業 メニュー別';

    /** 現行 create_RiyoPrintdata の利用エリア（配列の 0〜4。ほかは 5「その他」） */
    private const AREAS = ['中ホール', '大ホール', 'コングレスセンター', '展示イベントホール', '研修交流センター'];

    /** 現行 create_CSVRiyoAll の利用エリア名・分類名 */
    private const AREA_NAMES = ['中ホール', '大ホール', 'コングレスセンター', '展示イベントホール', '研修交流センター', 'その他'];

    private const BUNRUI_NAMES = ['弁当', 'ケータリング', '懇親会', '備品レンタル／テクニカルスタッフ', '電気工事', 'レイアウト設営', 'レイアウト転換', 'ゴミ回収', '特別清掃', 'その他'];

    public function __construct(
        private readonly No043SsSumRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    /**
     * 現行 btnTeikyo_Click・btnRiyo_Click → read_Supports
     *   ・月計は「yyyyMM01〜yyyyMM31」、日計は「yyyyMMdd〜yyyyMMdd」（見出しの年月は月計 yyyyMM・日計 yyyyMMdd）
     *   ・取消の行は一覧に出さない。業種は顧客の業種コードが 12 なら「財団」、ほかは「一般」
     *   ・大分類・中分類・サービス名・提携企業名・利用エリアは、見つからなければ空
     *   ・下の発注数・サービス料・手数料・合計は、行が無いときは前のまま（現行 LoadDataTable が 1 を返すため）
     */
    public function read(Request $request): JsonResponse
    {
        $v = $request->validate([
            'kind' => ['required', 'in:teikyo,riyo'], 'unit' => ['required', 'in:month,day'],
            'from' => ['required', 'string'], 'to' => ['required', 'string'],
        ]);
        $fmt = $v['unit'] === 'day' ? 'Y-m-d' : 'Y-m';
        foreach (['from', 'to'] as $k) {
            $d = \DateTimeImmutable::createFromFormat('!' . $fmt, $v[$k]);
            if ($d === false || $d->format($fmt) !== $v[$k]) {
                throw new KikanMessageException('エラー', '日付の形が正しくありません。');
            }
        }
        if ($v['unit'] === 'day') {
            $ymd1 = (int) str_replace('-', '', $v['from']);
            $ymd2 = (int) str_replace('-', '', $v['to']);
            [$d1, $d2] = [$ymd1, $ymd2];
        } else {
            $ymd1 = (int) str_replace('-', '', $v['from']);
            $ymd2 = (int) str_replace('-', '', $v['to']);
            [$d1, $d2] = [$ymd1 * 100 + 1, $ymd2 * 100 + 31];
        }
        $src = $this->repo->supports($d1, $d2, $v['kind'] === 'riyo');

        $daibun = $this->codeMap('DAIBUN');
        $daichu = [];
        foreach ($this->repo->daichu() as $r) {
            // 現行 read_Chubun は最後に見つかったもの
            $daichu[(string) $r['cd']] = (string) $r['nihong'];
        }
        $serv = $this->codeMap('BIHSYB');
        $tki = $this->codeMap('TKIGYO');
        $sise = [];
        foreach ($this->repo->shisetu() as $r) {
            $sise[(string) $r['sisecd']] ??= (string) $r['sisenm'];
        }

        $rows = [];
        $sum = ['zai' => [0, 0, 0], 'ipp' => [0, 0, 0]]; // サービス料・手数料・発注数
        foreach ($src as $r) {
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            if ((int) self::val($s('torflg')) !== 0) {
                continue;
            }
            $servgk = (int) self::val($s('servgk'));
            $tesugk = (int) self::val($s('tesugk'));
            $hacyno = (int) self::val($s('hacyuno'));
            $zai = $s('k_gyocd') === '12';
            $g = $zai ? 'zai' : 'ipp';
            $sum[$g][0] += $servgk;
            $sum[$g][1] += $tesugk;
            if ($hacyno !== 0) {
                $sum[$g][2]++;
            }
            $tsymd = (int) self::val($s('tsymd'));
            $rows[] = [
                '顧客業種' => $zai ? '財団' : '一般', '大分類' => $daibun[$s('cdmen')] ?? '', '中分類' => $daichu[$s('cdsbt')] ?? '',
                'サービス名' => $serv[$s('cdsvn')] ?? '', '提携企業名' => $tki[$s('tkigyo')] ?? '', '利用エリア' => $sise[$s('rhsiscd')] ?? '',
                '担当者名' => $s('renkj'), '提供期限日' => self::digits($tsymd, '0000/00/00'), '時刻' => self::digits((int) self::val($s('tstime')), '00: 00'),
                '数量' => number_format((int) self::val($s('suryo'))), 'サービス料' => number_format($servgk), '手数料' => number_format($tesugk),
                '単価' => (string) (int) self::val($s('tanka')), '取消フラグ' => '0', '発注No' => (string) $hacyno, 'サービスCD' => $s('cdsvn'),
            ];
        }
        $labels = null;
        if (count($src) > 0) {
            $all = [$sum['zai'][0] + $sum['ipp'][0], $sum['zai'][1] + $sum['ipp'][1], $sum['zai'][2] + $sum['ipp'][2]];
            $labels = [];
            foreach (['zai' => $sum['zai'], 'ipp' => $sum['ipp'], 'all' => $all] as $k => $a) {
                $labels['lbServgk_' . $k] = number_format($a[0]);
                $labels['lbTesugk_' . $k] = number_format($a[1]);
                $labels['lbGoukei_' . $k] = number_format($a[0] + $a[1]);
                $labels['lbHacy_' . $k] = number_format($a[2]);
            }
        }

        return response()->json(['rows' => $rows, 'labels' => $labels, 'ymd1' => $ymd1, 'ymd2' => $ymd2, 'mode' => $v['kind'] === 'riyo' ? '利用終了日' : '提供日']);
    }

    /**
     * 現行 btnPrint・btnExcel・btnPdf_Click
     *   which=riyo は「利用エリア別実績集計」、tkigyo は「提携企業 メニュー別」、both は 2 つを続けて 1 つに（印刷・PDF 用）
     */
    public function output(Request $request): Response
    {
        $v = $this->validated($request, ['which' => ['required', 'in:riyo,tkigyo,both'], 'format' => ['required', 'in:html,xlsx']]);
        $rows = KanriService::rows($v['rows']);
        [$st, $ed, $name] = self::period((int) $v['ymd1'], (int) $v['ymd2']);
        $mode = (string) $v['mode'];
        try {
            if ($v['which'] === 'riyo') {
                return $this->kanri->output($this->riyoReport($rows, $st, $ed, $mode), $v['format'], self::TPL_RIYO . $name . '.xlsx');
            }
            $tk = $this->tkigyoReport($rows, $st, $ed, $mode);
            if ($v['which'] === 'tkigyo') {
                return $this->kanri->output($tk, $v['format'], self::TPL_TKIGYO . $name . '.xlsx');
            }
            $book = $this->riyoReport($rows, $st, $ed, $mode);
            foreach ($tk->getAllSheets() as $ws) {
                $book->addExternalSheet($ws);
            }

            return $this->kanri->output($book, $v['format'], self::TPL_RIYO . $name . '.xlsx');
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }
    }

    /**
     * 現行 btnCsv_Click → create_CSVRiyoAll（CsvRiyo＋日時.csv）・create_CSVTkigyoAll（CsvTkigyo＋日時.csv）
     *   Shift_JIS。財団・一般・すべての 3 つを空の行で区切って続ける。現行はデスクトップに保存、Web版はその名前でダウンロード
     */
    public function csv(Request $request): Response
    {
        $v = $this->validated($request, ['which' => ['required', 'in:riyo,tkigyo']]);
        $rows = KanriService::rows($v['rows']);
        [$st, $ed] = self::period((int) $v['ymd1'], (int) $v['ymd2']);
        $mode = (string) $v['mode'];
        $text = '';
        foreach (['財団', '一般', 'すべて'] as $m => $kubun) {
            if ($m > 0) {
                $text .= "\r\n";
            }
            $text .= $kubun . ',' . $st . '～' . $ed . ',' . $mode . "\r\n";
            if ($v['which'] === 'riyo') {
                $text .= "利用エリア,分類,申込回数,提供数,サービス料,手数料額,合計額\r\n";
                $data = self::riyoData($rows, $m);
                $zone = [0, 0, 0, 0, 0];
                $total = [0, 0, 0, 0, 0];
                for ($i = 0; $i <= 5; $i++) {
                    for ($j = 0; $j <= 9; $j++) {
                        $d = $data[$i][$j];
                        $text .= self::AREA_NAMES[$i] . ',' . self::BUNRUI_NAMES[$j] . ',' . implode(',', $d) . "\r\n";
                        foreach ($d as $k => $n) {
                            $zone[$k] += $n;
                        }
                    }
                    if ($i === 3 || $i === 5) {
                        foreach ($zone as $k => $n) {
                            $total[$k] += $n;
                        }
                        $text .= ($i === 3 ? 'Aゾーン小計' : 'C・Dゾーン　その他小計') . ',,' . implode(',', $zone) . "\r\n";
                        $zone = [0, 0, 0, 0, 0];
                    }
                }
                $text .= '総合計,,' . implode(',', $total) . "\r\n";
            } else {
                $text .= "提携企業名,種別,サービス名,申込回数,単価,提供数,サービス料金,手数料,合計額\r\n";
                foreach ($this->tkigyoList($rows, $m) as $t) {
                    $text .= $t['tkigyo'] . ',' . $t['syunm'] . ',' . $t['servnm'] . ',' . $t['mousikomi'] . ',' . $t['tanka'] . ','
                        . $t['teikyosu'] . ',' . $t['servgk'] . ',' . $t['tesugk'] . ',' . $t['goukei'] . "\r\n";
                }
            }
        }
        $sj = mb_convert_encoding($text, 'SJIS-win', 'UTF-8');

        return response()->streamDownload(function () use ($sj) {
            echo $sj;
        }, ($v['which'] === 'riyo' ? 'CsvRiyo' : 'CsvTkigyo') . date('YmdHis') . '.csv', ['Content-Type' => 'text/csv; charset=Shift_JIS']);
    }

    /**
     * @param  array<string, list<string>>  $more
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $more): array
    {
        return $request->validate($more + [
            'rows' => ['present', 'array'], 'ymd1' => ['required', 'integer', 'between:0,99999999'], 'ymd2' => ['required', 'integer', 'between:0,99999999'],
            'mode' => ['present', 'nullable', 'string', 'max:10'],
        ]);
    }

    /**
     * 現行 OutputRiyosyukei（テンプレート 利用エリア別実績集計.xlsx のシート 1〜6）
     *   1・2 枚目は財団、3・4 枚目は一般、5・6 枚目はすべて。1 枚に利用エリア 3 つ × 分類 10
     *   奇数枚目の合計はその枚の分、偶数枚目の合計もその枚の分で、総合計は 2 枚分
     *
     * @param list<array<string, mixed>> $rows
     */
    private function riyoReport(array $rows, string $st, string $ed, string $mode): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_RIYO . '.xlsx'));
        $sum = [];
        $data = [];
        for ($i = 0; $i < 6; $i++) {
            $x->pageStart(self::TPL_RIYO . ($i + 1));
            $pata = $i % 2;
            $indent = $pata === 0 ? 0 : 3;
            if ($pata === 0) {
                $data = self::riyoData($rows, intdiv($i, 2));
                $sum = [[0, 0, 0, 0, 0], [0, 0, 0, 0, 0]];
            }
            $y = 0;
            for ($j = 0; $j <= 2; $j++) {
                for ($k = 0; $k <= 9; $k++) {
                    $d = $data[$j + $indent][$k];
                    foreach ($d as $n => $val) {
                        $sum[$pata][$n] += $val;
                    }
                    $x->cell('**申込回数', $d[0], 0, $y);
                    $x->cell('**提供数', $d[1], 0, $y);
                    $x->cell('**サービス料金', $d[2], 0, $y);
                    $x->cell('**手数料額', $d[3], 0, $y);
                    $x->cell('**合計額', $d[4], 0, $y);
                    $y++;
                }
            }
            $x->text('**開始', $st);
            $x->text('**終了', $ed);
            $x->text('**条件', '（' . $mode . '）');
            $x->cell('**申込合計', $sum[$pata][0]);
            $x->cell('**提供合計', $sum[$pata][1]);
            $x->text('**サービス料合計', number_format($sum[$pata][2]));
            $x->text('**手数料合計', number_format($sum[$pata][3]));
            $x->text('**合計', number_format($sum[$pata][4]));
            if ($pata === 1) {
                $x->cell('**総申込', $sum[0][0] + $sum[1][0]);
                $x->cell('**総提供', $sum[0][1] + $sum[1][1]);
                $x->cell('**総サービス料', $sum[0][2] + $sum[1][2]);
                $x->cell('**総手数料', $sum[0][3] + $sum[1][3]);
                $x->cell('**総合計', $sum[0][4] + $sum[1][4]);
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 OutputTkigyosyukei（テンプレート 提携企業 メニュー別.xlsx。財団・一般・すべての順。1 ページ 34 行）
     *   ページの分け方は現行の計算のまま（行数が 34 の倍数で 34 より多いと最後に空のページ。
     *   前の区分が 2 ページ以上だと、次の区分が 1 ページのときに書き始めの位置が前のまま残る）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function tkigyoReport(array $rows, string $st, string $ed, string $mode): Spreadsheet
    {
        $def = 34;
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_TKIGYO . '.xlsx'));
        $start = 0;
        foreach (['財団', '一般', 'すべて'] as $p => $kubun) {
            $list = $this->tkigyoList($rows, $p);
            $len = count($list);
            $pages = $len !== $def ? intdiv($len, $def) + 1 : 1;
            $rowcount = $len;
            for ($i = 0; $i < $pages; $i++) {
                $x->pageStart(self::TPL_TKIGYO);
                if ($i === 0 && $i === $pages - 1) {
                    if ($rowcount !== $def) {
                        $rowcount = $len % $def;
                    }
                } elseif ($i === 0) {
                    $rowcount = $def;
                    $start = 0;
                } elseif ($i < $pages - 1) {
                    $start = $i * $def;
                    $rowcount = $def + $start;
                } else {
                    $start = $i * $def;
                    $rowcount = $len % $def + $start;
                }
                $x->text('**区分', $kubun);
                $x->text('**総頁', ($i + 1) . ' / ' . $pages);
                $x->text('**開始', $st);
                $x->text('**終了', $ed);
                $x->text('**条件', '（' . $mode . '）');
                for ($j = $start, $y = 0; $j < $rowcount; $j++, $y++) {
                    $t = $list[$j];
                    $x->text('**提携企業名', $t['tkigyo'], 0, $y);
                    $x->text('**種別', $t['syunm'], 0, $y);
                    $x->text('**サービス名', $t['servnm'], 0, $y);
                    $x->cell('**申込回数', $t['mousikomi'], 0, $y);
                    $x->text('**単価', in_array($t['servnm'], ['小計', '合計', '総合計'], true) ? '' : number_format($t['tanka']), 0, $y);
                    $x->text('**サービス料金', number_format($t['servgk']), 0, $y);
                    $x->cell('**提供数', $t['teikyosu'], 0, $y);
                    $x->text('**手数料', number_format($t['tesugk']), 0, $y);
                    $x->text('**合計額', number_format($t['goukei']), 0, $y);
                }
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 create_RiyoPrintdata（$m：0 財団・1 一般・2 すべて）
     *   [利用エリア 0〜5][分類 0〜9] => [申込回数, 提供数, サービス料, 手数料, 合計]
     *   分類はサービスCD の範囲で決める。899901 以上は前の行の分類のまま（現行どおり。確認事項 81）
     *   発注No が 0 の行は申込回数だけ数える
     *
     * @param list<array<string, mixed>> $rows
     * @return array<int, array<int, array{int, int, int, int, int}>>
     */
    private static function riyoData(array $rows, int $m): array
    {
        $data = array_fill(0, 6, array_fill(0, 10, [0, 0, 0, 0, 0]));
        $bunrui = 0;
        foreach ($rows as $r) {
            $gyo = (string) ($r['顧客業種'] ?? '');
            if (($m === 0 && $gyo !== '財団') || ($m === 1 && $gyo !== '一般')) {
                continue;
            }
            $area = array_search((string) ($r['利用エリア'] ?? ''), self::AREAS, true);
            $area = $area === false ? 5 : $area;
            $bunrui = self::bunrui((string) ($r['サービスCD'] ?? ''), $bunrui);
            $hacyno = (int) self::val((string) ($r['発注No'] ?? ''));
            $torflg = (int) self::val((string) ($r['取消フラグ'] ?? ''));
            if ($hacyno !== 0 && $torflg === 0) {
                $servgk = self::amount($r['サービス料'] ?? '');
                $tesugk = self::amount($r['手数料'] ?? '');
                $data[$area][$bunrui][0]++;
                $data[$area][$bunrui][1] += self::amount($r['数量'] ?? '');
                $data[$area][$bunrui][2] += $servgk;
                $data[$area][$bunrui][3] += $tesugk;
                $data[$area][$bunrui][4] += $servgk + $tesugk;
            } else {
                $data[$area][$bunrui][0]++;
            }
        }

        return $data;
    }

    /** 現行 create_RiyoPrintdata の Select Case strServcd（文字の大小で比べる） */
    private static function bunrui(string $cd, int $prev): int
    {
        $in = fn (string $a, string $b) => strcmp($cd, $a) >= 0 && strcmp($cd, $b) <= 0;

        return match (true) {
            $in('890101', '891999') => 0,
            $in('892001', '892999') => 1,
            $in('893001', '893999') => 2,
            $in('894001', '894599') => 5,
            $in('894601', '894999') => 6,
            $in('895001', '895499') => 8,
            $in('895501', '895999') => 7,
            $in('896001', '898999') => 3,
            $in('899001', '899899') => 4,
            strcmp($cd, '899901') < 0 => 9,
            default => $prev,
        };
    }

    /**
     * 現行 create_Tkigyo・create_TkigyoZaidan・create_TkigyoIpan → dataCreate（$m：0 財団・1 一般・2 すべて）
     *   備品マスタ（大分類 89〜90）の行ごとに、提携企業名とサービスCD が同じ一覧の行を数える
     *   中止の備品（kaskbn=1）で申込が 0 のものは出さない。種別（中分類）が変わると「小計」、提携企業が変わると「小計」「合計」、最後に「総合計」
     *   最後にもう 1 行、空の行が付く（現行の配列の大きさのまま）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array{tkigyo: string, syunm: string, servnm: string, mousikomi: int, tanka: int, teikyosu: int, servgk: int, tesugk: int, goukei: int}>
     */
    private function tkigyoList(array $rows, int $m): array
    {
        $tkip = $this->tkigyoMaster();
        foreach ($rows as $r) {
            $gyo = (string) ($r['顧客業種'] ?? '');
            if (($m === 0 && $gyo !== '財団') || ($m === 1 && $gyo === '財団')) {
                continue;
            }
            $name = (string) ($r['提携企業名'] ?? '');
            $cd = (string) ($r['サービスCD'] ?? '');
            $hacyno = (int) self::val((string) ($r['発注No'] ?? ''));
            $torflg = (int) self::val((string) ($r['取消フラグ'] ?? ''));
            foreach ($tkip as &$t) {
                if ($t['tkigyo'] !== $name || $t['servcd'] !== $cd) {
                    continue;
                }
                if ($torflg === 0) {
                    $t['mousikomi']++;
                }
                if ($hacyno !== 0 && $torflg === 0) {
                    $servgk = self::amount($r['サービス料'] ?? '');
                    $tesugk = self::amount($r['手数料'] ?? '');
                    $t['teikyosu'] += self::amount($r['数量'] ?? '');
                    $t['servgk'] += $servgk;
                    $t['tesugk'] += $tesugk;
                    $t['goukei'] += $servgk + $tesugk;
                }
            }
            unset($t);
        }

        // 現行 dataCreate_Set
        $keys = ['mousikomi', 'teikyosu', 'servgk', 'tesugk', 'goukei'];
        $zero = array_fill_keys($keys, 0);
        $line = fn (string $tk, string $sy, string $sv, array $n, int $tanka = 0) => ['tkigyo' => $tk, 'syunm' => $sy, 'servnm' => $sv] + $n + ['tanka' => $tanka];
        $add = function (array &$a, array $t) use ($keys) {
            foreach ($keys as $k) {
                $a[$k] += $t[$k];
            }
        };
        $out = [];
        $syo = $sou = $ssou = $zero;
        $prevTk = '';
        $prevSy = '';
        $prevCh = 0;
        $first = true;
        $last = count($tkip) - 1;
        foreach ($tkip as $i => $t) {
            if ($t['mousikomi'] === 0 && $t['kaskbn'] === 1) {
                continue;
            }
            if ($first) {
                [$prevTk, $prevSy, $prevCh] = [$t['tkigyo'], $t['syunm'], $t['chubn']];
                $first = false;
            }
            $item = $line($t['tkigyo'], $t['syunm'], $t['servnm'], array_intersect_key($t, $zero), $t['tanka']);
            if ($prevTk === $t['tkigyo']) {
                if ($prevCh !== $t['chubn']) {
                    $out[] = $line($prevTk, $prevSy, '小計', $syo);
                    $syo = $zero;
                }
            } else {
                $out[] = $line($prevTk, $prevSy, '小計', $syo);
                $out[] = $line($prevTk, '', '合計', $sou);
                $syo = $sou = $zero;
            }
            $out[] = $item;
            $add($syo, $t);
            $add($sou, $t);
            $add($ssou, $t);
            if ($i === $last) {
                $out[] = $line($prevTk, $prevSy, '小計', $syo);
                $out[] = $line($prevTk, '', '合計', $sou);
            }
            [$prevTk, $prevSy, $prevCh] = [$t['tkigyo'], $t['syunm'], $t['chubn']];
        }
        $out[] = $line('', '', '総合計', $ssou);
        $out[] = $line('', '', '', $zero);

        return $out;
    }

    /**
     * 現行 sct_TkigyokeiInit（備品マスタの大分類 89〜90 から、集計の行の元を作る）
     *   種別（中分類）の名前が見つからないときは前の備品の名前のまま（現行どおり）
     *   単価は今日と適用日 1〜4 で選ぶ（現行の入れ子のまま：適用日 4 より後は単価 3、適用日 3 より後で 4 以前は単価 4）
     *
     * @return list<array<string, mixed>>
     */
    private function tkigyoMaster(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $daichu = [];
        foreach ($this->repo->daichu() as $r) {
            $daichu[(string) $r['cd']] = (string) $r['nihong'];
        }
        $tki = $this->codeMap('TKIGYO');
        $serv = $this->codeMap('BIHSYB');
        $today = (int) date('Ymd');
        $list = [];
        $chubnm = '';
        foreach ($this->repo->bihin() as $r) {
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            $dc = $s('daibun') . $s('chubun');
            $servcd = $dc . $s('syobun');
            if (array_key_exists($dc, $daichu)) {
                $chubnm = $daichu[$dc];
            }
            $t = fn (string $k) => (int) self::val($s($k));
            if ($today > $t('tekib1')) {
                if ($today > $t('tekib2')) {
                    $tanka = $today > $t('tekib3') ? ($today > $t('tekib4') ? $t('siyou3') : $t('siyou4')) : $t('siyou2');
                } else {
                    $tanka = $t('siyou1');
                }
            } else {
                $tanka = $t('siyou1');
            }
            $list[] = [
                'tkigyo' => $tki[$s('tkigyo')] ?? '', 'syunm' => $chubnm, 'servnm' => $serv[$servcd] ?? '', 'tanka' => $tanka,
                'mousikomi' => 0, 'teikyosu' => 0, 'servgk' => 0, 'tesugk' => 0, 'goukei' => 0,
                'chubn' => (int) self::val($dc), 'kaskbn' => $t('kaskbn'), 'servcd' => $servcd,
            ];
        }

        return $cache = $list;
    }

    /**
     * 見出しの期間（現行：月計は「0000年00月」、日計は「0000年00月00日」。同じならファイル名は 1 つ）
     *
     * @return array{string, string, string}
     */
    private static function period(int $ymd1, int $ymd2): array
    {
        $f = fn (int $n) => match (strlen((string) $n)) {
            6 => substr((string) $n, 0, 4) . '年' . substr((string) $n, 4, 2) . '月',
            8 => substr((string) $n, 0, 4) . '年' . substr((string) $n, 4, 2) . '月' . substr((string) $n, 6, 2) . '日',
            default => '',
        };
        [$st, $ed] = [$f($ymd1), $f($ymd2)];

        return [$st, $ed, $st === $ed ? $st : $st . '_' . $ed];
    }

    /** 数の文字を 4 桁・8 桁の形に（現行 .ToString("0000/00/00")・("0#: ##")。足りない桁は 0） */
    private static function digits(int $n, string $pattern): string
    {
        $len = substr_count($pattern, '0');
        $d = str_pad((string) abs($n), $len, '0', STR_PAD_LEFT);
        $out = '';
        $di = strlen($d) - 1;
        for ($i = strlen($pattern) - 1; $i >= 0; $i--) {
            if ($pattern[$i] === '0') {
                $out = $d[$di--] . $out;
            } else {
                $out = $pattern[$i] . $out;
            }
        }
        // 桁が多いときは頭に足す（.NET と同じ）
        if ($di >= 0) {
            $out = substr($d, 0, $di + 1) . $out;
        }

        return ($n < 0 ? '-' : '') . $out;
    }

    /** 現行：「0」なら Val、ほかは桁区切りつきの数として読む（現行はマイナスで例外。Web版はマイナスも読む） */
    private static function amount(mixed $v): int
    {
        return (int) self::val(str_replace(',', '', (string) $v));
    }

    /** @return array<string, string> コード → 名前（最初に見つかったもの） */
    private function codeMap(string $cdsyu): array
    {
        $map = [];
        foreach ($this->repo->codes($cdsyu) as $r) {
            $map[(string) $r['cd']] ??= (string) $r['nihong'];
        }

        return $map;
    }

    /** VB の Val：前から読める数だけ（空白は飛ばす。読めなければ 0） */
    private static function val(string $s): float
    {
        $s = str_replace([' ', "\t", "\n", "\r"], '', $s);

        return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?/', $s, $m) ? (float) $m[0] : 0.0;
    }
}
