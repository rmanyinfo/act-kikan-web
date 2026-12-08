<?php

declare(strict_types=1);

namespace App\Repositories\Common\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;
use RuntimeException;

/**
 * 予約詳細の更新（現行 f_yoyakusyosaiDAO.UpdateYoyakuSyosaiMainTrn とその中で呼ぶ DAO）の DB の読み書き
 *
 * ・SQL は現行の Resources をそのまま写した resources/sql/Common/Yoyaku/SyosaiKoshin/*.sql を使う。
 * ・1行まるごと読んで、変えて、まるごと書き戻す（現行の構造体と同じ。Update の SQL の :名前 を行から拾って渡す）。
 * ・すべて呼ぶ側のトランザクション（BaseRepository::transaction）の中で使う。
 * No.8 施設予約の登録（区切り4）でも使うので、画面の名前を付けずに置いた。
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
class YoyakuSyosaiKoshinRepository extends BaseRepository
{
    private const D = 'Common/Yoyaku/SyosaiKoshin/';

    /** 予約状況（f_yoyakujyokyo）の列（現行 YoyakuJyokyoData）。文字の列 */
    public const JYOKYO_STR = [
        'sisecd', 'heyacd', 'yoyflg1', 'yoyflg2', 'yoyflg3', 'kisei1', 'kisei2', 'kisei3', 'kbiko1', 'kbiko2', 'kbiko3',
        'o_kisei1', 'o_kbiko1', 'o_kisei2', 'o_kbiko2', 'o_kisei3', 'o_kbiko3',
    ];

    /** 予約状況の列。数の列 */
    public const JYOKYO_INT = [
        'taiymd', 'yoyano1', 'yoyeda1', 'yoyano2', 'yoyeda2', 'yoyano3', 'yoyeda3', 'rewymd', 'entymd',
        'men1', 'aen1', 'men2', 'aen2', 'men3', 'aen3', 'c_yoyano1', 'c_yoyeda1', 'c_yoyano2', 'c_yoyeda2', 'c_yoyano3', 'c_yoyeda3',
        'memo1kbn', 'memo2kbn', 'memo3kbn', 'canc1', 'canc2', 'canc3', 'jkisei1', 'jkisei2', 'jkisei3',
        'o_c_yoyano1', 'o_c_yoyeda1', 'o_jkisei1', 'o_c_yoyano2', 'o_c_yoyeda2', 'o_jkisei2', 'o_c_yoyano3', 'o_c_yoyeda3', 'o_jkisei3',
    ];

    /** 延長の印の列（＊部屋の延長で 0/1 を書く列） */
    private const ENCHO_COLS = ['men1', 'aen1', 'men2', 'aen2', 'men3', 'aen3'];

    // ---------------------------------------------------------------- 読む

    /** @return array<string, mixed>|null */
    public function kyotu(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kyotu_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return array<string, mixed>|null */
    public function syosai(int $ynendo, int $yrenbn, int $yoyeda): ?array
    {
        return $this->selectOne($this->sql(self::D . 'syosai_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** @return list<array<string, mixed>> 予約の全詳細（枝番の順） */
    public function syosaiList(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'syosai_ReadList'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> 予約の、ある施設の詳細（枝番の順） */
    public function syosaiList2(int $ynendo, int $yrenbn, string $sisecd): array
    {
        return $this->select($this->sql(self::D . 'syosai_ReadList2'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'sisecd' => $sisecd]);
    }

    /** @return array<string, mixed>|null 部屋（m_heya の全部の列） */
    public function heya(string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'heya_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /**
     * 規制マスタ（m_Kisei）のその施設・部屋・時間帯の行（現行 m_KiseiDAO.ReadKiseiList）
     * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」：CehckAndUpdateYoyakuJyokyoTrn で使う
     *
     * @return list<array<string, mixed>>
     */
    public function kiseiList(string $sisecd, string $heyacd, string $siyouh): array
    {
        return $this->select($this->sql(self::D . 'kisei_ReadList'), ['msisecd' => $sisecd, 'mheyacd' => $heyacd, 'msiyouh' => $siyouh]);
    }

    /** @return array<string, mixed>|null 分割部屋 */
    public function bunkatuheya(string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'bunkatuheya_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @return array<string, mixed>|null 予約状況 */
    public function jyokyo(int $taiymd, string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'jyokyo_Read'), ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @return array<string, mixed>|null 予約詳細の集計（予約共通に入れる値） */
    public function syosaiSum(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'syosai_Sum'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'q_ynendo' => $ynendo, 'q_yrenbn' => $yrenbn]);
    }

    /** 取消でない詳細の件数 */
    public function kensu(int $ynendo, int $yrenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'syosai_CheckKensu'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn])['件数'] ?? 0);
    }

    /** @return array{0:int,1:int} 取消でない詳細の使用日の最初と最後 */
    public function staEnd(int $ynendo, int $yrenbn): array
    {
        $r = $this->selectOne($this->sql(self::D . 'kyotu_GetStaymdEndymd'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);

        return [(int) ($r['開始'] ?? 0), (int) ($r['終了'] ?? 0)];
    }

    /** 取消でない詳細の人数の合計 */
    public function sumNinzu(int $ynendo, int $yrenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'kyotu_GetSumNinzu'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn])['人数'] ?? 0);
    }

    /** @return list<array<string, mixed>> 諸室 */
    public function syoshituList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'syoshitu_ReadList'), self::key3($ynendo, $yrenbn, $yoyeda));
    }

    public function syoshituSiyouGokei(int $ynendo, int $yrenbn, int $yoyeda): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'syoshitu_SiyouGokei'), self::key3($ynendo, $yrenbn, $yoyeda))['合計'] ?? 0);
    }

    public function syoshituEnchoGokei(int $ynendo, int $yrenbn, int $yoyeda): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'syoshitu_EnchoGokei'), self::key3($ynendo, $yrenbn, $yoyeda))['合計'] ?? 0);
    }

    /** @return list<array<string, mixed>> 備品・雑収入（全部） */
    public function bihinList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'bihin_ReadListAll'), self::key3($ynendo, $yrenbn, $yoyeda));
    }

    public function bihinGokei(int $ynendo, int $yrenbn, int $yoyeda): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'bihin_BihinGokei'), self::key3($ynendo, $yrenbn, $yoyeda))['合計'] ?? 0);
    }

    public function cyusyaGokei(int $ynendo, int $yrenbn, int $yoyeda): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'bihin_CyusyaGokei'), self::key3($ynendo, $yrenbn, $yoyeda))['合計'] ?? 0);
    }

    public function zatuGokei(int $ynendo, int $yrenbn, int $yoyeda): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'bihin_ZatuGokei'), self::key3($ynendo, $yrenbn, $yoyeda))['合計'] ?? 0);
    }

    /**
     * 備品の予約状況（無ければ追加して、追加した行を返す。現行 ReadBihinYoyakuKyotuWithInsertTrn）
     *
     * @param array<string, mixed> $k taiymd・syosyb・daibun・chubun・syobun・kikacd・hsiscd・hheycd
     * @return array<string, mixed>
     */
    public function bihinJyokyoWithInsert(array $k, int $today): array
    {
        $sql = $this->sql(self::D . 'bihinjyokyo_Read');
        $r = $this->selectOne($sql, self::pick($sql, $k));
        if ($r !== null) {
            return $r;
        }
        $r = $k + ['chozen' => 0, 'gozen' => 0, 'gogo' => 0, 'yakan' => 0, 'chogo' => 0, 'rewymd' => $today, 'entymd' => $today];
        $ins = $this->sql(self::D . 'bihinjyokyo_Insert');
        $this->execute(DbException::INSERT, $ins, self::pick($ins, $r));

        return $r;
    }

    /** @param array<string, mixed> $r */
    public function bihinJyokyoUpdate(array $r): void
    {
        $sql = $this->sql(self::D . 'bihinjyokyo_Update');
        $this->execute(DbException::UPDATE, $sql, self::pick($sql, $r));
    }

    // ---------------------------------------------------------------- 備品予約の登録（現行 UpdateBihinYoyakuTrn）
    // 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」

    /**
     * 登録済みの備品予約1件（現行 f_bihinyoyakuDAO.ReadBihinYoyakuTrn。無ければ null）
     *
     * @param array<string, mixed> $k ynendo・yrenbn・yoyeda・syosyb・daibun・chubun・syobun・kikacd・hsiscd・hheycd
     * @return array<string, mixed>|null
     */
    public function bihinRead(array $k): ?array
    {
        $sql = $this->sql(self::D . 'bihin_Read');

        return $this->selectOne($sql, self::pick($sql, $k));
    }

    /**
     * 備品共通マスタ1件（現行 m_bihinkyotuDAO.ReadBihinkyotuTrn。無ければ null）
     *
     * @param array<string, mixed> $k syosyb・daibun・chubun・syobun・kikacd・hsiscd・hheycd
     * @return array<string, mixed>|null
     */
    public function bihinkyotu(array $k): ?array
    {
        $sql = $this->sql(self::D . 'bihinkyotu_Read');

        return $this->selectOne($sql, self::pick($sql, $k));
    }

    /** 備品種別の名前（m_code BIHSYB。無ければ null） */
    public function bihsybName(string $cd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'code_Bihsyb'), ['cd' => $cd]);

        return $r === null ? null : (string) $r['nihong'];
    }

    /** 備品予約を消す（現行 DeleteBihinYoyakuTrn。1：備品 2：雑収入 それ以外：全部） */
    public function bihinDeleteBySel(int $ynendo, int $yrenbn, int $yoyeda, int $selType): void
    {
        $name = $selType === 1 ? 'bihin_DeleteBihin' : ($selType === 2 ? 'bihin_DeleteZatu' : 'bihin_DeleteAll');
        $this->execute(DbException::DELETE, $this->sql(self::D . $name), self::key3($ynendo, $yrenbn, $yoyeda));
    }

    /** @param array<string, mixed> $r */
    public function bihinInsert(array $r): void
    {
        $sql = $this->sql(self::D . 'bihin_Insert');
        $this->execute(DbException::INSERT, $sql, self::pick($sql, $r));
    }

    /**
     * セットの内訳（現行 m_bihinsetuchiwakeDAO.ReadBihinsetuchiwakeTrn）
     *
     * @return list<array<string, mixed>>
     */
    public function setuchiwake(int $syosyb, string $daibun, string $chubun, string $syobun, int $kikacd, string $hsiscd, string $hheycd): array
    {
        return $this->select($this->sql(self::D . 'setuchiwake_Read'), [
            'setsyu' => $syosyb, 'setdai' => $daibun, 'setchu' => $chubun, 'setsyo' => $syobun, 'setkik' => $kikacd, 'setsis' => $hsiscd, 'sethey' => $hheycd,
        ]);
    }

    // ---------------------------------------------------------------- 書く

    /**
     * 予約状況を読む。無ければ追加する（現行 ReadYoyakuJyokyoWithInsertTrn）
     *
     * 現行は、行が無いとき日付・施設・部屋・更新日・登録日だけを入れ、ほかの列は前に読んだ行の値のまま追加していた（構造体の使い回し）。
     * Web版は、ほかの列を空（文字は ''・数は 0）で追加する（docs/画面/No008_施設予約.md 区切り3「現行との違い」）。
     *
     * @return array<string, mixed>
     */
    public function jyokyoWithInsert(int $taiymd, string $sisecd, string $heyacd, int $today): array
    {
        $r = $this->jyokyo($taiymd, $sisecd, $heyacd);
        if ($r !== null) {
            return $r;
        }
        $r = self::emptyJyokyo();
        $r['taiymd'] = $taiymd;
        $r['sisecd'] = $sisecd;
        $r['heyacd'] = $heyacd;
        $r['rewymd'] = $today;
        $r['entymd'] = $today;
        $sql = $this->sql(self::D . 'jyokyo_Insert');
        $this->execute(DbException::INSERT, $sql, self::pick($sql, $r));

        return $r;
    }

    /** @param array<string, mixed> $r */
    public function jyokyoUpdate(array $r): void
    {
        $sql = $this->sql(self::D . 'jyokyo_Update');
        $this->execute(DbException::UPDATE, $sql, self::pick($sql, $r));
    }

    /** @param array<string, mixed> $r 予約詳細の1行（全部の列） */
    public function syosaiUpdate(array $r): void
    {
        $sql = $this->sql(self::D . 'syosai_Update');
        $this->execute(DbException::UPDATE, $sql, self::pick($sql, $r));
    }

    /** @param array<string, mixed> $r 予約共通の1行（全部の列） */
    public function kyotuUpdate(array $r): void
    {
        $sql = $this->sql(self::D . 'kyotu_Update');
        $this->execute(DbException::UPDATE, $sql, self::pick($sql, $r));
    }

    /** @param array<string, mixed> $r 予約変更履歴の1行 */
    public function henkoRirekiInsert(array $r): void
    {
        $sql = $this->sql(self::D . 'henkorireki_Insert');
        $this->execute(DbException::INSERT, $sql, self::pick($sql, $r));
    }

    /** @param array<string, mixed> $r 諸室の1行 */
    public function syoshituUpdate(array $r): void
    {
        $sql = $this->sql(self::D . 'syoshitu_Update');
        $this->execute(DbException::UPDATE, $sql, self::pick($sql, $r));
    }

    public function syoshituDelete(int $ynendo, int $yrenbn, int $yoyeda): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'syoshitu_Delete'), self::key3($ynendo, $yrenbn, $yoyeda));
    }

    public function bihinDeleteAll(int $ynendo, int $yrenbn, int $yoyeda): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'bihin_DeleteAll'), self::key3($ynendo, $yrenbn, $yoyeda));
    }

    // ---------------------------------------------------------------- ＊部屋の延長の印（現行 Yoyakujyokyo_Update2・3・4）

    /** @return list<array<string, mixed>> */
    public function enchoEheyaJyokyo(int $taiymd, string $sisecd, string $eheyacd): array
    {
        return $this->select($this->sql(self::D . 'encho_EheyaJyokyo'), ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'eheyacd' => $eheyacd]);
    }

    /** @return list<array<string, mixed>> */
    public function enchoSyosaiBunkatu(int $ynendo, int $yrenbn, int $siyoub, string $sisecd, string $hecd): array
    {
        return $this->select($this->sql(self::D . 'encho_SyosaiBunkatu'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'siyoub' => $siyoub, 'sisecd' => $sisecd, 'hecd' => $hecd]);
    }

    /** @return list<array<string, mixed>> */
    public function enchoSyosaiHeya(int $ynendo, int $yrenbn, string $sisecd, string $hecd): array
    {
        return $this->select($this->sql(self::D . 'encho_SyosaiHeya'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'sisecd' => $sisecd, 'hecd' => $hecd]);
    }

    /** @return list<array<string, mixed>> */
    public function enchoSyosaiEheyaBunkatu(int $ynendo, int $yrenbn, int $siyoub, string $sisecd, string $hecd): array
    {
        return $this->select($this->sql(self::D . 'encho_SyosaiEheyaBunkatu'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'siyoub' => $siyoub, 'sisecd' => $sisecd, 'hecd' => $hecd]);
    }

    /** @return list<array<string, mixed>> */
    public function enchoSyosaiEheya(int $ynendo, int $yrenbn, string $sisecd, string $hecd): array
    {
        return $this->select($this->sql(self::D . 'encho_SyosaiEheya'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'sisecd' => $sisecd, 'hecd' => $hecd]);
    }

    /** @return list<array<string, mixed>> */
    public function enchoSyosaiAst(int $ynendo, int $yrenbn, int $siyoub, string $sisecd): array
    {
        return $this->select($this->sql(self::D . 'encho_SyosaiAst'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'siyoub' => $siyoub, 'sisecd' => $sisecd]);
    }

    /** @return list<array<string, mixed>> */
    public function enchoJyokyoYoyano(int $taiymd, string $sisecd, string $eheyacd, int $yoyano): array
    {
        $p = [];
        for ($i = 1; $i <= 3; $i++) {
            $p["taiymd{$i}"] = $taiymd;
            $p["sisecd{$i}"] = $sisecd;
            $p["eheyacd{$i}"] = $eheyacd;
            $p["yoyano{$i}"] = $yoyano;
        }

        return $this->select($this->sql(self::D . 'encho_JyokyoYoyano'), $p);
    }

    /** 予約状況の延長の印を1つ書く（現行「UPDATE f_yoyakujyokyo SET men1 = 1 WHERE …」） */
    public function setEncho(int $taiymd, string $sisecd, string $heyacd, string $col, int $val): void
    {
        if (! in_array($col, self::ENCHO_COLS, true)) {
            throw new RuntimeException("延長の印の列ではありません: {$col}");
        }
        $this->execute(DbException::UPDATE, "UPDATE f_yoyakujyokyo SET {$col} = :val WHERE taiymd = :taiymd AND sisecd = :sisecd AND heyacd = :heyacd",
            ['val' => $val, 'taiymd' => $taiymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    // ---------------------------------------------------------------- No.11 予約詳細の登録・取消で使うもの（2026-12-03 区切り3）

    /**
     * 呼ぶ側の処理をまとめて1つのトランザクションにする（現行は DAO ごとに Serializable で開いていた。Web版は画面の処理全体で1つ）
     *
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /**
     * 使用料の単価（m_code の種別 SIYOUR だけを読む。現行 m_codeDAO.ReadCode(SIYOUR, DENKI1 など)）
     * pass 列は、SIYOUR では「この日から」の日付（yyyyMMdd の文字）として使われている。
     *
     * @return array{pass:string, suuji:float}|null
     */
    public function siyourCode(string $cd): ?array
    {
        $r = $this->selectOne("SELECT pass, suuji FROM m_code WHERE cdsyu = 'SIYOUR' AND cd = :cd", ['cd' => $cd]);

        return $r === null ? null : ['pass' => (string) ($r['pass'] ?? ''), 'suuji' => (float) ($r['suuji'] ?? 0)];
    }

    /** 台帳メモがあるか（現行 chk_Memo：その日・施設・部屋の f_memo） */
    public function memoExists(int $taiymd, string $sisecd, string $heyacd): bool
    {
        return $this->selectOne('SELECT 1 AS x FROM f_memo WHERE taiymd = :taiymd AND sisecd = :sisecd AND heyacd = :heyacd LIMIT 1',
            ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]) !== null;
    }

    /**
     * 他部屋規制の元として予約番号・枝番が入っている予約状況（現行 jyokyo_read・o_jyokyo_read）
     *
     * @param string $p '' か 'o_'（音規制の列）
     * @return list<array<string, mixed>>
     */
    public function kiseiJyokyo(int $taiymd, int $yoyano, int $yoyeda, string $p): array
    {
        $p = self::kiseiPrefix($p);
        $w = [];
        $b = ['taiymd' => $taiymd];
        for ($i = 1; $i <= 3; $i++) {
            $w[] = "({$p}c_yoyano{$i} = :y{$i} AND {$p}c_yoyeda{$i} = :e{$i})";
            $b["y{$i}"] = $yoyano;
            $b["e{$i}"] = $yoyeda;
        }

        return $this->select('SELECT * FROM f_yoyakujyokyo WHERE taiymd = :taiymd AND (' . implode(' OR ', $w) . ')', $b);
    }

    /**
     * 予約状況の規制の列を書く（現行 jyokyo_torikesi：UPDATE f_yoyakujyokyo SET … WHERE taiymd AND sisecd AND heyacd）
     *
     * @param array<string, int|string> $set 列 → 値（規制の列だけ）
     */
    public function kiseiSetByHeya(int $taiymd, string $sisecd, string $heyacd, array $set): void
    {
        $this->kiseiUpdate($set, 'taiymd = :w_taiymd AND sisecd = :w_sisecd AND heyacd = :w_heyacd',
            ['w_taiymd' => $taiymd, 'w_sisecd' => $sisecd, 'w_heyacd' => $heyacd]);
    }

    /**
     * 予約状況の規制の列を書く（現行 jyokyo_torikesi：… WHERE taiymd AND {p}c_yoyano{n} = 予約番号 AND {p}c_yoyeda{n} = 枝番）
     *
     * @param array<string, int|string> $set
     */
    public function kiseiSetByYoyaku(int $taiymd, string $p, int $n, int $yoyano, int $yoyeda, array $set): void
    {
        $p = self::kiseiPrefix($p);
        if ($n < 1 || $n > 3) {
            throw new RuntimeException("時間帯の番号が正しくありません: {$n}");
        }
        $this->kiseiUpdate($set, "taiymd = :w_taiymd AND {$p}c_yoyano{$n} = :w_yoyano AND {$p}c_yoyeda{$n} = :w_yoyeda",
            ['w_taiymd' => $taiymd, 'w_yoyano' => $yoyano, 'w_yoyeda' => $yoyeda]);
    }

    /**
     * 予約詳細の列と型（取消で、現行の「New した空の構造体」を作るのに使う）
     *
     * @return array<string, string> 列 → data_type
     */
    public function syosaiColumns(): array
    {
        $r = [];
        foreach ($this->select("SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'f_yoyakusyosai' ORDER BY ordinal_position") as $c) {
            $r[(string) $c['column_name']] = (string) $c['data_type'];
        }

        return $r;
    }

    /** @param array<string, int|string> $set @param array<string, int|string> $where */
    private function kiseiUpdate(array $set, string $whereSql, array $where): void
    {
        if ($set === []) {
            return;
        }
        $cols = [];
        $b = $where;
        foreach ($set as $c => $v) {
            if (preg_match('/^(o_)?(c_yoyano|c_yoyeda|kisei|kbiko|jkisei|canc)[1-3]$/', $c) !== 1 || str_starts_with($c, 'o_canc')) {
                throw new RuntimeException("規制の列ではありません: {$c}");
            }
            $cols[] = "{$c} = :s_{$c}";
            $b["s_{$c}"] = $v;
        }
        $this->execute(DbException::UPDATE, 'UPDATE f_yoyakujyokyo SET ' . implode(', ', $cols) . " WHERE {$whereSql}", $b);
    }

    private static function kiseiPrefix(string $p): string
    {
        if ($p !== '' && $p !== 'o_') {
            throw new RuntimeException("規制の列の頭が正しくありません: {$p}");
        }

        return $p;
    }

    // ---------------------------------------------------------------- 道具

    /** @return array<string, mixed> 空の予約状況（文字は ''・数は 0） */
    public static function emptyJyokyo(): array
    {
        $r = [];
        foreach (self::JYOKYO_STR as $c) {
            $r[$c] = '';
        }
        foreach (self::JYOKYO_INT as $c) {
            $r[$c] = 0;
        }

        return $r;
    }

    /** @return array{ynendo:int,yrenbn:int,yoyeda:int} */
    private static function key3(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda];
    }

    /**
     * SQL の :名前 の値を行から拾う（行に無い名前があれば止める。うっかり null で書かないため）
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function pick(string $sql, array $row): array
    {
        $body = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
        preg_match_all('/(?<![:\w]):([A-Za-z_]\w*)/', $body, $m);
        $p = [];
        foreach (array_unique($m[1]) as $name) {
            if (! array_key_exists($name, $row)) {
                throw new RuntimeException("書く行に列 {$name} がありません");
            }
            $p[$name] = $row[$name];
        }

        return $p;
    }
}
