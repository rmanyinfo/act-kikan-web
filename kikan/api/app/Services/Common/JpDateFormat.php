<?php

namespace App\Services\Common;

use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel の日本語の日付の書式（曜日 aaa・aaaa、元号 g・gg・ggg、和暦の年 e・ee）を、印刷用の HTML で見えるとおりの文字にする。
 *
 * 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：PhpSpreadsheet の HTML 出力はこれらの書式を知らず、
 * 曜日が「aaa」、和暦の年が西暦（平成2026年）のまま出ていた（No.31・59・61 ほか）。Excel のファイル（xlsx）はそのまま（Excel が書式どおりに出す）。
 *
 *   ・対象：書式に aaa／aaaa／g／e（"…" の中・\ の後ろは文字なので除く）があり、値（式は計算した値）が数のセル
 *   ・[$-404] など日本以外の地域の書式は今までどおり（PhpSpreadsheet に任せる）
 *   ・e は和暦の年（Excel の日本語版と同じ。テンプレートに "平成" と文字で書いてあっても年は令和の年になる：現行の Excel と同じ見え方）
 */
final class JpDateFormat
{
    private const ERAS = [
        // 始まりの日・g・gg・ggg
        [20190501, 'R', '令', '令和'],
        [19890108, 'H', '平', '平成'],
        [19261225, 'S', '昭', '昭和'],
        [19120730, 'T', '大', '大正'],
        [18680125, 'M', '明', '明治'],
    ];

    private const WEEK = ['日', '月', '火', '水', '木', '金', '土'];

