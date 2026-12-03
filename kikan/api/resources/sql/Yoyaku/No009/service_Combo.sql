-- No.9 サポートサービス入力：サービス名（現行 SetService2：小分類の名前のうち、貸出できる品（m_bihinkyotu の kaskbn = 0）だけ。品の順）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT c.cd, c.nihong
  FROM m_bihinkyotu b
  JOIN m_code c ON c.cdsyu = 'BIHSYB' AND c.cd = b.daibun || b.chubun || b.syobun AND :lo <= c.cd AND c.cd <= :hi
 WHERE b.kaskbn = 0 AND b.daibun = :dai AND b.chubun = :chu AND '01' <= b.syobun AND b.syobun <= '99'
 ORDER BY b.daibun, b.chubun, b.syobun
