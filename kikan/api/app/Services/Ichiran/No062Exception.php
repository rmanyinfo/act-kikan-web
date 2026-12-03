<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

use App\Exceptions\KikanMessageException;

/**
 * No.62 データ抽出（CSV出力）：現行で例外になって止まるところ（選んだ項目が SQL に無い・項目が 1 つも無いなど）
 * 現行は .NET の例外の画面が出て止まる。Web版はその内容をメッセージで出して止める。
 * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
 */
final class No062Exception extends KikanMessageException
{
    public function __construct(string $message)
    {
        parent::__construct('項目指定データ抽出', $message);
    }
}
