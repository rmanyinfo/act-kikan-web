<?php

declare(strict_types=1);

namespace App\Repositories\Common;

use App\Exceptions\DbException;
use App\Services\Common\KanriService;
use Illuminate\Support\Facades\DB;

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

    /**
     * 一覧の列（現行：起動時の WHERE 0 = 1 でも列は出る）。数の列は num
     * 2026-12-04 No.45～52：画面ごとに列を書かず、SQL の列から作るため
     *
     * @param array<string, string> $rename DB が小文字にした名前を現行の名前に戻す
     * @return list<array{name: string, num: bool}>
     */
    public function columns(string $programId, string $sqlName, array $rename = []): array
    {
        $sql = KanriService::wrap($this->sql('Kanri/' . $programId . '/' . $sqlName), '0 = 1', '');
        $st = $this->run(DbException::READ, fn () => DB::getPdo()->query($sql));
        $cols = [];
        for ($i = 0; $i < $st->columnCount(); $i++) {
            $m = $st->getColumnMeta($i);
            $name = (string) $m['name'];
            $cols[] = ['name' => $rename[$name] ?? $name, 'num' => in_array($m['native_type'] ?? '', ['int2', 'int4', 'int8', 'numeric', 'float4', 'float8'], true)];
        }

        return $cols;
    }

    /**
     * テンプレートごとの一覧の列
     *
     * @param list<string> $templates
     * @param array<string, string> $rename
     * @return array<string, list<array{name: string, num: bool}>>
     */
    public function columnsAll(string $programId, array $templates, array $rename = []): array
    {
        $out = [];
        foreach ($templates as $t) {
            $out[$t] = $this->columns($programId, pathinfo($t, PATHINFO_FILENAME), $rename);
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    public function rawSelect(string $name, array $params = []): array
    {
        return $this->select($this->sql($name), $params);
    }
}
