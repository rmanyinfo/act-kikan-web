<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.80 部屋マスタ メンテナンス（現行 マスターメンテナンス/heyaMst）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No080HeyaRepository extends BaseRepository
{
    /** 新規登録・更新で書く列（現行の fieldSet の順） */
    public const WRITE_COLUMNS = ['heyanm', 'hntekib1', 'heyanm2', 'hntekib2', 'heyanm3', 'hntekib3', 'heyanm4', 'hntekib4', 'kikaku', 'kaskbn', 'bunkbn', 'bunsu', 'kai', 'okukbn', 'timkbn', 'btekib1', 'timkbn2', 'btekib2', 'timkbn3', 'btekib3', 'timkbn4', 'btekib4', 'saikbn', 'teikbn', 'syukbn', 'syucd', 'heyakbn', 'syukb2', 'reikbn', 'reiryo1', 'tekib1', 'reiryo2', 'tekib2', 'reiryo3', 'tekib3', 'reiryo4', 'tekib4', 'mokucd1', 'mokucd2', 'mokucd3', 'mokucd4', 'mokucd5', 'mokucd6', 'keitai1', 'ninzu1', 'keitai2', 'ninzu2', 'keitai3', 'ninzu3', 'keitai4', 'ninzu4', 'gaikbn', 'telgai', 'telno1', 'telno2', 'mensek', 'biko', 'rewymd'];

    /** @return list<array<string, mixed>> */
    public function list(string $sisecd): array
    {
        return $this->select($this->sql('Master/No080/heya_List'), ['sisecd' => $sisecd]);
    }

    /** @return list<array<string, mixed>> */
    public function syucdList(): array
    {
        return $this->select($this->sql('Master/No080/syucd_List'));
    }

    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql('Master/No080/code_List'), ['cdsyu' => $cdsyu]);
    }

    /** @param array<string, int|string> $v */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No080/heya_Insert'), $v);
    }

    /** @param array<string, int|string> $v */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No080/heya_Update'), $v);
    }

    /** 部屋と分割部屋設定を消す（部屋が消えた件数） */
    public function delete(string $sisecd, string $heyacd): int
    {
        return (int) $this->transaction(DbException::DELETE, function () use ($sisecd, $heyacd) {
            $n = $this->execute(DbException::DELETE, $this->sql('Master/No080/heya_Delete'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
            if ($n > 0) {
                $this->execute(DbException::DELETE, $this->sql('Master/No080/bunkatu_Delete'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
            }

            return $n;
        });
    }
}