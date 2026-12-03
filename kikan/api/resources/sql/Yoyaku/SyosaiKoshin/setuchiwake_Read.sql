-- 現行 Act.DBAccess の Resources\m_bihinsetuchiwakeSQL\m_bihinsetuchiwake_Read.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
SELECT *
  FROM m_bihinsetuchiwake
 WHERE setsyu = :setsyu
   AND setdai = :setdai
   AND setchu = :setchu
   AND setsyo = :setsyo
   AND setkik = :setkik
   AND setsis = :setsis
   AND sethey = :sethey;
