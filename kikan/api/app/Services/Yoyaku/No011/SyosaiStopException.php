<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use RuntimeException;

/**
 * No.11 予約詳細の登録・取消を途中で止める（現行：メッセージを出して Return False／確認のダイアログ）
 *
 * ・messages：出すメッセージ（現行の MessageBox.Show の順。空なら何も出さずに止める＝現行で「いいえ」を押したとき）
 * ・confirm：まだ答えていない確認（画面で出して、答えを付けてもう一度送ってもらう）
 * ・form：止めた時点の画面の値（現行はチェックの途中で画面の値を書き換えていたので、そのまま画面に戻す）
 * ・idou：備品移動（現行 FormSubBihinIdou）の画面を出してほしい（2026-12-03 区切り5 備品移動）
 * トランザクションの中で投げると、書いたものはロールバックされる。
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
final class SyosaiStopException extends RuntimeException
{
    /**
     * @param list<array{title:string,message:string}> $messages
     * @param array<string, mixed>|null                $confirm
     * @param array<string, mixed>|null                $form
     * @param list<array{title:string,message:string}> $warnings
     */
    public function __construct(
        public readonly array $messages,
        public readonly ?array $confirm,
        public readonly ?array $form,
        public readonly array $warnings = [],
        public readonly bool $idou = false,
    ) {
        parent::__construct($messages[0]['message'] ?? ($confirm['message'] ?? '止めました'));
    }
}
