<?php

declare(strict_types=1);

namespace App\Services\Common;

use App\Exceptions\KikanMessageException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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

    /** Excel の出力の期間の上限のメッセージ（2026/12/07 太田さん回答 No.103） */
    public const EXCEL_MONTH_MESSAGE = "Excel の出力は 1 か月分までです。\n期間を 1 か月以内にして出力してください。";

    /**
     * Excel の出力は 1 か月分まで（2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」。古屋さん依頼「進めてください」）。
     *   ・1 か月：始めの日から 1 か月後の前の日まで（11/1〜11/30、11/15〜12/14 は出せる。11/1〜12/1 は出せない）。確認事項 110
     *   ・format が xlsx のときだけ見る（印刷・PDF・CSV は No.99 で画面ごとに相談。今は上限なし）
     *   ・s・e は「20261101」「2026-11-01」「2026/11/01」のどれでもよい。空なら見ない
     */
    public static function excelMonth(string $format, mixed $s, mixed $e): void
    {
        if ($format !== 'xlsx') {
            return;
        }
        if (! self::within($s, $e, 1)) {
            throw new KikanMessageException('Excel出力', self::EXCEL_MONTH_MESSAGE);
        }
    }

    /** 印刷・PDF の出力の期間の上限のメッセージ（No.99） */
    public const PRINT_YEAR_MESSAGE = "印刷・PDF の出力は 1 年分までです。\n期間を 1 年以内にして出力してください。";

    /**
     * 出力の期間の上限（Excel は 1 か月、印刷・PDF は 1 年）
     *   ・Excel：No.103（上の excelMonth）
     *   ・印刷・PDF：No.99（2026/12/07 太田さん回答「長期間の選択ができない様に」。案「一覧は 1 年」で仮に作った。2026-12-10 ふるやさん依頼「そっちでできるものはやって」）
     *   ・1 年：始めの日から 1 年後の前の日まで（2026/4/1〜2027/3/31 は出せる）
     */
    public static function outputLimit(string $format, mixed $s, mixed $e): void
    {
        self::excelMonth($format, $s, $e);
        if ($format === 'html' && ! self::within($s, $e, 12)) {
            throw new KikanMessageException('印刷', self::PRINT_YEAR_MESSAGE);
        }
    }

    /** s〜e が「始めの日から months か月後の前の日まで」に入るか（日付が読めなければ true＝見ない） */
    private static function within(mixed $s, mixed $e, int $months): bool
    {
        $d = static function (mixed $v): ?\DateTimeImmutable {
            $t = preg_replace('/\D/', '', (string) $v) ?? '';
            if (strlen($t) !== 8) {
                return null;
            }
            $x = \DateTimeImmutable::createFromFormat('!Ymd', $t);

            return $x === false ? null : $x;
        };
        [$a, $b] = [$d($s), $d($e)];
        if ($a === null || $b === null) {
            return true;
        }
        // months か月後の同じ日（無ければその月の末日。Excel の EDATE と同じ）の前の日まで
        $next = $a->modify("first day of +{$months} month");
        $next = $next->setDate((int) $next->format('Y'), (int) $next->format('m'), min((int) $a->format('d'), (int) $next->format('t')));

        return $b <= $next->modify('-1 day');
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
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：CellReport::streamHtmlFor で作ったもの（ページごとに HTML にしたもの）はそのまま返す
            $html = CellReport::streamedHtml($book);
            if ($html !== null) {
                return response()->stream(function () use ($html) {
                    echo $html;
                }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
            }

            return response()->stream(function () use ($book) {
                $w = new \App\Services\Common\JpHtml($book);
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

    /**
     * 管理帳票のよくある形（現行 No.28・45・46・47 などの OutPutShori）
     *
     *   ・明細：改ページは「y > 最大行数 - 1」。y = 0 で見出し（$head）、行の値をすべて「**列名」に
     *   ・最後の行のあと：改ページを確かめ（見出し $after1）、一段あけて、もう一度確かめ（見出し $after2）、合計（$total）
     *     （No.28・45 は最後の行のところで一段あけるが、順番は同じ）
     * 2026-12-04 No.28 から共通にした（No.45・46・47 も同じ形）
     *
     * @param list<array<string, mixed>> $rows
     * @param callable(CellReport, int, array<string, mixed>): void $head y = 0 の見出し（ページ・行）
     * @param callable(CellReport, int, array<string, mixed>): void $after1 最後の行のあとの改ページの見出し
     * @param callable(CellReport, int, array<string, mixed>): void $after2 合計の前の改ページの見出し
     * @param callable(CellReport, int, list<array<string, mixed>>): void $total 合計（y・行）
     */
    public static function printList(string $path, string $sheet, array $rows, callable $head, callable $after1, callable $after2, callable $total): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $last = [];
        $page = function (?callable $h) use ($x, &$y, &$p, &$last, $max, $sheet): void {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
                if ($h !== null) {
                    $h($x, $p, $last);
                }
            }
        };
        foreach ($rows as $row) {
            $page(null);
            if ($y === 0) {
                $head($x, $p, $row);
            }
            self::putRow($x, $row, $y);
            $last = $row;
            $y += $dansu;
        }
        $page($after1);
        $y += $dansu;
        $page($after2);
        $total($x, $y, $rows);
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 明細のあと一段あけて「＊＊　合　　計　＊＊」と合計を書く帳票（現行 No.28・No.45 の OutPutShori）
     *
     *   ・見出しは y = 0 で **[作成日]・**[ページ]・**[基準日]・**[列名]
     *   ・最後の行のあとの改ページの見出しは **[発行日]（テンプレートに無ければ書かれない）・**[列名]
     *   ・合計の前の改ページの見出しは画面ごとに違う（$afterDate）
     *
     * @param list<array<string, mixed>> $rows
     * @param list<string> $sumCols 合計する列
     */
    public static function printTotal(string $path, string $sheet, array $rows, ?\DateTimeImmutable $kijun, string $labelCol, array $sumCols, string $afterDate): Spreadsheet
    {
        $h = function (string $date, bool $cols) use ($kijun) {
            return function (CellReport $x, int $p, array $row) use ($date, $cols, $kijun): void {
                $x->cell($date, new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
                if ($kijun !== null) {
                    $x->cell('**[基準日]', $kijun);
                }
                if ($cols) {
                    self::putHeader($x, $row);
                }
            };
        };

        return self::printList($path, $sheet, $rows, $h('**[作成日]', true), $h('**[発行日]', true), $h($afterDate, false),
            function (CellReport $x, int $y, array $rows) use ($labelCol, $sumCols): void {
                $x->text($labelCol, '＊＊　合　　計　＊＊', 0, $y);
                foreach ($sumCols as $c) {
                    $x->cell('**' . $c, array_sum(array_map(fn ($r) => (int) ($r[$c] ?? 0), $rows)), 0, $y);
                }
            });
    }

    /** yyyyMMdd → yyyy/MM/dd */
    public static function slash(int $ymd): string
    {
        $s = sprintf('%08d', $ymd);

        return substr($s, 0, 4) . '/' . substr($s, 4, 2) . '/' . substr($s, 6, 2);
    }

    /** yyyyMMdd → 日付（空・0 は null） */
    public static function date(mixed $ymd): ?\DateTimeImmutable
    {
        if (empty($ymd)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y/m/d', self::slash((int) $ymd));

        return $d === false ? null : $d;
    }

    private function dir(string $programId): string
    {
        if (! preg_match('/^Act\.[A-Za-z]+\.[A-Za-z]+$/', $programId)) {
            throw new KikanMessageException('エラー', 'プログラムIDが正しくありません。');
        }

        return resource_path('templates/Kanri/' . $programId);
    }
}
