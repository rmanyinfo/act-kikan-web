<?php

declare(strict_types=1);

namespace App\Repositories\Kingaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.48 入金日計表チェック（現行 Act.Kakutei.NyukinNikkeiCheck の FormNyukinNikleiCheck）の DB の読み書き
 *
 * SQL は resources/sql/Kingaku/No048/（現行の SQL リソースをそのまま写した。No.29 と同じ名前でも中身が古いものがあるため別に置く）。
 * 現行の DBUtil.LoadDataTable と同じく「SELECT * FROM (SQL) AS Q WHERE 条件 ORDER BY 並び」で読む。条件の値はバインド。
 * 2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
 */
class No048NyukinNikkeiCheckRepository extends BaseRepository
{
    private const D = 'Kingaku/No048/';

    /**
     * @param string               $name  nyukin_ReadData / nyukin_ReadNikkeiZaidan / nyukin_ReadNikkeiBessi1 / nyukin_ReadNikkeiBessi2
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function read(string $name, string $where, array $params, string $order): array
    {
        $s = "SELECT * FROM (\n" . $this->sql(self::D . $name) . "\n) AS Q";
        if ($where !== '') {
            $s .= " WHERE {$where}";
        }
        if ($order !== '') {
            $s .= " ORDER BY {$order}";
        }

        return $this->select($s, $params);
    }

    /**
     * 異動情報（現行 btnDisp：済 = true／btnHdisp・起動時：済 = false）。新しい順
     *
     * @return list<array<string, mixed>>
     */
    public function idou(bool $sumi): array
    {
        return $this->read('idojyohounk_ReadData', $sumi ? '済 = true' : '済 = false', [], ' 年月日 DESC , 時分秒 DESC ');
    }

    /** 異動情報の済をつける・外す（現行 dgvIdou_CellValueChanged → f_idojyohounk_UpdateStart） */
    public function updateIdou(int $entymd, int $enttim, bool $sumi): int
    {
        return $this->transaction(DbException::UPDATE, fn () => $this->execute(DbException::UPDATE, $this->sql(self::D . 'idojyohounk_UpdateStart'),
            ['sumi' => $sumi ? 1 : 0, 'entymd' => $entymd, 'enttim' => $enttim]));
    }
}
