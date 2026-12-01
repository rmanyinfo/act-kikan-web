<?php

declare(strict_types=1);

namespace App\Repositories\Common;

use RuntimeException;

/**
 * DB への書き込みを止めている（KIKAN_ALLOW_WRITE が true でない）ときに投げる
 * 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」：本物DBは読み取りのみ
 */
class WriteDisabledException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('この環境では、DBへの書き込み（登録・更新・削除）を止めています。');
    }
}
