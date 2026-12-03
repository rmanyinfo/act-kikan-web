<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;
use InvalidArgumentException;

/**
 * No.8 施設予約の登録（現行 TourokuShori・KyotuTouroku・SyosaiDispTouroku）の DB の読み書きのうち、
 * 予約詳細の更新（YoyakuSyosaiKoshinRepository）に無いもの。
 *
 * ・現行は文字をつないで SQL を作っていたものも、Web版はすべてバインドで渡す。
 * ・すべて呼ぶ側のトランザクション（tx）の中で使う。
 * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
 */
class No008ShisetuTourokuRepository extends BaseRepository
{
    private const D = 'Yoyaku/No008/';

    /** 延長の印の列（UPDATE の列名に入れてよいもの） */
    private const ENCHO_COLS = ['men1', 'aen1', 'men2', 'aen2', 'men3', 'aen3'];

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** 規制マスタにその施設・部屋の行があるか（現行 m_kisei_chk を LoadDataTable で読み、0＝行あり） */
    public function kiseiExists(string $sisecd, string $heyacd): bool
    {
        return $this->select($this->sql(self::D . 'kisei_Chk'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]) !== [];
    }

    public function syosaiOto(int $yn, int $yr, int $ye, int $otoflg, int $today): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'syosai_OtoUpdate'),
            ['otoflg' => $otoflg, 'rewymd' => $today, 'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye]);
    }

    /** @param array<string, int> $g 合計（kihonr・skijyr・…・zachosgk） */
    public function kyotuGokei(int $yn, int $yr, array $g): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_GokeiUpdate'), $g + ['ynendo' => $yn, 'yrenbn' => $yr]);
    }

    /** No.16 見積のみ登録：合計を書く（調整額の合計 4 つは書かない） @param array<string, int> $g */
    public function kyotuGokeiMitu(int $yn, int $yr, array $g): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_GokeiUpdateMitu'), $g + ['ynendo' => $yn, 'yrenbn' => $yr]);
    }

    /**
     * No.16 見積のみ登録の「予約コピー」（現行 YoyakuDataCopy）：予約詳細・備品予約・諸室予約・サポートを、予約番号だけ替えて写す
     *
     * 現行は値を文字にしてつないだ INSERT を 1 行ずつ実行していた（空の数値・「'」を含む文字の行は失敗して写らなかった）。
     * Web版は INSERT … SELECT で、すべての行をそのまま写す。
     * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
     *
     * @return array<string, int> 表ごとの写した行数
     */
    public function copyRows(int $srcYn, int $srcYr, int $yn, int $yr): array
    {
        $out = [];
        foreach (['f_yoyakusyosai', 'f_bihinyoyaku', 'f_syoshituyoyaku', 'f_supports'] as $t) {
            $cols = array_map(static fn ($r) => (string) $r['column_name'], $this->select($this->sql(self::D . 'copy_Cols'), ['t' => $t]));
            $rest = array_values(array_filter($cols, static fn ($c) => $c !== 'ynendo' && $c !== 'yrenbn' && preg_match('/^[a-z_][a-z0-9_]*$/', $c) === 1));
            if (count($rest) !== count($cols) - 2) {
                throw new InvalidArgumentException("{$t} の列が読めません");
            }
            $list = implode(', ', $rest);
            $sql = "INSERT INTO {$t} (ynendo, yrenbn, {$list}) SELECT :yn, :yr, {$list} FROM {$t} WHERE ynendo = :sy AND yrenbn = :sr";
            $out[$t] = $this->execute(DbException::INSERT, $sql, ['yn' => $yn, 'yr' => $yr, 'sy' => $srcYn, 'sr' => $srcYr]);
        }

        return $out;
    }

    public function kyotuTenken(int $yn, int $yr): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_TenkenUpdate'), ['ynendo' => $yn, 'yrenbn' => $yr]);
    }

    public function kyotuStaEnd(int $yn, int $yr, int $sta, int $end): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_StaEndUpdate'), ['staymd' => $sta, 'endymd' => $end, 'ynendo' => $yn, 'yrenbn' => $yr]);
    }

    public function kyotuNyukin(int $yn, int $yr, int $nyukin): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_NyukinUpdate'), ['nyukin' => $nyukin, 'ynendo' => $yn, 'yrenbn' => $yr]);
    }

    /** 顧客の次の予約の使用開始日（無ければ null） */
    public function nextYoyaku(string $kokcd, int $today): ?int
    {
        $r = $this->selectOne($this->sql(self::D . 'kokyaku_NextYoyaku'), ['kokcd' => $kokcd, 'today' => $today]);

        return $r === null ? null : (int) $r['staymd'];
    }

    /** @return array<string, mixed>|null 顧客（あるかどうかだけ使う） */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    public function kokyakuNexymd(string $kokcd, int $nexymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kokyaku_NexymdUpdate'), ['nexymd' => $nexymd, 'kokcd' => $kokcd]);
    }

    /** イベント済みの切り替え（段階・karitb）。2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」 */
    public function kyotuEvent(int $yn, int $yr, int $karitb, string $dankai): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_EventUpdate'), ['karitb' => $karitb, 'dankai' => $dankai, 'ynendo' => $yn, 'yrenbn' => $yr]);
    }

    /** イベント済みにしたときの顧客の利用終了日・次回利用日（次回が null なら変えない）。2026-12-04 同上 */
    public function kokyakuEvent(string $kokcd, int $endymd, ?int $nexymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kokyaku_EventUpdate'), ['endymd' => $endymd, 'nexymd' => $nexymd, 'kokcd' => $kokcd]);
    }

    public function kokyakuBiko(string $kokcd, string $biko): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kokyaku_BikoUpdate'), ['biko' => $biko, 'kokcd' => $kokcd]);
    }

    /** 応対備考の新規・更新・削除（現行 FormBikoOT_UPD）。消した・直した行の数を返す 2026-12-03 区切り5 */
    public function outaiInsert(int $yoyano, int $bikokb, int $entymd, int $enthms, int $tantcd, string $biko, int $updymd): int
    {
        return $this->execute(DbException::INSERT, $this->sql(self::D . 'outai_Insert'),
            ['yoyano' => $yoyano, 'bikokb' => $bikokb, 'entymd' => $entymd, 'enthms' => $enthms, 'tantcd' => $tantcd, 'biko' => $biko, 'updymd' => $updymd]);
    }

    public function outaiUpdate(int $yoyano, int $bikokb, int $entymd, int $enthms, int $tantcd, string $biko, int $updymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'outai_Update'),
            ['yoyano' => $yoyano, 'bikokb' => $bikokb, 'entymd' => $entymd, 'enthms' => $enthms, 'tantcd' => $tantcd, 'biko' => $biko, 'updymd' => $updymd]);
    }

    public function outaiDelete(int $yoyano, int $bikokb, int $entymd, int $enthms, int $tantcd): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'outai_Delete'),
            ['yoyano' => $yoyano, 'bikokb' => $bikokb, 'entymd' => $entymd, 'enthms' => $enthms, 'tantcd' => $tantcd]);
    }

    /** 請求備考だけを書く（現行 btnBIKO_Click）2026-12-03 区切り5 */
    public function kyotuSeikyuBiko(int $ynendo, int $yrenbn, string $biko): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_SeikyuBikoUpdate'), ['biko' => $biko, 'ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function idojyohounk(int $entymd, int $enttim, string $title, int $kakymd, string $seikyuno, int $sumi): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'idojyohounk_Insert'),
            ['entymd' => $entymd, 'enttim' => $enttim, 'title' => $title, 'kakymd' => $kakymd, 'seikyuno' => $seikyuno, 'sumi' => $sumi]);
    }

    /** @return list<array<string, mixed>> 延長の印を移す元（m_eheya の部屋ごと） */
    public function eheyaJyokyo(int $taiymd, string $sisecd, string $eheyacd): array
    {
        return $this->select($this->sql(self::D . 'eheya_Jyokyo'), ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'eheyacd' => $eheyacd]);
    }

    public function jyokyoEncho(int $taiymd, string $sisecd, string $heyacd, string $col): void
    {
        if (! in_array($col, self::ENCHO_COLS, true)) {
            throw new InvalidArgumentException("延長の列ではありません: {$col}");
        }
        $sql = str_replace('@COL', $col, $this->sql(self::D . 'jyokyo_EnchoSet'));
        $this->execute(DbException::UPDATE, $sql, ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }
    // ---------------------------------------------------------------- 区切り4b（採番・新規作成・作業用テーブル）

    /** @return array{newno:int,maxno:int,siyouy:int}|null 予約番号の採番の行（FOR UPDATE） */
    public function saibanLock(): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'saiban_YoyanoLock'));

        return $r === null ? null : ['newno' => (int) $r['newno'], 'maxno' => (int) $r['maxno'], 'siyouy' => (int) $r['siyouy']];
    }

    public function saibanUpdate(int $newno, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'saiban_YoyanoUpdate'), ['newno' => $newno, 'rewymd' => $rewymd]);
    }

    /** @return list<array{cd:string,nm:string}> 部屋のコンボ（現行 m_code_HeyaComboInit） */
    public function heyaCombo(string $sisecd, int $siyoub): array
    {
        return array_map(static fn ($r) => ['cd' => trim((string) $r['cd']), 'nm' => (string) ($r['nm'] ?? '')],
            $this->select($this->sql(self::D . 'heya_Combo'), ['sisecd' => $sisecd, 'siyoub' => $siyoub]));
    }

    /** @return array{cd:string,nm:string}|null コンボに無い部屋コード（現行 m_code_HeyaComboChk） */
    public function heyaComboChk(string $sisecd, string $heyacd, int $siyoub): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'heya_ComboChk'), ['sisecd' => $sisecd, 'heyacd' => $heyacd, 'siyoub' => $siyoub]);

        return $r === null ? null : ['cd' => trim((string) $r['cd']), 'nm' => (string) ($r['nm'] ?? '')];
    }

    /** @return array<string, mixed>|null その時間帯に入っている予約状況の1行（無ければ null） */
    public function jyokyoYoyaku(int $taiymd, string $sisecd, string $heyacd, bool $a, bool $p, bool $n): ?array
    {
        return $this->selectOne($this->sql(self::D . 'jyokyo_Yoyaku'),
            ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd, 'a' => $a ? 1 : 0, 'p' => $p ? 1 : 0, 'n' => $n ? 1 : 0]);
    }

    /** @return list<array<string, mixed>> 作業用の予約詳細（施設名・部屋名つき。枝番の順） */
    public function workList(string $sdhms, int $opeid): array
    {
        return $this->select($this->sql(self::D . 'work_List'), ['sdhms' => $sdhms, 'opeid' => $opeid]);
    }

    /** @return array<string, mixed>|null */
    public function workRead(string $sdhms, int $opeid, int $yoyeda): ?array
    {
        return $this->selectOne($this->sql(self::D . 'work_Read'), ['sdhms' => $sdhms, 'opeid' => $opeid, 'yoyeda' => $yoyeda]);
    }

    /** @param array<string, mixed> $r */
    public function workInsert(array $r): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'work_Insert'), $r);
    }

    /**
     * 予約詳細のキャンセル待ちの印（現行 f_yoyakusyosai_can_Update。予約取消では 0 にする）
     * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4c（予約取消）」
     */
    public function syosaiCanUpdate(int $yn, int $yr, int $yoyeda, int $c1, int $c2, int $c3, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'syosai_CanUpdate'),
            ['canflg1' => $c1, 'canflg2' => $c2, 'canflg3' => $c3, 'rewymd' => $rewymd, 'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $yoyeda]);
    }

    public function workDelete(string $sdhms, int $opeid, int $yoyeda): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'work_Delete'), ['sdhms' => $sdhms, 'opeid' => $opeid, 'yoyeda' => $yoyeda]);
    }

    public function workDeleteFrom(string $sdhms, int $opeid, int $yn, int $yr, int $yoyeda): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'work_DeleteFrom'),
            ['sdhms' => $sdhms, 'opeid' => $opeid, 'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $yoyeda]);
    }

    public function workDeleteAll(string $sdhms, int $opeid): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'work_DeleteAll'), ['sdhms' => $sdhms, 'opeid' => $opeid]);
    }

    /** @param array<string, mixed> $r 予約詳細に書く値（syosai_Insert の列） */
    public function syosaiInsert(array $r): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'syosai_Insert'), $r);
    }

    /** @param array<string, mixed> $r 予約共通の1行（kyotu_Insert の列が全部あること） */
    public function kyotuInsert(array $r): void
    {
        $sql = $this->sql(self::D . 'kyotu_Insert');
        $body = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
        preg_match_all('/(?<![:\w]):([a-z_]\w*)/', $body, $m);
        $p = [];
        foreach (array_unique($m[1]) as $c) {
            if (! array_key_exists($c, $r)) {
                throw new InvalidArgumentException("予約共通の列 {$c} がありません");
            }
            $p[$c] = $r[$c];
        }
        $this->execute(DbException::INSERT, $sql, $p);
    }

    /**
     * 空の予約共通（列の型で、文字は ''・数は 0。新しい予約番号の「読み込んだときの値」＝現行 New YoyakuKyotuData）
     *
     * @return array<string, mixed>
     */
    public function blankKyotu(): array
    {
        $r = [];
        foreach ($this->select("SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'f_yoyakukyotu' ORDER BY ordinal_position") as $c) {
            $t = (string) $c['data_type'];
            $r[(string) $c['column_name']] = in_array($t, ['integer', 'smallint', 'bigint', 'numeric', 'double precision', 'real'], true) ? 0 : '';
        }

        return $r;
    }
}
