<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Repositories\Ichiran\No053SiyoryoShukeiRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.53 施設使用料集計表（現行 Act.Zuizi.SiyoryoShukei の FormSiyoryoShukei「施設使用料集計」。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no053/init    テンプレートの一覧・テンプレートごとの列（設定シートの CommandText。0 件）
 *   GET  /api/ichiran/no053/list    表示（使用年月日の「表示」／使用終了日の「表示」。月計／日計）
 *   POST /api/ichiran/no053/output  印刷・Excel・PDF（テンプレートごとの書き方）・CSV（見出しあり）
 *
 * 2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」
 */
class No053SiyoryoShukeiController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.SiyoryoShukei';

    /**
     * テンプレートごとの読み方・書き方（現行 Shiborikomi・AllOutPutShori・HallOutPutShori・NotHallOutPutShori）
     *   sql：リソースの名前（月計は _Month、日計は _Day）
     *   per：全ページ数の割る数（1 ページの件数）。del：最後のページで消す行の数の計算（per × del − (y + del)）
     *   sum：合計の行に書く列（明細の列を足したもの）
     */
    private const KIND = [
        '施設利用料金集計表.xlsx' => [
            'sql' => 'Read_All', 'per' => 7, 'del' => 4,
            'sum' => [
                '大ホール合計', '大ホール公益', '大ホール収益', '中ホール合計', '中ホール公益', '中ホール収益',
                '展示合計', '展示公益', '展示収益', 'コングレス合計', 'コングレス公益', 'コングレス収益',
                '研修交流合計', '研修交流公益', '研修交流収益', '屋外設備合計', '屋外設備公益', '屋外設備収益',
                '小計', '小計公益', '小計収益', '駐車場', '駐車場公益', '駐車場収益', '合計', '合計公益', '合計収益',
                '雑収入', '雑収入公益', '雑収入収益',
                '大ホール市負担', '中ホール市負担', '展示市負担', 'コングレス市負担', '研修交流市負担', '屋外設備市負担',
                '小計市負担', '駐車場市負担', '合計市負担',
            ],
        ],
        '大ホール・中ホール.xlsx' => [
            'sql' => 'Read_Hall', 'per' => 9, 'del' => 3,
            'sum' => [
                '大ホール施設', '大ホール施設公益', '大ホール施設収益', '大ホール諸室', '大ホール諸室公益', '大ホール諸室収益',
                '大ホール設備', '大ホール設備公益', '大ホール設備収益', '大ホール冷暖房', '大ホール冷暖房公益', '大ホール冷暖房収益',
                '大ホール合計', '大ホール合計公益', '大ホール合計収益',
                '中ホール施設', '中ホール施設公益', '中ホール施設収益', '中ホール諸室', '中ホール諸室公益', '中ホール諸室収益',
                '中ホール設備', '中ホール設備公益', '中ホール設備収益', '中ホール冷暖房', '中ホール冷暖房公益', '中ホール冷暖房収益',
                '中ホール合計', '中ホール合計公益', '中ホール合計収益',
            ],
        ],
        '展示イベントホール・コングレス・研修交流・屋外.xlsx' => [
            'sql' => 'Read_NotHall', 'per' => 9, 'del' => 3,
            'sum' => [
                '展示施設', '展示施設公益', '展示施設収益', '展示設備', '展示設備公益', '展示設備収益',
                '展示冷暖房', '展示冷暖房公益', '展示冷暖房収益', '展示合計', '展示合計公益', '展示合計収益',
                'コングレス施設', 'コングレス施設公益', 'コングレス施設収益', 'コングレス設備', 'コングレス設備公益', 'コングレス設備収益',
                'コングレス合計', 'コングレス合計公益', 'コングレス合計収益',
                '研修交流施設', '研修交流施設公益', '研修交流施設収益', '研修交流設備', '研修交流設備公益', '研修交流設備収益',
                '研修交流合計', '研修交流合計公益', '研修交流合計収益',
                '屋外設備', '屋外設備公益', '屋外設備収益',
            ],
        ],
    ];

    /** 業種（現行 cmbGyosyu の並び） */
    private const GYOSYU = ['全体', '一般のみ', '財団のみ'];

    public function __construct(
        private readonly No053SiyoryoShukeiRepository $repo,
        private readonly KanriRepository $kanriRepo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);

        // 起動時・テンプレートを選び直したあとの列は、テンプレートの SQL の列（現行 FormKanri。行は WHERE 0 = 1 で 0 件）
        return response()->json(['templates' => $t, 'cols' => $this->kanriRepo->columnsAll(self::PROGRAM, $t)]);
    }

    /**
     * 現行 Shiborikomi
     *   ・月計：期間は「開始の年月 01」〜「終了の年月 31」。日計：開始日〜終了日
     *   ・kind 0：使用年月日の「表示」（f_yoyakusyosai.siyoub）。kind 1：使用終了日の「表示」（f_yoyakukyotu.endymd）
     *   ・業種：一般のみは gyocd != 12、財団のみは gyocd = 12
     */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'unit' => ['required', 'in:month,day'], 'kind' => ['required', 'in:0,1'],
            's' => ['required', 'date_format:Ymd'], 'e' => ['required', 'date_format:Ymd'], 'gyosyu' => ['required', 'in:0,1,2'],
        ]);
        $k = self::KIND[$v['tpl']] ?? null;
        if ($k === null) {
            throw new KikanMessageException('エラー', 'テンプレート「' . $v['tpl'] . '」の読み方がありません');
        }
        $month = $v['unit'] === 'month';
        $s = $month ? (int) (substr($v['s'], 0, 6) . '01') : (int) $v['s'];
        $e = $month ? (int) (substr($v['e'], 0, 6) . '31') : (int) $v['e'];
        $col = $v['kind'] === '0' ? 'f_yoyakusyosai.siyoub' : 'f_yoyakukyotu.endymd';
        $gyo = match ($v['gyosyu']) {
            '1' => ' AND f_yoyakukyotu.gyocd != 12',
            '2' => ' AND f_yoyakukyotu.gyocd = 12',
            default => '',
        };
        // 読む SQL（名前を組み立てるので、ファイル名を全部書いておく）：resources/sql/Ichiran/No053/
        //   Read_All_Month.sql・Read_All_Day.sql・Read_Hall_Month.sql・Read_Hall_Day.sql・Read_NotHall_Month.sql・Read_NotHall_Day.sql
        $rows = $this->repo->read($k['sql'] . ($month ? '_Month' : '_Day'), $col, $gyo, $s, $e);
        // DB の数（numeric・bigint は PHP では文字のことがある）を数にする。年月日（「2025/04」）は文字のまま
        $rows = array_map(function ($r) {
            foreach ($r as $c => $x) {
                if ($c !== '年月日' && is_string($x) && is_numeric($x)) {
                    $r[$c] = $x + 0;
                }
            }

            return $r;
        }, $rows);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → AllOutPutShori・HallOutPutShori・NotHallOutPutShori */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            // 見出しは出力したときの画面の値（月計／日計・期間・業種）。タイトルの「（収入確定済）」は最後に押した「表示」で決まる（現行 IDayFlg）
            'unit' => ['required', 'in:month,day'], 'kind' => ['required', 'in:0,1'],
            's' => ['required', 'date_format:Ymd'], 'e' => ['required', 'date_format:Ymd'], 'gyosyu' => ['required', 'in:0,1,2'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで
        // 月計は月だけを見る（同じ月だけ出せる）
        $mon = ($v['unit'] ?? '') === 'month';
        KanriService::outputLimit($v['format'], $mon ? substr((string) $v['s'], 0, 6) . '01' : ($v['s'] ?? null), $mon ? substr((string) $v['e'], 0, 6) . '01' : ($v['e'] ?? null));
        $k = self::KIND[$v['tpl']] ?? null;
        if ($k === null) {
            throw new KikanMessageException('エラー', 'テンプレート「' . $v['tpl'] . '」の読み方がありません');
        }
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            // 現行のメッセージの題は「予約宛名情報」（ほかの画面から写したまま）
            throw new KikanMessageException('予約宛名情報', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            return $this->report->csvResponse($rows, $sheet, true);
        }

        $month = $v['unit'] === 'month';
        $fmt = $month ? 'Y年m月' : 'Y年m月d日';
        $head = [
            'title' => '施　設　利　用　料　金　集　計　表' . ($v['kind'] === '1' ? '（収入確定済）' : ''),
            'kikan' => self::ymd($v['s'])->format($fmt) . '～' . self::ymd($v['e'])->format($fmt),
            'kamoku' => self::GYOSYU[(int) $v['gyosyu']],
        ];
        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $month ? $sheet : $sheet . '(日計)', $rows, $k, $head, $v['tpl'] === '施設利用料金集計表.xlsx', $month);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    private static function ymd(string $s): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!Ymd', $s) ?: new \DateTimeImmutable('today');
    }

    /** 「2025/04」「2025/04/01」を日付にする（現行 CDate(row.Item("年月日"))） */
    private static function date(mixed $v): ?\DateTimeImmutable
    {
        $s = (string) $v;
        if (preg_match('#^(\d{4})/(\d{2})(?:/(\d{2}))?$#', $s, $m) !== 1) {
            return null;
        }

        return \DateTimeImmutable::createFromFormat('!Y-m-d', $m[1] . '-' . $m[2] . '-' . ($m[3] ?? '01')) ?: null;
    }

    /**
     * 現行 AllOutPutShori・HallOutPutShori・NotHallOutPutShori・KaiPageShori
     *   ・改ページは「y > 最大行数 − 1」（設定シート。全体は 28 行・4 段、ホールなどは 27 行・3 段）。ページは「p/全ページ数」
     *   ・明細の行ごとに「**列名」と「公益」「収益」「計」などの見出し。最後の行のあとに合計（使用月は「合計」）
     *   ・最後のページは合計より下の空いた行を消す（現行 RowDelete）
     *
     * @param list<array<string, mixed>> $rows
     * @param array{sql: string, per: int, del: int, sum: list<string>} $k
     * @param array{title: string, kikan: string, kamoku: string} $head
     */
    private function print(string $path, string $sheet, array $rows, array $k, array $head, bool $all, bool $month): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $allp = (int) ceil((count($rows) + 1) / $k['per']);
        $p = 1;
        $y = 0;
        $x->pageStart($sheet);
        $kai = function (array $row) use ($x, &$y, &$p, $max, $sheet, $allp, $head): void {
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->text('**[タイトル]', $head['title']);
                $x->cell('**[発行日]', new \DateTimeImmutable());
                $x->text('**[ページ]', $p . '/' . $allp);
                $x->text('**[科目]', $head['kamoku']);
                $x->text('**[指定期間]', $head['kikan']);
                KanriService::putHeader($x, $row);
            }
        };
        $sum = array_fill_keys($k['sum'], 0);
        $last = [];
        foreach ($rows as $row) {
            $last = $row;
            $kai($row);
            $d = self::date($row['年月日'] ?? '');
            $x->cell('**発行日', new \DateTimeImmutable(), 0, $y);
            $x->cell('**ページ', $p, 0, $y);
            $x->cell('**使用年', $d, 0, $y);
            $x->cell('**使用月', $d, 0, $y);
            $x->cell('**使用日', $d, 0, $y);
            $x->text('**公益', '公益', 0, $y);
            $x->text('**収益', '収益', 0, $y);
            $x->text('**計', '計', 0, $y);
            if ($all) {
                $x->text('**市負担', '市負担', 0, $y);
                $x->cell('**雑収入市負担', 0, 0, $y);
                $x->text('**日計', $month ? '月計' : '日計', 0, $y);
                $x->text('**税1', '5%', 0, $y);
                $x->text('**税2', '8%', 0, $y);
                $x->text('**税計1', '5%計', 0, $y);
                $x->text('**税計2', '8%計', 0, $y);
            }
            KanriService::putRow($x, $row, $y);
            foreach ($k['sum'] as $c) {
                $sum[$c] += (int) ($row[$c] ?? 0);
            }
            $y += $dansu;
        }
        $kai($last);
        $x->text('**使用月', '合計', 0, $y);
        $x->text('**公益', '公益', 0, $y);
        $x->text('**収益', '収益', 0, $y);
        if ($all) {
            $x->text('**日計', '合計', 0, $y);
            $x->text('**市負担', '市負担', 0, $y);
            $x->cell('**雑収入市負担', 0, 0, $y);
        } else {
            $x->text('**計', '計', 0, $y);
        }
        foreach ($sum as $c => $n) {
            $x->cell('**' . $c, $n, 0, $y);
        }
        // 現行 RowDelete(y + 8 + del, per × del − (y + del))：合計より下の空いた行を消す
        $del = $k['per'] * $k['del'] - ($y + $k['del']);
        if ($del > 0) {
            $x->rowDelete('**使用月', $y + $k['del'], $del);
        }
        $x->pageEnd();

        return $x->finish();
    }
}
