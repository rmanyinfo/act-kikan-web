-- 提携企業（現行 read_Tkigyo）。現行は TKIGYO の pass 欄を FAX番号として使う。pass を返すのは TKIGYO だけ（確認事項 9）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT cd, nihong, pass AS fax FROM m_code WHERE cdsyu = 'TKIGYO' ORDER BY cd
