<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.53 施設使用料集計表（現行 Act.Zuizi.SiyoryoShukei）の SQL
 *
 * 現行はリソース Read_All_Month.sql などの「@MONKIKAN」「@DAYKIKAN」を「20250401 <= f_yoyakusyosai.siyoub AND …」の文字に置きかえる。
 * Web版は期間をバインドにする（同じ名前は 2 回使えないので、置きかえる場所ごとに :s1・:e1・:s2 … と名前を付ける）。
 * 2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」
 */
class No053SiyoryoShukeiRepository extends BaseRepository
{
    /**
     * @param string $name リソースの名前（Read_All_Month など）
     * @param string $col  期間で絞る列（f_yoyakusyosai.siyoub か f_yoyakukyotu.endymd。コントローラで決めた文字だけ）
     * @param string $gyocd 業種の条件（コントローラで決めた文字だけ）
     * @return list<array<string, mixed>>
     */
    public function read(string $name, string $col, string $gyocd, int $s, int $e): array
    {
        $sql = strtr($this->sql('Ichiran/No053/' . $name), ['@SIYOUB' => $col, '@GYOCD' => $gyocd]);
        $params = [];
        $n = 0;
        $sql = preg_replace_callback('/@(MONKIKAN|DAYKIKAN)/', function () use (&$params, &$n, $col, $s, $e) {
            $n++;
            $params['s' . $n] = $s;
            $params['e' . $n] = $e;

            return ":s{$n} <= {$col} AND {$col} <= :e{$n}";
        }, $sql) ?? $sql;

        return $this->select($sql, $params);
    }
}
