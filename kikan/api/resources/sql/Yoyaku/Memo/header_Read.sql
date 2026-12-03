-- 台帳メモ作成の見出し（現行 FuncSyokaiDispSet：m_shisetuDAO.ReadShisetu・m_heyaDAO.ReadHeya）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT
  (SELECT sisenm FROM m_shisetu WHERE sisecd = :sisecd LIMIT 1) AS sisenm,
  (SELECT heyanm FROM m_heya WHERE sisecd = :sisecd2 AND heyacd = :heyacd LIMIT 1) AS heyanm
