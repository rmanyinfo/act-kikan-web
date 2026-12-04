<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;
use RuntimeException;

/**
 * No.5 予約台帳の新規予約（現行 frmYoyakuAddNew）の DB の読み書きのうち、ほかの画面の Repository に無いもの
 *
 * ・現行は文字をつないで SQL を作っていた所（m_bunkatuheya_read2 の @ADDSQL、f_yoyakujyokyoUPD の @UPD1・@UPD2）も、値はすべてバインドで渡す。
 * ・書くものは呼ぶ側のトランザクション（YoyakuSyosaiKoshinRepository::tx）の中で使う。
 * 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約）
 */
class No005YoyakuAddNewRepository extends BaseRepository
{
    private const D = 'Yoyaku/No005/';

    /** 予約状況に書いてよい列（現行 f_yoyakujyokyoUPD の @UPD1・@UPD2 に入る列） */
    private const JYOKYO_SET = '/^(yoyflg|yoyano|yoyeda|c_yoyano|c_yoyeda|kbiko|kisei|jkisei)[1-3]$/';

    /** 運用条件（現行 m_unyojyokenDAO.ReadUnyojyokenList の 1 行目） @return array<string, mixed>|null */
    public function unyo(): ?array
    {
        return $this->selectOne($this->sql('Common/Ryokin/unyojyoken_Read'));
    }

    /** ダミー顧客（999999） @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_Dummy'), ['kokcd' => $kokcd]);
    }

    /** 部屋の名前（無ければ null。現行 m_bunkatuheya_read の LEFT JOIN m_heya） */
    public function heyaName(string $sisecd, string $heyacd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'heya_Name'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);

        return $r === null ? null : (string) ($r['heyanm'] ?? '');
    }

    /**
     * 分割部屋 1〜30 がこの並びの部屋（31 番目からは空）になっている結合部屋（現行 m_bunkatuheya_read2。1 行目を使う）
     *
     * @param list<string> $heyacds 分割部屋 1 から順の部屋コード（30 まで）
     * @return array{ketuheyacd:string, ketuheyanm:string}|null
     */
    public function ketugo(string $sisecd, array $heyacds): ?array
    {
        $sql = $this->sql(self::D . 'bunkatu_Ketugo');
        $b = ['sisecd' => $sisecd];
        for ($x = 1; $x <= 30; $x++) {
            $c = sprintf('a.buncd%02d', $x);
            $cd = $heyacds[$x - 1] ?? '';
            if ($cd !== '') {
                $sql .= " AND {$c} = :b{$x}";
                $b["b{$x}"] = $cd;
            } else {
                $sql .= " AND ({$c} IS NULL OR {$c} = '')";
            }
        }
        $r = $this->selectOne($sql, $b);

        return $r === null ? null : ['ketuheyacd' => (string) ($r['ketuheyacd'] ?? ''), 'ketuheyanm' => (string) ($r['ketuheyanm'] ?? '')];
    }

    /** @param array<string, mixed> $r 予約詳細（syosai_Insert2 の列） */
    public function syosaiInsert(array $r): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'syosai_Insert2'), $r);
    }

    /**
     * 予約状況の列を書く（現行 f_yoyakujyokyoUPD：UPDATE f_yoyakujyokyo SET @UPD1 @UPD2 WHERE taiymd AND sisecd AND heyacd）
     *
     * @param array<string, int|string> $set 列 → 値
     */
    public function jyokyoSet(int $taiymd, string $sisecd, string $heyacd, array $set): void
    {
        if ($set === []) {
            return;
        }
        $cols = [];
        $b = ['w_taiymd' => $taiymd, 'w_sisecd' => $sisecd, 'w_heyacd' => $heyacd];
        foreach ($set as $c => $v) {
            if (preg_match(self::JYOKYO_SET, $c) !== 1) {
                throw new RuntimeException("予約状況に書けない列です: {$c}");
            }
            $cols[] = "{$c} = :s_{$c}";
            $b["s_{$c}"] = $v;
        }
        $this->execute(DbException::UPDATE, 'UPDATE f_yoyakujyokyo SET ' . implode(', ', $cols) . ' WHERE taiymd = :w_taiymd AND sisecd = :w_sisecd AND heyacd = :w_heyacd', $b);
    }
}
