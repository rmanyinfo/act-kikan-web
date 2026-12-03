<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.55 部屋別稼働率集計情報（現行 Act.Zuizi.ShisetuKadoritu）の SQL
 *
 * 現行は画面を開いたときに一時テーブル（tmp_yoyakujyokyo など 11 個）を CREATE TEMPORARY TABLE で作り、
 * 表示のたびにリソース get_data.sql から読む。Web版は No.54 と同じく、同じ SELECT を WITH に並べて 1 回で読む
 * （DB に何も作らない。結果は同じ）。
 * 2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」
 */
class No055ShisetuKadorituRepository extends BaseRepository
{
    /** 一時テーブルの名前（現行で作る順。後のものが前のものを使う） */
    private const TMP = [
        'tmp_yoyakujyokyo', 'tmp_tenkenjyokyo', 'tmp_kadoubi',
        'tmp_tenjicnt1', 'tmp_tenjicnt2', 'tmp_tenjicnt3', 'tmp_tenjicnt4',
        'tmp_tenjicnt11', 'tmp_tenjicnt12', 'tmp_tenjicnt13', 'tmp_tenjicnt14',
    ];

    /** @return list<array<string, mixed>> 年度のコンボ（現行 m_calendar_select.sql） */
    public function years(): array
    {
        return $this->select($this->sql('Ichiran/No055/m_calendar_select'));
    }

    /**
     * 現行 Shiborikomi
     *
     * @param array<string, string> $replace 画面の選択で決まる文字（@tmp_yoyakujyokyo・@tmp_tenjicnt・@tmp_tenkenSIBO）
     * @return list<array<string, mixed>>
     */
    public function read(int $year, array $replace): array
    {
        $sql = strtr($this->sql('Ichiran/No055/get_data'), $replace);

        // 年度（現行は文字の置きかえ。Web版はバインド。同じ名前は 2 回使えないので 1 つずつ名前を付ける）
        $params = [];
        $n = 0;
        $sql = preg_replace_callback('/@taiym(Start|End)/', function ($m) use (&$params, &$n, $year) {
            $n++;
            $name = ($m[1] === 'Start' ? 'ts' : 'te') . $n;
            $params[$name] = $m[1] === 'Start' ? $year * 100 + 4 : ($year + 1) * 100 + 3;

            return ':' . $name;
        }, $sql) ?? $sql;

        // 速くするため、f_yoyakujyokyo をその年度の分だけにする（現行は全部の年で一時テーブルを作る。
        // get_data.sql はどの一時テーブルも TAIYM = 年度の月 で数えるので、結果は同じ。No.54 と同じやり方）
        $params['ya'] = ($year * 100 + 4) * 100;
        $params['yb'] = (($year + 1) * 100 + 3) * 100 + 99;
        $with = ["f_yoyakujyokyo AS MATERIALIZED (\nSELECT * FROM public.f_yoyakujyokyo WHERE taiymd >= :ya AND taiymd <= :yb\n)"];
        foreach (self::TMP as $t) {
            $with[] = $t . " AS MATERIALIZED (\n" . rtrim($this->sql('Ichiran/No055/' . $t)) . "\n)";
        }

        return $this->select("WITH\n" . implode(",\n", $with) . "\n" . $sql, $params);
    }
}
