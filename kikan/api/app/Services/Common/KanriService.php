<?php

declare(strict_types=1);

namespace App\Services\Common;

use App\Exceptions\KikanMessageException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * 管理帳票（現行 Act.BaseForm.Kanri の FormKanri）の共通の処理
 *
 *   テンプレート：現行は「exe のフォルダ\プログラムID\*.xls*」。Web版は resources/templates/Kanri/プログラムID/ に同じ名前で置く
 *   一覧の SQL：現行はテンプレートの設定シート（**CommandText・**Sort）。Web版は各画面の SQL ファイルに写した（docs/共通部品_計画.md）
 *   読み方：現行 DBUtil.LoadDataTable と同じ。条件があれば「SELECT * FROM (SQL) AS Q 条件 ORDER BY 並び」、無ければ「SQL ORDER BY 並び」
 *
 * 2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
 */
class KanriService
{
    /** @return list<string> テンプレートの名前（現行 GetExcelList：名前の順） */
    public function templates(string $programId): array
    {
        $dir = $this->dir($programId);
        $files = is_dir($dir) ? (glob($dir . '/*.xls*') ?: []) : [];
        $names = array_map('basename', $files);
        sort($names, SORT_STRING);

        return array_values($names);
    }

    /** 選んだテンプレートのファイル（一覧に無い名前は受けない） */
    public function path(string $programId, string $name): string
    {
        if (! in_array($name, $this->templates($programId), true)) {
            throw new KikanMessageException('エラー', 'テンプレートのExcelファイルが見つかりません。');
        }

        return $this->dir($programId) . '/' . $name;
    }

    /** 現行 DBUtil.LoadDataTable の組み立て */
    public static function wrap(string $sql, string $where, string $sort): string
    {
        $order = $sort === '' ? '' : ' ORDER BY ' . $sort;
        if ($where === '') {
            return $sql . $order;
        }

        return "SELECT * FROM (\n{$sql}\n) AS Q WHERE {$where}{$order}";
    }

    /**
     * 画面から送られた行（一覧に出ている順）。画面で付けた __i は外す
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function rows(array $rows): array
    {
        return array_map(function ($r) {
            unset($r['__i']);

            return $r;
        }, $rows);
    }

    /** 帳票の出し方：html（印刷・PDF はブラウザの印刷）／xlsx */
    public function output(Spreadsheet $book, string $format, string $name): Response
    {
        if ($format === 'html') {
            return response()->stream(function () use ($book) {
                $w = new Html($book);
                $w->writeAllSheets();
                $w->setEmbedImages(true);
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), $name,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * 帳票へ一つ書く（現行の書き方：空は書かない・「yyyy/MM/dd」は日付・文字は文字・数は数）
     * 2026-12-04 No.27 から共通にした（No.28 でも同じ書き方）
     */
    public static function put(CellReport $x, string $name, mixed $v, int $dx = 0, int $dy = 0): void
    {
        if ($v === null || $v === '' || is_bool($v)) {
            return;
        }
        if (is_string($v) && preg_match('#^\d{4}/\d{2}/\d{2}$#', $v) === 1) {
            $d = \DateTimeImmutable::createFromFormat('!Y/m/d', $v);
            $x->cell($name, $d === false ? $v : $d, $dx, $dy);
        } elseif (is_string($v)) {
            $x->text($name, $v, $dx, $dy);
        } else {
            $x->cell($name, $v, $dx, $dy);
        }
    }

    /** 見出しの「**[列名]」に、行の値をすべて書く（現行 y = 0 のときの書き方） */
    public static function putHeader(CellReport $x, array $row): void
    {
        foreach ($row as $col => $val) {
            self::put($x, '**[' . $col . ']', $val);
        }
    }

    /** 「**列名」に、行の値をすべて書く */
    public static function putRow(CellReport $x, array $row, int $y): void
    {
        foreach ($row as $col => $val) {
            self::put($x, '**' . $col, $val, 0, $y);
        }
    }

    /** yyyyMMdd → yyyy/MM/dd */
    public static function slash(int $ymd): string
    {
        $s = sprintf('%08d', $ymd);

        return substr($s, 0, 4) . '/' . substr($s, 4, 2) . '/' . substr($s, 6, 2);
    }

    private function dir(string $programId): string
    {
        if (! preg_match('/^Act\.[A-Za-z]+\.[A-Za-z]+$/', $programId)) {
            throw new KikanMessageException('エラー', 'プログラムIDが正しくありません。');
        }

        return resource_path('templates/Kanri/' . $programId);
    }
}
