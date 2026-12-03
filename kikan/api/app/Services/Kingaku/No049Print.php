<?php

declare(strict_types=1);

namespace App\Services\Kingaku;

use App\Services\Common\CellReport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.49 収入日計表チェックの帳票（現行 FormShunyuNikleiCheck の btnShunyuNikkeiReport_Click・LeftNikkeiPrint_main）
 *
 * テンプレートは No.30 と同じ「収入日計表.xlsx」（現行も Act.Kakutei.ShunyuKakutei のフォルダのものを使う）。
 * その他使用料日計表・改ページ・見出しは No.30（No030Print）と同じ。収入日計表の明細は現行 No.49 の古い作りのまま：
 *   ・行の列をそのまま「**列名」に書く（No.30 は市負担を引いた額を書く）
 *   ・合計・小計は施設使用料・雑収入・前受金・未収金・使用料合計をそのまま足す
 *   ・市負担（浜松市（軽減負担））の行は足さない
 *   ・顧客種別が「1」「財団のみ」の行は出さない。右（一覧）は催物名が「預り金」の行も出さない（左の CSV には催物名が無い）
 *
 * 2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」
 */
class No049Print extends No030Print
{
    private const SUM = ['施設使用料', '雑収入', '前受金', '未収金', '使用料合計'];

    /**
     * @param list<array<string, mixed>> $rows   右は一覧の行、左は CSV の行
     * @param list<array<string, mixed>> $bessi1 その他使用料日計表（確定処理日 = 右の日）
     * @param bool                       $left   左（CSV）の印刷か
     */
    public function nikkei49(array $rows, array $bessi1, string $login, bool $left): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Kingaku/収入日計表.xlsx'));
        $maxN = $x->var('**最大行数', 0, '設定(収入日計表)');
        $dansuN = $x->var('**段数', 1, '設定(収入日計表)');
        $maxB = $x->var('**最大行数', 0, '設定(その他使用料日計表)');
        $dansuB = $x->var('**段数', 1, '設定(その他使用料日計表)');

        $rows = array_values(array_filter($rows, fn ($r) => (string) ($r['顧客種別'] ?? '') !== '1'
            && (string) ($r['顧客種別'] ?? '') !== '財団のみ'
            && ($left || (string) ($r['催物名'] ?? '') !== '預り金')));
        $bessiNo = $this->printOld($x, $rows, $maxN, $dansuN, $login);
        // 現行：別紙の予約番号の数だけ、その他使用料日計表をくり返す（No.30 と同じ）
        foreach ($bessiNo as $_) {
            $this->printBessi1($x, $bessi1, $maxB, $dansuB, $login);
        }

        return $x->finish();
    }

    /**
     * 現行 PrintNikkei・PrintNikkeiex
     *
     * @param list<array<string, mixed>> $rows
     * @return list<string> 別紙の予約番号
     */
    private function printOld(CellReport $x, array $rows, int $max, int $dansu, string $login): array
    {
        $sheet = '収入日計表';
        $bessi = [];
        $p = 1;
        $y = 0;
        $tmp = null;
        $z = array_fill_keys(self::SUM, 0);
        $all = $kou = $syu = $sif = $z;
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
            $line = [];
            foreach (self::SUM as $k) {
                $line[$k] = (int) ($row[$k] ?? 0);
            }
            $all = self::add($all, $line);
            if ((string) ($row['利益'] ?? '') === '公') {
                if (self::str($row['請求種類'] ?? null) === 'S') {
                    $kou = self::add($kou, $line);
                } else {
                    $sif = self::add($sif, $line);
                }
            } else {
                $syu = self::add($syu, $line);
            }
            if ((string) ($row['顧客名'] ?? '') === '別紙のとおり') {
                $bessi[] = (string) ($row['予約番号'] ?? '');
            }
            $y += $dansu;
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
}
