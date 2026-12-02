<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.83 備品マスタ メンテナンス（現行 マスターメンテナンス/bihinKtMst の frmMain・frmBunrui・frmUchiwake）
 *
 * 表：m_bihinkyotu（大分類 88～90 以外）、m_bihinsetuchiwake（セット内訳）、m_code（SYOSYB・DAIBUN・DAICHU・BIHSYB・BIHKBN・TANI）
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No083BihinRepository extends BaseRepository
{
    /** 備品共通のキー */
    public const KEYS = ['syosyb', 'daibun', 'chubun', 'syobun', 'kikacd', 'hsiscd', 'hheycd'];

    /** 備品共通の書く列（キー以外） */
    public const VALUES = ['kikanm', 'ssicd1', 'zaiko', 'huzoku', 'kaskbn', 'tanicd', 'bihkbn',
        'siyou1', 'tekib1', 'siyou2', 'tekib2', 'siyou3', 'tekib3', 'siyou4', 'tekib4', 'bihfki', 'entymd', 'rewymd'];

    /** セット内訳のキー（セット側） */
    public const SET_KEYS = ['setsyu', 'setdai', 'setchu', 'setsyo', 'setkik', 'setsis', 'sethey'];

    /** @return list<array<string, mixed>> */
    public function codes(string $cdsyu): array
    {
        return $this->select($this->sql('Master/No083/code_List'), ['cdsyu' => $cdsyu]);
    }

    /** @return list<array<string, mixed>> */
    public function shisetu(): array
    {
        return $this->select($this->sql('Master/No083/shisetu_List'));
    }

    /** @return list<array<string, mixed>> */
    public function heya(string $sisecd): array
    {
        return $this->select($this->sql('Master/No083/heya_List'), ['sisecd' => $sisecd]);
    }

    /**
     * 検索の条件を SQL のバインドにする（現行 bihinKyotuMstRead の組み立てと同じ条件）
     *
     * @param array{ssicd1: string, bihkbn: int, nihong: string, code: string} $f
     * @return array<string, int|string>
     */
    private function filter(array $f, bool $withName): array
    {
        $p = [
            'ssicd1' => $f['ssicd1'], 'ssicd1b' => $f['ssicd1'],
            'bihkbn' => $f['bihkbn'], 'bihkbnb' => $f['bihkbn'],
            'code' => $f['code'], 'cdai' => substr($f['code'], 0, 2), 'cchu' => substr($f['code'], 2, 2), 'csyo' => substr($f['code'], 4, 2),
        ];
        if ($withName) {
            $p += ['nihong' => $f['nihong'], 'nihonglike' => '%' . $f['nihong'] . '%'];
        }

        return $p;
    }

    /**
     * @param array{ssicd1: string, bihkbn: int, nihong: string, code: string} $f
     * @return list<array<string, mixed>>
     */
    public function search(array $f, int $kaskbn): array
    {
        $withName = $f['nihong'] !== '';

        return $this->select($this->sql($withName ? 'Master/No083/bihin_SearchName' : 'Master/No083/bihin_Search'),
            $this->filter($f, $withName) + ['kaskbn' => $kaskbn, 'kaskbnb' => $kaskbn]);
    }

    /**
     * @param array{ssicd1: string, bihkbn: int, nihong: string, code: string} $f
     * @return list<array<string, mixed>>
     */
    public function excel(array $f): array
    {
        $withName = $f['nihong'] !== '';

        return $this->select($this->sql($withName ? 'Master/No083/excel_Name' : 'Master/No083/excel'), $this->filter($f, $withName));
    }

    public function updateName(string $cd, string $nihong, string $eisukn, int $ymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No083/name_Update'), ['cd' => $cd, 'nihong' => $nihong, 'eisukn' => $eisukn, 'rewymd' => $ymd]);
    }

    /** @param array{cdsyu: string, cd: string, cdsynm: string, nihong: string, eisukn: string} $row */
    public function insertCode(array $row, int $ymd): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No083/code_Insert'), $row + ['rewymd' => $ymd, 'entymd' => $ymd]);
    }

    /**
     * 現行 bihinWrite：追加・更新をまとめて1つのトランザクションで書く
     *
     * @param list<array{status: int, row: array<string, int|string>}> $recs
     */
    public function write(array $recs): void
    {
        $this->transaction(DbException::UPDATE, function () use ($recs) {
            foreach ($recs as $r) {
                if ($r['status'] === 1) {
                    $this->execute(DbException::INSERT, $this->sql('Master/No083/bihin_Insert'), $r['row']);
                } elseif ($r['status'] === 2) {
                    $this->execute(DbException::UPDATE, $this->sql('Master/No083/bihin_Update'), $r['row']);
                }
            }
        });
    }

    /**
     * 現行 bihinDelete：備品共通と、そのセット内訳を消す
     *
     * @param array<string, int|string> $key KEYS
     */
    public function delete(array $key): void
    {
        $this->transaction(DbException::DELETE, function () use ($key) {
            $this->execute(DbException::DELETE, $this->sql('Master/No083/bihin_Delete'), $key);
            $this->execute(DbException::DELETE, $this->sql('Master/No083/uchiwake_DeleteSet'), $key);
        });
    }

    /**
     * @param array<string, int|string> $set SET_KEYS
     * @return list<array<string, mixed>>
     */
    public function uchiwake(array $set): array
    {
        return $this->select($this->sql('Master/No083/uchiwake_List'), $set);
    }

    /**
     * 現行 bihinUchiwakeMstWrite：追加・更新・削除をまとめて書く
     *
     * @param array<string, int|string>                                            $set SET_KEYS
     * @param list<array{flag: string, row: array<string, int|string>}>             $rows
     */
    public function writeUchiwake(array $set, array $rows): void
    {
        $this->transaction(DbException::UPDATE, function () use ($set, $rows) {
            foreach ($rows as $r) {
                $sql = match ($r['flag']) {
                    'add' => 'Master/No083/uchiwake_Insert',
                    'update' => 'Master/No083/uchiwake_Update',
                    'delete' => 'Master/No083/uchiwake_Delete',
                    default => null,
                };
                if ($sql === null) {
                    continue;
                }
                $p = $set + ($r['flag'] === 'delete' ? ['redno' => $r['row']['redno']] : $r['row']);
                $this->execute($r['flag'] === 'add' ? DbException::INSERT : ($r['flag'] === 'delete' ? DbException::DELETE : DbException::UPDATE), $this->sql($sql), $p);
            }
        });
    }
}
