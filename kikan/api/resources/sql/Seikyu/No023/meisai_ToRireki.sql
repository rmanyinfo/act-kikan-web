-- 請求明細を履歴へ写す（現行 DeleteSeikyuMain：ReadSeikyuMeisaiListTrn → InsertSeikyuMeisaiRirekiTrn）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
INSERT INTO f_seikyumeisai_rireki (snendo, srenbn, seieda, recno, siyoym, mei1, mei2, suryo, tani, tanka, siryo, biko, sisecd, heyacd, bisykb, hsiscd, hheycd, entymd, penkbn, suryoa, suryop, suryon, suryoe)
SELECT snendo, srenbn, seieda, recno, siyoym, mei1, mei2, suryo, tani, tanka, siryo, biko, sisecd, heyacd, bisykb, hsiscd, hheycd, entymd, penkbn, suryoa, suryop, suryon, suryoe FROM f_seikyumeisai
 WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
 ORDER BY recno
