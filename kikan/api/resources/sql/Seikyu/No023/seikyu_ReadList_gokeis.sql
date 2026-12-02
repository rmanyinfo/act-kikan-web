-- あいまい検索（請求金額）。現行 Resources/f_seikyu_ReadList_gokeis.sql
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_seikyu
WHERE gokeis = :gokeis
ORDER BY snendo desc, srenbn desc
