<?php

declare(strict_types=1);

namespace App\Repositories\Common\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.8 施設予約・No.11 予約詳細の帳票で読むデータ（resources/sql/Common/Yoyaku/Print/）
 *
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
 */
class YoyakuPrintRepository extends BaseRepository
{
    private const D = 'Common/Yoyaku/Print/';

    /** @return list<array<string, mixed>> 鍵使用書のデータ（現行 Read_YoyakuSyosai。取消・キャンセル・マスタ段階は出ない） */
    public function uchiawase(int $yn, int $yr, int $ye): array
    {
        return $this->select($this->sql(self::D . 'uchiawase_Syosai'), ['yn' => $yn, 'yr' => $yr, 'ye' => $ye]);
    }

    /** @return list<array<string, mixed>> 請求（Z か S）の入金状態ごとの合計（現行 Read_seikyuchkZ・Read_seikyuchkS） */
    public function seikyuChk(string $seisyu, int $yn, int $yr): array
    {
        return $this->select($this->sql(self::D . 'seikyu_Chk'), ['seisyu' => $seisyu, 'snendo' => $yn, 'srenbn' => $yr]);
    }

    /** 分割の請求（Z か S）があるか（現行 Read_seikyuchkBun・Read_seikyuchkSBun） */
    public function seikyuBun(string $seisyu, int $yn, int $yr): bool
    {
        return $this->select($this->sql(self::D . 'seikyu_Bun'), ['seisyu' => $seisyu, 'snendo' => $yn, 'srenbn' => $yr]) !== [];
    }

    /** @return list<array<string, mixed>> 備品ご利用明細書のデータ（現行 Read_BihinMeisai） */
    public function bihin(int $yn, int $yr, int $ye): array
    {
        return $this->select($this->sql(self::D . 'bihin_Meisai'), ['yn' => $yn, 'yr' => $yr, 'ye' => $ye]);
    }

    /**
     * 予約詳細枝番情報一覧の「他規制」（現行 f_yoyakujyokyo_ReadKiseiDisp。並びは他規制CD）
     *
     * @return list<array<string, mixed>>
     */
    public function kiseiDisp(int $yoyano, int $yoyeda, int $symd, int $eymd): array
    {
        $p = [];
        for ($i = 1; $i <= 24; $i++) {
            $p["y{$i}"] = $yoyano;
            $p["e{$i}"] = $yoyeda;
        }
        for ($i = 1; $i <= 6; $i++) {
            $p["s{$i}"] = $symd;
            $p["t{$i}"] = $eymd;
        }

        return $this->select($this->sql(self::D . 'ichiran_KiseiDisp'), $p);
    }

    // ---------------------------------------------------------------- 区切り6b 申込書・確認書・変更確認書・仮予約確認書・事業計画書（2026-12-03）

    /** @return array<string, mixed>|null 予約共通（現行 f_yoyaku_Read） */
    public function shoruiKyotu(int $yn, int $yr): ?array
    {
        return $this->selectOne($this->sql(self::D . 'shorui_Kyotu'), ['yn' => $yn, 'yr' => $yr]);
    }

    /** @return list<array<string, mixed>> 明細（取消・キャンセルを除く。処理日付・施設・部屋の順） */
    public function shoruiSyosai(int $yn, int $yr): array
    {
        return $this->select($this->sql(self::D . 'shorui_Syosai'), ['yn' => $yn, 'yr' => $yr]);
    }

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** @return array<string, mixed>|null 書く前の予約共通（行を押さえる） */
    public function shoruiKyotuForUpdate(int $yn, int $yr): ?array
    {
        return $this->selectOne($this->sql(self::D . 'shorui_KyotuForUpdate'), ['yn' => $yn, 'yr' => $yr]);
    }

    /** @param array<string, mixed> $p 予約共通の出力日・段階（shorui_Update.sql の :名前 全部） */
    public function shoruiUpdate(array $p): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'shorui_Update'), $p);
    }

    // ---------------------------------------------------------------- 区切り6c 変更取消申込書（2026-12-03）

    /** @return list<array<string, mixed>> 変更前の候補（出力した日時・出力書式） */
    public function htmHenkoList(int $yn, int $yr): array
    {
        return $this->select($this->sql(self::D . 'htm_HenkoList'), ['yn' => $yn, 'yr' => $yr]);
    }

    /** @return list<array<string, mixed>> 変更前の行 */
    public function htmHenkoRead(int $yn, int $yr, int $ymdhms): array
    {
        return $this->select($this->sql(self::D . 'htm_HenkoRead'), ['yn' => $yn, 'yr' => $yr, 'ymdhms' => $ymdhms]);
    }

    /** 部屋の時間区分（'12:00' か '12:30'） */
    public function htmHeyaJikan(string $sisecd, string $heyacd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'htm_HeyaJikan'), ['sisecd' => $sisecd, 'heyacd' => $heyacd])['時間区分'] ?? '12:30');
    }

    /** 請求済額（請求の合計） */
    public function htmSeikyuSum(int $yn, int $yr): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'htm_SeikyuSum'), ['yn' => $yn, 'yr' => $yr])['seikyuzg'] ?? 0);
    }

    /** 担当者名（無ければ null） */
    public function htmTanto(string $cd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'htm_Tanto'), ['cd' => $cd]);

        return $r === null ? null : (string) $r['担当者名'];
    }

    /** @param array<string, mixed> $r 変更申込書用データの1行 */
    public function yoyakuhenkoInsert(array $r): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'yoyakuhenko_Insert'), $r);
    }
}
