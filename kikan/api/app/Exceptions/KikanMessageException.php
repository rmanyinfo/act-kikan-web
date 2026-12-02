<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * 現行の MessageBox.Show(文言, タイトル) をそのまま画面に返すための例外
 *
 * トランザクションの途中で止めたいとき（例：採番の重複）に投げると、ロールバックされて、
 * 画面には現行と同じタイトル・文言が出る（bootstrap/app.php で JSON に変える）。
 * 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
 */
class KikanMessageException extends RuntimeException
{
    public function __construct(
        public readonly string $title,
        string $message,
        public readonly int $status = 422,
        public readonly ?string $focus = null,
    ) {
        parent::__construct($message);
    }
}
