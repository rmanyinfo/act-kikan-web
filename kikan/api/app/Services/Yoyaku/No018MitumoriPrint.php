<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

use App\Services\Common\CellReport;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * 見積書・見積明細書（現行 Act.Yoyaku.MitumoriSyokai の OutPutShori・OutPutShori_Syosai・KaiPageShori・KaiPageShori_Syosai）
 *
 * 現行の書き方を 1 行ずつ写した（改ページ・小計・サポートサービスの行の出し方、ページ数の数え方も現行どおり）。
 *   ・行は見積明細（f_mitumori_Syosai_Read）の行。列の型は現行の mdtMeisai と同じにする（数量・単価・金額・見積額は数、ほかは文字）
 *   ・備考①（$biko1：No → 文字）・備考②・「ご利用日＊」は画面の今の値（現行も画面の値で出していた）
 * 現行で止まってしまうところは止めずに出す（docs/画面/No018_見積照会.md）：
 *   ・施設の行（明細区分 1）の名前に全角の空白が無いとき（現行は Substring でエラー）→ 名前をそのまま使う
 *   ・数・日付が空のとき（明細の無い見積）→ 0・空として出す
 *
 * 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
 */
class No018MitumoriPrint
{
    public const SHEET_MITU = 'アクトシティ浜松お見積書';

    public const SHEET_MEISAI = 'アクトシティ浜松お見積明細書';

    /** 現行 mdtMeisai で Integer の列 */
    private const INT_COLS = ['数量', '単価', '金額', '施設見積額', '諸室見積額', '冷暖房見積額', '駐車場見積額', '備品見積額', '雑収入', '使用料', '減免率', '合計見積額'];

    private const SISETU = 'ご利用施設・ご利用備品等';

    private CellReport $x;

    private bool $ast = false;

    private int $p = 1;

    private int $y = 0;

    /**
     * サポートサービス見積照会（No.38 Act.SS.Yoyaku.MitumoriSyokai）の書き方にする
     *   見積書：サポートサービスの行も明細として出す（現行 2022-06-03「ソース紛失のためコピー作成した際に追加」。その日の小計にはサポートの金額が 2 回足される）
     *   見積明細書：サポートサービスの見出しの前の小計を出さない
     * 2026-12-04 古屋さん依頼「サポート：No.38 サポートサービス見積照会」
     */
    public bool $ss = false;

    /** 総ページ数（現行の数え方。試験で使う） */
    public int $pp = 0;

    private string $sheet = '';

    /**
     * 明細の行を現行の mdtMeisai の形にする（数の列は int、ほかは文字。空は null）
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, string>      $biko1 No → 備考①（画面で直した値）
     * @return list<array<string, mixed>>
     */
    public static function table(array $rows, array $biko1 = []): array
    {
        $out = [];
        foreach ($rows as $r) {
            $o = [];
            foreach ($r as $k => $v) {
                $k = (string) $k;
                $k = $k === 'no' ? 'No' : $k;
                if ($v === null) {
                    $o[$k] = null;
                } elseif (in_array($k, self::INT_COLS, true)) {
                    $o[$k] = (int) $v;
                } else {
                    $o[$k] = (string) $v;
                }
            }
            $no = (string) ($o['No'] ?? '');
            if (array_key_exists($no, $biko1)) {
                $o['備考1'] = $biko1[$no];
            }
            $out[] = $o;
        }

        return $out;
    }

