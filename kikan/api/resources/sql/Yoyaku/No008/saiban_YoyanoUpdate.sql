-- 予約番号の最終値の更新（現行 m_saibankanri_Update）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE m_saibankanri SET newno = :newno, rewymd = :rewymd WHERE saisyu = 'YOYANO'
