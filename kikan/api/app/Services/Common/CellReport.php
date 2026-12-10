<?php

declare(strict_types=1);

namespace App\Services\Common;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * セル単位で書く帳票（現行 AdvanceSoftware.VBReport8.CellReport の使い方を再現する）
 *
 *   現行：.Page.Start("請求書３割", "1") → .Cell("**請求番号").Value = … → .Cell("**金額", 0, y).Value = … → .Page.End()
 *   Web版：pageStart('請求書３割') → cell('**請求番号', …) → cell('**金額', …, 0, $y) → pageEnd()
 *
 *   ・テンプレートのシートを見本にして、pageStart のたびに写しを作る（同じ見本を何度使ってもよい）
 *   ・「**名前」のセルの位置を基準に、dx・dy ずらして書く
 *   ・書かなかった「**」のセルは pageEnd で空にする（VBReport と同じ）
 *   ・「設定」シートの値は var('**明細最大行数1') で読む（VarCheck・GetVarNamePos・Pos(x, y+1)）
 *   ・最後に見本のシートと設定シートを外す
 *   ・同じシートに同じ「**名前」が2つ以上あるときは、全部に書く（鍵使用書の **予約番号枝番 は上と下の2か所）
 *   ・font('**名前', 9) で文字の大きさを変える（現行 .Cell(name).Attr.FontPoint）
 *
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」同じ名前の全部に書く・文字の大きさ・使っていない列の書式を外す を追加
 */
class CellReport
{
    private Spreadsheet $book;

    /** @var array<string, Worksheet> 見本（何も書いていないシート） */
    private array $protos = [];

    /** @var array<string, array<string, array{0:int,1:int}>> 見本ごとの「**」の位置（最初の1つ） */
    private array $markers = [];

    /** @var array<string, array<string, list<array{0:int,1:int}>>> 見本ごとの「**」の位置（同じ名前が2つ以上あるとき、全部） */
    private array $markersAll = [];

    private ?Worksheet $sheet = null;

    private string $sheetProto = '';

    /** @var array<string, true> 今のページで値を書いたセル */
    private array $filled = [];

    /** @var array<string, int> 見本ごとに作ったページ数（シート名の重なりを避ける） */
    private array $count = [];

    /**
     * 印刷用の HTML をページごとに作るとき（streamHtml）の、できたページの HTML。null は今までどおり（全部のページをブックに残す）
     *
     * 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：No.31 イベント一覧表の 1 か月分（76 ページ）で、ページの写し（1 ページ 約 5MB）が
     * 全部メモリに残り、そのあと HTML を作るところで 512M を超えていた。印刷用はページを閉じたらすぐ HTML にして写しを捨てる
     *
     * @var list<string>|null
     */
    private ?array $htmlPages = null;

    private string $htmlHead = '';

    /** @var array<string, true> 頭（または前のページ）に書いた CSS の名前 */
    private array $htmlCss = [];

    private static bool $streamNext = false;

    /** セルを置いておく場所（書き終わったページのセルを小さくする。2026/12/07 No.31 のひと月分の Excel がメモリの上限を超えていたため） */
    private CompactCellCache $cells;

    /** @var \WeakMap<Spreadsheet, string>|null */
    private static ?\WeakMap $streamed = null;