    /**
     * 見積書（現行 OutPutShori）
     *
     * @param list<array<string, mixed>> $rows table() の行
     */
    public function mitumori(array $rows, string $biko2, bool $ast, DateTimeImmutable $now): Spreadsheet
    {
        $dt = $rows;
        // 備品・諸室・その他費用の行をまとめる（現行：2 行目からは金額を最初の行に足し、その行は -1 にして出さない）
        $bihinCnt = 0;
        $bihinSisetu = '';
        $bihinRowNum = 0;
        $syosiCnt = 0;
        $syosiRowNum = 0;
        $sonotCnt = 0;
        $sonotRowNum = 0;
        $n = count($dt);
        for ($i = 0; $i < $n; $i++) {
            $kbn = $dt[$i]['明細区分'] ?? null;
            if ($kbn === '1') {
                $name = (string) ($dt[$i][self::SISETU] ?? '');
                $pos = mb_strrpos($name, '　');
                $bihinSisetu = $pos === false ? $name : mb_substr($name, 0, $pos);
            }
            if ($kbn === '2') {
                if ($bihinCnt === 0) {
                    $dt[$i][self::SISETU] = $bihinSisetu . '　備品';
                    $bihinRowNum = $i;
                } else {
                    $dt[$bihinRowNum]['金額'] = self::ci($dt[$bihinRowNum]['金額'] ?? null) + self::ci($dt[$i]['金額'] ?? null);
                    $dt[$bihinRowNum]['数量'] = 0;
                    $dt[$bihinRowNum]['単価'] = 0;
                    $dt[$i]['金額'] = -1;
                }
                $bihinCnt++;
                $syosiCnt = 0;
                $sonotCnt = 0;
            } elseif ($kbn === '3') {
                if ($syosiCnt === 0) {
                    $dt[$i][self::SISETU] = $bihinSisetu . '　諸室';
                    $syosiRowNum = $i;
                } else {
                    $dt[$syosiRowNum]['金額'] = self::ci($dt[$syosiRowNum]['金額'] ?? null) + self::ci($dt[$i]['金額'] ?? null);
                    $dt[$syosiRowNum]['数量'] = 0;
                    $dt[$syosiRowNum]['単価'] = 0;
                    $dt[$i]['金額'] = -1;
                }
                $bihinCnt = 0;
                $syosiCnt++;
                $sonotCnt = 0;
            } elseif ($kbn === '5') {
                if ($sonotCnt === 0) {
                    $dt[$i][self::SISETU] = $bihinSisetu . '　その他費用';
                    $sonotRowNum = $i;
                } else {
                    $dt[$sonotRowNum]['金額'] = self::ci($dt[$sonotRowNum]['金額'] ?? null) + self::ci($dt[$i]['金額'] ?? null);
                    $dt[$sonotRowNum]['数量'] = 0;
                    $dt[$sonotRowNum]['単価'] = 0;
                    $dt[$i]['金額'] = -1;
                }
                $bihinCnt = 0;
                $syosiCnt = 0;
                $sonotCnt++;
            } else {
                $bihinCnt = 0;
                $syosiCnt = 0;
                $sonotCnt = 0;
            }
        }

        $this->begin(resource_path('templates/Yoyaku/' . self::SHEET_MITU . '.xlsx'), self::SHEET_MITU, $dt, $ast, $now);
        $x = $this->x;
        $max = 15;
        $max2 = 32;
        $tmp = null;
        $dayTotal = 0;
        $intSup = 0;
        $sCnt = 0;
        foreach ($dt as $row) {
            if ($this->p >= 2) {
                $max = $max2; // 2 ページ目からの行数
            }
            if ($this->y === 0) {
                $tmp = $row;
            }
            if (($row['明細区分'] ?? null) === '9') {
                if ($sCnt === 0) {
                    if (! self::same($row, $tmp)) {
                        $this->kaiPage($max, $tmp, false);
                        $this->line('小計', $dayTotal, true);
                        $dayTotal = 0;
                        $this->y++;
                    }
                    $dayTotal = self::ci($row['金額'] ?? null);
                    $this->put('**利用日', $this->riyoubi($row), $this->y);
                    $sCnt = 1;
                } else {
                    // サポートサービス向け処理
                    $dayTotal += self::ci($row['金額'] ?? null);
                }
                if ($this->ss) {
                    // No.38：通常の行と同じように明細も出す（現行 Act.SS.Yoyaku.MitumoriSyokai のまま）
                    $intSup = $this->detail($row, $tmp, $max, $biko2, $dayTotal);
                }
            } else {
                // 通常印字処理
                if (! self::same($row, $tmp)) {
                    $this->kaiPage($max, $tmp, false);
                    $this->line('小計', $dayTotal, true);
                    $dayTotal = 0;
                    $this->y++;
                }
                $intSup = $this->detail($row, $tmp, $max, $biko2, $dayTotal);
            }
            $tmp = $row;
        }
        if ($sCnt === 1) {
            $this->kaiPage($max, $tmp, false);
            $this->line('サポートサービス料', $intSup, false);
            $this->y++;
        } else {
            $this->kaiPage($max, $tmp, false);
            $this->line('小計', $dayTotal, true);
            $this->y++;
        }
        $this->kaiPage($max, $tmp, false);
        $this->line('合計', $tmp['合計見積額'] ?? null, false);

        return $x->finish();
    }

