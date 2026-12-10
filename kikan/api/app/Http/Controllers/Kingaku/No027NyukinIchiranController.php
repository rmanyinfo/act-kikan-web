<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.27 入金一覧表（現行 Act.Zuizi.NyukinIchiran の FormNyukinIchiran。管理帳票 FormKanri）
 *
 *   GET  /api/kingaku/no027/init    テンプレートの一覧・取消理由の選択肢（setCombo）
 *   GET  /api/kingaku/no027/list    表示（Shiborikomi：入金処理日か利用終了日の期間＋取消理由）。kind=0 は現行の起動時（WHERE 0 = 1）
 *   POST /api/kingaku/no027/output  印刷・Excel・PDF・CSV（OutPutShori。入金方法ごとの小計と日計）
 *
 * 2026-12-04 古屋さん依頼「お金：No.27 入金一覧表」
 */
class No027NyukinIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.NyukinIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = ['入金一覧表.xlsx' => '入金方法名称,入金処理日,入金番号'];

    private const T = '入金一覧';

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $triyu = array_map(fn ($r) => (string) $r['取消理由'], $this->repo->rawSelect('Kingaku/No027/m_code_select'));

        return response()->json(['templates' => $this->kanri->templates(self::PROGRAM), 'triyu' => $triyu]);
    }

    /** 現行 Shiborikomi → ShiborikomiExecute（LoadMainDataTable） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'kind' => ['required', 'in:0,1,2'],
            's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer'], 'triyu' => ['nullable', 'string', 'max:100'],
        ]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if ((int) $v['kind'] === 0) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $col = (int) $v['kind'] === 1 ? '入金処理日' : '利用終了日';
        $where = "1 = 1  AND {$col} >= :s  AND {$col} <= :e ";
        $p = ['s' => KanriService::slash((int) $v['s']), 'e' => KanriService::slash((int) $v['e'])];
        $t = (string) ($v['triyu'] ?? '指定無し');
        if ($t === '全て') {
            $where .= " AND 取消理由 <> '' ";
        } elseif ($t !== '指定無し') {
            $where .= ' AND 取消理由 = :t';
            $p['t'] = $t;
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), $where, $p, self::SORT[$v['tpl']] ?? '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'],
            'rows' => ['present', 'array'], 'midasi' => ['nullable', 'string', 'max:200'],
            // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで。読んだときの期間（画面が送る）
            'kikan_s' => ['sometimes', 'nullable', 'string', 'max:10'], 'kikan_e' => ['sometimes', 'nullable', 'string', 'max:10'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['kikan_s'] ?? null, $v['kikan_e'] ?? null);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            // 現行：CSV書出ボタン（見出しなしの指定）でも、この画面は見出しを書く
            return $this->report->csvResponse($rows, $sheet, true);
        }

        // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
        CellReport::streamHtmlFor($v['format'] === 'html');
        return $this->kanri->output($this->print($path, $sheet, $rows, (string) ($v['midasi'] ?? '')), $v['format'], $sheet . '.xlsx');
    }

    /**
     * 入金一覧表（現行 OutPutShori）：入金方法が変わるところで「現金入金計」「振込入金計」、最後に 施設日計・その他日計・日計
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $midasi): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $tmp = null;
        $shokei = $gokei = $shisetsu = $hoka = 0;
        $cntGokei = $cntShisetsu = $cntHoka = 0;
        $n = count($rows);
        foreach ($rows as $i => $row) {
            $tmp = $row;
            $this->kaiPage($x, $y, $p, $max, $sheet, $row, $midasi);
            $x->text('**[抽出見出し]', $midasi);
            $x->cell('**発行日', new \DateTimeImmutable(), 0, $y);
            $x->cell('**ページ', $p, 0, $y);
            foreach ($row as $col => $val) {
                KanriService::put($x, '**' . $col, $val, 0, $y);
            }
            $shokei += (int) ($row['入金金額'] ?? 0);
            $gokei += (int) ($row['入金金額'] ?? 0);
            $cntGokei++;
            $shisetsu += (int) ($row['施設入金額'] ?? 0);
            if ((int) ($row['施設入金額'] ?? 0) !== 0) {
                $cntShisetsu++;
            }
            // 現行のまま：その他入金額も「施設日計」に足している（その他日計は 0 のまま）
            $shisetsu += (int) ($row['その他入金額'] ?? 0);
            if ((int) ($row['その他入金額'] ?? 0) !== 0) {
                $cntHoka++;
            }
            $next = $i < $n - 1 ? $rows[$i + 1] : null;
            if ($next === null || ($row['入金方法名称'] ?? null) !== ($next['入金方法名称'] ?? null)) {
                $y += $dansu;
                $this->kaiPage($x, $y, $p, $max, $sheet, $row, $midasi);
                if (($row['入金方法名称'] ?? '') === '現金') {
                    $x->text('**主催者氏名', '【　現 金 入 金 計　】', 0, $y);
                } elseif (($row['入金方法名称'] ?? '') === '振込') {
                    $x->text('**主催者氏名', '【　振 込 入 金 計　】', 0, $y);
                }
                $x->cell('**入金金額', $shokei, 0, $y);
                $shokei = 0;
            }
            $y += $dansu;
        }
        foreach ([['【　　施設 日 計　】', $cntShisetsu, $shisetsu], ['【　その他 日 計　】', $cntHoka, $hoka], ['　　　　★ 日 計　　', $cntGokei, $gokei]] as $k => [$label, $cnt, $sum]) {
            if ($k > 0) {
                $y += $dansu;
            }
            $this->kaiPage($x, $y, $p, $max, $sheet, $tmp, $midasi);
            $x->text('**主催者氏名', $label, 0, $y);
            $x->text('**入金番号', $cnt . ' 件', 0, $y);
            $x->cell('**入金金額', $sum, 0, $y);
        }
        $x->pageEnd();

        return $x->finish();
    }

    /** 現行 KaiPageShori：改ページと見出し */
    private function kaiPage(CellReport $x, int &$y, int &$p, int $max, string $sheet, ?array $row, string $midasi): void
    {
        if ($row === null) {
            return;
        }
        if ($y > 0 && $y > $max - 1) {
            $x->pageEnd();
            $x->pageStart($sheet);
            $p++;
            $y = 0;
        }
        if ($y === 0) {
            $x->text('**[抽出見出し]', $midasi);
            $x->cell('**[発行日]', new \DateTimeImmutable());
            $x->cell('**[ページ]', $p);
            foreach ($row as $col => $val) {
                KanriService::put($x, '**[' . $col . ']', $val);
            }
        }
    }
}
