<?php

declare(strict_types=1);

namespace App\Services\Common\Yoyaku;

use RuntimeException;

/**
 * 見積データの作成を止める（現行 SetMitumoriTable の Return False・落ちるところ）
 *   messages：止める前に現行が出していたメッセージ。呼ぶ側は最後に「見積データ作成に失敗しました。」を足す。
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class MitumoriSakuseiStop extends RuntimeException
{
    /** @param list<array{title: string, message: string}> $messages */
    public function __construct(public readonly array $messages)
    {
        parent::__construct('見積データ作成に失敗しました。');
    }
}