    /**
     * 見積明細書（現行 OutPutShori_Syosai）
     *
     * @param list<array<string, mixed>> $rows table() の行
     */
    public function meisai(array $rows, string $biko2, bool $ast, DateTimeImmutable $now): Spreadsheet
    {
        $dt = $rows;
        $this->begin(resource_path('templates/Yoyaku/' . self::SHEET_MEISAI . '.xlsx'), self::SHEET_MEISAI, $dt, $ast, $now);
        $x = $this->x;
        $max = 15;
        $max2 = 32;
        $tmp = null;
        $dayTotal = 0;
        $sCnt = 0;
        $sKingk = 0;
        foreach ($dt as $row) {
            if ($this->p >= 2) {
                $max = $max2;
            }
            if ($this->y === 0) {
                $tmp = $row;
            }
            if (($row['明細区分'] ?? null) === '9') {
                // サポートサービス向け処理
                if ($sCnt === 0) {
                    if (! $this->ss) {
                        $this->kaiPage($max, $tmp, true);
                        $this->line('小計', $dayTotal, true);
                        $dayTotal = 0;
                        $this->y++;
                    }
                    $this->kaiPage($max, $tmp, true);
                    // 現行：見出し「サポートサービス」（金額も空・備考は書かない）
                    $this->put('**' . self::SISETU, 'サポートサービス', $this->y);
                    $this->blank(['**数量', '**単価', '**金額', '**午前', '**午後', '**夜間', '**延長']);
                    $dayTotal = 0;
                    $this->y++;
                    $sCnt = 1;
                }
                $this->kaiPage($max, $row, true);
                $this->header($row, $biko2);
                if (self::printable($row)) {
                    if (! self::same($row, $tmp)) {
                        $this->put('**利用日', $this->riyoubi($row), $this->y);
                    }
                    $this->put('**' . self::SISETU, $row[self::SISETU] ?? null, $this->y);
                    if (self::ci($row['単価'] ?? null) === 0 && self::ci($row['数量'] ?? null) === 0) {
                        $this->blank(['**数量', '**単価']);
                    } else {
                        $this->put('**数量', $row['数量'] ?? null, $this->y);
                        $this->put('**単価', $row['単価'] ?? null, $this->y);
                    }
                    $this->blank(['**午前', '**午後', '**夜間', '**延長']);
                    $this->put('**金額', $row['金額'] ?? null, $this->y);
                    $this->put('**備考', $row['備考1'] ?? null, $this->y);
                    $dayTotal += self::ci($row['金額'] ?? null);
                    $this->y++;
                    $sKingk += self::ci($row['手数料'] ?? null);
                }
            } else {
                // 通常印字処理（明細書はマイナスの行も出す）
                if (! self::same($row, $tmp)) {
                    $this->kaiPage($max, $tmp, true);
                    $this->line('小計', $dayTotal, true);
                    $dayTotal = 0;
                    $this->y++;
                }
                $this->kaiPage($max, $row, true);
                $this->header($row, $biko2);
                if (! self::same($row, $tmp)) {
                    $this->put('**利用日', $this->riyoubi($row), $this->y);
                }
                $this->put('**' . self::SISETU, $row[self::SISETU] ?? null, $this->y);
                if (self::ci($row['単価'] ?? null) === 0 && self::ci($row['数量'] ?? null) === 0) {
                    $this->blank(['**数量', '**単価']);
                } else {
                    $this->put('**数量', $row['数量'] ?? null, $this->y);
                    $this->put('**単価', $row['単価'] ?? null, $this->y);
                }
                $this->jikan($row);
                $this->put('**金額', $row['金額'] ?? null, $this->y);
                $this->put('**備考', self::tandoku($row['備考1'] ?? null), $this->y);
                $dayTotal += self::ci($row['金額'] ?? null);
                $this->y++;
            }
            $tmp = $row;
        }
        if ($sCnt === 1) {
            // サポートサービスを出したときは、独自の小計とサポート手数料を明細として出す
            $this->kaiPage($max, $tmp, true);
            $this->line('　小計', $dayTotal, true);
            $dayTotal = 0;
            $this->y++;
            $this->kaiPage($max, $tmp, true);
            $this->line('　サポートサービス手数料', $sKingk, false);
            $this->y++;
        } else {
            $this->kaiPage($max, $tmp, true);
            $this->line('小計', $dayTotal, true);
            $this->y++;
        }
        $this->kaiPage($max, $tmp, true);
        $this->line('合計', $tmp['合計見積額'] ?? null, false);

        return $x->finish();
    }

