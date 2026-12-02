<?php

declare(strict_types=1);

namespace App\Repositories\Seikyu;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.23 請求情報（料金情報。現行 Act.Seikyu.SeikyuNyuryoku の FormSeikyuNyuryoku）の DB 読込
 *
 * 区切り1（表示）では、書くのは「編集中」の印（f_dispchk）だけ。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
 */
class No023SeikyuJohoRepository extends BaseRepository
{
    private const D = 'Seikyu/No023/';

    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql(self::D . 'code_List'), ['cdsyu' => $cdsyu]);
    }

    public function codeName(string $cdsyu, string $cd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'code_Read'), ['cdsyu' => $cdsyu, 'cd' => $cd]);

        return $r === null ? null : (string) ($r['nihong'] ?? '');
    }

    /** @return array<string, mixed>|null */
    public function kyotu(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kyotu_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function syosaiExists(int $ynendo, int $yrenbn): bool
    {
        $r = $this->selectOne($this->sql(self::D . 'syosai_Count'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);

        return (int) ($r['cnt'] ?? 0) > 0;
    }

    /** @return list<array<string, mixed>> 予約の請求（枝番の順） */
    public function seikyuList(int $snendo, int $srenbn): array
    {
        return $this->select($this->sql(self::D . 'seikyu_ReadList'), ['snendo' => $snendo, 'srenbn' => $srenbn]);
    }

    /** @return array<string, mixed>|null */
    public function seikyu(int $snendo, int $srenbn, int $seieda): ?array
    {
        return $this->selectOne($this->sql(self::D . 'seikyu_Read'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    /**
     * あいまい検索の請求（現行 FuncF_SEIKYU_READLIST_SEIKJ／_GOKEIS／_SEIKJ_GOKEIS）
     *
     * @return list<array<string, mixed>>
     */
    public function seikyuAimai(string $seikj, ?int $gokeis): array
    {
        if ($seikj !== '') {
            $p = ['seikj' => "%{$seikj}%", 'seikn' => "%{$seikj}%"];

            return $gokeis === null
                ? $this->select($this->sql(self::D . 'seikyu_ReadList_seikj'), $p)
                : $this->select($this->sql(self::D . 'seikyu_ReadList_seikj_gokeis'), $p + ['gokeis' => $gokeis]);
        }

        return $gokeis === null ? [] : $this->select($this->sql(self::D . 'seikyu_ReadList_gokeis'), ['gokeis' => $gokeis]);
    }

    /** @return list<array<string, mixed>> 顧客の予約（新しい順） */
    public function kyotuByKokcd(string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'kyotu_ReadList_kokcd'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> 催物名で予約（新しい順） */
    public function kyotuByMoyonm(string $moyonm): array
    {
        return $this->select($this->sql(self::D . 'kyotu_ReadList_moyonm'), ['moyonm' => "%{$moyonm}%"]);
    }

    /** @return list<array<string, mixed>> 請求1件の入金（入金番号の順） */
    public function nyukinList(int $snendo, int $srenbn, int $seieda): array
    {
        return $this->select($this->sql(self::D . 'nyukin_List'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    /** @return array<string, mixed>|null */
    public function nyukin(int $nnendo, int $nrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'nyukin_Read'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function rirekiList(int $snendo, int $srenbn): array
    {
        return $this->select($this->sql(self::D . 'rireki_ReadList'), ['snendo' => $snendo, 'srenbn' => $srenbn]);
    }

    /** @return array<string, mixed>|null */
    public function rireki(int $snendo, int $srenbn, int $seieda): ?array
    {
        return $this->selectOne($this->sql(self::D . 'rireki_Read'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    public function azukinAri(string $kokcd): bool
    {
        return $this->select($this->sql(self::D . 'azukin_Ari'), ['kokcd' => $kokcd]) !== [];
    }

    // ── 編集中の印（f_dispchk）

    public function dispchkOther(int $yoybn, int $cutoff): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'dispchk_Other'), ['yoybn' => $yoybn, 'cutoff' => $cutoff]);

        return $r === null ? null : (string) ($r['loginname'] ?? '');
    }

    /** @param array{entymd:int,enttim:int,loginid:int,loginname:string,yoybn:int} $f */
    public function dispchkInsert(array $f): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'dispchk_Insert'), $f);
    }

    /** @param array{entymd:int,enttim:int,loginid:int,yoybn:int} $f */
    public function dispchkDelete(array $f): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'dispchk_Delete'), $f);
    }
}
