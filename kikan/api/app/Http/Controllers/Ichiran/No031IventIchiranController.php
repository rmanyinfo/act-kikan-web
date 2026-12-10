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
 * No.31 イベント一覧表（現行 Act.Zuizi.IventIchiran の FormIventIchiran。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no031/init    テンプレートの一覧・列
 *   GET  /api/ichiran/no031/list    表示（Shiborikomi：使用日が期間の中・取消でない・段階 7・M でない・決まったイベント／顧客を除く）
 *                                   s・e が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/ichiran/no031/output  印刷・Excel・PDF（OutPutShori：使用日が変わると改ページ）。CSV のボタンは現行で見えない
 *
 * 2026-12-04 古屋さん依頼「一覧：No.31 イベント一覧表」
 */
class No031IventIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.IventIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = [
        'イベント一覧表.xlsx' => '使用日,施設コード,部屋コード',
    ];

    /**
     * 現行 Shiborikomi の条件（2022-04-27 に現行で足された「抽出イベントの制限」も同じ）
     * 現行は日付を文字で埋めていた。Web版はバインド（結果は同じ）
     */
    private const WHERE = "使用日 >= :s AND 使用日 <= :e AND 取消フラグ=0 AND 段階 <> '7' AND 段階 <> 'M' "
        . " AND イベント名<>'月極駐車場' AND 顧客コード<>'999998' AND 顧客コード<>'950143' AND 顧客コード<>'999999' "
        . " AND 顧客コード<>'' AND 顧客コード<>'950140' AND イベント名<>'預り金' ";

    /** DB が小文字にする「予約No」を現行の名前（テンプレートの **予約No）に戻す（No.52 の確定FLG と同じ） */
    private const RENAME = ['予約no' => '予約No'];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);

        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll(self::PROGRAM, $t, self::RENAME)]);
    }

    /** 現行 Shiborikomi → ShiborikomiExecute */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['s']) || empty($v['e'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), self::WHERE,
            ['s' => KanriService::slash((int) $v['s']), 'e' => KanriService::slash((int) $v['e'])], self::SORT[$v['tpl']] ?? '');

        $rows = array_map(function ($r) {
            $out = [];
            foreach ($r as $k => $val) {
                $out[self::RENAME[$k] ?? $k] = $val;
            }

            return $out;
        }, $rows);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori（印刷・Excel・PDF） */
    public function output(Request $request): Response
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx'], 'rows' => ['present', 'array'],
            // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで。読んだときの期間（画面が送る）
            'kikan_s' => ['sometimes', 'nullable', 'string', 'max:10'], 'kikan_e' => ['sometimes', 'nullable', 'string', 'max:10'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['kikan_s'] ?? null, $v['kikan_e'] ?? null);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('イベント一覧表', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 OutPutShori・KaiPageShori
     *   ・y = 0 のとき見出し（**[発行日]・**[ページ]・**[列名]）
     *   ・行ごとに「**列名」と「**備考」に「（　　　　　　　）」。y は段数ずつ進む
     *   ・次の行の使用日が変わると y = 最大行数（次の行で改ページ）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $now = new \DateTimeImmutable();
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $n = count($rows);
        foreach ($rows as $i => $row) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**[発行日]', $now);
                $x->cell('**[ページ]', $p);
                KanriService::putHeader($x, $row);
            }
            // 現行は「**発行日」「**ページ」にも書くが、テンプレートに無いので何も起きない
            KanriService::putRow($x, $row, $y);
            $x->text('**備考', '（　　　　　　　）', 0, $y);
            $y += $dansu;
            if ($i < $n - 1 && ($row['使用日'] ?? null) !== ($rows[$i + 1]['使用日'] ?? null)) {
                $y = $max;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }
}
