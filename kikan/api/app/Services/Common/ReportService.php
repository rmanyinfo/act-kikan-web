<?php

declare(strict_types=1);

namespace App\Services\Common;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 帳票出力の共通部品（現行 Act.Common.Report.OutPutShori の再現）
 *
 * 現行のテンプレート（xls / xlsx）の決まりをそのまま使う：
 *   ・「設定」シート
 *       **最大行数 の1つ下のセル … 1ページ（1エリア）に入れる明細の行数
 *       **段数     の1つ下のセル … 明細1件が使う行数（次の明細は何行下に書くか）
 *       **CommandText / **Sort    … 一覧画面（FormKanri）で使う SQL と並び順（このクラスでは使わない）
 *   ・帳票シート（テンプレートのファイル名と同じ名前のシート）
 *       **[列名]   … 見出し。ページ（エリア）の最初の行の値を書く
 *       **列名     … 明細。1件目はこのセル、2件目以降は「段数」ずつ下へ
 *       **[発行日] / **[ページ] / **発行日 / **ページ … 発行日時とページ番号
 *       **area_1, **area_2 … 同じシートの中の2つ目以降のエリア（列名の後ろに _1, _2 を付けたセルを使う）
 *   ・値の入っていない「**」のセルは空にする（VBReport と同じ）
 *   ・日付として読めて「/」を含む値は、日付として書く（現行の IsDate かつ "/" を含む判定）
 *
 * Web版の出力：
 *   ・Excel … xlsx でダウンロード（現行も ver2013 = xlsx で保存）
 *   ・印刷/プレビュー … 差し込んだ結果を HTML にしてブラウザで開き、ブラウザの印刷を使う
 *   ・CSV … 現行と同じ Shift_JIS、文字列は "" で囲む、日付は yyyyMMdd、NULL は空
 *   ・PDF … 方式は検討中（docs/共通部品_計画.md）
 *
 * 2026-12-01 古屋さん依頼「共通部品②」
 */
class ReportService
{
    /** 設定シートの名前（現行テンプレート共通） */
    private const SETTING_SHEET = '設定';

