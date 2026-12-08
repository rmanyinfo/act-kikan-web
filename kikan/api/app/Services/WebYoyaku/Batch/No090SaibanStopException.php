<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

use RuntimeException;

/**
 * No.90：採番に 2 回失敗したので、この回の処理を打ち切る（現行 ResUpdateProc_NEW の Exit For）
 *
 * トランザクションの中から投げて、その指示の書き込みを全部戻す。メールは呼んだ側が送る。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No090SaibanStopException extends RuntimeException
{
}
