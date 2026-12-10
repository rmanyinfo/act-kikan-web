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
 * No.56 減免措置一覧表（現行 Act.Zuizi.GenmenSochiIchiran の FormGenmenSochiIchiran。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no056/init    テンプレートの一覧・列
 *   GET  /api/ichiran/no056/list    表示（Shiborikomi：リソース get_data.sql の @where に使用日の期間）
 *   POST /api/ichiran/no056/output  印刷・Excel・PDF（OutPutShori：施設名が変わると改ページ、最後に総合計）。CSV のボタンは現行で見えない
 *
 * 2026-12-04 古屋さん依頼「集計：No.56 減免措置一覧表」
 */
class No056GenmenSochiIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.GenmenSochiIchiran';

    /** DB が小文字にする「予約No」を現行の名前（テンプレートの **予約No）に戻す */
    private const RENAME = ['予約no' => '予約No'];

    /** DB の numeric（PHP では文字）を数にする列（現行は Decimal のまま帳票に書く） */
    private const NUMS = ['予約No', '正規料金', '納付額'];

    /** get_data.sql の列（表示したあとの一覧の列）。正規料金・減免額・納付額は「#,0」（現行 setFormat） */
    private const DATA_COLS = [
        ['name' => '予約No', 'num' => true], ['name' => '年月', 'num' => true], ['name' => '顧客名称', 'num' => false],
        ['name' => '催物名', 'num' => false], ['name' => '施設コード', 'num' => false], ['name' => '施設名', 'num' => false],
        ['name' => '部屋コード', 'num' => false], ['name' => '部屋名称', 'num' => false], ['name' => '対象', 'num' => false],
        ['name' => '使用日', 'num' => false], ['name' => '減免コード', 'num' => true], ['name' => '減免理由', 'num' => false],
        ['name' => '減免率', 'num' => true], ['name' => '正規料金', 'num' => true], ['name' => '減免額', 'num' => true],
        ['name' => '納付額', 'num' => true],
    ];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);

        // 起動時・テンプレートを選び直したあとの列は、テンプレートの SQL の列（現行 FormKanri。行は WHERE 0 = 1 で 0 件）
        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll(self::PROGRAM, $t, self::RENAME), 'dataCols' => self::DATA_COLS]);
    }

    /** 現行 Shiborikomi：get_data.sql の @where を「A.TAIYM（使用日）が期間の中」にして読む */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['s' => ['required', 'integer'], 'e' => ['required', 'integer']]);
        $s = (int) $v['s'];
        $e = (int) $v['e'];
        $rows = $this->repo->rawSelect('Ichiran/No056/get_data', ['s' => $s, 'e' => $e, 's_2' => $s, 'e_2' => $e]);
        $rows = array_map(function ($r) {
            $out = [];
            foreach ($r as $k => $val) {
                $k = self::RENAME[$k] ?? $k;
                $out[$k] = in_array($k, self::NUMS, true) && is_string($val) && is_numeric($val) ? $val + 0 : $val;
            }

            return $out;
        }, $rows);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori（印刷・Excel・PDF） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx'], 'rows' => ['present', 'array'],
            // 見出しの期間は出力したときの画面の値（現行どおり）
            's' => ['required', 'regex:/^\d{8}$/'], 'e' => ['required', 'regex:/^\d{8}$/'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['s'] ?? null, $v['e'] ?? null);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('減免措置一覧表', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $v['s'], $v['e']);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 OutPutShori・KaiPageShori
     *   ・y = 0 のとき見出し（発行日・ページ・開始年月日・終了年月日「yyyy年MM月dd日」・**[列名]）
     *   ・行ごとに「**列名」。施設名が変わると y = 最大行数（次の行で改ページ）
     *   ・最後に、改ページを確かめて（見出し）、部屋名称に「総合計」、使用日に「＊」、正規料金・減免額・納付額の合計
     *     （現行は減免ごと・施設ごとの合計も数えているが、帳票には書いていない）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $s, string $e): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $now = new \DateTimeImmutable();
        $jp = fn (string $d) => substr($d, 0, 4) . '年' . substr($d, 4, 2) . '月' . substr($d, 6, 2) . '日';
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $page = function (array $row) use ($x, &$y, &$p, $max, $sheet, $now, $jp, $s, $e): void {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**[発行日]', $now);
                $x->cell('**[ページ]', $p);
                $x->text('**[開始年月日]', $jp($s));
                $x->text('**[終了年月日]', $jp($e));
                KanriService::putHeader($x, $row);
            }
        };
        $sum = ['正規料金' => 0, '減免額' => 0, '納付額' => 0];
        $n = count($rows);
        foreach ($rows as $i => $row) {
            $page($row);
            KanriService::putRow($x, $row, $y);
            foreach ($sum as $k => $_) {
                $sum[$k] += (int) round((float) ($row[$k] ?? 0));
            }
            $y += $dansu;
            if ($i < $n - 1 && ($row['施設名'] ?? null) !== ($rows[$i + 1]['施設名'] ?? null)) {
                $y = $max;
            }
        }
        $page($rows[$n - 1]);
        $x->text('**部屋名称', '総合計', 0, $y);
        $x->text('**使用日', '＊', 0, $y);
        foreach ($sum as $k => $total) {
            $x->cell('**' . $k, $total, 0, $y);
        }
        $x->pageEnd();

        return $x->finish();
    }
}