    /**
     * テンプレートに行を差し込む
     *
     * @param string                          $templatePath テンプレートのファイル
     * @param list<array<string, mixed>>      $rows         差し込む行（キーは列名＝テンプレートの「**列名」）
     */
    public function fill(string $templatePath, array $rows): Spreadsheet
    {
        if (! is_file($templatePath)) {
            // 現行：MsgBox(vstrTemplatePath & "が存在しません")
            throw new RuntimeException(basename($templatePath) . 'が存在しません');
        }

        $book = IOFactory::load($templatePath);
        foreach ($book->getWorksheetIterator() as $ws) {
            self::trimColumns($ws);
        }
        $sheetName = pathinfo($templatePath, PATHINFO_FILENAME);

        // 設定シートから「最大行数」「段数」を読む（現行と同じく、無ければ 0 と 1）
        $maxMeisai = 0;
        $dansu = 1;
        $setting = $book->getSheetByName(self::SETTING_SHEET);
        if ($setting !== null) {
            $markers = $this->markers($setting);
            $maxMeisai = (int) $this->below($setting, $markers['**最大行数'] ?? null, 0);
            $dansu = max(1, (int) $this->below($setting, $markers['**段数'] ?? null, 1));
        }

        $base = $book->getSheetByName($sheetName) ?? $this->firstReportSheet($book);
        $template = clone $base;               // 2ページ目以降の元にする（何も書いていない状態）
        $markers = $this->markers($base);

        $page = 1;
        $area = 0;
        $y = 0;
        $sheet = $base;
        $filled = [];                          // そのシートで値を書いたセル（書かなかった ** を消すため）
        $now = new \DateTimeImmutable('now');

        foreach ($rows as $row) {
            // 改頁（現行：If y > 0 And (y > maxMeisaiCnt - 1)）
            if ($y > 0 && $y > $maxMeisai - 1) {
                $area++;
                $y = 0;
            }
            if ($area > 0 && ! isset($markers['**area_' . $area])) {
                $this->clearMarkers($sheet, $markers, $filled);
                $page++;
                $sheet = clone $template;
                $sheet->setTitle($this->pageTitle($sheetName, $page));
                $book->addSheet($sheet);
                $filled = [];
                $area = 0;
            }
            $suffix = $area === 0 ? '' : '_' . $area;

            // 見出し（ページ・エリアの最初の行だけ）
            if ($y === 0) {
                $this->put($sheet, $markers, "**[発行日]{$suffix}", 0, $now, $filled);
                $this->put($sheet, $markers, "**[ページ]{$suffix}", 0, $page, $filled);
                foreach ($row as $col => $val) {
                    $this->put($sheet, $markers, "**[{$col}]{$suffix}", 0, $val, $filled);
                }
            }

            // 明細
            $this->put($sheet, $markers, "**発行日{$suffix}", $y, $now, $filled);
            $this->put($sheet, $markers, "**ページ{$suffix}", $y, $page, $filled);
            foreach ($row as $col => $val) {
                $this->put($sheet, $markers, "**{$col}{$suffix}", $y, $val, $filled);
            }

            $y += $dansu;
        }
        $this->clearMarkers($sheet, $markers, $filled);

        // 設定シートには SQL が書かれているので、出力には含めない（現行 VBReport の出力では帳票シートだけになる想定。要確認）
        if ($setting !== null) {
            $book->removeSheetByIndex($book->getIndex($setting));
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** Excel（xlsx）でダウンロードさせる */
    public function xlsxResponse(Spreadsheet $book, string $fileName): StreamedResponse
    {
        return $this->stream(fn () => (new Xlsx($book))->save('php://output'), $fileName . '.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /**
     * 印刷・プレビュー用に HTML で返す（ブラウザの印刷で紙に出す）
     *
     * $excelLike = true のとき、Excel の見え方に近づける CSS を足す（2026-12-03 No.8・No.11 区切り6 で追加）：
     *   ・「折り返して全体を表示」でないセルは折り返さず、右の空いたセルにはみ出して見せる（Excel と同じ）
     *   ・折り返すセルは改行もそのまま
     *   ・列の幅はテンプレートどおりに固定（はみ出した文字で列が広がらない）
     * 鍵使用書のように、結合していないセルに長い文を書いているテンプレートで、文字が縦に1字ずつ並んでしまうのを防ぐ。
     * 既にある帳票（一覧表など）は見え方を変えないよう、使う帳票だけ true にする。
     */
    public function htmlResponse(Spreadsheet $book, bool $excelLike = false): StreamedResponse
    {
        return response()->stream(function () use ($book, $excelLike) {
            $w = new JpHtml($book);
            $w->writeAllSheets();
            if ($excelLike) {
                $css = self::excelLikeCss($book);
                $w->setEditHtmlCallback(static fn (string $html): string => preg_replace('~</head>~i', $css . '</head>', $html, 1) ?? $html);
            }
            $w->save('php://output');
        }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Excel の見え方に近づける CSS（htmlResponse の $excelLike）
     *
     *   ・ページ（シート）ごとに、用紙（A4・A5、縦・横）の余白の内側の幅に収まるよう縮める（高さは縮めない。長いシートはブラウザが次の紙に送る）。
     *     HTML の列幅は Excel より広く出るため、そのままだと用紙からはみ出す
     */
    public static function excelLikeCss(Spreadsheet $book): string
    {
        $css = "<style>\n  table { table-layout: fixed }\n  td { white-space: nowrap; overflow: visible }\n";
        foreach ($book->getCellXfCollection() as $i => $xf) {
            if ($xf->getAlignment()->getWrapText()) {
                $css .= "  td.style{$i} { white-space: pre-wrap; overflow: hidden }\n";
            } elseif ($xf->getAlignment()->getShrinkToFit()) {
                // 2026-12-04 古屋さん依頼「残りの帳票を出して確かめる」：縮小して全体を表示のセルは折り返さない（Excel は 1 行のまま字を小さくする）。
                // 前は折り返しと同じに扱い、変更取消申込書の発行日「2026年12月4日」が 2 行になって切れていた。字を小さくするのは JpHtml の印刷前の処理
                $css .= "  td.style{$i} { white-space: pre; overflow: hidden }\n";
            }
        }
        // 用紙の大きさ（インチ）。9＝A4、11＝A5、それ以外は A4 とみなす
        $papers = [9 => [8.27, 11.69], 11 => [5.83, 8.27]];
        $pages = [];
        foreach ($book->getWorksheetIterator() as $n => $ws) {
            $ps = $ws->getPageSetup();
            $m = $ws->getPageMargins();
            [$w, $h] = $papers[$ps->getPaperSize()] ?? $papers[9];
            if ($ps->getOrientation() === \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE) {
                [$w, $h] = [$h, $w];
            }
            // 余白の内側の幅（96dpi の px）。ブラウザの印刷の余白ぶん少し小さめ（0.95）
            $pages[$n] = [round(($w - $m->getLeft() - $m->getRight()) * 96 * 0.95)];
        }
        $json = json_encode($pages);

        return $css . "</style>\n<script>\n"
            . "(function () {\n"
            . "  var p = {$json};\n"
            . "  function fit() {\n"
            . "    Object.keys(p).forEach(function (i) {\n"
            . "      var t = document.getElementById('sheet' + i); if (!t || t.getAttribute('data-fit')) return;\n"
            . "      t.setAttribute('data-fit', '1');\n"
            . "      var z = Math.min(1, p[i][0] / t.offsetWidth);\n"
            . "      if (z < 1) t.style.zoom = z;\n"
            . "    });\n"
            . "  }\n"
            . "  document.addEventListener('DOMContentLoaded', fit);\n"
            . "  window.addEventListener('load', fit);\n"
            . "})();\n</script>\n";
    }

    /**
     * CSV（現行 Report の CSV_WithHeader / CSV_NoHeader と同じ書き方）
     *
     * @param list<array<string, mixed>> $rows
     */
    public function csvResponse(array $rows, string $fileName, bool $withHeader): StreamedResponse
    {
        return $this->stream(function () use ($rows, $withHeader) {
            echo $this->csvText($rows, $withHeader);
        }, $fileName . '.csv', 'text/csv; charset=Shift_JIS');
    }

    /**
     * CSV の中身（Shift_JIS・CRLF）。書き方は csvResponse と同じ
     * 2026-12-04 No.51・52 のチェック出力（日ごとのファイルをまとめる）で使うため csvResponse から分けた
     *
     * @param list<array<string, mixed>> $rows
     */
    public function csvText(array $rows, bool $withHeader): string
    {
        $text = '';
        if ($withHeader && $rows !== []) {
            $text .= $this->sjis(implode(',', array_keys($rows[0]))) . "\r\n";
        }
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $v) {
                $cells[] = match (true) {
                    $v === null => '',
                    $v instanceof \DateTimeInterface => $v->format('Ymd'),
                    is_int($v), is_float($v) => (string) $v,
                    // 現行：文字列は "" で囲む（中の " はそのまま。現行も置き換えていない）
                    default => '"' . $v . '"',
                };
            }
            $text .= $this->sjis(implode(',', $cells)) . "\r\n";
        }

        return $text;
    }

    /**
     * いくつかのファイルを zip にまとめて返す（現行は選んだフォルダに何ファイルも保存していたもの）
     * 2026-12-04 古屋さん依頼「お金：No.51・52」チェック出力
     *
     * @param array<string, string> $files ファイル名 => 中身
     */
    public function zipResponse(array $files, string $zipName): StreamedResponse
    {
        $tmp = tempnam(sys_get_temp_dir(), 'kikanzip');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $zip->close();

        return $this->stream(function () use ($tmp) {
            readfile($tmp);
            @unlink($tmp);
        }, $zipName, 'application/zip');
    }

    /**
     * 値を囲まずに「,」でつなぐ CSV（Shift_JIS・CRLF）。現行で文字をそのまま書いていた CSV 用
     * 2026-12-04 古屋さん依頼「お金：No.30 収入確定」収入日計表のあとの CSV
     *
     * @param list<list<string>> $lines
     */
    public function csvPlainResponse(array $lines, string $fileName): StreamedResponse
    {
        return $this->stream(function () use ($lines) {
            $out = fopen('php://output', 'wb');
            foreach ($lines as $line) {
                fwrite($out, $this->sjis(implode(',', $line)) . "\r\n");
            }
            fclose($out);
        }, $fileName . '.csv', 'text/csv; charset=Shift_JIS');
    }

    // ───────────── ここから内部用 ─────────────

    /** @return array<string, array{0: int, 1: int}> マーカー名 => [列番号, 行番号] */
    private function markers(Worksheet $ws): array
    {
        // 値のあるセルだけを、行→列の順に見る。
        // 2026-12-02 No.84：列全体に書式があるテンプレート（最終列 XFD）で、空のセルまで作ってメモリが足りなくなったため変更
        $found = [];
        foreach ($ws->getCoordinates(true) as $coord) {
            $v = $ws->getCell($coord)->getValue();
            // 書式つきの文字の「**名前」も名前として読む（2026-12-03 No.8・No.11 区切り6）
            $v = $v instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText ? $v->getPlainText() : $v;
            if (is_string($v) && str_starts_with($v, '**') && ! isset($found[$v])) {
                [$col, $row] = Coordinate::coordinateFromString($coord);
                $found[$v] = [Coordinate::columnIndexFromString($col), (int) $row];
            }
        }

        return $found;
    }

    /**
     * 値・結合のある所から大きく離れた、空のセル（書式だけのセル）を外す
     *
     * 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：利用料金補償金請求明細.xlsx（No.58）は、値は A1:K35 だけなのに、
     * WVS 列・983064 行あたりまで書式だけのセルが 2 万 8 千ほどあり、印刷用の HTML を作るとき（その範囲を全部回る）に 512M を超えて
     * 「帳票を作成しています…」のまま止まっていた。値・結合の一番下・一番右から $margin より先の空のセルは、印刷に出ないので外す。
     */
    public static function dropFarCells(Worksheet $ws, int $margin = 200): void
    {
        $maxR = 0;
        $maxC = 0;
        $cells = [];
        foreach ($ws->getCoordinates(false) as $coord) {
            [$col, $row] = Coordinate::coordinateFromString($coord);
            $ci = Coordinate::columnIndexFromString($col);
            $v = $ws->getCell($coord)->getValue();
            if ($v !== null && $v !== '') {
                $maxR = max($maxR, (int) $row);
                $maxC = max($maxC, $ci);
            } else {
                $cells[] = [$coord, $ci, (int) $row];
            }
        }
        foreach (array_keys($ws->getMergeCells()) as $range) {
            [, $end] = Coordinate::rangeBoundaries($range);
            $maxC = max($maxC, $end[0]);
            $maxR = max($maxR, $end[1]);
        }
        $col = $ws->getCellCollection();
        foreach ($cells as [$coord, $ci, $row]) {
            if ($row > $maxR + $margin || $ci > $maxC + $margin) {
                $col->delete($coord);
            }
        }
    }

    /**
     * 使っている列より右の「列の書式」（XFD まで 16,000 列ほど）を外す
     *
     * 現行のテンプレートには、シートの全部の列に既定と同じ幅を付けているものがある（サポート雑収入一覧表・備品マスタ一覧表）。
     * PhpSpreadsheet ではこれが列ごとの部品になり、2ページ目以降のシートを作るたびに複製されてメモリが足りなくなる。
     * 幅が既定と同じで表示されている列だけのときに外す（見た目は変わらない）。それ以外のときは何もしない。
     * 2026-12-02 No.84 サポートサービス・雑収入の一覧表Excel で見つけたため追加
     * 2026-12-03 セル単位の帳票（CellReport）でも使うため public static にした（No.8・No.11 区切り6）
     *   $uniform = true のときは、右の列が全部同じ幅（既定でなくても）なら外す。
     *   予約詳細枝番情報一覧は使っていない列（W～XFD）が全部 幅 9 で、外さないと HTML・ページの複製が重くなる。
     *   外した列は既定の幅になるが、何も入っていない列なので印刷の見た目は変わらない。
     */
    public static function trimColumns(Worksheet $ws, bool $uniform = false): void
    {
        $last = Coordinate::columnIndexFromString($ws->getCellCollection()->getHighestColumn()); // セル（書式だけのセルも含む）のある最後の列
        $dims = $ws->getColumnDimensions();
        if ($uniform && isset($dims['XFD'])) {
            // 2026-12-04 古屋さん依頼「サポート：No.43 サポートサービス実績集計」
            //   提携企業 メニュー別.xlsx は、セルの右にも XFD と違う幅の列が少しあり、全部同じ幅でないため外せず、ページごとに 18MB 増えていた。
            //   XFD と違う幅の列は残し（その列までを「使っている列」とみなす）、その右だけを外す
            $ref = $dims['XFD']->getWidth();
            foreach ($dims as $col => $d) {
                $ci = Coordinate::columnIndexFromString((string) $col);
                if ($ci > $last && $d->getWidth() !== $ref) {
                    $last = $ci;
                }
            }
        }
        $default = $ws->getDefaultColumnDimension()->getWidth();
        $beyond = 0;
        $width = null;
        foreach ($dims as $col => $d) {
            if (Coordinate::columnIndexFromString((string) $col) <= $last) {
                continue;
            }
            if (! $d->getVisible() || $d->getOutlineLevel() !== 0) {
                return;
            }
            if ($uniform) {
                // 列の幅を最後（XFD）まで付けているシートだけ（鍵使用書のように、少し右まで幅を決めているシートはそのまま）
                if (! isset($dims['XFD'])) {
                    return;
                }
                $width ??= $d->getWidth();
                if ($d->getWidth() !== $width) {
                    return;
                }
            } elseif ($d->getWidth() !== $default && $d->getWidth() !== -1.0) {
                return;
            }
            $beyond++;
        }
        if ($beyond > 0) {
            // 右の列には値も書式のセルも無いので、列の部品だけを外す。
            // removeColumnByIndex（列の削除）は結合・式などを全部ずらし直すため、16,000 列では 2 秒ほどかかっていた
            // 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」申込書などのテンプレートで遅かったため
            $keep = array_filter($dims, static fn ($d, $col) => Coordinate::columnIndexFromString((string) $col) <= $last, ARRAY_FILTER_USE_BOTH);
            (new \ReflectionProperty(Worksheet::class, 'columnDimensions'))->setValue($ws, $keep);
        }
    }

    /** @param array{0: int, 1: int}|null $pos */
    private function below(Worksheet $ws, ?array $pos, mixed $default): mixed
    {
        if ($pos === null) {
            return $default;
        }
        $v = $ws->getCell([$pos[0], $pos[1] + 1])->getValue();

        return is_numeric($v) ? $v : $default;
    }

    /**
     * @param array<string, array{0: int, 1: int}> $markers
     * @param array<string, true>                  $filled
     */
    private function put(Worksheet $ws, array $markers, string $name, int $offsetY, mixed $value, array &$filled): void
    {
        if (! isset($markers[$name])) {
            return;
        }
        // 現行：値が空のときは書かない（If row.Item(colName).ToString <> ""）
        if ($value === null || $value === '') {
            return;
        }
        [$col, $row] = $markers[$name];
        $cell = $ws->getCell([$col, $row + $offsetY]);

        if ($value instanceof \DateTimeInterface) {
            $cell->setValue(ExcelDate::PHPToExcel($value));
        } elseif (is_string($value) && str_contains($value, '/') && ($d = $this->toDate($value)) !== null) {
            // 現行：IsDate かつ "/" を含むなら日付として書く（セルの書式はテンプレートのまま）
            $cell->setValue(ExcelDate::PHPToExcel($d));
        } else {
            $cell->setValue($value);
        }
        $filled[$cell->getCoordinate()] = true;
    }

    /**
     * 値を書かなかった「**」のセルを空にする
     *
     * @param array<string, array{0: int, 1: int}> $markers
     * @param array<string, true>                  $filled
     */
    private function clearMarkers(Worksheet $ws, array $markers, array $filled): void
    {
        foreach ($markers as [$col, $row]) {
            $coord = Coordinate::stringFromColumnIndex($col) . $row;
            if (! isset($filled[$coord])) {
                $v = $ws->getCell($coord)->getValue();
                $v = $v instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText ? $v->getPlainText() : $v;
                if (is_string($v) && str_starts_with($v, '**')) {
                    $ws->getCell($coord)->setValue(null);
                }
            }
        }
    }

    private function toDate(string $s): ?\DateTimeImmutable
    {
        if (! preg_match('#^\d{4}/\d{1,2}/\d{1,2}( \d{1,2}:\d{2}(:\d{2})?)?$#', trim($s))) {
            return null;
        }
        $d = date_create_immutable(str_replace('/', '-', trim($s)));

        return $d === false ? null : $d;
    }

    private function firstReportSheet(Spreadsheet $book): Worksheet
    {
        foreach ($book->getWorksheetIterator() as $ws) {
            if ($ws->getTitle() !== self::SETTING_SHEET) {
                return $ws;
            }
        }
        throw new RuntimeException('テンプレートに帳票のシートがありません');
    }

    /** 2ページ目以降のシート名（Excel のシート名は31文字まで） */
    private function pageTitle(string $sheetName, int $page): string
    {
        $suffix = "({$page})";

        return Str::substr($sheetName, 0, 31 - mb_strlen($suffix)) . $suffix;
    }

    private function sjis(string $s): string
    {
        return mb_convert_encoding($s, 'SJIS-win', 'UTF-8');
    }

    private function stream(callable $write, string $downloadName, string $contentType): StreamedResponse
    {
        return response()->streamDownload($write, $downloadName, ['Content-Type' => $contentType]);
    }
}
