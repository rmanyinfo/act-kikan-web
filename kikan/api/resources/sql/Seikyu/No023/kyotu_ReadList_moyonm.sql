-- あいまい検索（催物名）。現行 Resources/f_yoyakukyotu_ReadList_moyonm.sql
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT ynendo, yrenbn FROM f_yoyakukyotu
WHERE moyonm LIKE :moyonm AND moyonm != '預り金'
ORDER BY ynendo desc, yrenbn desc
