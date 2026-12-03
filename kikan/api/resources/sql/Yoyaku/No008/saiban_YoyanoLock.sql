-- 予約番号の採番（現行 YoyakuSaiban：m_saibankanri の YOYANO）。トランザクションの中で読み、同時の採番は待たせる
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT newno, maxno, siyouy FROM m_saibankanri WHERE saisyu = 'YOYANO' FOR UPDATE
