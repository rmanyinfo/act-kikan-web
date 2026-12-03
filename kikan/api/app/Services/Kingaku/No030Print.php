<?php

declare(strict_types=1);

namespace App\Services\Kingaku;

use App\Services\Common\CellReport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.30 収入確定の帳票（現行 FormShunyuKakutei の PrintCheckReport・btnShunyuNikkeiReport_Click）
 *
 *   使用料収入チェック表：テンプレート「使用料収入チェック表.xlsx」。表示中の行（催物名「預り金」で預り金残高 0 の行は出さない）。
 *     預り金残高≠0・請求種類≠S・使用料差額≠0 の行は「チェック」に●
 *   収入日計表：テンプレート「収入日計表.xlsx」
 *     ・収入日計表：表示中の行（財団のみ・預り金は出さない）。市負担があれば「浜松市（軽減負担）」の行を足す。
 *       最後に 合計・(内訳)公益小計・(内訳)収益小計・(内訳)浜松市（軽減負担）小計
 *     ・その他使用料日計表：顧客名「別紙のとおり」の行があるとき。現行のまま、別紙の行の数だけ同じページをくり返す（読む条件は確定処理日だけ）
 *   同じ行で CSV（現行は ini のフォルダに保存。Web版は csv() で同じ中身を作ってダウンロード）
 *   値の書き方は現行と同じ：列の名前の「**名前」に書く。空の値は書かない。「yyyy/MM/dd」の文字は日付として書く。
 *
 * 2026-12-04 古屋さん依頼「お金：No.30 収入確定」
 */
