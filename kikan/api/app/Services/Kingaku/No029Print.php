<?php

declare(strict_types=1);

namespace App\Services\Kingaku;

use App\Services\Common\CellReport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.29 入金確定の帳票（現行 FormNyukinKakutei の PrintCheckReport・btnNyukinNikkeiReport_Click）
 *
 *   使用料入金チェック表：テンプレート「使用料入金チェック表.xlsx」。表示中の行。施設使用料はサポート預り金を引いた額（[No701]）。
 *   入金日計表：テンプレート「入金日計表.xlsx」の4つのシート
 *     ・入金日計表（一般）：入金方法・口座が変わるところで小計、最後に合計。ページは「1／3」の形
 *     ・その他使用料日計表・その他使用料集計詳細：一般の中に顧客コード 950143（別紙）があるとき。収入場所ごとにページを分ける
 *       現行のまま：別紙の行の数だけ、同じページをくり返し出す（現行は別紙の請求番号ごとにくり返すが、読む条件は確定日だけのため）
 *     ・入金日計表（財団分）：財団の行があるときだけ
 *   値の書き方は現行と同じ：列の名前の「**名前」に書く。空の値は書かない。「yyyy/MM/dd」の文字は日付として書く。
 *
 * 2026-12-04 古屋さん依頼「お金：No.29 入金確定」
 */
class No029Print
{
    public const BESSI_KOKCD = '950143';

    // 2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」：No.48 の現行は古い作りの入金日計表なので、違うところを切り替えられるようにした（No048Print）
    /** ページを「1／3」でなく数だけで書く */
    protected bool $plainPage = false;
    /** 小計のあとサポート預り金の小計を 0 に戻す（No.48 の現行は戻さない） */
    protected bool $resetSAzukari = true;
    /** 一般で催物名が「預り金」の行は利用終了日を空にする（No.48 の現行はしない） */
    protected bool $blankAzukari = true;

