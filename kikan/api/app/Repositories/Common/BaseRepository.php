<?php

declare(strict_types=1);

namespace App\Repositories\Common;

use App\Exceptions\DbException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Repository（DB の読み書き）の共通の型
 *
 * 決まり（docs/開発ルール.md・docs/共通部品_計画.md）：
 *   ・SQL は現行の DBAccess と同じく、1本ずつファイルに置く（resources/sql/{グループ}/...）。
 *     現行の SQL リソース（*.sql）を移すときは、中身をなるべく変えずにコピーする。
 *   ・パラメータは、現行の「@名前」を「:名前」に書き換えて、必ずバインドで渡す。
 *     現行には文字列の置換（Replace("@SIYOUB", ...)）で値を埋め込んでいる所があるが、Web版ではしない。
 *   ・DB のエラーは DbException に変えて投げる。画面には現行と同じ文言が出る（bootstrap/app.php）。
 *   ・このクラスは読むだけ（select）。書き込み用の関数は、書き込みを作るときに足す。
 *
 * 2026-12-01 古屋さん依頼（共通部品①：DBアクセスの決まり）
 */
abstract class BaseRepository
{
    /**
     * SQL ファイルを読む
     *
     * @param string $name resources/sql からの相対パス（拡張子なし）。例：'Common/m_code_ReadList'
     */
    protected function sql(string $name): string
    {
        $path = resource_path('sql/' . $name . '.sql');
        $text = @file_get_contents($path);
        if ($text === false) {
            throw new RuntimeException("SQL ファイルがありません: {$name}");
        }

        return $text;
    }

    /**
     * 何行かを読む
     *
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    protected function select(string $sql, array $params = []): array
    {
        $rows = $this->run(DbException::READ, fn () => DB::select($sql, $params));

        return array_map(static fn ($r) => (array) $r, $rows);
    }

    /**
     * 1行だけ読む（なければ null）
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    protected function selectOne(string $sql, array $params = []): ?array
    {
        $rows = $this->select($sql, $params);

        return $rows[0] ?? null;
    }

    /**
     * 追加・更新・削除を実行する（件数を返す）
     *
     * 書き込みは .env の KIKAN_ALLOW_WRITE=true のときだけ動く（既定は止めている）。
     * 本物の DB で動かしている間に、うっかり書き込まないため。
     * 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」：本物DBは読み取りのみ
     *
     * @param string               $kind DbException::INSERT / UPDATE / DELETE（失敗したときの文言の区分）
     * @param array<string, mixed> $params
     */
    protected function execute(string $kind, string $sql, array $params = []): int
    {
        if (! config('kikan.allow_write')) {
            throw new WriteDisabledException();
        }

        return $this->run($kind, fn () => DB::affectingStatement($sql, $params));
    }

    /**
     * DB の処理を実行し、失敗したら現行と同じ区分の DbException に変える
     *
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    protected function run(string $kind, callable $fn): mixed
    {
        try {
            return $fn();
        } catch (Throwable $e) {
            // 接続できなかったのか（現行の「接続エラー」）、SQL が失敗したのか（「読込エラー」など）を分ける
            // SQLSTATE が 08 で始まるものは接続の失敗（例：08006 パスワード認証の失敗、サーバーが止まっている）
            $isConnect = ($e instanceof PDOException || $e instanceof QueryException)
                && preg_match('/SQLSTATE\[08/', $e->getMessage()) === 1;
            Log::error(($isConnect ? 'DB接続エラー' : 'DBエラー') . ': ' . $e->getMessage());
            throw new DbException($isConnect ? DbException::OPEN : $kind, $e);
        }
    }
}
