<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.58 補償金請求明細（現行 基幹システム/Act.RyokinHosyo の FromRyokinHosyo「利用料金補償金請求明細」）
 *
 *   GET  /api/ichiran/no058/list    検索（read_Riyo：利用終了日の期間で、浜松市請求（seisyu = C）の予約を区分ごとの行にする）
 *   POST /api/ichiran/no058/output  印刷・Excel・PDF（OutputRyokinhosyo）・CSV（CreateCSV）
 *
 * 2026-12-04 古屋さん依頼「一覧：No.58 補償金請求明細」
 */
class No058RyokinHosyoController extends Controller
{
    private const TEMPLATE = 'templates/Ichiran/利用料金補償金請求明細.xlsx';

    /** 現行 intDefRowCount（1 ページの行数） */
    private const PAGE_ROWS = 30;

    private const TOKU_JUNBI = '準備・リハ・撤去(7割)';

    private const TOKU_SUEOKI = '据置(5割)';

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    /**
     * 現行 read_Riyo
     *   ・行は 全日（どこかの区分が Z）なら 1 行、午前・午後・夜間（siyouh1 が Z）なら 3 行、ほかは siyouh1 と siyouh2 の 1〜2 行
     *   ・浜松市請求額は 減免率があれば 料金 × 減免率 ÷ 100 の 1 円未満切り上げ、無ければ料金のまま
     *   ・並びは 使用終了日・請求番号・日付・使用場所（大ホール中規模・大ホール・ほか）・区分 の順（現行は文字の並び）。No を振り直す
     *   ・見出しの期間（「令和07年7月 ～ 9月分」の形）は検索したときの期間で作る（現行 _strOutsty など）
     */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['s' => ['required', 'regex:/^\d{8}$/'], 'e' => ['required', 'regex:/^\d{8}$/']]);
        $sisenm = [];
        foreach ($this->repo->rawSelect('Ichiran/No058/m_shisetu') as $r) {
            $sisenm[(string) $r['sisecd']] = (string) $r['sisenm'];
        }
        $src = $this->repo->rawSelect('Ichiran/No058/get_data', ['s' => (int) $v['s'], 'e' => (int) $v['e']]);

        $rows = [];
        $no = 0;
        // 現行はループの中で宣言した変数（初期値なし）が前の行の値のまま残る。siyouh1 が A・P・N・Z のどれでもないと料金は前の行のもの（確認事項 71）
        $ryo1 = 0;
        foreach ($src as $r) {
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            $n = fn (string $k) => (int) (is_numeric($r[$k] ?? null) ? $r[$k] : 0);
            $no++;
            $endymd = $n('endymd');
            $siyoub = $s('siyoub');
            $siyoub = substr($siyoub, 0, 4) . '/' . substr($siyoub, 4, 2) . '/' . substr($siyoub, 6);
            $youbcd = $n('youbcd');
            $youb = $youbcd >= 2 && $youbcd <= 6 ? '平日' : ($youbcd === 1 || $youbcd === 7 ? '土日祝' : '');
            $gritu = $n('kgritu');
            $sisecd = $s('sisecd');
            if ($sisecd === '02') {
                $basho = '大ホール（中規模利用）';
                $sortSiyo = 1;
            } else {
                $basho = $sisenm[$sisecd] ?? '';
                $sortSiyo = $sisecd === '01' ? 2 : 3;
            }
            $k = [];
            foreach (['junbih', 'honh1', 'honh2', 'honh3', 'rihah1', 'rihah2', 'rihah3', 'tekyoh', 'sueokih'] as $c) {
                $k[$c] = $s($c);
            }
            $h1 = $s('siyouh1');
            $h2 = $s('siyouh2');
            $ryo = ['A' => $n('akijun'), 'P' => $n('pkijun'), 'N' => $n('nkijun')];
            $kubnName = ['A' => '午前', 'P' => '午後', 'N' => '夜間'];
            $kubnSort = ['A' => 2, 'P' => 3, 'N' => 4];

            // 区分ごとの行（区分・区分No・料金・特例）
            $lines = [];
            if (in_array('Z', $k, true)) {
                // 全日
                $toku = '';
                if ($k['junbih'] === 'Z' || $k['rihah1'] === 'Z' || $k['rihah2'] === 'Z' || $k['rihah3'] === 'Z' || $k['tekyoh'] === 'Z') {
                    $toku = self::TOKU_JUNBI;
                } elseif ($k['sueokih'] === 'Z') {
                    $toku = self::TOKU_SUEOKI;
                }
                $ryo1 = $n('skijyr');
                $lines[] = ['全日', 1, $ryo1, $toku];
            } elseif ($h1 === 'Z') {
                // 午前・午後・夜間の 3 行（現行 kubnChk）
                foreach (['A', 'P', 'N'] as $t) {
                    $lines[] = [$kubnName[$t], $kubnSort[$t], $ryo[$t], self::toku($k, $t)];
                }
                $ryo1 = $ryo['A'];
            } else {
                if (isset($ryo[$h1])) {
                    $ryo1 = $ryo[$h1];
                }
                $lines[] = [$kubnName[$h1] ?? '', $kubnSort[$h1] ?? 6, $ryo1, $h1 !== '' ? self::toku($k, $h1) : ''];
                if ($h2 !== '') {
                    $lines[] = [$kubnName[$h2] ?? '', $kubnSort[$h2] ?? 6, $ryo[$h2] ?? 0, self::toku($k, $h2)];
                }
            }
            $seiNo = sprintf('%02d%05d-%02d', $n('snendo'), $n('srenbn'), $n('seieda'));
            foreach ($lines as $i => [$kubn, $kubnNo, $fee, $toku]) {
                if ($i > 0) {
                    $no++;
                }
                $hama = $gritu !== 0 ? (int) ceil($fee * $gritu / 100) : $fee;
                $rows[] = [
                    'No' => $no, '使用終了日' => (string) $endymd, '日付' => $siyoub, '曜日' => $youb, '団体名等' => $s('kokkj'),
                    '使用場所' => $basho, '使用No' => (string) $sortSiyo, '区分' => $kubn, '区分No' => (string) $kubnNo, '特例' => $toku,
                    '利用料金（円）' => $fee, '減免率' => $gritu, '浜松市請求額（円）' => $hama, '請求番号' => $seiNo,
                ];
            }
        }

        $riyo = array_sum(array_column($rows, '利用料金（円）'));
        $hama = array_sum(array_column($rows, '浜松市請求額（円）'));
        $seikyu = count(array_unique(array_column($rows, '請求番号')));
        // 現行 dataView.Sort = "使用終了日,請求番号,日付,使用No,区分No"（列はどれも文字）
        $keys = ['使用終了日', '請求番号', '日付', '使用No', '区分No'];
        $idx = array_keys($rows);
        usort($idx, function ($a, $b) use ($rows, $keys) {
            foreach ($keys as $k) {
                $c = strcmp($rows[$a][$k], $rows[$b][$k]);
                if ($c !== 0) {
                    return $c;
                }
            }

            return $a <=> $b;
        });
        $sorted = [];
        foreach ($idx as $i => $j) {
            $sorted[] = ['No' => $i + 1] + $rows[$j];
        }

        return response()->json([
            'rows' => $sorted,
            // 現行 lbMesai は振り直す前の No の最後（＝行の数）
            'meisai' => $no, 'seikyu' => $seikyu, 'riyo' => $riyo, 'hama' => $hama,
            'kikan' => self::kikan($v['s'], $v['e']),
        ]);
    }

    /** 現行 OutputRyokinhosyo（印刷・Excel・PDF）・CreateCSV */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            'kikan' => ['required', 'array'], 'kikan.from' => ['present', 'nullable', 'string'], 'kikan.to' => ['present', 'nullable', 'string'],
            'riyo' => ['required', 'integer'], 'hama' => ['required', 'integer'],
            // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで。読んだときの期間（画面が送る）
            'kikan_s' => ['sometimes', 'nullable', 'string', 'max:10'], 'kikan_e' => ['sometimes', 'nullable', 'string', 'max:10'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['kikan_s'] ?? null, $v['kikan_e'] ?? null);
        $rows = KanriService::rows($v['rows']);
        $from = (string) ($v['kikan']['from'] ?? '');
        $to = (string) ($v['kikan']['to'] ?? '');
        if ($v['format'] === 'csv') {
            return $this->csv($rows, $from, $to);
        }
        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($rows, $from, $to, $v['riyo'], $v['hama']);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], '利用料金補償金請求明細' . $from . '_' . $to . '.xlsx');
    }

    /**
     * 現行 OutputRyokinhosyo
     *   ・1 ページ 30 行。ページは（行数 − 1）÷ 30 ＋ 1。各ページに「**ページ」（1/3 の形）と「**年度」（期間 ～ 期間分）
     *   ・最後のページの行数は「行数 ÷ 30 の余り」なので、行数が 30 の倍数のときは最後のページが空になる（現行どおり。確認事項 71）
     *   ・減免率は「%」を付ける。最後のページに料金合計・浜松市請求額の合計（画面の値「#,0」）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(array $rows, string $from, string $to, int $riyo, int $hama): Spreadsheet
    {
        $x = new CellReport(resource_path(self::TEMPLATE));
        $sheet = '利用料金補償金請求明細';
        $count = count($rows);
        $pages = intdiv($count - 1, self::PAGE_ROWS) + 1;
        $fmt = fn ($v) => number_format((int) $v);
        for ($i = 0; $i < $pages; $i++) {
            $x->pageStart($sheet);
            $start = $i * self::PAGE_ROWS;
            $end = $i === $pages - 1 ? $start + $count % self::PAGE_ROWS : $start + self::PAGE_ROWS;
            $x->text('**ページ', ($i + 1) . '/' . $pages);
            $x->text('**年度', $from . ' ～ ' . $to . '分');
            for ($ri = $start, $y = 0; $ri < $end; $ri++, $y++) {
                $r = $rows[$ri];
                $x->text('**No', (string) ($r['No'] ?? ''), 0, $y);
                $x->text('**日付', (string) ($r['日付'] ?? ''), 0, $y);
                $x->text('**曜日', (string) ($r['曜日'] ?? ''), 0, $y);
                $x->text('**団体名等', (string) ($r['団体名等'] ?? ''), 0, $y);
                $x->text('**使用場所', (string) ($r['使用場所'] ?? ''), 0, $y);
                $x->text('**区分', (string) ($r['区分'] ?? ''), 0, $y);
                $x->text('**特例', (string) ($r['特例'] ?? ''), 0, $y);
                $x->text('**利用料金', $fmt($r['利用料金（円）'] ?? 0), 0, $y);
                $x->text('**減免率', ($r['減免率'] ?? '') . '%', 0, $y);
                $x->text('**浜松市請求額', $fmt($r['浜松市請求額（円）'] ?? 0), 0, $y);
                $x->text('**請求番号', (string) ($r['請求番号'] ?? ''), 0, $y);
            }
        }
        $x->text('**料金合計', $fmt($riyo));
        $x->text('**浜松市請求番号合計', $fmt($hama));
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 CreateCSV（Shift_JIS。1 行目に期間、2 行目に見出し。値は "" で囲まない）
     *   ・現行は行が 2 行以上のときだけ明細を書く（1 行だけのときは見出しだけ。確認事項 71）
     *   ・現行はデスクトップに「利用料金補償金請求明細_期間_期間.csv」で保存。Web版はその名前でダウンロード
     *
     * @param list<array<string, mixed>> $rows
     */
    private function csv(array $rows, string $from, string $to): Response
    {
        $lines = [$from . ' ～ ' . $to . '分', 'No,日付,曜日,団体名等,使用場所,区分,特例,利用料金（円）,減免率,浜松市請求額（円）,請求番号'];
        if (count($rows) > 1) {
            foreach ($rows as $r) {
                $lines[] = implode(',', [
                    $r['No'] ?? '', $r['日付'] ?? '', $r['曜日'] ?? '', $r['団体名等'] ?? '', $r['使用場所'] ?? '', $r['区分'] ?? '', $r['特例'] ?? '',
                    (int) ($r['利用料金（円）'] ?? 0), $r['減免率'] ?? '', (int) ($r['浜松市請求額（円）'] ?? 0), $r['請求番号'] ?? '',
                ]);
            }
        }
        $text = mb_convert_encoding(implode("\r\n", $lines) . "\r\n", 'SJIS-win', 'UTF-8');

        return response()->streamDownload(function () use ($text) {
            echo $text;
        }, '利用料金補償金請求明細_' . $from . '_' . $to . '.csv', ['Content-Type' => 'text/csv; charset=Shift_JIS']);
    }

    /**
     * 現行 kubnChk と同じ：その時間帯が 準備・リハ・撤去 に入っていれば 7 割、据置 なら 5 割
     *
     * @param array<string, string> $k
     */
    private static function toku(array $k, string $t): string
    {
        foreach (['junbih', 'rihah1', 'rihah2', 'rihah3', 'tekyoh'] as $c) {
            if (str_contains($k[$c], $t)) {
                return self::TOKU_JUNBI;
            }
        }

        return str_contains($k['sueokih'], $t) ? self::TOKU_SUEOKI : '';
    }

    /**
     * 現行 _strOutsty など（和暦「ggyy年」・「M月」）から見出しの期間を作る
     *   同じ年：「令和07年7月」「9月」、違う年：「令和07年10月」「令和08年3月」
     *
     * @return array{from: string, to: string}
     */
    private static function kikan(string $s, string $e): array
    {
        $y1 = self::wareki($s);
        $y2 = self::wareki($e);
        $m1 = (int) substr($s, 4, 2) . '月';
        $m2 = (int) substr($e, 4, 2) . '月';

        return ['from' => $y1 . $m1, 'to' => $y1 === $y2 ? $m2 : $y2 . $m2];
    }

    /** 和暦の年「令和07年」（.NET JapaneseCalendar の「ggyy年」） */
    private static function wareki(string $ymd): string
    {
        $d = (int) $ymd;
        $y = intdiv($d, 10000);
        [$g, $n] = match (true) {
            $d >= 20190501 => ['令和', $y - 2018],
            $d >= 19890108 => ['平成', $y - 1988],
            default => ['昭和', $y - 1925],
        };

        return $g . sprintf('%02d', $n) . '年';
    }
}
