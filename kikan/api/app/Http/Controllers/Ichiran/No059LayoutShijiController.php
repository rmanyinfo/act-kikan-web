<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Repositories\Ichiran\No059LayoutShijiRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.59 レイアウト指示書（現行 Act.Zuizi.LayoutShiji の FormLayoutShiji「会議室催物予定・指示書」。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no059/init    テンプレートの一覧・テンプレートごとの列・対象年月日と担当者のコンボ
 *   GET  /api/ichiran/no059/list    表示（Shiborikomi：テンプレートで get_kaigi・get_cong・get_kensyu・get_coken）
 *   POST /api/ichiran/no059/output  印刷・Excel・PDF（OutPutShori_LAY・CO4・CO3・KEN・COKEN）・CSV（見出しあり）
 *
 * 2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
 */
class No059LayoutShijiController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.LayoutShiji';

    /**
     * テンプレート → [リソース, 終わりの日（対象年月日の何日あと。0 は使わない）, 書き方]
     *   書き方 LAY：部屋ごとの段（OutPutShori_LAY・COKEN は同じ）、CO：7 日分の欄（CO4・CO3 は同じ）、KEN：2 日分（1 日目は午前・午後・夜間、2 日目は午前）
     */
    private const TPL = [
        '会議室レイアウト指示書.xlsx' => ['get_kaigi', 0, 'LAY'],
        'コングレスセンター催物予定表(A4).xlsx' => ['get_cong', 7, 'CO'],
        'コングレスセンター催物予定表(A3).xlsx' => ['get_cong', 7, 'CO'],
        '研修交流センター予定表.xlsx' => ['get_kensyu', 2, 'KEN'],
        'コングレス+研修予定表.xlsx' => ['get_coken', 0, 'LAY'],
    ];

    /**
     * 午前・午後・夜間：帳票の「**名前」の後ろの字 → 列の後ろの字
     *   （SQL の「AS 予約番号A」は PostgreSQL で小文字の列名「予約番号a」になる。現行の DataTable は大文字・小文字を区別しないので読めていた）
     */
    private const ZONES = ['A' => 'a', 'P' => 'p', 'N' => 'n'];

    public function __construct(
        private readonly No059LayoutShijiRepository $repo,
        private readonly KanriRepository $kanriRepo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);
        $days = array_map(fn ($r) => (string) $r['年月日'], $this->repo->days());
        // 現行：担当者は「コード : 名前」。先頭は空
        $tanto = array_map(fn ($r) => (string) $r['cd'] . ' : ' . (string) ($r['nihong'] ?? ''), $this->repo->tanto());

        // 起動時・テンプレートを選び直したあとの列は、テンプレートの SQL の列（現行 FormKanri。行は WHERE 0 = 1 で 0 件）
        return response()->json(['templates' => $t, 'cols' => $this->kanriRepo->columnsAll(self::PROGRAM, $t), 'days' => $days, 'tanto' => $tanto]);
    }

    /** 現行 Shiborikomi：テンプレートのリソースの「@siyoub」（終わりは対象年月日の 7 日あと・2 日あと） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'ymd' => ['required', 'date_format:Ymd']]);
        $t = self::TPL[$v['tpl']] ?? null;
        if ($t === null) {
            // 現行は SQL が空になり、エラーになる
            throw new KikanMessageException('エラー', 'テンプレート「' . $v['tpl'] . '」の読み方がありません');
        }
        $s = \DateTimeImmutable::createFromFormat('!Ymd', $v['ymd']);
        $e = $t[1] > 0 ? (int) $s->modify('+' . $t[1] . ' days')->format('Ymd') : 0;

        // 表を絞る日の終わり（1 日だけのリソースは次の日）
        $we = (int) $s->modify('+' . max(1, $t[1]) . ' days')->format('Ymd');

        return response()->json(['rows' => $this->repo->read($t[0], (int) $v['ymd'], $e, $we)]);
    }

    /** 現行 OutPutButtons → OutPutShori_LAY・CO4・CO3・KEN・COKEN */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            // 見出しの対象日・担当者は出力したときのコンボの値（現行どおり）
            'ymd' => ['required', 'date_format:Ymd'], 'tanto' => ['nullable', 'string', 'max:100'],
        ]);
        $t = self::TPL[$v['tpl']] ?? null;
        if ($t === null) {
            // 現行の OutPutButtons は、どのテンプレートでもなければ何もしない
            throw new KikanMessageException('エラー', 'テンプレート「' . $v['tpl'] . '」の書き方がありません');
        }
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            return $this->report->csvResponse($rows, $sheet, true);
        }

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $t[2], $v['ymd'], (string) ($v['tanto'] ?? ''));
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 OutPutShori_LAY・CO4・CO3・KEN・COKEN・KaiPageShori
     *   ・1 ページ（KaiPageShori はいつも y = 0 で呼ばれるので改ページしない）。行ごとに見出し（**[列名] など）
     *   ・部屋が次の行と変わる行（その部屋の最後の行）で書く。書く段は「(行の番号 − 1) × 段数」
     *     （行の番号は LAY は 1 行目から、CO・KEN は日が変わると 1 に戻る）
     *   ・LAY・CO：予約番号があれば予約番号・主催者（段階 9 は催物名）・時刻（打合せ日が 0 なら担当者名）
     *   ・CO：欄の番号は対象年月日から何日目か（現行は yyyyMMdd の数の引き算で、月をまたぐ日が出なかった。確認事項 No.76 で直した）
     *   ・KEN：1 日目は主催者 A・P・N と **日付、2 日目からは午前だけ「**主催者AA」
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $kind, string $ymd, string $tanto): Spreadsheet
    {
        $x = new CellReport($path);
        $dansu = $x->var('**段数', 1);
        $base = (int) $ymd;
        $now = new \DateTimeImmutable();
        $x->pageStart($sheet);
        if ($kind === 'LAY') {
            $x->cell('**対象日', self::day($base));
            $x->cell('**印刷日', $now);
            // 現行 cmbtanto.Text.Substring(8)：「コード（5 桁） : 」の後ろ
            $x->text('**担当者', $tanto !== '' ? '担当：' . mb_substr($tanto, 8) : '担当：' . str_repeat('　', 8));
        } elseif ($kind === 'CO') {
            $x->cell('**対象日', self::day($base));
            $x->cell('**印刷日', $now);
            $x->text('**担当者', $tanto !== '' ? mb_substr($tanto, 8) : '');
        }
        $heya = 1;
        $key = $base;
        $line = 0;
        $n = count($rows);
        foreach ($rows as $i => $row) {
            if ($kind !== 'LAY' && $key !== (int) ($row['使用日'] ?? 0)) {
                $key = (int) ($row['使用日'] ?? 0);
                $heya = 1;
                $line = 1;
            }
            $this->head($x, $row, $ymd);
            // 部屋が次の行と変わる（最後の行も）
            $last = $i === $n - 1 || ($row['部屋'] ?? null) !== ($rows[$i + 1]['部屋'] ?? null);
            if ($last) {
                $dy = ($heya - 1) * $dansu;
                if ($kind === 'KEN') {
                    $this->ken($x, $row, $line, $dy);
                } else {
                    $suffix = '';
                    if ($kind === 'CO') {
                        $use = (int) ($row['使用日'] ?? 0);
                        // 欄の番号＝対象年月日から何日目か（2026-12-09 ふるやさん決定・太田さん確認事項 No.76 のおすすめ B）。
                        // 現行との違い：現行は yyyyMMdd の数の引き算（使用日 − 対象年月日 + 1）なので、月をまたぐ日は
                        // 番号が飛んで（例：1201 − 1128 + 1 = 74）欄が無く、帳票に出なかった。日付の差で数えるので月をまたいでも出る
                        $d = self::day($use);
                        $b = self::day($base);
                        $suffix = (string) ($d !== null && $b !== null ? (int) $b->diff($d)->format('%r%a') + 1 : $use - $base + 1);
                        $x->cell('**日付' . $suffix, $d);
                        $x->text('**曜日' . $suffix, $d === null ? '' : self::youbi($d));
                    }
                    foreach (self::ZONES as $z => $c) {
                        $this->zone($x, $row, $z, $c, $suffix, $dy);
                    }
                }
            }
            $heya++;
        }
        $x->pageEnd();

        return $x->finish();
    }

    /** LAY・CO：午前・午後・夜間のひとつ（現行 strYoyakuA・strSyusaiA・strJikokuA …） */
    private function zone(CellReport $x, array $row, string $z, string $c, string $suffix, int $dy): void
    {
        // 現行：予約番号が 0 なら書かない
        $yoyaku = (int) ($row['予約番号' . $c] ?? 0);
        if ($yoyaku === 0) {
            return;
        }
        $x->text('**予約番号' . $z . $suffix, (string) $row['予約番号' . $c], 0, $dy);
        if ((string) ($row['段階' . $c] ?? '') === '9') {
            $x->text('**主催者' . $z . $suffix, (string) ($row['催物' . $c] ?? ''), 0, $dy);

            return;
        }
        $x->text('**主催者' . $z . $suffix, (string) ($row['主催者名' . $c] ?? ''), 0, $dy);
        // 打合せ日（chgsib）が 0（空も 0）なら担当者名、ほかは時刻
        $uch = $row['打合' . $c] ?? null;
        $uch = $uch === null ? '0' : (string) $uch;
        $x->text('**時刻' . $z . $suffix, $uch !== '0' ? self::jikoku($row, $c) : (string) ($row['担当者名' . $c] ?? ''), 0, $dy);
    }

    /** KEN：1 日目（$line = 0）は A・P・N と **日付、2 日目からは A だけ「**主催者AA」 */
    private function ken(CellReport $x, array $row, int $line, int $dy): void
    {
        $name = fn (string $c) => (string) ($row['段階' . $c] ?? '') === '9' ? (string) ($row['催物' . $c] ?? '') : (string) ($row['主催者名' . $c] ?? '');
        if ($line === 0) {
            $x->cell('**日付', self::day((int) ($row['使用日'] ?? 0)));
            foreach (self::ZONES as $z => $c) {
                $x->text('**主催者' . $z, $name($c), 0, $dy);
            }
        } else {
            $x->text('**主催者AA', $name('a'), 0, $dy);
        }
    }

    /**
     * 現行の時刻「HH:mm～HH:mm」：始めは準備開始（0・空なら開始）、終わりは撤去終了（0・空なら終了）。開始が空なら空
     */
    private static function jikoku(array $row, string $z): string
    {
        if (($row['開始' . $z] ?? null) === null) {
            return '';
        }
        $j = (int) ($row['準備開始' . $z] ?? 0);
        $t = (int) ($row['撤去終了' . $z] ?? 0);
        $s = $j === 0 ? (int) $row['開始' . $z] : $j;
        $e = $t === 0 ? (int) ($row['終了' . $z] ?? 0) : $t;
        $f = fn (int $v) => substr(sprintf('%04d', $v), 0, 2) . ':' . substr(sprintf('%04d', $v), 2, 2);

        return $f($s) . '～' . $f($e);
    }

    /** 現行 KaiPageShori（y = 0 で呼ばれる）：日・曜日の欄（このテンプレートには無い）と見出し */
    private function head(CellReport $x, array $row, string $ymd): void
    {
        $y = (int) substr($ymd, 0, 4);
        $m = (int) substr($ymd, 4, 2);
        $days = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
        for ($i = 1; $i <= $days; $i++) {
            $x->cell('**日', $i, 0, ($i - 1) * 4);
            $x->text('**曜日', '(' . self::youbi(new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $i))) . ')', 0, ($i - 1) * 4);
        }
        $x->cell('**[発行日]', new \DateTimeImmutable());
        $x->cell('**[ページ]', 1);
        $x->text('**[年]', substr($ymd, 0, 4) . '年');
        $x->text('**[月]', substr($ymd, 4, 2) . '月');
        KanriService::putHeader($x, $row);
    }

    private static function youbi(\DateTimeInterface $d): string
    {
        return ['日', '月', '火', '水', '木', '金', '土'][(int) $d->format('w')];
    }

    /** 年月日（20250401）を日付にする（現行 CDate(Format(CInt(v), "0000/00/00"))） */
    private static function day(int $v): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $v));

        return $d === false ? null : $d;
    }
}