    public function __construct(string $templatePath)
    {
        if (! is_file($templatePath)) {
            // 現行：MessageBox.Show(tmpPath & "が存在しません。")
            throw new RuntimeException(basename($templatePath) . 'が存在しません。');
        }
        // 2026/12/07 太田さん回答 No.103（Excel はひと月まで）：ひと月分が出るように、セルを CompactCellCache に置く（このブックだけ。ほかの Excel は今までどおり）
        $this->cells = new CompactCellCache();
        $prevCache = Settings::getCache();
        Settings::setCache($this->cells);
        try {
            $this->book = IOFactory::load($templatePath);
        } finally {
            Settings::setCache($prevCache);
        }
        foreach ($this->book->getWorksheetIterator() as $ws) {
            // 2026-12-04 値から大きく離れた書式だけのセルを外す（No.58 のテンプレートで印刷用の HTML が作れなかった）
            ReportService::dropFarCells($ws);
            // 使っていない列の書式（XFD まで）を外す。ページを作るたびに複製されて重くなるため（ReportService と同じ）
            ReportService::trimColumns($ws, true);
            $title = $ws->getTitle();
            $this->protos[$title] = $ws;
            $found = [];
            $all = [];
            foreach ($ws->getCoordinates(true) as $coord) {
                $v = $ws->getCell($coord)->getValue();
                if ($v instanceof RichText) {
                    // 書式つきの文字（一部だけ色や大きさが違う）の「**名前」も名前として読む（予約詳細枝番情報一覧の **[利用終了日]）2026-12-03
                    $v = $v->getPlainText();
                }
                if (is_string($v) && str_starts_with($v, '**')) {
                    [$col, $row] = Coordinate::coordinateFromString($coord);
                    $pos = [Coordinate::columnIndexFromString($col), (int) $row];
                    $found[$v] ??= $pos;
                    $all[$v][] = $pos;
                }
            }
            $this->markers[$title] = $found;
            $this->markersAll[$title] = $all;
        }
        $this->cells->compact();
        if (self::$streamNext) {
            self::$streamNext = false;
            $this->htmlPages = [];
        }
    }

    /** 設定シートの「**名前」の1つ下の値（現行 VarCheck → Pos(X, Y+1)）。無い・数でなければ $default */
    public function var(string $name, int $default, string $sheet = '設定'): int
    {
        $pos = $this->markers[$sheet][$name] ?? null;
        if ($pos === null) {
            return $default;
        }
        $v = $this->protos[$sheet]->getCell([$pos[0], $pos[1] + 1])->getValue();

        return is_numeric($v) ? (int) $v : $default;
    }

    public function pageStart(string $proto): void
    {
        if (! isset($this->protos[$proto])) {
            throw new RuntimeException("テンプレートにシート「{$proto}」がありません");
        }
        $this->pageEnd();
        $n = ($this->count[$proto] ?? 0) + 1;
        $this->count[$proto] = $n;
        $ws = clone $this->protos[$proto];
        $ws->setTitle(mb_substr($proto, 0, 24) . '_p' . (count($this->count) * 1000 + $n));
        $this->book->addSheet($ws);
        $this->sheet = $ws;
        $this->sheetProto = $proto;
        $this->filled = [];
    }

    /**
     * テンプレートの書式の文字を置き換える（ページを作る前に呼ぶ。作ったページはこの書式で出る）。
     * 2026/12/07 太田さん回答 No.102（催物予定表の「平成」を令和に）で足した
     */
    public function replaceFormat(string $from, string $to): void
    {
        foreach ($this->book->getCellXfCollection() as $xf) {
            $nf = $xf->getNumberFormat();
            if (str_contains($nf->getFormatCode(), $from)) {
                $nf->setFormatCode(str_replace($from, $to, $nf->getFormatCode()));
            }
        }
    }

    /** 今のページにその「**名前」があるか */
    public function has(string $name): bool
    {
        return isset($this->markers[$this->sheetProto][$name]);
    }

