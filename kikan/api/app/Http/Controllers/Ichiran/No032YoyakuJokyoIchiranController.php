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
 * No.32 予約状況一覧表（現行 Act.Zuizi.YoyakuJokyoIchiran の FormYoyakuJokyoIchiran。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no032/init    テンプレートの一覧・列・施設と予約段階のコンボ
 *   GET  /api/ichiran/no032/list    表示（Shiborikomi：受付日か使用日が期間の中・施設・段階・見積のみは出さない）
 *                                   s・e が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/ichiran/no032/output  印刷・Excel（OutPutShori：施設が変わると改ページ）。PDF・CSV のボタンは現行で見えない
 *
 * 2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」
 */
class No032YoyakuJokyoIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.YoyakuJokyoIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = [
        '予約状況一覧表.xlsx' => '施設コード,使用日,受付日,予約枝番,部屋コード',
    ];

    /**
     * 列の名前を現行の表記に戻す（PostgreSQL は "" なしの英字の別名を小文字で返す：WEB申込番号 → web申込番号）
     * 2026-12-10 太田さんのご質問（No.50 の預り金が 0）からの点検。前は画面の列名が「web申込番号」で、帳票の **WEB申込番号 の欄が空だった
     * （現行の DataTable・VBReport は大文字・小文字を区別しない）
     */
    private const RENAME = ['web申込番号' => 'WEB申込番号'];

    /** 現行 cmbHidukeKubun の項目（列の名前そのもの） */
    private const HIDUKE = ['使用日', '受付日'];

    /** 利用人数が空の行（小室の行）で 2 行目から書く列（現行 OutPutShori） */
    private const SMALL_COLS = ['部屋コード', '部屋名', '開始時刻', '終了時刻'];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);
        // 現行 setCombo：施設は先頭に「指定無し」、段階は先頭に「全段階」（どちらもコードは空）
        $sisetu = array_map(fn ($r) => ['cd' => (string) $r['コード'], 'name' => (string) $r['施設名']], $this->repo->rawSelect('Ichiran/No032/m_shisetu_select'));
        $dankai = array_map(fn ($r) => ['cd' => (string) $r['コード'], 'name' => (string) $r['段階']], $this->repo->rawSelect('Ichiran/No032/m_code_select_dankai'));

        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll(self::PROGRAM, $t, self::RENAME), 'sisetu' => $sisetu, 'dankai' => $dankai]);
    }

    /** 現行 Shiborikomi → ShiborikomiExecute */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'hiduke' => ['nullable', 'in:使用日,受付日'],
            's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer'],
            'sisecd' => ['nullable', 'string', 'max:10'], 'dankai' => ['nullable', 'string', 'max:2'],
        ]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['s']) || empty($v['e']) || empty($v['hiduke'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        // 現行は日付・コードを文字で埋めていた。Web版はバインド（結果は同じ）。列の名前は決まった 2 つのどちらか
        $col = in_array($v['hiduke'], self::HIDUKE, true) ? $v['hiduke'] : '受付日';
        $where = "{$col} >= :s AND {$col} <= :e";
        $params = ['s' => KanriService::slash((int) $v['s']), 'e' => KanriService::slash((int) $v['e'])];
        if (($v['sisecd'] ?? '') !== '') {
            $where .= ' AND 施設コード = :sisecd';
            $params['sisecd'] = $v['sisecd'];
        }
        if (($v['dankai'] ?? '') !== '') {
            $where .= ' AND 段階コード = :dankai';
            $params['dankai'] = $v['dankai'];
        }
        $where .= " AND 段階コード <> 'M'";
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), $where, $params, self::SORT[$v['tpl']] ?? '');

        $rows = array_map(static function (array $r): array {
            $o = [];
            foreach ($r as $k => $v) {
                $o[self::RENAME[$k] ?? $k] = $v;
            }

            return $o;
        }, $rows);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori（印刷・Excel） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx'], 'rows' => ['present', 'array'],
            // 見出しは出力したときの画面の値（現行どおり）
            'hiduke' => ['required', 'in:使用日,受付日'], 's' => ['required', 'string'], 'e' => ['required', 'string'],
            'dankaiName' => ['nullable', 'string'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['s'] ?? null, $v['e'] ?? null);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('予約状況一覧表', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $v);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 OutPutShori・KaiPageShori
     *   ・y = 0 のとき見出し（発行日・ページ・「受付日指定」など・開始日・終了日・**[列名]・予約段階）
     *   ・行ごとに「**列名」（2 行目からは、利用人数が空の行は部屋・時刻だけ）・「**ページ」・「**～」。y は段数ずつ進む
     *   ・次の行の施設コードが変わるとすぐ改ページ
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $v
     */
    private function print(string $path, string $sheet, array $rows, array $v): Spreadsheet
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
                $x->text('**[日付指定]', $v['hiduke'] . '指定');
                // 現行：画面の日付を「yyyy/MM/dd」の文字で書く
                $x->text('**[開始日]', $v['s']);
                $x->text('**[終了日]', $v['e']);
                KanriService::putHeader($x, $row);
                $x->text('**[予約段階]', (string) ($v['dankaiName'] ?? ''));
            }
            // 現行は「**発行日」にも書くが、テンプレートに無いので何も起きない。「**ページ」は行ごとにずらして書く（現行どおり）
            $x->cell('**ページ', $p, 0, $y);
            $small = (string) ($row['利用人数'] ?? '') === '' && $y > 0;
            foreach ($row as $col => $val) {
                if ($small && ! in_array($col, self::SMALL_COLS, true)) {
                    continue;
                }
                KanriService::put($x, '**' . $col, $val, 0, $y);
            }
            $x->text('**～', '～', 0, $y);
            $y += $dansu;
            if ($i < $n - 1 && ($row['施設コード'] ?? null) !== ($rows[$i + 1]['施設コード'] ?? null)) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }
}
