-- その日・施設・部屋の、指定した時間帯（午前 yoyflg1・午後 yoyflg2・夜間 yoyflg3）に予約が入っているか（現行 f_yoyakujyokyo_Read に時間帯の条件を足したもの）
-- :a・:p・:n は 1 なら見る時間帯
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT
  f_yoyakujyokyo.taiymd, f_yoyakujyokyo.sisecd, f_yoyakujyokyo.heyacd, m_heya.heyanm AS heyanm
FROM f_yoyakujyokyo
LEFT JOIN m_heya ON m_heya.sisecd = f_yoyakujyokyo.sisecd AND m_heya.heyacd = f_yoyakujyokyo.heyacd
WHERE f_yoyakujyokyo.sisecd = :sisecd
  AND f_yoyakujyokyo.heyacd = :heyacd
  AND f_yoyakujyokyo.taiymd = :taiymd
  AND (1 = 0
       OR (:a = 1 AND f_yoyakujyokyo.yoyflg1 <> '')
       OR (:p = 1 AND f_yoyakujyokyo.yoyflg2 <> '')
       OR (:n = 1 AND f_yoyakujyokyo.yoyflg3 <> ''))
