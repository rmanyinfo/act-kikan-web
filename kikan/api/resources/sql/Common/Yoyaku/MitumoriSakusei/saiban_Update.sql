-- 見積番号の最終値の更新（現行 m_saibankanri_Update）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
UPDATE m_saibankanri SET newno = :newno, rewymd = :rewymd WHERE saisyu = 'MITUNO'
