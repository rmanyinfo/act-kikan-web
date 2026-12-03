-- No.9 サポートサービス入力：種別（現行 cmbSyuInit2：大分類の中分類。貸出できる品の無い中分類・名前が「*」で始まるものは出さない）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT c.cd, c.nihong,
       EXISTS (SELECT 1 FROM m_bihinkyotu b WHERE b.daibun = substr(c.cd, 1, 2) AND b.chubun = substr(c.cd, 3, 2) AND b.kaskbn = 0) AS ok
  FROM m_code c
 WHERE c.cdsyu = 'DAICHU' AND :lo <= c.cd AND c.cd <= :hi
 ORDER BY c.cd