class No030Print
{
    /**
     * 使用料収入チェック表（現行 PrintCheckReport）
     *
     * @param list<array<string, mixed>> $rows 表示中の行（f_seikyu_ReadKakutei の列）
     */
    public function check(array $rows, string $login): Spreadsheet
    {
        $sheet = '使用料収入チェック表';
        $x = new CellReport(resource_path('templates/Kingaku/使用料収入チェック表.xlsx'));
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $n = count($rows);
        // 現行のまま：rowCnt は出した行だけ数える（飛ばした行は数えない）ので、「最後の行」の判定は現行と同じずれ方をする
        $rowCnt = 0;
        foreach ($rows as $row) {
            if ((string) ($row['催物名'] ?? '') === '預り金' && self::str($row['預り金残高'] ?? null) === '0') {
                if ($n - 1 <= $rowCnt) {
                    $x->rowDelete('**請求番号', $y, 2);
                }
                continue;
            }
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            // 請求番号の行を次の行へ写す（罫線のため。最後の行と、ページの最後の行では写さない）
            if (! ($n - 1 <= $rowCnt) && $y < $max - 1) {
                $x->rowCopy('**請求番号', $y, $y + 1);
            }
            if ($y === 0) {
                $x->text('**[担当者名]', $login);
                $x->cell('**[発行日]', new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
                foreach ($row as $col => $v) {
                    self::put($x, '**[' . $col . ']', $v);
                }
            }
            $x->text('**担当者名', $login, 0, $y);
            $x->cell('**発行日', new \DateTimeImmutable(), 0, $y);
            $x->cell('**ページ', $p, 0, $y);
            foreach ($row as $col => $v) {
                self::put($x, '**' . $col, $v, 0, $y);
            }
            $azu = (string) ($row['催物名'] ?? '') === '預り金';
            if (($azu && self::str($row['預り金残高'] ?? null) !== '0')
                || self::str($row['請求種類'] ?? null) !== 'S'
                || self::str($row['使用料差額'] ?? null) !== '0') {
                $x->text('**チェック', '●', 0, $y);
            }
            if ($azu) {
                $x->text('**利用終了日', '', 0, $y);
            }
            $y += $dansu;
            $rowCnt++;
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 収入日計表とその CSV の行（現行 PrintNikkei の対象行と CSV の行）
     *
     * @param list<array<string, mixed>> $rows 表示中の行
     * @return list<array<string, mixed>> 日計表に出す行（財団のみ・預り金を除く）
     */
    public static function nikkeiRows(array $rows): array
    {
        return array_values(array_filter($rows, fn ($r) => (string) ($r['顧客種別'] ?? '') !== '1'
            && (string) ($r['顧客種別'] ?? '') !== '財団のみ'
            && (string) ($r['催物名'] ?? '') !== '預り金'));
    }

    /**
     * 収入日計表のあとの CSV（現行 PrintNikkei の中で書く。見出し＋行、市負担の行も）
     *
     * @param list<array<string, mixed>> $rows 表示中の行
     * @return list<list<string>> 1 行目は見出し
     */
    public function csv(array $rows): array
    {
        $out = [['状態', '顧客種別', '予約番号', '利用終了日', '請求種類', '顧客名', '利益', '施設使用料', '雑収入', '使用料合計', '前受金', '未収金', '使用料差額']];
        foreach (self::nikkeiRows($rows) as $r) {
            $out[] = array_map(fn ($k) => self::str($r[$k] ?? null), ['状態', '顧客種別', '予約番号', '利用終了日', '請求種類', '顧客名', '利益',
                '市負担抜き施設使用料', '雑収入', '市負担抜き使用料合計', '前受金', '市負担抜き未収金', '使用料差額']);
            $sf = self::str($r['市負担金額'] ?? null);
            if ((int) ($r['市負担金額'] ?? 0) !== 0) {
                $out[] = ['確定済', '一般のみ', self::str($r['予約番号'] ?? null), self::str($r['利用終了日'] ?? null), 'C', '浜松市（軽減負担）', '公', $sf, '0', $sf, '0', $sf, '0'];
            }
        }

        return $out;
    }

    /**
     * 収入日計表（現行 btnShunyuNikkeiReport_Click → PrintNikkei・PrintBessi1）
     *
     * @param list<array<string, mixed>> $rows   表示中の行
     * @param list<array<string, mixed>> $bessi1 その他使用料日計表（確定処理日がその日）
     */
    public function nikkei(array $rows, array $bessi1, string $login): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Kingaku/収入日計表.xlsx'));
        $maxN = $x->var('**最大行数', 0, '設定(収入日計表)');
        $dansuN = $x->var('**段数', 1, '設定(収入日計表)');
        $maxB = $x->var('**最大行数', 0, '設定(その他使用料日計表)');
        $dansuB = $x->var('**段数', 1, '設定(その他使用料日計表)');

        $bessiNo = $this->printNikkei($x, self::nikkeiRows($rows), $maxN, $dansuN, $login);
        foreach ($bessiNo as $_) {
            $this->printBessi1($x, $bessi1, $maxB, $dansuB, $login);
        }

        return $x->finish();
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<string> 別紙の予約番号
     */
    protected function printNikkei(CellReport $x, array $rows, int $max, int $dansu, string $login): array
    {
        $sheet = '収入日計表';
        $bessi = [];
        $p = 1;
        $y = 0;
        $tmp = null;
        $z = ['施設使用料' => 0, '雑収入' => 0, '前受金' => 0, '未収金' => 0, '使用料合計' => 0];
        $all = $kou = $syu = $sif = $z;
        $x->pageStart($sheet);
        foreach ($rows as $row) {
            $tmp = $row;
            $this->kaiPage($x, $y, $p, $max, $sheet, $row, $login);
            $line = [
                '施設使用料' => (int) ($row['市負担抜き施設使用料'] ?? 0), '雑収入' => (int) ($row['雑収入'] ?? 0),
                '使用料合計' => (int) ($row['市負担抜き使用料合計'] ?? 0), '前受金' => (int) ($row['前受金'] ?? 0), '未収金' => (int) ($row['市負担抜き未収金'] ?? 0),
            ];
            $this->line($x, $y, $login, $p, $row, (string) ($row['顧客名'] ?? ''), (string) ($row['利益'] ?? ''), $line);
            $all = self::add($all, $line);
            if ((string) ($row['利益'] ?? '') === '公') {
                if (self::str($row['請求種類'] ?? null) === 'S') {
                    $kou = self::add($kou, $line);
                } else {
                    // 市負担小計（現行のまま：市負担を引く前の列で足す）
                    $sif = self::add($sif, ['施設使用料' => (int) ($row['施設使用料'] ?? 0), '雑収入' => (int) ($row['雑収入'] ?? 0),
                        '前受金' => (int) ($row['前受金'] ?? 0), '未収金' => (int) ($row['未収金'] ?? 0), '使用料合計' => (int) ($row['使用料合計'] ?? 0)]);
                }
            } else {
                $syu = self::add($syu, ['施設使用料' => (int) ($row['施設使用料'] ?? 0), '雑収入' => (int) ($row['雑収入'] ?? 0),
                    '前受金' => (int) ($row['前受金'] ?? 0), '未収金' => (int) ($row['未収金'] ?? 0), '使用料合計' => (int) ($row['使用料合計'] ?? 0)]);
            }
            if ((string) ($row['顧客名'] ?? '') === '別紙のとおり') {
                $bessi[] = (string) ($row['予約番号'] ?? '');
            }
            $y += $dansu;
            // 市負担があれば「浜松市（軽減負担）」の行を足す
            $sf = (int) ($row['市負担金額'] ?? 0);
            if ($sf !== 0) {
                $this->kaiPage($x, $y, $p, $max, $sheet, $row, $login);
                $line = ['施設使用料' => $sf, '雑収入' => 0, '使用料合計' => $sf, '前受金' => 0, '未収金' => $sf];
                $this->line($x, $y, $login, $p, $row, '浜松市（軽減負担）', '公', $line);
                $all = self::add($all, $line);
                $sif = self::add($sif, $line);
                $y += $dansu;
            }
        }
        foreach ([['    合    計', $all], ['(内訳)公益小計', $kou], ['(内訳)収益小計', $syu], ['(内訳)浜松市（軽減負担）小計', $sif]] as $i => [$label, $s]) {
            if ($i > 0) {
                $y += $dansu;
            }
            $this->kaiPage($x, $y, $p, $max, $sheet, $tmp, $login);
            $x->text('**顧客名', $label, 0, $y);
            foreach ($s as $k => $v) {
                $x->cell('**' . $k, $v, 0, $y);
            }
        }
        // 余分に写した罫線の行を消す
        $x->rowDelete('**予約番号', $y + 1);
        $x->pageEnd();

        return $bessi;
    }

    /**
     * 日計表の明細 1 行
     *
     * @param array<string, mixed> $row
     * @param array<string, int>   $v
     */
    protected function line(CellReport $x, int $y, string $login, int $p, array $row, string $name, string $rieki, array $v): void
    {
        $x->text('**担当者名', $login, 0, $y);
        $x->cell('**発行日', new \DateTimeImmutable(), 0, $y);
        $x->cell('**ページ', $p, 0, $y);
        self::put($x, '**予約番号', $row['予約番号'] ?? null, 0, $y);
        $x->cell('**利用終了日', self::date(str_replace('/', '', (string) ($row['利用終了日'] ?? ''))), 0, $y);
        $x->text('**顧客名', $name, 0, $y);
        $x->text('**利益', $rieki, 0, $y);
        foreach ($v as $k => $n) {
            $x->cell('**' . $k, $n, 0, $y);
        }
    }

    /**
     * その他使用料日計表（現行 PrintBessi1：ページを分けずに並べて、最後に合計）
     *
     * @param list<array<string, mixed>> $rows
     */
    protected function printBessi1(CellReport $x, array $rows, int $max, int $dansu, string $login): void
    {
        $sheet = 'その他使用料日計表';
        $p = 1;
        $y = 0;
        $tmp = null;
        $sum = 0;
        $x->pageStart($sheet);
        foreach ($rows as $row) {
            $tmp = $row;
            $this->kaiPage($x, $y, $p, $max, $sheet, $row, $login);
            $x->text('**担当者名', $login, 0, $y);
            $x->cell('**発行日', new \DateTimeImmutable(), 0, $y);
            $x->cell('**ページ', $p, 0, $y);
            foreach ($row as $col => $v) {
                self::put($x, '**' . $col, $v, 0, $y);
            }
            $sum += (int) ($row['合計'] ?? 0);
            $y += $dansu;
        }
        $this->kaiPage($x, $y, $p, $max, $sheet, $tmp, $login);
        $x->text('**顧客名称', '合  計', 0, $y);
        $x->cell('**合計', $sum, 0, $y);
        $x->rowDelete('**顧客名称', $y + 1);
        $x->pageEnd();
    }

    /** 現行 KaiPageNikkeiShori：改ページ・罫線の行を写す・見出し */
    protected function kaiPage(CellReport $x, int &$y, int &$p, int $max, string $sheet, ?array $row, string $login): void
    {
        if ($row === null) {
            return;
        }
        if ($y > 0 && $y > $max - 1) {
            $x->pageEnd();
            $x->pageStart($sheet);
            $p++;
            $y = 0;
        }
        if ($y < $max - 1) {
            $x->rowCopy($sheet === '収入日計表' ? '**予約番号' : '**顧客名称', $y, $y + 1);
        }
        if ($y === 0) {
            $x->text('**[担当者名]', $login);
            $x->cell('**[発行日]', new \DateTimeImmutable());
            $x->cell('**[ページ]', $p);
            foreach ($row as $col => $v) {
                self::put($x, '**[' . $col . ']', $v);
            }
        }
    }

    /**
     * @param array<string, int> $a
     * @param array<string, int> $b
     * @return array<string, int>
     */
    protected static function add(array $a, array $b): array
    {
        foreach ($b as $k => $v) {
            $a[$k] += $v;
        }

        return $a;
    }

    /** 現行 .ToString（null は空） */
    public static function str(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_bool($v)) {
            return $v ? 'True' : 'False';
        }

        return (string) $v;
    }

    /** 現行の書き方：空は書かない・「yyyy/MM/dd」は日付・文字は文字・数は数 */
    protected static function put(CellReport $x, string $name, mixed $v, int $dx = 0, int $dy = 0): void
    {
        if ($v === null || $v === '' || is_bool($v)) {
            return;
        }
        if (is_string($v) && preg_match('#^\d{4}/\d{2}/\d{2}$#', $v) === 1) {
            $x->cell($name, self::date(str_replace('/', '', $v)), $dx, $dy);
        } elseif (is_string($v)) {
            $x->text($name, $v, $dx, $dy);
        } else {
            $x->cell($name, $v, $dx, $dy);
        }
    }

    protected static function date(string $ymd): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', $ymd);

        return $d === false ? null : $d;
    }
}
