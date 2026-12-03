<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.40 サポートサービス収入確定・支払（現行 基幹システム/Act.SS.SyunyuStart の FormSSSyunyuStart・
 * Act.DBAccess の f_SupportsKakuteiDAO・f_SupportsSiharaiDAO）の DB の読み書き
 *
 * SQL は resources/sql/Ichiran/No040/。ダミーの予約共通・請求・請求明細・入金・予約変更履歴の追加と採番は、
 * No.24 その他使用料と同じ SQL（resources/sql/Kingaku/No024/）を使う（現行も同じ DAO）。値はすべてバインド。
 * 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
 */
class No040SsSyunyuRepository extends BaseRepository
{
    private const D = 'Ichiran/No040/';

    private const K = 'Kingaku/No024/';

    /** @var array<string, array<string, mixed>> 表ごとの空の行（列の型で、文字は NULL・数は 0） */
    private array $blanks = [];

    public function tx(string $kind, callable $fn): mixed
    {
        return $this->transaction($kind, $fn);
    }

    /** @return list<string> 対象月のコンボ（yyyymm） */
    public function months(): array
    {
        return array_map(static fn ($r) => (string) $r['対象処理月'], $this->select($this->sql(self::D . 'months')));
    }

    /** @return list<array<string, mixed>> */
    public function kouza(): array
    {
        return $this->select($this->sql(self::D . 'kouza'));
    }

    /** 最新収入確定月（yyyymm。無ければ空） */
    public function saisin(): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'saisin'))['年月'] ?? '');
    }

    /** @return list<string> */
    public function mishori(): array
    {
        return array_map(static fn ($r) => (string) $r['年月'], $this->select($this->sql(self::D . 'mishori')));
    }

    /** @return list<string> */
    public function torikesiMonths(): array
    {
        return array_map(static fn ($r) => (string) $r['年月'], $this->select($this->sql(self::D . 'torikesiMonths')));
    }

    /**
     * 現行 grid_data_hyouji の条件（対象月と、チェックした状態を OR でつなぐ。状態は画面のチェックで決まる文字）
     *
     * @param list<int> $kak 選んだ確定フラグ（0〜3）
     */
    private static function cond(array $kak): string
    {
        $w = "left(trim(to_char(endymd,'99999999')),6) = :ym and (";
        foreach ([0, 1, 2, 3] as $k) {
            if (in_array($k, $kak, true)) {
                $w .= "f_supports.kakflg = '{$k}'  or ";
            }
        }

        return $w . ' 0=1)  ';
    }

    /**
     * 予約別（現行：業種 12 を除く WHERE。並びは予約番号）
     *
     * @param list<int> $kak
     * @return list<array<string, mixed>>
     */
    public function yoyakubetu(string $ym, array $kak): array
    {
        $sql = $this->sql(self::D . 'yoyakubetu') . " Where  f_yoyakukyotu.gyocd <> '12' AND " . self::cond($kak) . ' Order by  予約番号 ASC';

        return $this->select($sql, ['ym' => $ym]);
    }

    /**
     * 提携企業別（現行：同じ条件を HAVING で付ける。並びは提携企業コード・予約番号）
     *
     * @param list<int> $kak
     * @return list<array<string, mixed>>
     */
    public function teikeibetu(string $ym, array $kak): array
    {
        $sql = $this->sql(self::D . 'teikeibetu') . ' Having ' . self::cond($kak) . ' Order by tkigyo_cd ,予約番号 ASC';

        return $this->select($sql, ['ym' => $ym]);
    }

    public function checkUpdate(int $ynendo, int $yrenbn): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'check_Update'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @param array<string, int> $p */
    public function supportsKakutei(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'supports_Kakutei'), $p);
    }

    public function supportsTorikesi(int $ynendo, int $yrenbn): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'supports_Torikesi'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @param array<string, int|string> $p */
    public function supportsSiharai(array $p): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'supports_Siharai'), $p);
    }

    public function supportsSiharaiTorikesi(int $ynendo, int $yrenbn, string $tkigyo): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'supports_SiharaiTorikesi'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'tkigyo' => $tkigyo]);
    }

    // ---- ダミーの予約・請求・入金（現行 f_SupportsKakuteiDAO・f_SupportsSiharaiDAO） ----

    /** @return array<string, mixed>|null */
    public function saibanLock(string $saisyu): ?array
    {
        return $this->selectOne($this->sql(self::K . 'saiban_Lock'), ['saisyu' => $saisyu]);
    }

    public function saibanUpdate(string $saisyu, int $newno, int $rewymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::K . 'saiban_Update'), ['saisyu' => $saisyu, 'newno' => $newno, 'rewymd' => $rewymd]);
    }

    /** ダミーの予約詳細（現行は INSERT 文に書いた列だけ。ほかの列は表の既定値） */
    public function syosaiInsert(int $yn, int $yr, int $siyoub, int $youbcd, int $tantou1, int $gokeir, int $entymd): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'syosai_Insert'), [
            'ynendo' => $yn, 'yrenbn' => $yr, 'siyoub' => $siyoub, 'youbcd' => $youbcd, 'tantou1' => $tantou1, 'gokeir' => $gokeir, 'entymd' => $entymd,
        ]);
    }

    /** 取消：ダミーの予約共通・詳細は取消の形にし、請求・請求明細・入金は消す（現行 SyunyuKakuteiTorikesi・SiharaiTorikesi） */
    public function dummyTorikesi(int $yn, int $yr, int $nn, int $nr, int $today): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::K . 'torikesi_Kyotu'), ['ynendo' => $yn, 'yrenbn' => $yr, 'rewymd' => $today]);
        $this->execute(DbException::UPDATE, $this->sql(self::K . 'torikesi_Syosai'), ['ynendo' => $yn, 'yrenbn' => $yr, 'rewymd' => $today]);
        $this->execute(DbException::DELETE, $this->sql(self::K . 'torikesi_Seikyu'), ['snendo' => $yn, 'srenbn' => $yr]);
        $this->execute(DbException::DELETE, $this->sql(self::K . 'torikesi_Meisai'), ['snendo' => $yn, 'srenbn' => $yr]);
        $this->execute(DbException::DELETE, $this->sql(self::D . 'nyukin_Delete'), ['nnendo' => $nn, 'nrenbn' => $nr]);
    }

    /**
     * 決めた値だけを渡して1行足す（SQL の名前付きの値のうち渡さなかった列は空の値）
     * 写し元：No024SonotaRepository::insertRow（現行の DAO は全部の列を渡し、決めない列は文字 NULL・数 0）
     *
     * @param string               $file  resources/sql/Kingaku/No024 のファイル名
     * @param string               $table 表の名前（空の値の型を調べる）
     * @param array<string, mixed> $set
     */
    public function insertRow(string $file, string $table, array $set): void
    {
        $sql = $this->sql(self::K . $file);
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
}
