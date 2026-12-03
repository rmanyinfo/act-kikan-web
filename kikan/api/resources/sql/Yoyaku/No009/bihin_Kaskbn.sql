-- No.9 サポートサービス入力：提供不可の品（現行 read_Master：大分類 89～90 で kaskbn = 1）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT daibun || chubun || syobun AS cd FROM m_bihinkyotu
 WHERE kaskbn = 1 AND '89' <= daibun AND daibun <= '90' AND '01' <= chubun AND chubun <= '99' AND '01' <= syobun AND syobun <= '99'
 ORDER BY daibun, chubun, syobun
