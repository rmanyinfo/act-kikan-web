-- コンボの候補（現行 m_code_GenmenComboInit・SaijikiboComboInit・MokutekiComboInit・OutaiComboInit。並びはコード）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT cd, nihong, suuji FROM m_code WHERE cdsyu = :cdsyu ORDER BY cd
