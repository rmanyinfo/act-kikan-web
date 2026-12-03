<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.34 Aゾーン冷暖房指示書（現行 Act.Zuizi.Reidanboshiji）の SQL
 * 2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」
 */
class No034ReidanboRepository extends BaseRepository
{
    /**
     * 現行 ReadShori：LoadDataTable（Read_ReidanboData を「SELECT * FROM (…) WHERE 使用日 = 予約年月日」で読む）
     * 並びはリソースの ORDER BY を外にも付ける（同じ並び）
     *
     * @return list<array<string, mixed>>
     */
    public function read(int $ymd): array
    {
        return $this->select('SELECT * FROM (' . $this->sql('Ichiran/No034/Read_ReidanboData') . ') AS Q WHERE Q.使用日 = :ymd'
            . ' ORDER BY Q.入館時間, Q.開始, Q.予約年度, Q.予約連番, Q.予約枝番', ['ymd' => $ymd]);
    }
}
