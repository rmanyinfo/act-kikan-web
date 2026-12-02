<?php

declare(strict_types=1);

namespace App\Services\Common;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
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
 *
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
 */
class CellReport
{
    private Spreadsheet $book;

    /** @var array<string, Worksheet> 見本（何も書いていないシート） */
    private array $protos = [];

    /** @var array<string, array<string, array{0:int,1:int}>> 見本ごとの「**」の位置 */
    private array $markers = [];

    private ?Worksheet $sheet = null;

    private string $sheetProto = '';

    /** @var array<string, true> 今のページで値を書いたセル */
    private array $filled = [];

    /** @var array<string, int> 見本ごとに作ったページ数（シート名の重なりを避ける） */
    private array $count = [];

    public function __construct(string $templatePath)
    {
        if (! is_file($templatePath)) {
            // 現行：MessageBox.Show(tmpPath & "が存在しません。")
            throw new RuntimeException(basename($templatePath) . 'が存在しません。');
        }
        $this->book = IOFactory::load($templatePath);
        foreach ($this->book->getWorksheetIterator() as $ws) {
            $title = $ws->getTitle();
            $this->protos[$title] = $ws;
            $found = [];
            foreach ($ws->getCoordinates(true) as $coord) {
                $v = $ws->getCell($coord)->getValue();
                if (is_string($v) && str_starts_with($v, '**') && ! isset($found[$v])) {
                    [$col, $row] = Coordinate::coordinateFromString($coord);
                    $found[$v] = [Coordinate::columnIndexFromString($col), (int) $row];
                }
            }
            $this->markers[$title] = $found;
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
        $pos = $this->markers[$this->sheetProto][$name] ?? null;
        if ($this->sheet === null || $pos === null) {
            return; // 現行の VBReport も、無い名前には何もしない
        }
        $cell = $this->sheet->getCell([$pos[0] + $dx, $pos[1] + $dy]);
        if ($value instanceof \DateTimeInterface) {
            $cell->setValue(ExcelDate::PHPToExcel($value));
        } else {
            $cell->setValue($value);
        }
        if ($shrink) {
            $cell->getStyle()->getAlignment()->setShrinkToFit(true)->setWrapText(true);
        }
        $this->filled[$cell->getCoordinate()] = true;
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

    /** ページを閉じる：書かなかった「**」のセルを空にする（現行 .Page.End()） */
    public function pageEnd(): void
    {
        if ($this->sheet === null) {
            return;
        }
        foreach ($this->markers[$this->sheetProto] as [$col, $row]) {
            $coord = Coordinate::stringFromColumnIndex($col) . $row;
            if (! isset($this->filled[$coord])) {
                $v = $this->sheet->getCell($coord)->getValue();
                if (is_string($v) && str_starts_with($v, '**')) {
                    $this->sheet->getCell($coord)->setValue(null);
                }
            }
        }
        $this->sheet = null;
    }

    /** 仕上げ：見本・設定シートを外し、ページのシート名を「見本の名前」「見本の名前(2)」… にする */
    public function finish(): Spreadsheet
    {
        $this->pageEnd();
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
