<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.59 レイアウト指示書（現行 Act.Zuizi.LayoutShiji）の SQL
 *
 * 現行はリソース get_kaigi.sql などの「@siyoub」「@siyoubs」「@siyoube」を年月日（yyyyMMdd）の文字に置きかえる。
 * Web版はバインドにする（同じ名前は 2 回使えないので、置きかえる場所ごとに :s1・:e1 … と名前を付ける）。
 *
 * 速さ：f_yoyakukyotu などを予約番号の計算した値でつなぐので、日によって 20 秒以上かかる。
 * 先に、表を対象の日の予約状況とその予約だけに絞る（同じ名前の WITH で隠す。結果は同じ。No.54・55 と同じやり方）。
 * 2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
 */
class No059LayoutShijiRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> 対象年月日のコンボ（現行 cmbSiyoub_select.sql） */
    public function days(): array
    {
        return $this->select($this->sql('Ichiran/No059/cmbSiyoub_select'));
    }

    /** @return list<array<string, mixed>> 担当者のコンボ（現行 m_codeDAO.GetCodeList2 の OPECD。cd と名前だけ） */
    public function tanto(): array
    {
        return $this->select($this->sql('Ichiran/No059/tanto_List'));
    }

    /**
     * @param string $name リソースの名前（get_kaigi など。コントローラで決めたものだけ）
     * @param int $s 「@siyoub」「@siyoubs」に入れる年月日
     * @param int $e 「@siyoube」に入れる年月日（使わないリソースもある）
     * @param int $we 絞る日の終わり（この日は入らない）
     * @return list<array<string, mixed>>
     */
    public function read(string $name, int $s, int $e, int $we): array
    {
        $params = [];
        $n = 0;
        $sql = preg_replace_callback('/@siyoub([se]?)/', function ($m) use (&$params, &$n, $s, $e) {
            $n++;
            $key = ($m[1] === 'e' ? 'e' : 's') . $n;
            $params[$key] = $m[1] === 'e' ? $e : $s;

            return ':' . $key;
        }, $this->sql('Ichiran/No059/' . $name)) ?? '';

        // 予約番号の計算（リソースの JOIN の式と同じ）
        $no = "cast(trim(to_char(ynendo, '00')) || trim(to_char(yrenbn, '00000')) as integer)";
        $with = "WITH f_yoyakujyokyo AS MATERIALIZED (SELECT * FROM public.f_yoyakujyokyo WHERE taiymd >= :ws AND taiymd < :we),\n"
            . " k AS MATERIALIZED (SELECT yoyano1 AS y FROM f_yoyakujyokyo UNION SELECT yoyano2 FROM f_yoyakujyokyo UNION SELECT yoyano3 FROM f_yoyakujyokyo),\n"
            . " f_yoyakukyotu AS MATERIALIZED (SELECT * FROM public.f_yoyakukyotu WHERE $no IN (SELECT y FROM k)),\n"
            . " f_yoyakusyosai AS MATERIALIZED (SELECT * FROM public.f_yoyakusyosai WHERE $no IN (SELECT y FROM k))\n";
        $params['ws'] = $s;
        $params['we'] = $we;

        return $this->select($with . $sql, $params);
    }
}
