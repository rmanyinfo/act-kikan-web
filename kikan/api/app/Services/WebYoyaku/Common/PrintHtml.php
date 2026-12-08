<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Common;

/**
 * 管理者のプリンターへ送る HTML メールの本文（右に起案・決裁・館長／担当／受付の欄）
 * 現行 RV0004・DC0003（予約番号・詳細／メールの欄あり）と ST0003（なし）で同じ HTML を組み立てていたものを 1 つにした。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
final class PrintHtml
{
    /** @param bool $withYoyakuNo 申込（RV0004・DC0003）は「予約番号：」「詳細 □　メール □」の行も付ける */
    public static function withBox(string $msg, bool $withYoyakuNo): string
    {
        $html = '<html><body>' . nl2br($msg);
        $html .= "<br/><br/><table border='1' style='float: right;border-collapse: collapse;'><tbody>";
        $html .= "<tr><td colspan='3'>　起案:　　　年　　月　　日　</td></tr>";
        $html .= "<tr><td colspan='3'>　決裁:　　　年　　月　　日　</td></tr>";
        $html .= "<tr style='height:15pt;text-align:center;'><td>館長</td><td>担当</td><td>受付</td></tr>";
        $html .= "<tr style='height:43.5pt'><td></td><td></td><td></td></tr>";
        if ($withYoyakuNo) {
            $html .= "<tr><td colspan='3'>予約番号：</td></tr>";
            $html .= "<tr><td style='text-align: center;' colspan='3'>詳細 □　メール □</td></tr>";
        }
        $html .= '</tbody></table>';
        $html .= '</body></html>';

        return $html;
    }
}
