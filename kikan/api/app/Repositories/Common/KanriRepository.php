<?php

declare(strict_types=1);

namespace App\Repositories\Common;

use App\Services\Common\KanriService;

/**
 * 管理帳票（FormKanri）の一覧を読む
 *
 * SQL は resources/sql/Kanri/プログラムID/テンプレート名.sql（現行テンプレートの **CommandText をそのまま写したもの）。
 * 2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
 */
class KanriRepository extends BaseRepository
{
    /**
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function read(string $programId, string $sqlName, string $where, array $params, string $sort): array
    {
        return $this->select(KanriService::wrap($this->sql('Kanri/' . $programId . '/' . $sqlName), $where, $sort), $params);
    }

    /**
     * 画面ごとの SQL（resources/sql/ からの名前）で読む
     *
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function readSql(string $name, string $where, array $params, string $sort, array $replace = []): array
    {
        return $this->select(KanriService::wrap(strtr($this->sql($name), $replace), $where, $sort), $params);
    }

    /** @return list<array<string, mixed>> */
    public function rawSelect(string $name, array $params = []): array
    {
        return $this->select($this->sql($name), $params);
    }
}
