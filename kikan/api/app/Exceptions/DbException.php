<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * DB の接続・読込などに失敗したとき（現行の DBAccess のエラーにあたる）
 *
 * 画面には現行と同じタイトル・文言を出す（Act.DBAccess.ModuleDBAccess の定数）。
 * 例外の中身（SQL やエラー詳細）は画面に出さず、ログにだけ書く。
 * 2026-12-01 古屋さん依頼（共通部品①：DBアクセスの決まり）
 */
class DbException extends RuntimeException
{
    public const OPEN   = 'open';
    public const READ   = 'read';
    public const INSERT = 'insert';
    public const UPDATE = 'update';
    public const DELETE = 'delete';

    /** @var array<string, array{title: string, message: string}> 現行の文言（変えない） */
    private const MESSAGES = [
        self::OPEN   => ['title' => '接続エラー', 'message' => 'データベースへの接続に失敗しました。'],
        self::READ   => ['title' => '読込エラー', 'message' => 'データの読込に失敗しました'],
        self::INSERT => ['title' => '追加エラー', 'message' => 'データの追加に失敗しました'],
        self::UPDATE => ['title' => '更新エラー', 'message' => 'データの更新に失敗しました'],
        self::DELETE => ['title' => '削除エラー', 'message' => 'データの削除に失敗しました'],
    ];

    public function __construct(public readonly string $kind, ?Throwable $previous = null)
    {
        parent::__construct(self::MESSAGES[$kind]['message'], 0, $previous);
    }

    /** @return array{title: string, message: string} */
    public function toMessage(): array
    {
        return self::MESSAGES[$this->kind];
    }
}
