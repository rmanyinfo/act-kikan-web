<?php

declare(strict_types=1);

namespace App\Services\Kingaku;

/**
 * No.48 入金日計表チェックの帳票（現行 FormNyukinNikleiCheck の btnNyukinNikkeiReport_Click・LeftNikkeiPrint_main）
 *
 * テンプレートは No.29 と同じ「入金日計表.xlsx」（現行も Act.Kakutei.NyukinKakutei のフォルダのものを使う）。
 * 流れは No.29 の入金日計表（No029Print::nikkei）と同じ。現行 No.48 の古い作りのまま違うところ：
 *   ・ページは数だけ（No.29 は「1／3」）
 *   ・サポート預り金の小計を 0 に戻さない（次の小計に足されていく）
 *   ・催物名が「預り金」の行も利用終了日を書く
 *   ・一般は画面の一覧の行そのまま（顧客種別で分けない。左の印刷は CSV の行）。財団分は入金確定日の財団の行を DB から読む
 *
 * 2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
 */
class No048Print extends No029Print
{
    public function __construct()
    {
        $this->plainPage = true;
        $this->resetSAzukari = false;
        $this->blankAzukari = false;
    }
}
