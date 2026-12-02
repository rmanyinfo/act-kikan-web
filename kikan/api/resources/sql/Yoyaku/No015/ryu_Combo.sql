-- 留意区分コンボ（現行 Act.Yoyaku.KokyakuSyokai Resources/m_code_RyuComboInit.sql と同じ）
-- 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
SELECT m_code.cd AS 留意区分, m_code.nihong AS 留意内容
FROM m_code
WHERE m_code.cdsyu = 'RYUCD' AND m_code.nihong NOT LIKE '*%'
ORDER BY 留意区分
