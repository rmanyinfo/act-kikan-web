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

    // ── 区切り2：請求書の修正・削除（2026-12-02 古屋さん依頼「No.23 請求情報 区切り2」）

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(string $kind, callable $fn): mixed
    {
        return $this->transaction($kind, $fn);
    }

    /** @return array<string, mixed>|null */
    public function seikyuForUpdate(int $snendo, int $srenbn, int $seieda): ?array
    {
        return $this->selectOne($this->sql(self::D . 'seikyu_ReadForUpdate'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    /** @param array<string, mixed> $p */
    public function updateSeikyusaki(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'seikyu_UpdateSeikyusaki'), $p);
    }

    /** @param array{entymd:int,enttim:int,title:string,kakymd:int,seikyuno:string,sumi:int} $p */
    public function idojyohounkInsert(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'idojyohounk_Insert'), $p);
    }

    /**
     * 請求1件を消す（現行 DeleteSeikyuMain の順：明細を履歴へ → 明細を消す → 請求を履歴へ → 請求を消す）
     * 現行は全部の請求の明細を先に写してから順に消していたが、1件ずつでも結果は同じ
     */
    public function meisaiToRireki(int $snendo, int $srenbn, int $seieda): void
    {
        $k = ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda];
        $this->execute(DbException::INSERT, $this->sql(self::D . 'meisai_ToRireki'), $k);
    }

    public function meisaiDelete(int $snendo, int $srenbn, int $seieda): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'meisai_Delete'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    public function seikyuToRireki(int $snendo, int $srenbn, int $seieda, string $deltan, bool $recalc): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'seikyu_ToRireki'), [
            'snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'deltan' => $deltan, 'recalc' => $recalc ? 1 : 0,
        ]);
    }

    public function seikyuDelete(int $snendo, int $srenbn, int $seieda): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'seikyu_Delete'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    public function seisum(int $snendo, int $srenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'seikyu_GetSeisum'), ['snendo' => $snendo, 'srenbn' => $srenbn])['seisum'] ?? 0);
    }

    public function kyotuUpdateSeiinf(int $ynendo, int $yrenbn, int $seisum, string $seiinf): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_UpdateSeiinf'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'seisum' => $seisum, 'seiinf' => $seiinf]);
    }

    // ── 区切り2b：請求書作成（2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b」）

    /** @return array<string, mixed>|null */
    public function seikyuj(string $kokcd, int $no): ?array
    {
        return $this->selectOne($this->sql(self::D . 'seikyuj_Read'), ['kokcd' => $kokcd, 'seikyujno' => $no]);
    }

    public function sumSftn(int $snendo, int $srenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'seikyu_SumSftn'), ['snendo' => $snendo, 'srenbn' => $srenbn])['goukei'] ?? 0);
    }

    public function hasSeisyu(int $snendo, int $srenbn, string $seisyu): bool
    {
        return $this->select($this->sql(self::D . 'seikyu_ListBySeisyu'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seisyu' => $seisyu]) !== [];
    }

    /** @return array<string, mixed>|null */
    public function calendar(string $sisecd, int $taiym): ?array
    {
        return $this->selectOne($this->sql(self::D . 'calendar_Read'), ['sisecd' => $sisecd, 'taiym' => $taiym]);
    }

    public function maxEda(int $snendo, int $srenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'seikyu_MaxEda'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'snendo2' => $snendo, 'srenbn2' => $srenbn])['maxeda'] ?? 0);
    }

    /** @param array<string, mixed> $row */
    public function seikyuInsert(array $row): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'seikyu_Insert'), $row);
    }

    /** @param array<string, mixed> $row */
    public function meisaiInsert(array $row): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'meisai_Insert'), $row);
    }

    // ── 区切り3：入金・取消入金（2026-12-02 古屋さん依頼「No.23 請求情報 区切り3」）

    /** @return array<string, mixed>|null 入金番号の採番（トランザクションの中で FOR UPDATE） */
    public function saibanNyunoLock(): ?array
    {
        return $this->selectOne($this->sql(self::D . 'saiban_NyunoLock'));
    }

    public function saibanNyunoUpdate(int $newno, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'saiban_NyunoUpdate'), ['newno' => $newno, 'rewymd' => $rewymd]);
    }

    /** @param array<string, mixed> $row */
    public function nyukinInsert(array $row): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'nyukin_Insert'), $row);
    }

    public function kyotuAddNyukin(int $ynendo, int $yrenbn, int $gokkin, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_AddNyukin'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'gokkin' => $gokkin, 'rewymd' => $rewymd]);
    }

    /** @param array<string, mixed> $p */
    public function seikyuUpdateNyukin(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'seikyu_UpdateNyukin'), $p);
    }

    /** @return array{ae:int,bf:int,cg:int,dh:int} 請求明細の調整額 */
    public function meisaiChos(int $snendo, int $srenbn, int $seieda): array
    {
        $o = [];
        foreach (['ae' => ['A', 'E'], 'bf' => ['B', 'F'], 'cg' => ['C', 'G'], 'dh' => ['D', 'H']] as $k => [$a, $b]) {
            $r = $this->selectOne($this->sql(self::D . 'meisai_Chos'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'bisykb1' => $a, 'bisykb2' => $b]);
            $o[$k] = (int) ($r['siryo'] ?? 0);
        }

        /** @var array{ae:int,bf:int,cg:int,dh:int} $o */
        return $o;
    }

    public function nyukinUpdateTKriyu(int $nnendo, int $nrenbn, int $torkbn, int $jyoyano): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'nyukin_UpdateTKriyu'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn, 'torkbn' => $torkbn, 'jyoyano' => $jyoyano]);
    }

    // ── 区切り4：預り金（2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」）

    /** @return list<array<string, mixed>> 預り金の入金（入金番号の順） */
    public function azukinNyukinList(int $snendo, int $srenbn, int $seieda): array
    {
        return $this->select($this->sql(self::D . 'azukin_NyukinList'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    /** @return list<array<string, mixed>> 預り金ありの一覧（その顧客の預り金） */
    public function azukinDialogList(string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'azukin_DialogList'), ['kokcd' => $kokcd]);
    }

    /** @return array<string, mixed>|null 採番の最終値（読むだけ） */
    public function saibanRead(string $saisyu): ?array
    {
        return $this->selectOne($this->sql(self::D . 'saiban_Read'), ['saisyu' => $saisyu]);
    }

    /** @return array<string, mixed>|null 採番の最終値（トランザクションの中で FOR UPDATE） */
    public function saibanLock(string $saisyu): ?array
    {
        return $this->selectOne($this->sql(self::D . 'saiban_LockBy'), ['saisyu' => $saisyu]);
    }

    public function saibanUpdate(string $saisyu, int $newno, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'saiban_UpdateBy'), ['saisyu' => $saisyu, 'newno' => $newno, 'rewymd' => $rewymd]);
    }

    public function yoyanoUsed(int $ynendo, int $yrenbn): bool
    {
        $r = $this->selectOne($this->sql(self::D . 'seikyu_ExistsYoyano'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'ynendo2' => $ynendo, 'yrenbn2' => $yrenbn]);

        return (int) ($r['cnt'] ?? 0) > 0;
    }

    /** @param array<string, mixed> $p */
    public function kyotuInsertAzukin(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'kyotu_InsertAzukin'), $p);
    }

    /** @param array<string, mixed> $p */
    public function syosaiInsertAzukin(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'syosai_InsertAzukin'), $p);
    }

    /** @param array<string, mixed> $p */
    public function henkoInsert(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'henko_Insert'), $p);
    }

    /** 預り金の削除（現行 DeleteAzukarikin：予約共通・予約詳細・請求・入金を、予約番号で全部） */
    public function azukinDelete(int $nendo, int $renbn): void
    {
        // 読む SQL：azukin_DeleteKyotu.sql・azukin_DeleteSyosai.sql・azukin_DeleteSeikyu.sql・azukin_DeleteNyukin.sql（名前を組み立てるので全部書いておく）
        foreach (['Kyotu', 'Syosai', 'Seikyu', 'Nyukin'] as $t) {
            $this->execute(DbException::UPDATE, $this->sql(self::D . 'azukin_Delete' . $t), ['nendo' => $nendo, 'renbn' => $renbn]);
        }
    }

    /** @param array<string, mixed> $p */
    public function azukinSeikyuUpdate(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'azukin_SeikyuUpdate'), $p);
    }

    /** @param array<string, mixed> $row */
    public function azukinNyukinUpdate(array $row): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'azukin_NyukinUpdate'), $row);
    }

    public function kyotuUpdateAzukin(int $ynendo, int $yrenbn, int $nyukin, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_UpdateAzukin'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'nyukin' => $nyukin, 'rewymd' => $rewymd]);
    }

    public function kokkj(string $kokcd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'kokyaku_Kokkj'), ['kokcd' => $kokcd]);

        return $r === null ? null : (string) ($r['kokkj'] ?? '');
    }

    // ── 区切り5：帳票（2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」）

    /** @return array<string, mixed>|null 請求書用の請求（現行 ReadSeikyuJhoho） */
    public function printSeikyu(string $seino): ?array
    {
        return $this->selectOne($this->sql(self::D . 'print_Seikyu'), ['seino' => $seino]);
    }

    /** @return list<array<string, mixed>> 請求書用の明細（現行 ReadSeikyuMeisaiJhoho、レコード番号の順） */
    public function printMeisai(string $seino): array
    {
        return $this->select($this->sql(self::D . 'print_Meisai'), ['seino' => $seino]);
    }

    public function printSumNyukinZ(int $snendo, int $srenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'print_SumNyukinZ'), ['snendo' => $snendo, 'srenbn' => $srenbn])['gokei'] ?? 0);
    }

    /** @return array<string, mixed>|null */
    public function printUnyo(): ?array
    {
        return $this->selectOne($this->sql(self::D . 'print_Unyo'));
    }

    public function printKyotuKokcd(int $ynendo, int $yrenbn): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'print_KyotuKokcd'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn])['kokcd'] ?? '');
    }

    public function printUpdateHakosu(int $snendo, int $srenbn, int $seieda): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'print_UpdateHakosu'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]);
    }

    public function meisaiUpdateBiko(int $snendo, int $srenbn, int $seieda, int $recno, string $biko): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'meisai_UpdateBiko'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'recno' => $recno, 'biko' => $biko]);
    }

    /** @return array<string, mixed>|null 領収書用の入金（現行 readryosyujhoho） */
    public function ryosyuRead(int $nnendo, int $nrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'ryosyu_Read'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    /** @return array<string, mixed>|null */
    public function ryosyuNyukin(int $nnendo, int $nrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'ryosyu_Nyukin'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    public function ryosyuUpdateRyono(int $nnendo, int $nrenbn, int $ryono): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'ryosyu_UpdateRyono'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn, 'ryono' => $ryono]);
    }

    public function ryosyuUpdateRyoeda(int $nnendo, int $nrenbn): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'ryosyu_UpdateRyoeda'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    // ── 区切り5c：請求分割（現行 FormSeikyuBunkatu。2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c」）

    /** @return array<string, mixed>|null 同じ請求種類の分割の子の請求（現行 FuncF_SEIKYU_CHK） */
    public function bunkatuSeikyuChk(int $snendo, int $srenbn, string $seisyu): ?array
    {
        return $this->selectOne($this->sql(self::D . 'bunkatu_SeikyuChk'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seisyu' => $seisyu]);
    }

    public function bunkatuMeisaiAny(int $snendo, int $srenbn, int $seieda): bool
    {
        return $this->selectOne($this->sql(self::D . 'bunkatu_MeisaiAny'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda]) !== null;
    }

    /** 主室の明細がほかの請求にもあるか（現行 FuncF_SEIKYU_MEISAI_CHK が 0 = 見つかった） */
    public function bunkatuMeisaiDup(int $snendo, int $srenbn, int $seieda, int $siyoym, string $mei1): bool
    {
        return $this->selectOne($this->sql(self::D . 'bunkatu_MeisaiDup'), [
            'snendo' => $snendo, 'srenbn' => $srenbn, 'mei1' => $mei1,
            'snendo2' => $snendo, 'srenbn2' => $srenbn, 'siyoym' => $siyoym, 'mei12' => $mei1, 'seieda' => $seieda,
        ]) !== null;
    }

    /** @return array<string, mixed>|null */
    public function bunkatuMeisaiRead(int $snendo, int $srenbn, int $seieda, int $recno): ?array
    {
        return $this->selectOne($this->sql(self::D . 'bunkatu_MeisaiRead'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'recno' => $recno]);
    }

    /** @param array<string, mixed> $p */
    public function bunkatuMeisaiUpdate(array $p): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'bunkatu_MeisaiUpdate'), $p);
    }

    public function bunkatuMeisaiDeleteRec(int $snendo, int $srenbn, int $seieda, int $recno): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'bunkatu_MeisaiDeleteRec'), ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'recno' => $recno]);
    }

    /** @param array<string, mixed> $p */
    public function bunkatuSeikyuUpdateMoto(array $p): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'bunkatu_SeikyuUpdateMoto'), $p);
    }

    public function bunkatuKyotuUpdate(int $ynendo, int $yrenbn, int $seieda, int $rewymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'bunkatu_KyotuUpdate'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'seieda' => $seieda, 'rewymd' => $rewymd]);
    }

    /** @return array<string, mixed>|null */
    public function bunkatuKokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'bunkatu_Kokyaku'), ['kokcd' => $kokcd]);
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
