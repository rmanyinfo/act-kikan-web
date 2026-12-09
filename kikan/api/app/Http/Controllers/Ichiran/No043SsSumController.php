<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No043SsSumRepository;
use App\Services\Common\KanriService;
use App\Services\Ichiran\No043SsSumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
    public function __construct(
        private readonly No043SsSumRepository $repo,
        private readonly KanriService $kanri,
        private readonly No043SsSumService $svc,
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

        $daibun = $this->svc->codeMap('DAIBUN');
        $daichu = [];
        foreach ($this->repo->daichu() as $r) {
            // 現行 read_Chubun は最後に見つかったもの
            $daichu[(string) $r['cd']] = (string) $r['nihong'];
        }
        $serv = $this->svc->codeMap('BIHSYB');
        $tki = $this->svc->codeMap('TKIGYO');
        $sise = [];
        foreach ($this->repo->shisetu() as $r) {
            $sise[(string) $r['sisecd']] ??= (string) $r['sisenm'];
        }

        $rows = [];
        $sum = ['zai' => [0, 0, 0], 'ipp' => [0, 0, 0]]; // サービス料・手数料・発注数
        foreach ($src as $r) {
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            if ((int) No043SsSumService::val($s('torflg')) !== 0) {
                continue;
            }
            $servgk = (int) No043SsSumService::val($s('servgk'));
            $tesugk = (int) No043SsSumService::val($s('tesugk'));
            $hacyno = (int) No043SsSumService::val($s('hacyuno'));
            $zai = $s('k_gyocd') === '12';
            $g = $zai ? 'zai' : 'ipp';
            $sum[$g][0] += $servgk;
            $sum[$g][1] += $tesugk;
            if ($hacyno !== 0) {
                $sum[$g][2]++;
            }
            $tsymd = (int) No043SsSumService::val($s('tsymd'));
            $rows[] = [
                '顧客業種' => $zai ? '財団' : '一般', '大分類' => $daibun[$s('cdmen')] ?? '', '中分類' => $daichu[$s('cdsbt')] ?? '',
                'サービス名' => $serv[$s('cdsvn')] ?? '', '提携企業名' => $tki[$s('tkigyo')] ?? '', '利用エリア' => $sise[$s('rhsiscd')] ?? '',
                '担当者名' => $s('renkj'), '提供期限日' => No043SsSumService::digits($tsymd, '0000/00/00'), '時刻' => No043SsSumService::digits((int) No043SsSumService::val($s('tstime')), '00: 00'),
                '数量' => number_format((int) No043SsSumService::val($s('suryo'))), 'サービス料' => number_format($servgk), '手数料' => number_format($tesugk),
                '単価' => (string) (int) No043SsSumService::val($s('tanka')), '取消フラグ' => '0', '発注No' => (string) $hacyno, 'サービスCD' => $s('cdsvn'),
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
        [$st, $ed, $name] = No043SsSumService::period((int) $v['ymd1'], (int) $v['ymd2']);
        $mode = (string) $v['mode'];
        try {
            if ($v['which'] === 'riyo') {
                return $this->kanri->output($this->svc->riyoReport($rows, $st, $ed, $mode), $v['format'], No043SsSumService::TPL_RIYO . $name . '.xlsx');
            }
            $tk = $this->svc->tkigyoReport($rows, $st, $ed, $mode);
            if ($v['which'] === 'tkigyo') {
                return $this->kanri->output($tk, $v['format'], No043SsSumService::TPL_TKIGYO . $name . '.xlsx');
            }
            $book = $this->svc->riyoReport($rows, $st, $ed, $mode);
            foreach ($tk->getAllSheets() as $ws) {
                $book->addExternalSheet($ws);
            }

            return $this->kanri->output($book, $v['format'], No043SsSumService::TPL_RIYO . $name . '.xlsx');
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
        [$st, $ed] = No043SsSumService::period((int) $v['ymd1'], (int) $v['ymd2']);
        $mode = (string) $v['mode'];
        $text = '';
        foreach (['財団', '一般', 'すべて'] as $m => $kubun) {
            if ($m > 0) {
                $text .= "\r\n";
            }
            $text .= $kubun . ',' . $st . '～' . $ed . ',' . $mode . "\r\n";
            if ($v['which'] === 'riyo') {
                $text .= "利用エリア,分類,申込回数,提供数,サービス料,手数料額,合計額\r\n";
                $data = No043SsSumService::riyoData($rows, $m);
                $zone = [0, 0, 0, 0, 0];
                $total = [0, 0, 0, 0, 0];
                for ($i = 0; $i <= 5; $i++) {
                    for ($j = 0; $j <= 9; $j++) {
                        $d = $data[$i][$j];
                        $text .= No043SsSumService::AREA_NAMES[$i] . ',' . No043SsSumService::BUNRUI_NAMES[$j] . ',' . implode(',', $d) . "\r\n";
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
                foreach ($this->svc->tkigyoList($rows, $m) as $t) {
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
}
