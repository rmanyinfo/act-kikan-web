<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use RuntimeException;

/**
 * No.11 予約詳細の登録で、備品移動（現行 FormSubBihinIdou）の画面を開くための値を返す
 *
 * 登録の処理を備品移動を出す所まで進め（書き込みはしない）、新しい予約詳細で作った一覧を持って戻る。
 * トランザクションの中で投げるので、途中で書いたものがあってもロールバックされる。
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）備品移動」
 */
final class BihinIdouOpenException extends RuntimeException
{
    /**
     * @param array<string, mixed>                     $data     画面の値（BihinService::listData）
     * @param list<array{title:string,message:string}> $warnings ここまでに出た注意
     */
    public function __construct(
        public readonly array $data,
        public readonly array $warnings = [],
    ) {
        parent::__construct('備品移動');
    }
}
