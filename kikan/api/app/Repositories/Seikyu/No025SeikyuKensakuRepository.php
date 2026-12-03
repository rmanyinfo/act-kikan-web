<?php

declare(strict_types=1);

namespace App\Repositories\Seikyu;

use App\Repositories\Common\BaseRepository;

/**
 * No.25 請求データ検索（現行 Act.Seikyu.SeikyuKensaku の FormSeikyuKensaku）の DB の読み
 *
 * 現行は検索条件を文字で SQL に埋め込んでいた。Web版は同じ条件をバインドで組み立てる。
 * 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
 */
class No025SeikyuKensakuRepository extends BaseRepository
{
    /**
     * 現行 btnSearch_Click の WHERE（条件の順も現行どおり）
     *
     * @param array{no1:string,no2:string,range:bool,kokkj:string,dummy:bool,kinRange:bool,kin1:?int,kin2:?int,moyonm:string,
     *   sei:bool,ss:int,se:int,nou:bool,ns:int,ne:int,end:bool,es:int,ee:int} $f
     * @return list<array<string, mixed>>
     */
    public function search(array $f): array
    {
        $w = [];
        $p = [];
        // 請求番号：範囲指定なしは「＝」、ありは「≧ ≦」（予約番号＝年度・連番・枝番の 9 桁の文字で比べる）
        if (! $f['range']) {
            if ($f['no1'] !== '') {
                $w[] = '予約番号 = :no1';
                $p['no1'] = $f['no1'];
            }
        } else {
            if ($f['no1'] !== '') {
                $w[] = '予約番号 >= :no1';
                $p['no1'] = $f['no1'];
            }
            if ($f['no2'] !== '') {
                $w[] = '予約番号 <= :no2';
                $p['no2'] = $f['no2'];
            }
        }
        if ($f['kokkj'] !== '') {
            $w[] = "( 顧客名称 LIKE '%' || :kokkj || '%' OR コキャクメイショウ LIKE '%' || :kokkj2 || '%')";
            $p['kokkj'] = $f['kokkj'];
            $p['kokkj2'] = $f['kokkj'];
        }
        // ダミー予約除く（2021-07-16・08-18：サポートサービス預り金・別紙のとおり・預り金を外す）
        if ($f['dummy']) {
            $w[] = "( 顧客名称 <> 'サポートサービス預り金' AND 顧客名称 <> '別紙のとおり' AND 催物名称 <> '預り金')";
        }
        if (! $f['kinRange']) {
            if ($f['kin1'] !== null) {
                $w[] = '請求金額 = :kin1';
                $p['kin1'] = $f['kin1'];
            }
        } else {
            if ($f['kin1'] !== null) {
                $w[] = '請求金額 >= :kin1';
                $p['kin1'] = $f['kin1'];
            }
            if ($f['kin2'] !== null) {
                $w[] = '請求金額 <= :kin2';
                $p['kin2'] = $f['kin2'];
            }
        }
        if ($f['moyonm'] !== '') {
            $w[] = "催物名称 LIKE '%' || :moyonm || '%'";
            $p['moyonm'] = $f['moyonm'];
        }
        if ($f['sei']) {
            $w[] = '請求日 >= :ss AND 請求日 <= :se';
            $p['ss'] = $f['ss'];
            $p['se'] = $f['se'];
        }
        if ($f['nou']) {
            $w[] = '納期 >= :ns AND 納期 <= :ne';
            $p['ns'] = $f['ns'];
            $p['ne'] = $f['ne'];
        }
        if ($f['end']) {
            $w[] = '利用終了日 >= :es AND 利用終了日 <= :ee';
            $p['es'] = $f['es'];
            $p['ee'] = $f['ee'];
        }
        $sql = $this->sql('Seikyu/No025/search') . ($w === [] ? '' : ' WHERE ' . implode(' AND ', $w))
            // 現行は並びを決めていない（DB の返す順）。Web版は予約番号（請求番号）の順にそろえる
            . ' ORDER BY 予約番号';

        return $this->select($sql, $p);
    }
}
