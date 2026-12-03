<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;
use App\Services\Ichiran\No062Table;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * No.62 データ抽出（CSV出力）（現行 Act.CsvData）の SQL
 *
 * 列の並び・同じ名前の列も現行の DataTable と同じにしたいので、並びのまま（FETCH_NUM）と列の型を読む。行は 1 行ずつ受け取る。
 * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
 */
class No062CsvDataRepository extends BaseRepository
{
    /** 現行 My.Resources.○○ */
    public function sqlText(string $name): string
    {
        return $this->sql('Ichiran/No062/' . $name);
    }

    /** @param array<string, int> $params */
    public function load(string $sql, array $params): No062Table
    {
        return $this->run(DbException::READ, function () use ($sql, $params) {
            $st = DB::getPdo()->prepare($sql);
            foreach ($params as $k => $v) {
                $st->bindValue(':' . $k, $v, PDO::PARAM_INT);
            }
            $st->execute();
            $names = [];
            $types = [];
            for ($i = 0; $i < $st->columnCount(); $i++) {
                $m = $st->getColumnMeta($i);
                $names[] = (string) $m['name'];
                $types[] = (string) ($m['native_type'] ?? '');
            }

            // 行の数は pg の結果の数（libpq が持っている）。値は 1 行ずつ受け取る
            return new No062Table($names, $types, $st->rowCount(), fn () => $st->fetch(PDO::FETCH_NUM));
        });
    }
}