    /** ブックの中の対象のセルを、見えるとおりの文字に置き換える（印刷用の HTML を作る直前に呼ぶ。xlsx の出力には使わない） */
    public static function apply(Spreadsheet $book, ?Worksheet $only = null): void
    {
        $targets = [];
        foreach ($book->getCellXfCollection() as $i => $xf) {
            $code = $xf->getNumberFormat()->getFormatCode();
            // 2026-12-04 古屋さん依頼「残りの帳票を出して確かめる」：Excel の組み込みの書式 14・22（PhpSpreadsheet では m/d/yyyy）は、
            // 日本語の Windows の Excel では「2026/12/4」と出る（地域の短い日付）。前は「12/4/2026」と出ていた（No.60 月間利用予定表の発行日）
            if ($code === 'm/d/yyyy' || $code === 'm/d/yyyy h:mm') {
                $xf->getNumberFormat()->setFormatCode($code === 'm/d/yyyy' ? 'yyyy/m/d' : 'yyyy/m/d h:mm');
                continue;
            }
            if (self::isJp($code)) {
                $targets[$i] = $code;
            }
        }
        // 書式だけ「@」にした xf（もとの xf ごとに 1 つ）
        $toText = [];
        $alt = static function (int $xf) use ($book): int {
            $st = clone $book->getCellXfByIndex($xf);
            $st->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
            $same = $book->getCellXfByHashCode($st->getHashCode());
            if ($same instanceof \PhpOffice\PhpSpreadsheet\Style\Style) {
                return $same->getIndex();
            }
            $book->addCellXf($st);

            return $st->getIndex();
        };
        foreach ($only !== null ? [$only] : $book->getWorksheetIterator() as $ws) {
            $coords = $ws->getCellCollection()->getCoordinates();
            // 日本語の書式のセルも、=TEXT(…,"aaa") のような式も無いシートはそのまま
            $jpText = static fn ($cell) => $cell->isFormula() && preg_match('/TEXT\(.*"[^"]*(aaa|g|e)[^"]*"/i', (string) $cell->getValue()) === 1;
            if (! array_filter($coords, static fn ($c) => isset($targets[$ws->getCell($c)->getXfIndex()]) || $jpText($ws->getCell($c)))) {
                continue;
            }
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：先に式を全部計算して値にしておく。
            // 置き換えた日付のセル（文字になる）を参照している式（No.61 の =DATEVALUE(TEXT(G1,"yyyy/mm")&"/01")、No.59 の右上など）が、
            // 置き換えたあとに計算されて #VALUE! になっていた。印刷用の HTML は出したら終わりなので、式は値のままでよい
            $calc = [];
            foreach ($coords as $c) {
                $cell = $ws->getCell($c);
                if ($cell->isFormula()) {
                    try {
                        $calc[$c] = $cell->getCalculatedValue();
                        // =TEXT(値,"aaa") など：PhpSpreadsheet の TEXT は日本語の書式を知らず「aaa」と返すので、ここで文字にする（No.61 の曜の列）
                        if (preg_match('/^=\s*TEXT\((.+),\s*"([^"]*)"\s*\)$/is', (string) $cell->getValue(), $m) && self::isJp($m[2])) {
                            // セルを参照した式は [行][列] の形で返るので 1 つの値にする
                            $arg = \PhpOffice\PhpSpreadsheet\Calculation\Functions::flattenSingleValue(
                                \PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($book)->calculateFormula('=' . $m[1], $c, $cell)
                            );
                            if (is_int($arg) || is_float($arg) || (is_string($arg) && is_numeric($arg))) {
                                $calc[$c] = self::format($m[2], (float) $arg);
                            }
                        }
                    } catch (\Throwable) {
                        // 計算できない式はそのまま（今までどおり HTML の出力に任せる）
                    }
                }
            }
            foreach ($calc as $c => $v) {
                $cell = $ws->getCell($c);
                if ($v === null) {
                    $cell->setValueExplicit(null, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NULL);
                } elseif (is_bool($v)) {
                    $cell->setValueExplicit($v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_BOOL);
                } elseif (is_int($v) || is_float($v)) {
                    $cell->setValueExplicit($v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                } else {
                    $cell->setValueExplicit((string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            foreach ($coords as $c) {
                $cell = $ws->getCell($c);
                $code = $targets[$cell->getXfIndex()] ?? null;
                if ($code === null) {
                    continue;
                }
                $v = $cell->getValue();
                if (! is_int($v) && ! is_float($v)) {
                    continue;
                }
                $cell->setValueExplicit(self::format($code, (float) $v), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                // 2026-12-04 古屋さん依頼「入金チェックは…おさまりが悪い」：数字だけの文字（eemmdd の「081112」など）は、
                // HTML に出すときに PhpSpreadsheet が日付の書式でもう一度数として読み直し（81112 日目＝2122 年）、12 桁の長い数字になっていた。
                // 文字にしたセルは書式を「@」（文字）にする
                $cell->setXfIndex($toText[$cell->getXfIndex()] ??= $alt($cell->getXfIndex()));
            }
        }
    }

    /** 書式に日本語の日付の部分があるか（"…"・\x・[…] を除いて aaa・g・e を探す） */
    public static function isJp(string $code): bool
    {
        if (self::isSystemLongDate($code)) {
            return true;
        }
        if (preg_match('/^\[\$-(\w+)\]/', $code, $m) && ! in_array(strtoupper($m[1]), ['411', '0411', 'JA-JP'], true)) {
            return false;
        }
        $bare = preg_replace('/"[^"]*"|\\\\.|\[[^\]]*\]/u', '', self::firstSection($code)) ?? '';
        // 数の書式（General・0・#・E+ など）・時刻（h・s）は対象外
        if (preg_match('/general|[0#?hs]/i', $bare) === 1) {
            return false;
        }

        return preg_match('/aaa|g|e/i', $bare) === 1;
    }

    /** 1 つ目の区切り（;）まで。"…" の中の ; は区切りでない */
    private static function firstSection(string $code): string
    {
        $out = '';
        $q = false;
        foreach (preg_split('//u', $code, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            if ($ch === '"') {
                $q = ! $q;
            } elseif ($ch === ';' && ! $q) {
                break;
            }
            $out .= $ch;
        }

        return $out;
    }

    /** Excel の日付の数（シリアル値）を書式どおりの文字にする */
    /**
     * [$-F800]（Windows の「長い日付」）。現行の PC（日本語の Windows）の Excel では「2026年12月4日」と出る。
     * PhpSpreadsheet は英語の書式（dddd, mmmm dd, yyyy）で出してしまうので、日本語の長い日付にする（No.31・56 の発行日）
     */
    private static function isSystemLongDate(string $code): bool
    {
        return preg_match('/^\[\$-F800\]/i', $code) === 1;
    }

    public static function format(string $code, float $serial): string
    {
        if (self::isSystemLongDate($code)) {
            $code = 'yyyy"年"m"月"d"日"';
        }
        $dt = Date::excelToDateTimeObject($serial);
        $y = (int) $dt->format('Y');
        $mo = (int) $dt->format('n');
        $d = (int) $dt->format('j');
        $ymd = (int) $dt->format('Ymd');
        $era = self::ERAS[count(self::ERAS) - 1];
        foreach (self::ERAS as $e) {
            if ($ymd >= $e[0]) {
                $era = $e;
                break;
            }
        }
        $ey = $y - intdiv($era[0], 10000) + 1;
        $w = (int) $dt->format('w');

        $s = preg_split('//u', self::firstSection($code), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $n = count($s);
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $ch = $s[$i];
            if ($ch === '"') {
                for ($i++; $i < $n && $s[$i] !== '"'; $i++) {
                    $out .= $s[$i];
                }
                continue;
            }
            if ($ch === '\\') {
                $out .= $s[++$i] ?? '';
                continue;
            }
            if ($ch === '[') {
                for (; $i < $n && $s[$i] !== ']'; $i++);
                continue;
            }
            if ($ch === '@' || $ch === '_' || $ch === '*') {
                if ($ch !== '@') {
                    $i++; // _x・*x は 1 文字分の幅・繰り返し。印刷用では出さない
                }
                continue;
            }
            $lc = strtolower($ch);
            $run = 1;
            while ($i + $run < $n && strtolower($s[$i + $run]) === $lc && in_array($lc, ['y', 'm', 'd', 'a', 'g', 'e'], true)) {
                $run++;
            }
            switch ($lc) {
                case 'y':
                    $out .= $run <= 2 ? sprintf('%02d', $y % 100) : (string) $y;
                    break;
                case 'm':
                    $out .= $run === 1 ? (string) $mo : ($run === 2 ? sprintf('%02d', $mo) : ($run === 3 ? $dt->format('M') : $dt->format('F')));
                    break;
                case 'd':
                    $out .= $run === 1 ? (string) $d : ($run === 2 ? sprintf('%02d', $d) : ($run === 3 ? $dt->format('D') : $dt->format('l')));
                    break;
                case 'a':
                    $out .= $run >= 4 ? self::WEEK[$w] . '曜日' : ($run === 3 ? self::WEEK[$w] : str_repeat($ch, $run));
                    break;
                case 'g':
                    $out .= $era[min($run, 3)];
                    break;
                case 'e':
                    $out .= $run >= 2 ? sprintf('%02d', $ey) : (string) $ey;
                    break;
                default:
                    $out .= $ch;
                    $run = 1;
            }
            $i += $run - 1;
        }

        return $out;
    }
}
