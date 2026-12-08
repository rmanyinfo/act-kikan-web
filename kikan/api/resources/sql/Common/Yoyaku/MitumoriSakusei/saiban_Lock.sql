-- 見積番号の採番（現行 MitumoriSaiban：m_saibankanri の MITUNO）。トランザクションの中で読み、同時の採番は待たせる
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT newno, maxno FROM m_saibankanri WHERE saisyu = 'MITUNO' FOR UPDATE
