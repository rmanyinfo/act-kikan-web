-- あいまい検索（請求者名と請求金額）。現行 Resources/f_seikyu_ReadList_seikj_gokeis.sql
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_seikyu
WHERE (seikj LIKE :seikj OR seikn LIKE :seikn) AND gokeis = :gokeis
ORDER BY snendo desc, srenbn desc, seieda desc
