<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Kanri;

/**
 * No.133〜137 Web管理だけで使う表（現行 Settings.php の値をそのまま写した）
 * 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
 */
final class No133KanriSettings
{
    /** $TBL_INST_PART_MANAGE：施設CD → 一覧の「施設」 */
    public const INST_PART_MANAGE = [
        '0' => '研修', '03' => 'コングレス', '21' => '研修', '01' => '中ホール', '02' => '大ホール', '11' => '展示',
    ];

    /** $TBL_STATUS_MANAGE_D：予約一覧の「ステータス」の選択肢（並びも現行のまま）。キャン中停止のメールにも使う */
    public const STATUS_MANAGE_D = [
        '' => '全て', 'e' => '終了', 'a' => '受付手続中', 'c' => '予約確定', '1' => 'CAN', '2' => 'キャン手続中', '3' => 'キャン停止中', '9' => 'NG',
    ];

    /** $TBL_STATUS_MANAGE：表の「ステータス」 */
    public const STATUS_MANAGE = [
        'e' => '終了', '0' => '受付手続中', 'c' => '予約確定', '1' => 'CAN', '2' => 'キャン手続中', '3' => 'キャン停止中', '9' => 'NG',
    ];
}