    /**
     * 使用料入金チェック表（現行 PrintCheckReport）
     *
     * @param list<array<string, mixed>> $rows 表示中の行（f_nyukin_ReadData の列）
     */
    public function check(array $rows, string $login): Spreadsheet
    {
        $sheet = '使用料入金チェック表';
        $x = new CellReport(resource_path('templates/Kingaku/使用料入金チェック表.xlsx'));
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $last = 0;
        foreach ($rows as $r) {
            $last = max($last, (int) str_replace('/', '', (string) ($r['入金日'] ?? '')));
        }
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $n = count($rows);
        foreach ($rows as $i => $row) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            // 請求書番号の行を次の行へ写す（罫線のため。最後の行と、ページの最後の行では写さない）
            if (! ($n - 1 <= $i) && $y < $max - 1) {
                $x->rowCopy('**請求書番号', $y, $y + 1);
            }
            if ($y === 0) {
                $x->text('**[担当者名]', $login);
                $x->cell('**[発行日]', new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
                $x->cell('**[最終入金日]', self::date(sprintf('%08d', $last)));
                foreach ($row as $col => $v) {
                    self::put($x, '**[' . $col . ']', $v);
                }
            }
            // [No701] 施設使用料からサポート預り金を除く（列はサポート預り金が先に来る）
            $serv = 0;
            foreach ($row as $col => $v) {
                if ($v === null || $v === '' || is_bool($v)) {
                    continue;
                }
                if ($col === 'サポート預り金') {
                    $serv = (int) $v;
                    self::put($x, '**' . $col, $v, 0, $y);
                } elseif ($col === '施設使用料' && ! self::isYmd($v)) {
                    self::put($x, '**' . $col, (int) $v - $serv, 0, $y);
                } else {
                    self::put($x, '**' . $col, $v, 0, $y);
                }
            }
            if ((string) ($row['催物名'] ?? '') === '預り金') {
                // 現行のまま：テンプレートに「**使用終了日」は無いので何も変わらない
                $x->text('**使用終了日', '', 0, $y);
            }
            $y += $dansu;
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 集計詳細のテンプレートに無い名前（現行は「印字エラー」を出してそこで止める）を先に調べる
     *
     * @param list<array<string, mixed>> $bessi2
     * @return string|null 無い名前（「**コピー単価」など）
     */
    public function missingBessi2(array $bessi2): ?string
    {
        $x = new CellReport(resource_path('templates/Kingaku/入金日計表.xlsx'));
        $x->pageStart('その他使用料集計詳細');
        foreach ($bessi2 as $row) {
            foreach (['単価', '数量', '単位', '使用料'] as $f) {
                $name = '**' . (string) ($row['備品種別名称'] ?? '') . $f;
                if (! $x->has($name)) {
                    return $name;
                }
            }
        }

        return null;
    }

    /**
     * 入金日計表（現行 btnNyukinNikkeiReport_Click → PrintNikkei・PrintBessi1・PrintBessi2・PrintNikkeiZaidan）
     *
     * @param list<array<string, mixed>> $nikkei  一般（確定済・確定日がその日）
     * @param list<array<string, mixed>> $zaidan  財団
     * @param list<array<string, mixed>> $bessi1  その他使用料日計表
     * @param list<array<string, mixed>> $bessi2  その他使用料集計詳細
     * @param int                        $cnt     総ページ数に足す行数（その日の入金方法・口座の組の数）
     * @param bool                       $bessi2Ok 集計詳細を出すか（テンプレートに無い名前があれば出さない）
     */
    public function nikkei(array $nikkei, array $zaidan, array $bessi1, array $bessi2, int $cnt, string $login, bool $bessi2Ok): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Kingaku/入金日計表.xlsx'));
        $maxN = $x->var('**最大行数', 0, '設定(入金日計表)');
        $dansuN = $x->var('**段数', 1, '設定(入金日計表)');
        $maxB = $x->var('**最大行数', 0, '設定(その他使用料日計表)');
        $dansuB = $x->var('**段数', 1, '設定(その他使用料日計表)');

        $bessiNo = $this->printNikkei($x, $nikkei, $cnt, $maxN, $dansuN, $login, false);
        foreach ($bessiNo as $_) {
            $this->printBessi1($x, $bessi1, $maxB, $dansuB, $login);
        }
        if ($bessi2Ok) {
            foreach ($bessiNo as $_) {
                $this->printBessi2($x, $bessi2);
            }
        }
        if ($zaidan !== []) {
            $this->printNikkei($x, $zaidan, $cnt, $maxN, $dansuN, $login, true);
        }

        return $x->finish();
    }

    /**
     * 入金日計表（一般は PrintNikkei、財団は PrintNikkeiZaidan）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<string> 別紙（顧客コード 950143）の請求書番号
     */
    protected function printNikkei(CellReport $x, array $rows, int $cnt, int $max, int $dansu, string $login, bool $zaidan): array
    {
        $sheet = '入金日計表';
        $bessi = [];
        $n = count($rows);
        $p = 1;
        $pp = ($n + $cnt + 1 <= $max) ? 1 : (int) ceil(($n + $cnt + 1) / max(1, $max));
        $y = 0;
        $tmp = null;
        $s = ['前受金' => 0, '未収金' => 0, 'サポート預り金' => 0, '預り金' => 0, '合計' => 0];
        $g = $s;
        $x->pageStart($sheet);
        foreach ($rows as $i => $row) {
            $tmp = $row;
            $this->kaiPage($x, $y, $p, $pp, $max, $sheet, $row, $login);
            foreach ($row as $col => $v) {
                self::put($x, '**' . $col, $v, 0, $y);
            }
            if ($this->blankAzukari && ! $zaidan && (string) ($row['催物名'] ?? '') === '預り金') {
                $x->text('**利用終了日', '', 0, $y);
            }
            foreach (array_keys($s) as $k) {
                if ($zaidan && ($k === 'サポート預り金' || $k === '預り金')) {
                    continue;
                }
                $s[$k] += (int) ($row[$k] ?? 0);
                $g[$k] += (int) ($row[$k] ?? 0);
            }
            $next = $rows[$i + 1] ?? null;
            if ($next === null || ($row['入金方法'] ?? null) !== ($next['入金方法'] ?? null) || ($row['口座'] ?? null) !== ($next['口座'] ?? null)) {
                $y += $dansu;
                $this->kaiPage($x, $y, $p, $pp, $max, $sheet, $row, $login);
                if (($row['入金方法'] ?? '') === '現金') {
                    $x->text('**顧客名', '　現金小計', 0, $y);
                } elseif (($row['入金方法'] ?? '') === '振込') {
                    $x->text('**顧客名', '　振込（' . (string) ($row['口座'] ?? '') . '）小計', 0, $y);
                }
                $this->sums($x, $s, $y, $zaidan);
                $keep = $s['サポート預り金'];
                $s = array_map(fn () => 0, $s);
                if (! $this->resetSAzukari) {
                    // No.48 の現行：サポート預り金の小計だけ 0 に戻さない（次の小計に足されていく）
                    $s['サポート預り金'] = $keep;
                }
            }
            if (! $zaidan && trim((string) ($row['顧客コード'] ?? '')) === self::BESSI_KOKCD) {
                $bessi[] = (string) ($row['請求書番号'] ?? '');
            }
            $y += 1;
        }
        $this->kaiPage($x, $y, $p, $pp, $max, $sheet, $tmp, $login);
        $x->text('**顧客名', '    合    計', 0, $y);
        $this->sums($x, $g, $y, $zaidan);
        // 余分に写した罫線の行を消す
        $x->rowDelete('**請求書番号', $y + 1);
        $x->pageEnd();

        return $bessi;
    }

    /** @param array<string, int> $s */
    protected function sums(CellReport $x, array $s, int $y, bool $zaidan): void
    {
        $x->cell('**前受金', $s['前受金'], 0, $y);
        $x->cell('**未収金', $s['未収金'], 0, $y);
        if (! $zaidan) {
            $x->cell('**サポート預り金', $s['サポート預り金'], 0, $y);
            $x->cell('**預り金', $s['預り金'], 0, $y);
        }
        $x->cell('**合計', $s['合計'], 0, $y);
    }

    /**
     * その他使用料日計表（現行 PrintBessi1）：収入場所が変わるところで合計を出してページを分ける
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
        foreach ($rows as $i => $row) {
            $tmp = $row;
            $this->kaiPage($x, $y, $p, $p, $max, $sheet, $row, $login);
            foreach ($row as $col => $v) {
                self::put($x, '**' . $col, $v, 0, $y);
            }
            $sum += (int) ($row['合計'] ?? 0);
            $next = $rows[$i + 1] ?? null;
            $kai = false;
            if ($next !== null && ($row['収入場所'] ?? null) !== ($next['収入場所'] ?? null)) {
                $y += $dansu;
                $this->kaiPage($x, $y, $p, $p, $max, $sheet, $tmp, $login);
                $x->text('**顧客名称', '合  計', 0, $y);
                $x->cell('**合計', $sum, 0, $y);
                $sum = 0;
                $x->rowDelete('**顧客名称', $y + 1);
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
                $kai = true;
            }
            if (! $kai) {
                $y += $dansu;
            }
        }
        $this->kaiPage($x, $y, $p, $p, $max, $sheet, $tmp, $login);
        $x->text('**顧客名称', '合  計', 0, $y);
        $x->cell('**合計', $sum, 0, $y);
        $x->rowDelete('**顧客名称', $y + 1);
        $x->pageEnd();
    }

    /**
     * その他使用料集計詳細（現行 PrintBessi2）：「**備品種別名称＋単価・数量・単位・使用料」に書く。収入場所が変わるとページを分ける
     *
     * @param list<array<string, mixed>> $rows
     */
    protected function printBessi2(CellReport $x, array $rows): void
    {
        $sheet = 'その他使用料集計詳細';
        $x->pageStart($sheet);
        foreach ($rows as $i => $row) {
            foreach ($row as $col => $v) {
                self::put($x, '**' . $col, $v);
            }
            foreach (['単価', '数量', '単位', '使用料'] as $f) {
                self::put($x, '**' . (string) ($row['備品種別名称'] ?? '') . $f, $row[$f] ?? null);
            }
            $next = $rows[$i + 1] ?? null;
            if ($next !== null && ($row['収入場所'] ?? null) !== ($next['収入場所'] ?? null)) {
                $x->pageEnd();
                $x->pageStart($sheet);
            }
        }
        $x->pageEnd();
    }

    /** 現行 KaiPageNikkeiShori：改ページ・罫線の行を写す・見出し */
    protected function kaiPage(CellReport $x, int &$y, int &$p, int $pp, int $max, string $sheet, ?array $row, string $login): void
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
            if ($sheet === '入金日計表') {
                $x->rowCopy('**請求書番号', $y, $y + 1);
            } elseif ($sheet === 'その他使用料日計表') {
                $x->rowCopy('**顧客名称', $y, $y + 1);
            }
        }
        if ($y === 0) {
            $x->text('**[担当者名]', $login);
            $x->cell('**[発行日]', new \DateTimeImmutable());
            // 現行 String.Format("{0:000}／{1:000}", p.ToString(), pp.ToString)：文字に書式は効かないので「1／3」の形になる
            if ($sheet === '入金日計表' && ! $this->plainPage) {
                $x->text('**[ページ]', $p . '／' . $pp);
            } else {
                $x->cell('**[ページ]', $p);
            }
            foreach ($row as $col => $v) {
                self::put($x, '**[' . $col . ']', $v);
            }
        }
    }

    /** 現行の書き方：空は書かない・「yyyy/MM/dd」は日付・文字は文字・数は数 */
    protected static function put(CellReport $x, string $name, mixed $v, int $dx = 0, int $dy = 0): void
    {
        if ($v === null || $v === '' || is_bool($v)) {
            return;
        }
        if (is_string($v) && self::isYmd($v)) {
            $x->cell($name, self::date(str_replace('/', '', $v)), $dx, $dy);
        } elseif (is_string($v)) {
            $x->text($name, $v, $dx, $dy);
        } else {
            $x->cell($name, $v, $dx, $dy);
        }
    }

    protected static function isYmd(mixed $v): bool
    {
        return is_string($v) && preg_match('#^\d{4}/\d{2}/\d{2}$#', $v) === 1;
    }

    protected static function date(string $ymd): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', $ymd);

        return $d === false ? null : $d;
    }
}
