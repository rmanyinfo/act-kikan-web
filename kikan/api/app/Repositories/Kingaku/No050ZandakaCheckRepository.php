<?php

declare(strict_types=1);

namespace App\Repositories\Kingaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.50 残高チェック表（現行 Act.Kakutei.ZandakaCheck の FormZandakaCheck）の DB の読み込み（書き込みは無い）
 *
 * SQL は resources/sql/Kingaku/No050/（現行の SQL リソースをそのまま写した）。
 * 現行は SQL の文字の '@名前' を値に置きかえて読む。Web版はバインドにした（2 つめからは :名前_2）。
 * 2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
 */
class No050ZandakaCheckRepository extends BaseRepository
{
    private const D = 'Kingaku/No050/';

    /**
     * 現行 DBUtil.LoadDataTable(SQL の '@名前' を置きかえたもの)
     *
     * @param array<string, string> $vars 名前（小文字）→ 値
     * @return list<array<string, mixed>>
     */
    public function q(string $name, array $vars): array
    {
        $sql = $this->sql(self::D . $name);
        $params = [];
        foreach ($vars as $k => $v) {
            $params[$k] = $v;
            for ($n = 2; str_contains($sql, ':' . $k . '_' . $n); $n++) {
                $params[$k . '_' . $n] = $v;
            }
        }

        return $this->select($sql, $params);
    }

    /**
     * 提携企業のワード（現行 btnChkOut3_Click の中の SQL）
     *
     * @return list<string>
     */
    public function tkigyo(): array
    {
        return array_map(fn ($r) => (string) $r['ワード'], $this->select("SELECT eisukn as ワード FROM m_code WHERE cdsyu = 'TKIGYO'"));
    }
}
