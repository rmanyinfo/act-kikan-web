-- コード一覧（業種・減免理由のコンボ）。現行 Act.DBAccess m_code_GetCodeList.sql と同じ（pass は読まない）
-- 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
SELECT cdsyu, cd, nihong FROM m_code
WHERE cdsyu = :cdsyu AND cd <> '' AND nihong NOT LIKE '*%'
ORDER BY cdsyu, cd
