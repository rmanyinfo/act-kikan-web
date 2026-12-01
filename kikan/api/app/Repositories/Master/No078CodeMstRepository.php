<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;
use Illuminate\Support\Facades\DB;

/**
 * No.78 コードマスタ メンテナンス（現行 codeMst）の DB 読み書き
 *
 * 現行は SQL を文字列の連結で作っていた（clsDbs）。Web版では SQL ファイル＋バインドにする。
 * パスワード（pass）は読まない。更新では、新しいパスワードが入力されたときだけ書き換える。
 * 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
 */
class No078CodeMstRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function cdsyuList(): array
    {
        return $this->select($this->sql('Master/No078/cdsyu_List'));
    }

    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql('Master/No078/code_List'), ['cdsyu' => $cdsyu]);
    }

    /** @param array<string, mixed> $v */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No078/code_Insert'), [
            'cdsyu' => $v['cdsyu'], 'cd' => $v['cd'], 'cdsynm' => $v['cdsynm'], 'nihong' => $v['nihong'],
            'eisukn' => $v['eisukn'], 'suuji' => $v['suuji'], 'pass' => $v['pass'],
            'entymd' => $v['entymd'], 'rewymd' => $v['rewymd'],
        ]);
    }

    /**
     * 更新（パスワードが入力されていれば、同じトランザクションで書き換える）
     *
     * @param array<string, mixed> $v
     */
    public function update(array $v, ?string $newPass): int
    {
        return DB::transaction(function () use ($v, $newPass) {
            $n = $this->execute(DbException::UPDATE, $this->sql('Master/No078/code_Update'), [
                'cdsyu' => $v['cdsyu'], 'cd' => $v['cd'], 'cdsynm' => $v['cdsynm'], 'nihong' => $v['nihong'],
                'eisukn' => $v['eisukn'], 'suuji' => $v['suuji'], 'entymd' => $v['entymd'], 'rewymd' => $v['rewymd'],
            ]);
            if ($newPass !== null && $newPass !== '') {
                $this->execute(DbException::UPDATE, $this->sql('Master/No078/code_UpdatePass'), [
                    'cdsyu' => $v['cdsyu'], 'cd' => $v['cd'], 'pass' => $newPass,
                ]);
            }

            return $n;
        });
    }

    public function delete(string $cdsyu, string $cd): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No078/code_Delete'), ['cdsyu' => $cdsyu, 'cd' => $cd]);
    }
}
