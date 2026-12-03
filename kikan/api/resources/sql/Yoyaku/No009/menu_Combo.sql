-- No.9 サポートサービス入力：メニュー（現行 MenuCmbInit：大分類 89・90。現行の条件は「DAIBUN の 89 か、どの種類でも 90」で、先頭の 2 行を使う）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT cd, nihong FROM m_code WHERE cdsyu = 'DAIBUN' AND cd = '89' OR cd = '90' ORDER BY cd