    /**
     * 「**名前」のセルから dx・dy ずらしたセルに書く（現行 .Cell(name, dx, dy).Value = value）
     *   DateTimeInterface は日付として書く。null は書かない（空のまま）
     */
    public function cell(string $name, mixed $value, int $dx = 0, int $dy = 0, bool $shrink = false): void
    {
        if ($this->sheet === null || ! isset($this->markers[$this->sheetProto][$name])) {
            return; // 現行の VBReport も、無い名前には何もしない
        }
        foreach ($this->markersAll[$this->sheetProto][$name] as $pos) {
            $cell = $this->sheet->getCell([$pos[0] + $dx, $pos[1] + $dy]);
            if ($value instanceof \DateTimeInterface) {
                $cell->setValue(ExcelDate::PHPToExcel($value));
                // 2026-12-04 古屋さん依頼「残りの帳票を出して確かめる」：書式が「標準」のセルに日付を入れると、Excel は日付の形（yyyy/m/d）にする。
                // 前は日付の番号（46332）のまま出て、サポートサービス確認書の変更期限が「6332」に見えていた
                if ($cell->getStyle()->getNumberFormat()->getFormatCode() === \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_GENERAL) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode($value->format('His') === '000000' ? 'yyyy/m/d' : 'yyyy/m/d h:mm');
                }
            } else {
                // 2026-12-09 太田さんの動作検証（予約詳細の打合せ「不要な改行が多い」）：DB の改行は CR+LF（現行の画面で入れたもの）。
                // そのまま書くと Excel は CR と LF を 2 つの改行にして、行の間が 1 行ずつ空いていた。LF だけにする（現行の帳票と同じ見え方）
                $cell->setValue(is_string($value) ? str_replace("\r\n", "\n", $value) : $value);
                self::wrapIfMultiline($cell, $value);
            }
            if ($shrink) {
                $cell->getStyle()->getAlignment()->setShrinkToFit(true)->setWrapText(true);
            }
            $this->filled[$cell->getCoordinate()] = true;
        }
    }

    /**
     * 「**名前」のセルに文字として書く（数字の文字も数にしない。現行で文字の値を書いていた帳票用）
     * 2026-12-03 古屋さん依頼「予約の残り No.13 予約変更履歴」
     */
    public function text(string $name, ?string $value, int $dx = 0, int $dy = 0): void
    {
        if ($this->sheet === null || ! isset($this->markers[$this->sheetProto][$name])) {
            return;
        }
        foreach ($this->markersAll[$this->sheetProto][$name] as $pos) {
            $cell = $this->sheet->getCell([$pos[0] + $dx, $pos[1] + $dy]);
            $cell->setValueExplicit(str_replace("\r\n", "\n", $value ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING); // CR+LF は LF に（cell と同じ）
            self::wrapIfMultiline($cell, $value);
            $this->filled[$cell->getCoordinate()] = true;
        }
    }

    /**
     * 改行の入った文字を書いたセルは「折り返して全体を表示」にする。
     * 前は Excel で開くと 1 行のまま見え、セルをダブルクリックすると 2 段になった（現行の帳票は開いたときから 2 段）。
     * 2026-12-10 太田さんの動作検証（予約詳細の鍵使用書「請求額（予定）」）
     */
    private static function wrapIfMultiline(\PhpOffice\PhpSpreadsheet\Cell\Cell $cell, mixed $value): void
    {
        if (is_string($value) && str_contains($value, "\n") && ! $cell->getStyle()->getAlignment()->getWrapText()) {
            $cell->getStyle()->getAlignment()->setWrapText(true);
        }
    }

    /** 「**名前」のセルの文字の大きさ（ポイント）を変える（現行 .Cell(name).Attr.FontPoint = pt） */
    public function font(string $name, float $pt, int $dx = 0, int $dy = 0): void
    {
        if ($this->sheet === null || ! isset($this->markers[$this->sheetProto][$name])) {
            return;
        }
        foreach ($this->markersAll[$this->sheetProto][$name] as $pos) {
            $this->sheet->getCell([$pos[0] + $dx, $pos[1] + $dy])->getStyle()->getFont()->setSize($pt);
        }
    }

    /** 「**名前」のセルに画像を置く（現行 .Cell(name).Drawing.AddImage(path, 幅, 高さ)。幅・高さは mm） */
    public function image(string $name, string $path, float $widthMm, float $heightMm): void
    {
        $pos = $this->markers[$this->sheetProto][$name] ?? null;
        if ($this->sheet === null || $pos === null) {
            return;
        }
        $coord = Coordinate::stringFromColumnIndex($pos[0]) . $pos[1];
        $d = new Drawing();
        $d->setPath($path);
        $d->setCoordinates($coord);
        $d->setResizeProportional(false);
        // mm → px（96dpi）
        $d->setWidth((int) round($widthMm / 25.4 * 96));
        $d->setHeight((int) round($heightMm / 25.4 * 96));
        $d->setWorksheet($this->sheet);
        $this->sheet->getCell($coord)->setValue(null);
        $this->filled[$coord] = true;
    }

    /**
     * 「**名前」の行から dy ずらした行の書式（罫線・結合・行の高さ）を、その下の行に写す（現行 .RowCopy(元の行, 先の行)）
     * 値は写さない（明細の行を1行ずつ増やすときに使う）。
     * 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」：その他使用料チェック表
     */
    public function rowCopy(string $name, int $fromDy, int $toDy): void
    {
        $pos = $this->markers[$this->sheetProto][$name] ?? null;
        if ($this->sheet === null || $pos === null) {
            return;
        }
        $ws = $this->sheet;
        $src = $pos[1] + $fromDy;
        $dst = $pos[1] + $toDy;
        // セルのある最後の列まで（getHighestColumn は外した列の幅（XFD まで）も数えるため、16,000 列ぶん作って重くなる）2026-12-04
        $maxCol = Coordinate::columnIndexFromString($ws->getCellCollection()->getHighestColumn());
        for ($c = 1; $c <= $maxCol; $c++) {
            $xf = $ws->getCell([$c, $src])->getXfIndex();
            $ws->getCell([$c, $dst])->setXfIndex($xf);
        }
        foreach ($ws->getMergeCells() as $range) {
            [$a, $b] = Coordinate::rangeBoundaries($range);
            // rangeBoundaries の行は文字（"4"）で返るので数にして比べる（=== のままだと一致せず、結合を写していなかった：
            // 使用料収入チェック表など、明細の 2 行目から結合が無く、1 列ぶんに縮んで小さい字になっていた）2026-12-04 古屋さん依頼「横にらみ全体直して」
            if ((int) $a[1] === $src && (int) $b[1] === $src) {
                $range2 = Coordinate::stringFromColumnIndex((int) $a[0]) . $dst . ':' . Coordinate::stringFromColumnIndex((int) $b[0]) . $dst;
                if (! isset($ws->getMergeCells()[$range2])) {
                    $ws->mergeCells($range2);
                }
            }
        }
        $h = $ws->getRowDimension($src)->getRowHeight();
        $ws->getRowDimension($dst)->setRowHeight($h);
    }

    /**
     * 「**名前」の行から dy ずらした行を消す（現行 .RowDelete(行)。下の行は1つ上に詰まる）
     * 明細の下に余分に写した罫線の行を消すのに使う。消した行より下に「**」があるシートでは使わない（位置がずれるため）。
     * 2026-12-04 古屋さん依頼「お金：No.29 入金確定」：入金日計表
     */
    public function rowDelete(string $name, int $dy, int $count = 1): void
    {
        $pos = $this->markers[$this->sheetProto][$name] ?? null;
        if ($this->sheet === null || $pos === null) {
            return;
        }
        // count：消す行の数（現行 .RowDelete(行1, 行2) は 2 行。2026-12-04 古屋さん依頼「お金：No.30 収入確定」使用料収入チェック表）
        $this->sheet->removeRow($pos[1] + $dy, $count);
    }

    /** ページを閉じる：書かなかった「**」のセルを空にする（現行 .Page.End()） */
    public function pageEnd(): void
    {
        if ($this->sheet === null) {
            return;
        }
        foreach ($this->markersAll[$this->sheetProto] as $list) {
            foreach ($list as [$col, $row]) {
                $coord = Coordinate::stringFromColumnIndex($col) . $row;
                if (! isset($this->filled[$coord])) {
                    $v = $this->sheet->getCell($coord)->getValue();
                    $v = $v instanceof RichText ? $v->getPlainText() : $v;
                    if (is_string($v) && str_starts_with($v, '**')) {
                        $this->sheet->getCell($coord)->setValue(null);
                    }
                }
            }
        }
        if ($this->htmlPages !== null) {
            $this->flushHtml($this->sheet);
        }
        // 書き終わったページのセルを小さくする（2026/12/07）
        $this->cells->compact();
        $this->sheet = null;
    }

    /**
     * 次に作る CellReport を、印刷用の HTML をページごとに作るようにする（帳票の output で、印刷・PDF のとき print の前に呼ぶ）。
     * そのときの finish() は、ページを外したブックを返し、HTML は KanriService::output がそのまま返す（streamedHtml）。
     * 1 回作ったら元に戻る
     */
    public static function streamHtmlFor(bool $on): void
    {
        self::$streamNext = $on;
    }

    /** streamHtmlFor で作ったブックの印刷用の HTML（無ければ null） */
    public static function streamedHtml(Spreadsheet $book): ?string
    {
        return self::$streamed[$book] ?? null;
    }

    /** 閉じたページを HTML にして、ブックから外す（見本のシートは残す。どのページも同じ位置に入るので、列の幅などの CSS は最初のページのものを使える） */
    private function flushHtml(Worksheet $ws): void
    {
        $idx = $this->book->getIndex($ws);
        $this->book->setActiveSheetIndex($idx);
        $w = new JpHtml($this->book, $ws);
        $w->setSheetIndex($idx);
        $w->setEmbedImages(true);
        if ($this->htmlPages === []) {
            // タイトルはページの名前の「_p…」を外したもの（finish で付ける名前と同じ）
            $this->htmlHead = (string) preg_replace('~(<title>[^<]*?)_p\d+(</title>)~u', '$1$2', $w->generateHTMLHeader(true));
        }
        $k = count((array) $this->htmlPages);
        // ページごとの列の幅・行の高さ（table.sheetN …）は、そのページの番号に付け替えてページの前に書く（行を消した・写したページでも合うように）
        // ほかの CSS（セルの書式 td.styleN など）は、頭に書いたもの以外（あとのページで増えた書式）だけを書く
        $css = '';
        $first = $k === 0;
        foreach ($w->buildCSS(false) as $sel => $props) {
            $sel = (string) $sel;
            $rule = ' { ' . implode('; ', array_map(static fn ($p, $v) => "{$p}:{$v}", array_keys($props), $props)) . " }\n";
            if (str_starts_with($sel, "table.sheet{$idx} ") || $sel === "table.sheet{$idx}") {
                $css .= 'table.sheetp' . $k . substr($sel, strlen("table.sheet{$idx}")) . $rule;
            } elseif (! isset($this->htmlCss[$sel])) {
                $this->htmlCss[$sel] = true;
                if (! $first) {
                    $css .= $sel . $rule;
                }
            }
        }
        // id はページの番号に、用紙の設定（@page）は最初のページのもの（page0）に
        $body = str_replace(["id='sheet{$idx}'", "class='sheet{$idx}", "page: page{$idx}"], ["id='sheet{$k}'", "class='sheetp{$k}", 'page: page0'], $w->generateSheetData());
        // <style> は div の中に入れる（ページ送りは「div + div」で決まるので、div の間に置かない）
        if ($css !== '') {
            $body = (string) preg_replace("~^(<div style='page: page0'>\\R)~", '$1<style type="text/css">' . "\n" . str_replace('$', '\$', $css) . "</style>\n", $body, 1);
        }
        $this->htmlPages[] = $body;
        unset($w);
        $this->book->removeSheetByIndex($idx);
        $ws->disconnectCells();
        gc_collect_cycles();
    }

    /** streamHtmlFor のとき：全部のページの印刷用の HTML */
    private function html(): string
    {
        $this->pageEnd();
        if ($this->htmlPages === null || $this->htmlPages === []) {
            throw new RuntimeException('出力するページがありません');
        }

        return $this->htmlHead . implode('', $this->htmlPages) . "  </body>\n</html>\n";
    }

    /** 仕上げ：見本・設定シートを外し、ページのシート名を「見本の名前」「見本の名前(2)」… にする */
    public function finish(): Spreadsheet
    {
        $this->pageEnd();
        if ($this->htmlPages !== null) {
            self::$streamed ??= new \WeakMap();
            self::$streamed[$this->book] = $this->html();

            return $this->book;
        }
        foreach ($this->protos as $ws) {
            $this->book->removeSheetByIndex($this->book->getIndex($ws));
        }
        if ($this->book->getSheetCount() === 0) {
            throw new RuntimeException('出力するページがありません');
        }
        $seen = [];
        foreach ($this->book->getWorksheetIterator() as $ws) {
            $base = preg_replace('/_p\d+$/u', '', $ws->getTitle());
            $seen[$base] = ($seen[$base] ?? 0) + 1;
            $title = $seen[$base] === 1 ? $base : mb_substr($base, 0, 31 - mb_strlen("({$seen[$base]})")) . "({$seen[$base]})";
            $ws->setTitle($title, false);
        }
        $this->book->setActiveSheetIndex(0);

        return $this->book;
    }
}
