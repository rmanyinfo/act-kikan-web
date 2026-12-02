-- コードマスタの範囲（大分類 DAIBUN・中分類 DAICHU・名称 BIHSYB・単位 TANI）。現行 read_Daibun・read_DaiChu・set_Tani・frmZaSSAdd
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT cd, nihong, eisukn FROM m_code WHERE cdsyu = :cdsyu AND cd BETWEEN :cdfrom AND :cdto ORDER BY cd
