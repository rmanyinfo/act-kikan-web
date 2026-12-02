<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.15 顧客照会（現行 Act.Yoyaku.KokyakuSyokai）の DB 読込（読むだけ）
 *
 * 検索条件の組み立ては現行 FormKokyakuSyokai.vb の btnSearch_Click と同じ。
 * 現行は値を文字列でつないでいたが、Web版はすべてバインドで渡す（LIKE の % は値の側に付ける）。
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
class No015KokyakuSyokaiRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function ryuCombo(): array
    {
        return $this->select($this->sql('Yoyaku/No015/ryu_Combo'));
    }

    /** @return list<array<string, mixed>> */
    public function tantoCombo(): array
    {
        return $this->select($this->sql('Yoyaku/No015/tanto_Combo'));
    }

    /**
     * 検索
     *
     * @param array{kokcd: string, kokpst: string, kokkj: string, ryucd: string, tanto: ?int, jiko: bool, mode: string, name: string, tel: string} $c
     * @return list<array<string, mixed>>
     */
    public function search(array $c): array
    {
        $where = [];
        $p = [];

        if ($c['kokcd'] !== '') {
            // 顧客CD が入っていれば、郵便番号・顧客名・留意区分・担当者・事故暦は使わない（現行と同じ）
            $where[] = '(顧客CD = :kokcd)';
            $p['kokcd'] = $c['kokcd'];
        } else {
            if ($c['kokpst'] !== '') {
                $where[] = '(顧客郵便番号 LIKE :kokpst)';
                $p['kokpst'] = '%' . $c['kokpst'] . '%';
            }
            if ($c['kokkj'] !== '') {
                $where[] = '(顧客名称漢字 LIKE :kokkj1 OR 顧客名称カナ LIKE :kokkj2)';
                $p['kokkj1'] = $p['kokkj2'] = '%' . $c['kokkj'] . '%';
            }
            if ($c['ryucd'] !== '') {
                $where[] = '(留意区分 = :ryucd)';
                $p['ryucd'] = $c['ryucd'];
            }
            if ($c['tanto'] !== null) {
                $where[] = '(担当者 = :tanto)';
                $p['tanto'] = $c['tanto'];
            }
            if ($c['jiko']) {
                $where[] = "(事故CD <> '')";
            }
        }

        if ($c['mode'] === 'dai') {
            // 代表者で探す
            $where[] = '(連絡者No = 1 OR 連絡者No IS NULL)';
            if ($c['name'] !== '') {
                $where[] = '(代表者漢字 LIKE :name1 OR 代表者カナ LIKE :name2)';
                $p['name1'] = $p['name2'] = '%' . $c['name'] . '%';
            }
            if ($c['tel'] !== '') {
                $where[] = '(代表者電話番号 LIKE :tel1 OR 代表者ＦＡＸ LIKE :tel2)';
                $p['tel1'] = $p['tel2'] = '%' . $c['tel'] . '%';
            }
            $sort = '顧客CD';
        } else {
            // 連絡者で探す
            if ($c['name'] !== '') {
                $where[] = '(連絡者名漢字 LIKE :name1 OR 連絡者名カナ LIKE :name2)';
                $p['name1'] = $p['name2'] = '%' . $c['name'] . '%';
            }
            if ($c['tel'] !== '') {
                $where[] = '(連絡者電話番号 LIKE :tel1 OR 連絡者ＦＡＸ LIKE :tel2 OR 連絡者携帯番号 LIKE :tel3)';
                $p['tel1'] = $p['tel2'] = $p['tel3'] = '%' . $c['tel'] . '%';
            }
            $sort = '顧客CD, 連絡者No';
        }

        $where[] = '(削除FLG = 0)';

        // 現行 DBUtil.LoadDataTable と同じ形：SELECT * FROM (SQL) AS Q WHERE … ORDER BY …
        $sql = 'SELECT * FROM (' . $this->sql('Yoyaku/No015/kokyaku_Search') . ') AS Q WHERE '
            . implode(' AND ', $where) . ' ORDER BY ' . $sort;

        return $this->select($sql, $p);
    }
}
