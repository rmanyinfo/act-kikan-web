<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku\Batch;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.90 Web予約基幹登録（現行 ResUpdateProc）の基幹 DB 側の読み書き
 * （f_yoyakujyokyo・f_yoyakukyotu・f_yoyakusyosai・m_heya・m_unyojyoken・m_shisetu・m_saibankanri）
 *
 * SQL は resources/sql/WebYoyaku/Batch/No090/。採番そのものは基幹 Web の新規予約と同じ部品（ShisetuShinkiService::saiban）。
 * 書き込みは kikan.allow_write（このバッチでは BatchRunner が WEBYOYAKU_ALLOW_WRITE に合わせる）。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No090ResUpdateKikanRepository extends BaseRepository
{
    private const D = 'WebYoyaku/Batch/No090/';

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** @return array{0:int,1:int,2:int}|null 予約状況の午前・午後・夜の予約番号（行が無ければ null。NULL は 0 として扱う＝現行 ChkAkiProc） */
    public function jyokyoAki(string $sisecd, string $heyacd, int $taiymd): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'f_yoyakujyokyo_ReadAki'), ['sisecd' => $sisecd, 'heyacd' => $heyacd, 'taiymd' => $taiymd]);

        return $r === null ? null : [(int) $r['yoyano1'], (int) $r['yoyano2'], (int) $r['yoyano3']];
    }

    /** @return array<string, mixed>|null 予約状況の予約番号・枝番（現行 SetCancel） */
    public function jyokyoCancel(string $sisecd, string $heyacd, int $taiymd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'f_yoyakujyokyo_ReadCancel'), ['sisecd' => $sisecd, 'heyacd' => $heyacd, 'taiymd' => $taiymd]);
    }

    /** @return array{ynendo:int,yrenbn:int}|null 同じ Web 申込で登録済みの予約共通 */
    public function kyotuWeb(int $wentymd, int $wenthms, string $kokcd): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'f_yoyakukyotu_ReadWeb'), ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd]);

        return $r === null ? null : ['ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn']];
    }

    public function saibanSiyouy(): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'm_saibankanri_ReadSiyouy'))['siyouy'] ?? 0);
    }

    /** @param array<string, int|string> $p ynendo・yrenbn・maxeda・staymd・endymd・kokcd・yoyakb・entymd・wentymd・wenthms */
    public function insertKyotu(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'f_yoyakukyotu_Insert'), $p);
    }

    public function updateMaxeda(int $ynendo, int $yrenbn, int $maxeda): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'f_yoyakukyotu_UpdateMaxeda'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'maxeda' => $maxeda]);
    }

    /** 部屋の時間区分（行が無いときは 0＝現行の初期値） */
    public function heyaTimkbn(string $sisecd, string $heyacd): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'm_heya_ReadTimkbn'), ['sisecd' => $sisecd, 'heyacd' => $heyacd])['timkbn'] ?? 0);
    }

    /** @return array<string, mixed>|null 運用条件の時刻 */
    public function unyoJikan(): ?array
    {
        return $this->selectOne($this->sql(self::D . 'm_unyojyoken_ReadJikan'));
    }

    /** @param array<string, int|string> $p ynendo・yrenbn・yoyeda・siyoub・youbcd・siyouh1・siyouh2・statim・endtim・sisecd・heyacd・entymd */
    public function insertSyosai(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'f_yoyakusyosai_Insert'), $p);
    }

    /** @param array{0:bool,1:bool,2:bool} $t 書く時間帯（午前・午後・夜） */
    public function updateJyokyoYoyaku(string $sisecd, string $heyacd, int $taiymd, int $yoyano, int $yoyeda, array $t): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'f_yoyakujyokyo_UpdateYoyaku'), [
            'sisecd' => $sisecd, 'heyacd' => $heyacd, 'taiymd' => $taiymd, 'yoyano' => $yoyano, 'yoyeda' => $yoyeda,
            't1' => (int) $t[0], 't2' => (int) $t[1], 't3' => (int) $t[2],
        ]);
    }

    /** @param array{0:bool,1:bool,2:bool} $t キャン中にする時間帯 */
    public function updateSyosaiCancel(int $ynendo, int $yrenbn, int $yoyeda, int $kbn, array $t): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'f_yoyakusyosai_UpdateCancel'), [
            'ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda, 'kbn' => $kbn,
            't1' => (int) $t[0], 't2' => (int) $t[1], 't3' => (int) $t[2],
        ]);
    }

    /** @param array{0:bool,1:bool,2:bool} $t キャン中にする時間帯 */
    public function updateJyokyoCancel(string $sisecd, string $heyacd, int $taiymd, int $kbn, array $t): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'f_yoyakujyokyo_UpdateCancel'), [
            'sisecd' => $sisecd, 'heyacd' => $heyacd, 'taiymd' => $taiymd, 'kbn' => $kbn,
            't1' => (int) $t[0], 't2' => (int) $t[1], 't3' => (int) $t[2],
        ]);
    }

    public function shisetuName(string $sisecd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'm_shisetu_ReadName'), ['sisecd' => $sisecd]);

        return $r === null ? null : (string) $r['sisenm'];
    }

    public function heyaName(string $sisecd, string $heyacd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'm_heya_ReadName'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);

        return $r === null ? null : (string) $r['heyanm'];
    }
}
