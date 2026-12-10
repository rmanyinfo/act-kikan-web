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
 * No.57 備品別使用実績一覧表（現行 Act.Zuizi.BihinbetuShiyoZisseki の FormBihinbetuShiyoZisseki。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no057/init    テンプレートの一覧・列・施設（使用場所）のコンボ
 *   GET  /api/ichiran/no057/list    表示（Shiborikomi：リソース f_bihinyoyakujyokyo_select.sql）
 *   POST /api/ichiran/no057/output  印刷・Excel・PDF（OutPutShori）。CSV のボタンは現行で見えない
 *
 * 2026-12-04 古屋さん依頼「集計：No.57 備品別使用実績一覧表」
 */
class No057BihinbetuShiyoZissekiController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.BihinbetuShiyoZisseki';

    /** 現行 strSort */
    private const SORT = ' 備品名,規格名称,使用場所 ';

    /** DB の numeric（PHP では文字）を数にする列 */
    private const NUMS = ['予約数', '課金数', '使用料単価', '使用料合計'];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);
        // 現行 setCombo：施設は先頭に「指定無し」（画面で足す）
        $sisetu = array_map(fn ($r) => ['cd' => (string) $r['コード'], 'name' => (string) $r['施設名']], $this->repo->rawSelect('Ichiran/No057/m_shisetu_select'));

        // 起動時・テンプレートを選び直したあとの列は、テンプレートの SQL の列（現行 FormKanri。行は WHERE 0 = 1 で 0 件）
        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll(self::PROGRAM, $t), 'sisetu' => $sisetu]);
    }

    /**
     * 現行 Shiborikomi
     *   ・@where は「e.siyoub（使用日）が期間の中」。施設を選んだら a.HSISCD も（現行は文字を埋め込む。Web版はバインド）
     *   ・単価別：チェックありは a.tanka で分ける、なしは max(a.tanka)
     */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            's' => ['required', 'integer'], 'e' => ['required', 'integer'],
            'h' => ['nullable', 'string', 'max:10'], 'tkb' => ['required', 'in:0,1'],
        ]);
        $s = (int) $v['s'];
        $e = (int) $v['e'];
        $params = ['s' => $s, 'e' => $e, 's_2' => $s, 'e_2' => $e];
        $h = (string) ($v['h'] ?? '');
        if ($h !== '') {
            $params['h'] = $h;
            $params['h_2'] = $h;
        }
        $tkb = $v['tkb'] === '1';
        $replace = [
            '@TKB1' => $tkb ? 'a.tanka' : 'max(a.tanka)',
            '@TKB2' => $tkb ? ',a.tanka' : '',
            '@sisetu_2' => $h !== '' ? ' AND a.HSISCD = :h_2' : '',
            '@sisetu' => $h !== '' ? ' AND a.HSISCD = :h' : '',
        ];
        $rows = $this->repo->readSql('Ichiran/No057/f_bihinyoyakujyokyo_select', '', $params, self::SORT, $replace);
        $rows = array_map(function ($r) {
            foreach (self::NUMS as $k) {
                if (isset($r[$k]) && is_string($r[$k]) && is_numeric($r[$k])) {
                    $r[$k] += 0;
                }
            }

            return $r;
        }, $rows);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori（印刷・Excel・PDF） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx'], 'rows' => ['present', 'array'],
            // 見出しの期間・タイトルは出力したときの画面の値（現行どおり）
            's' => ['required', 'regex:/^\d{8}$/'], 'e' => ['required', 'regex:/^\d{8}$/'], 'tkb' => ['required', 'in:0,1'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['s'] ?? null, $v['e'] ?? null);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('備品別使用実績一覧表', '該当データがありません');
        }
        $name = pathinfo($v['tpl'], PATHINFO_FILENAME);
        $sheet = self::sheet($path, $name);
        $tkb = $v['tkb'] === '1';

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $v['s'], $v['e'], $tkb);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        // 現行の保存の名前：単価別のときは「(単価別)」を足す
        return $this->kanri->output($book, $v['format'], $name . ($tkb ? '(単価別)' : '') . '.xlsx');
    }

    /**
     * 帳票に使うシート。現行はファイル名と同じ名前のシートを使うが、「備品別使用実績一覧表(単価別).xlsx」「備品別使用実績一覧表もと.xlsx」の
     * シートは「備品別使用実績一覧表」なので、同じ名前が無いときは「設定」でない最初のシートを使う（確認事項 70）
     * 2026-12-04 古屋さん依頼「集計：No.57 備品別使用実績一覧表」
     */
    private static function sheet(string $path, string $name): string
    {
        $names = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx())->listWorksheetNames($path);
        if (in_array($name, $names, true)) {
            return $name;
        }
        foreach ($names as $n) {
            if ($n !== '設定') {
                return $n;
            }
        }

        return $name;
    }

    /**
     * 現行 OutPutShori・KaiPageShori
     *   ・y = 0 のとき見出し（タイトル・発行日・ページ・開始年月日・終了年月日「yyyy年MM月dd日」・**[列名]）
     *   ・タイトルは単価別のチェックで「備品別使用実績一覧表(単価別)」か「備品別使用実績一覧表」
     *   ・行ごとに「**列名」。改ページは最大行数だけ（施設などでは分けない）
     *   （現行は行ごとに「**発行日」「**ページ」にも書くが、テンプレートにその印は無いので何も書かれない）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $s, string $e, bool $tkb): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $now = new \DateTimeImmutable();
        $jp = fn (string $d) => substr($d, 0, 4) . '年' . substr($d, 4, 2) . '月' . substr($d, 6, 2) . '日';
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        foreach ($rows as $row) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->text('**[タイトル]', $tkb ? '備品別使用実績一覧表(単価別)' : '備品別使用実績一覧表');
                $x->cell('**[発行日]', $now);
                $x->cell('**[ページ]', $p);
                $x->text('**[開始年月日]', $jp($s));
                $x->text('**[終了年月日]', $jp($e));
                KanriService::putHeader($x, $row);
            }
            KanriService::putRow($x, $row, $y);
            $y += $dansu;
        }
        $x->pageEnd();

        return $x->finish();
    }
}
