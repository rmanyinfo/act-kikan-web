<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.61 催物予定表（技術用）（現行 Act.Zuizi.MoyoshiYotei）の SQL
 *
 * 現行はリソース get_dai.sql などの「@siyoub」を対象年月（yyyyMM）の文字に置きかえる。
 * Web版はバインドにする（同じ名前は 2 回使えないので、置きかえる場所ごとに :ym1・:ym2 … と名前を付ける）。
 * 2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
 */
class No061MoyoshiYoteiRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> 対象年月のコンボ（現行 cmbSiyoub_select.sql） */
    public function months(): array
    {
        return $this->select($this->sql('Ichiran/No061/cmbSiyoub_select'));
    }

    /**
     * @param string $name リソースの名前（get_dai など。コントローラで決めたものだけ）
     * @return list<array<string, mixed>>
     */
    public function read(string $name, int $ym): array
    {
        $params = [];
        $n = 0;
        $sql = preg_replace_callback('/@siyoub/', function () use (&$params, &$n, $ym) {
            $n++;
            $params['ym' . $n] = $ym;

            return ':ym' . $n;
        }, $this->sql('Ichiran/No061/' . $name)) ?? '';

        return $this->select($sql, $params);
    }
}
