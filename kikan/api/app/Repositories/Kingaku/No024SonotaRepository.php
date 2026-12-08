<?php

declare(strict_types=1);

namespace App\Repositories\Kingaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.24 その他使用料（現行 Act.Kakutei.Sonota の FormSonotaKakutei・Act.DBAccess の f_sonotashiyoryoDAO）の DB の読み書き
 *
 * SQL は resources/sql/Kingaku/No024/。現行で文字を埋め込んでいた所は、すべてバインドにした。
 * 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
 */
class No024SonotaRepository extends BaseRepository
{
    private const D = 'Kingaku/No024/';

    /** @var array<string, array<string, mixed>> 表ごとの空の行（列の型で、文字は NULL・数は 0） */
    private array $blanks = [];

    public function tx(string $kind, callable $fn): mixed
    {
        return $this->transaction($kind, $fn);
    }

    /** @return array<string, mixed>|null */
    public function unyo(): ?array
    {
        return $this->selectOne($this->sql(self::D . 'unyo'));
    }

    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql(self::D . 'code_List'), ['cdsyu' => $cdsyu]);
    }

    public function codeName(string $cdsyu, string $cd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'code_Name'), ['cdsyu' => $cdsyu, 'cd' => $cd]);

        return $r === null ? null : (string) ($r['nihong'] ?? '');
    }

    // ---- その他使用料（雑収入）入力 ----

    /** @return list<array<string, mixed>> */
    public function selectList(int $siyoub, int $sdate, bool $mika, string $basyo): array
    {
        $m = $mika ? 1 : 0;

        return $this->select($this->sql(self::D . 'select_List'), [
            'sdate' => $sdate, 'mika' => $m, 'siyoub' => $siyoub, 'basyo' => $basyo, 'basyo2' => $basyo,
            'mika2' => $m, 'siyoub2' => $siyoub, 'sdate2' => $sdate, 'basyo3' => $basyo, 'basyo4' => $basyo,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function inputRows(int $entno, int $tekiymd): array
    {
        return $this->select($this->sql(self::D . 'input_Rows'), [
            'entno' => $entno, 'tekiymd' => $tekiymd, 'tekiymd2' => $tekiymd, 'tekiymd3' => $tekiymd, 'entno2' => $entno, 'entno3' => $entno,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku'), ['kokcd' => $kokcd]);
    }

    /** @return array<string, mixed>|null */
    public function kokyakuAll(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_All'), ['kokcd' => $kokcd]);
    }

    /** @return array<string, mixed>|null */
    public function yoyaku(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'yoyaku'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function entnoMax(): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'entno_Max'))['maxno'] ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function byEntno(int $entno): array
    {
        return $this->select($this->sql(self::D . 'sonota_ByEntno'), ['entno' => $entno]);
    }

    /** @param array<string, mixed> $p */
    public function sonotaInsert(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'sonota_Insert'), $p);
    }

    /** @param array<string, mixed> $p */
    public function sonotaUpdate(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'sonota_Update'), $p);
    }

    public function sonotaDelete(int $entno): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'sonota_Delete'), ['entno' => $entno]);
    }

    public function kakymdNotTorikesi(int $kakymd): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'kakymd_NotTorikesi'), ['kakymd' => $kakymd])['cnt'] ?? 0);
    }

    public function kakymdKakutei(int $kakymd): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'kakymd_Kakutei'), ['kakymd' => $kakymd])['cnt'] ?? 0);
    }

    public function ryosyuUpdate(int $entno, int $ryono, int $ryoeda): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'ryosyu_Update'), ['entno' => $entno, 'ryono' => $ryono, 'ryoeda' => $ryoeda]);
    }

    public function syozeiUpdate(int $entno, int $syozei): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'syozei_Update'), ['entno' => $entno, 'entno2' => $entno, 'syozei' => $syozei]);
    }

    /** @return array<string, mixed>|null */
    public function saibanLock(string $saisyu): ?array
    {
        return $this->selectOne($this->sql(self::D . 'saiban_Lock'), ['saisyu' => $saisyu]);
    }

    public function saibanUpdate(string $saisyu, int $newno, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'saiban_Update'), ['saisyu' => $saisyu, 'newno' => $newno, 'rewymd' => $rewymd]);
    }

    /** @param array<string, mixed> $p */
    public function idojyohounkInsert(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'idojyohounk_Insert'), $p);
    }

    // ---- 確定 ----

    /**
     * 確定の一覧（現行 btnDispTaisyo_Click の WHERE。状態ごとの条件を OR でつなぐ。並びは使用日・通番）
     *
     * @param array{kak0:bool,kak1:bool,kak2:bool,kak3:bool,nyuymd:bool,sta:int,end:int,zend:bool,zenday:int} $f
     * @return list<array<string, mixed>>
     */
    public function kakuteiList(int $sdate, array $f): array
    {
        $or = [];
        $p = ['sdate' => $sdate];
        $range = function (string $col, int $i) use ($f, &$p): string {
            $p["sta{$i}"] = $f['sta'];
            $p["end{$i}"] = $f['end'];

            return " AND ( {$col} >= :sta{$i} AND {$col} <= :end{$i} )";
        };
        foreach ([0 => 'siyoub', 1 => 'siyoub', 2 => 'f_sonotashiyoryo.kakymd', 3 => 'f_sonotashiyoryo.kakymd'] as $k => $col) {
            if ($f["kak{$k}"]) {
                $or[] = "( f_sonotashiyoryo.kakflg = {$k}" . ($f['nyuymd'] ? $range($col, $k) : '') . ' )';
            }
        }
        if ($f['zend']) {
            $or[] = '( ( f_sonotashiyoryo.kakflg = 0 OR f_sonotashiyoryo.kakflg = 1 ) AND f_sonotashiyoryo.siyoub = :zenday )';
            $p['zenday'] = $f['zenday'];
        }
        $where = $or === [] ? '' : ' WHERE ' . implode(' OR ', $or);

        return $this->select($this->sql(self::D . 'kakutei_List') . $where . ' ORDER BY f_sonotashiyoryo.siyoub, id', $p);
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function byIds(array $ids): array
    {
        return $this->select($this->sql(self::D . 'kakutei_ByIds'), ['ids' => '{' . implode(',', array_map('intval', $ids)) . '}']);
    }

    /** @return list<array<string, mixed>> */
    public function bihinSyukei(): array
    {
        return $this->select($this->sql(self::D . 'bihin_Syukei'));
    }

    /** @param array<string, mixed> $p f_sonotashiyoryo の全部の列 */
    public function sonotaUpdateAll(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'sonota_UpdateAll'), $p);
    }

    public function jogai(int $id): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'jogai_Update'), ['id' => $id]);
    }

    public function checkUpdateStart(int $id): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'check_UpdateStart'), ['id' => $id]);
    }

    /** 確定取消で消す・直す（現行 SonotaKakuteiTorikesi） */
    public function torikesi(int $snendo, int $srenbn, int $kakymd, int $today): void
    {
        $no = (int) sprintf('%02d%05d', $snendo, $srenbn);
        $this->execute(DbException::DELETE, $this->sql(self::D . 'torikesi_Bihin'), ['ynendo' => $snendo, 'yrenbn' => $srenbn]);
        $j = ['taiymd' => $kakymd];
        for ($i = 1; $i <= 12; $i++) {
            $j["no{$i}"] = $no;
        }
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'torikesi_Jyokyo'), $j);
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'torikesi_Kyotu'), ['ynendo' => $snendo, 'yrenbn' => $srenbn, 'rewymd' => $today]);
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'torikesi_Syosai'), ['ynendo' => $snendo, 'yrenbn' => $srenbn, 'rewymd' => $today]);
        foreach (['torikesi_Seikyu', 'torikesi_Meisai', 'torikesi_Nyukin'] as $f) {
            $this->execute(DbException::DELETE, $this->sql(self::D . $f), ['snendo' => $snendo, 'srenbn' => $srenbn]);
        }
    }

    // ---- 予約・請求・入金などの追加（値を入れない列は現行と同じく文字 NULL・数 0） ----

    /**
     * 決めた値だけを渡して1行足す（SQL の :名前 のうち渡さなかった列は空の値）
     *
     * @param string               $file  resources/sql/Kingaku/No024 のファイル名
     * @param string               $table 表の名前（空の値の型を調べる）
     * @param array<string, mixed> $set
     */
    public function insertRow(string $file, string $table, array $set): void
    {
        $sql = $this->sql(self::D . $file);
        $body = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
        preg_match_all('/(?<![:\w]):([a-z_]\w*)/', $body, $m);
        $blank = $this->blank($table);
        $p = [];
        foreach (array_unique($m[1]) as $c) {
            $p[$c] = array_key_exists($c, $set) ? $set[$c] : ($blank[$c] ?? null);
        }
        $this->execute(DbException::INSERT, $sql, $p);
    }

    /** @return array<string, mixed> */
    private function blank(string $table): array
    {
        if (! isset($this->blanks[$table])) {
            $r = [];
            foreach ($this->select('SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = :t', ['t' => $table]) as $c) {
                $r[(string) $c['column_name']] = in_array((string) $c['data_type'], ['integer', 'smallint', 'bigint', 'numeric', 'double precision', 'real'], true) ? 0 : null;
            }
            $this->blanks[$table] = $r;
        }

        return $this->blanks[$table];
    }

    // ---- 駐車場 ----

    /**
     * @param array{nyu:bool,nsta:int,nend:int,kei:bool,ksta:int,kend:int,ynendo?:int,yrenbn?:int} $f
     * @return list<array<string, mixed>>
     */
    public function cyusyaList(array $f): array
    {
        $w = [];
        $p = [];
        if ($f['nyu']) {
            $w[] = '( f_nyukin.nyuymd >= :nsta AND f_nyukin.nyuymd <= :nend )';
            $p += ['nsta' => $f['nsta'], 'nend' => $f['nend']];
        }
        if ($f['kei']) {
            $w[] = '( f_yoyakukyotu.staymd >= :ksta AND f_yoyakukyotu.staymd <= :kend )';
            $p += ['ksta' => $f['ksta'], 'kend' => $f['kend']];
        }
        if (isset($f['ynendo'])) {
            $w[] = 'f_yoyakukyotu.ynendo = :ynendo AND f_yoyakukyotu.yrenbn = :yrenbn';
            $p += ['ynendo' => $f['ynendo'], 'yrenbn' => $f['yrenbn'] ?? 0];
        }
        $sql = $this->sql(self::D . 'cyusya_List') . ($w === [] ? '' : ' AND ' . implode(' AND ', $w)) . ' ORDER BY seino';

        return $this->select($sql, $p);
    }

    public function cyusyaDelete(int $ynendo, int $yrenbn): void
    {
        // 読む SQL：cyusya_Del_kyotu.sql・cyusya_Del_syosai.sql・cyusya_Del_seikyu.sql・cyusya_Del_nyukin.sql（名前を組み立てるので全部書いておく）
        foreach (['kyotu', 'syosai', 'seikyu', 'nyukin'] as $t) {
            $this->execute(DbException::DELETE, $this->sql(self::D . "cyusya_Del_{$t}"), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
        }
    }

    public function nyukinKakymdCnt(int $kakymd): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'nyukin_KakymdCnt'), ['kakymd' => $kakymd])['cnt'] ?? 0);
    }
}