    /**
     * 見積書の明細 1 行（現行 OutPutShori の「通常印字処理」の改ページ・見出し・明細）。サポート金額を返す
     * 2026-12-04 No.38 でサポートサービスの行にも使うため、No.18 の書き方のまま関数にした
     */
    private function detail(array $row, ?array $tmp, int $max, string $biko2, int &$dayTotal): int
    {
        $this->kaiPage($max, $row, false);
        $this->header($row, $biko2);
        $intSup = self::ci($row['サポート金額'] ?? null);
        // 2015-02-23 市負担割引表示のため、マイナスでも「浜松市負担額」「直前割引」は出す（現行のコメント）
        if (self::printable($row)) {
            if (! self::same($row, $tmp)) {
                $this->put('**利用日', $this->riyoubi($row), $this->y);
            }
            $this->put('**' . self::SISETU, $row[self::SISETU] ?? null, $this->y);
            if (self::ci($row['単価'] ?? null) === 0 && self::ci($row['数量'] ?? null) === 0) {
                $this->blank(['**数量', '**単価', '**午前', '**午後', '**夜間', '**延長']);
            } else {
                $this->put('**数量', $row['数量'] ?? null, $this->y);
                $this->put('**単価', $row['単価'] ?? null, $this->y);
                $this->blank(['**午前', '**午後', '**夜間', '**延長']);
            }
            $this->put('**金額', $row['金額'] ?? null, $this->y);
            $this->put('**備考', $row['備考1'] ?? null, $this->y);
            $dayTotal += self::ci($row['金額'] ?? null);
            $this->y++;
        }

        return $intSup;
    }

    /** 帳票を始める：ページ数を数える（現行「見積書の行数が分からないため、一度ダミーで集計する」）・1 ページ目・発行日 */
    private function begin(string $path, string $sheet, array $dt, bool $ast, DateTimeImmutable $now): void
    {
        $this->x = new CellReport($path);
        $this->sheet = $sheet;
        $this->ast = $ast;
        $this->p = 1;
        $max = 15;
        $max2 = 32;
        $y = 0;
        $tmp = null;
        foreach ($dt as $row) {
            if ($y === 0) {
                $tmp = $row;
            }
            if (! self::same($row, $tmp)) {
                $y++;
            }
            if (self::printable($row)) {
                $y++;
            }
            $tmp = $row;
        }
        $y += 2; // 小計行・合計行
        // 2020-11-10（No048）総ページ数の計算方法修正（現行のコメント）
        $this->pp = $y - $max <= 0 ? 1 : ($y > $max ? (int) ceil(($y - $max) / $max2) + 1 : 1);
        $this->y = 0;
        $this->x->pageStart($sheet);
        $this->x->cell('**発行日', $now);
    }

    /** 改ページ・見出し（現行 KaiPageShori・KaiPageShori_Syosai） */
    private function kaiPage(int $max, ?array $row, bool $syosai): void
    {
        if ($row === null) {
            return;
        }
        if ($this->y > 0 && $this->y > $max - 1) {
            $this->x->pageStart($this->sheet . '(2)');
            $this->p++;
            $this->y = 0;
        }
        if ($this->y === 0) {
            $this->x->text('**ページ数', $this->pageText());
            $this->put('**利用日', $this->riyoubi($row), 0);
            $this->put('**' . self::SISETU, $row[self::SISETU] ?? null, 0);
            $this->put('**数量', $row['数量'] ?? null, 0);
            $this->put('**単価', $row['単価'] ?? null, 0);
            if ($syosai) {
                $this->put('**金額', $row['金額'] ?? null, 0);
                $this->put('**備考', self::tandoku($row['備考1'] ?? null), 0);
                $this->jikan($row);
            } else {
                $this->blank(['**午前', '**午後', '**夜間', '**延長']);
                $this->put('**金額', $row['金額'] ?? null, 0);
                $this->put('**備考', $row['備考1'] ?? null, 0);
            }
        }
    }

