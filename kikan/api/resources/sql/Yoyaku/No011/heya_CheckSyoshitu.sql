-- その主室に諸室があるか（現行 m_heyaDAO.CheckSyoshituUmu の m_heya_CheckSyoshitu）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT count(*) AS n FROM m_heya WHERE sisecd = :sisecd AND syucd = :syucd AND kaskbn = 0