    /** 明細の行ごとに書く見出しの値（現行は行ごとに毎回書いていた） */
    private function header(array $row, string $biko2): void
    {
        $x = $this->x;
        $x->text('**ページ数', $this->pageText());
        $this->put('**郵便番号', $row['郵便番号'] ?? null);
        $this->put('**住所', $row['住所'] ?? null);
        $this->put('**住所方書', $row['住所方書'] ?? null);
        $this->put('**顧客名', ($row['顧客名漢字'] ?? '') . '　　様');
        $this->put('**見積番号', $row['見積番号'] ?? null);
        $this->put('**予約番号', $row['予約番号'] ?? null);
        $this->put('**合計見積額', $row['合計見積額'] ?? null);
        $this->put('**催事名称', $row['催物名'] ?? null);
        if ($this->ast) {
            $this->put('**開始日', '＊＊＊＊年＊＊月＊＊日');
            $this->put('**終了日', '＊＊＊＊年＊＊月＊＊日');
        } else {
            $this->put('**開始日', self::date($row['開始日'] ?? null));
            $this->put('**終了日', self::date($row['終了日'] ?? null));
        }
        $this->put('**施設見積額', $row['施設見積額'] ?? null);
        $this->put('**諸室見積額', $row['諸室見積額'] ?? null);
        $this->put('**冷暖房見積額', $row['冷暖房見積額'] ?? null);
        $this->put('**備品見積額', $row['備品見積額'] ?? null);
        $this->put('**SS料', self::ci($row['サポート金額'] ?? null));
        // 2020-10-26（No035改）その他使用料に駐車場料金・雑収入を足す（現行のコメント）
        $this->put('**使用料', self::ci($row['使用料'] ?? null) + self::ci($row['駐車場見積額'] ?? null) + self::ci($row['雑収入'] ?? null));
        $this->put('**備考2', $biko2);
    }

    /** 小計・合計などの行（施設の欄に文字、金額。備考を空にするかは現行どおり） */
    private function line(string $label, mixed $kingaku, bool $biko): void
    {
        $this->put('**' . self::SISETU, $label, $this->y);
        $this->blank(['**数量', '**単価', '**午前', '**午後', '**夜間', '**延長']);
        $this->put('**金額', $kingaku, $this->y);
        if ($biko) {
            $this->blank(['**備考']);
        }
    }

    /** 明細書の午前・午後・夜間・延長（0 は空。現行は文字の値をそのまま） */
    private function jikan(array $row): void
    {
        foreach (['午前', '午後', '夜間', '延長'] as $k) {
            $v = $row[$k] ?? null;
            $this->put('**' . $k, self::ci($v) === 0 ? '' : $v, $this->y);
        }
    }

    /** @param list<string> $names */
    private function blank(array $names): void
    {
        foreach ($names as $n) {
            $this->x->text($n, '', 0, $this->y);
        }
    }

    /** 値を書く：数・日付はそのまま、文字は文字として（数字の文字も数にしない。現行の DataTable の型のとおり） */
    private function put(string $name, mixed $v, int $dy = 0): void
    {
        if ($v === null) {
            return;
        }
        if (is_int($v) || $v instanceof DateTimeImmutable) {
            $this->x->cell($name, $v, 0, $dy);
        } else {
            $this->x->text($name, str_replace("\r\n", "\n", (string) $v), 0, $dy);
        }
    }

    /** 現行 String.Format("{0:000}／{1:000}", p.ToString(), pp.ToString)：文字を渡しているので 0 で埋まらない */
    private function pageText(): string
    {
        return $this->p . '／' . $this->pp;
    }

    /** 利用日（現行 Date.Parse(利用日).ToString("M月dd日").Replace("月0", "月")。「ご利用日＊」なら「＊月＊日」） */
    private function riyoubi(array $row): ?string
    {
        if ($this->ast) {
            return '＊月＊日';
        }
        $d = self::date($row['利用日'] ?? null);

        return $d === null ? (string) ($row['利用日'] ?? '') : str_replace('月0', '月', $d->format('n月d日'));
    }

    /** 2018-02-19 DEW [891]・2018-03-09 DEW [952]「単独」の備考は改行をカンマに、空白を改行に（現行のコメント） */
    private static function tandoku(?string $v): ?string
    {
        if ($v === null || ! str_contains($v, '単独')) {
            return $v;
        }

        return str_replace(' ', "\r\n", str_replace("\r\n", ',', $v));
    }

    private static function printable(array $row): bool
    {
        $name = (string) ($row[self::SISETU] ?? '');

        return ! (self::ci($row['金額'] ?? null) < 0) || str_contains($name, '浜松市負担額') || str_contains($name, '直前割引');
    }

    /** 現行 row.Item("利用日").Equals(tmpRow.Item("利用日")) */
    private static function same(array $row, ?array $tmp): bool
    {
        return $tmp !== null && ($row['利用日'] ?? null) === ($tmp['利用日'] ?? null);
    }

    private static function ci(mixed $v): int
    {
        return $v === null || $v === '' ? 0 : (int) $v;
    }

    private static function date(?string $v): ?DateTimeImmutable
    {
        if ($v === null) {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y/m/d', $v);

        return $d !== false && $d->format('Y/m/d') === $v ? $d : null;
    }
}
