-- 写し元：resources/sql/Seikyu/No023/meisai_Insert.sql（No.24 その他使用料の確定・駐車場の登録で使う。2026-12-03 古屋さん依頼「お金：No.24 その他使用料」）
-- 請求明細の追加（現行 Act.DBAccess f_seikyumeisai_Insert.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
INSERT INTO f_seikyumeisai (snendo, srenbn, seieda, recno, siyoym, mei1, mei2, suryo, tani, tanka, siryo, biko, sisecd, heyacd, bisykb, hsiscd, hheycd, entymd, penkbn, suryoa, suryop, suryon, suryoe)
VALUES (:snendo, :srenbn, :seieda, :recno, :siyoym, :mei1, :mei2, :suryo, :tani, :tanka, :siryo, :biko, :sisecd, :heyacd, :bisykb, :hsiscd, :hheycd, :entymd, :penkbn, :suryoa, :suryop, :suryon, :suryoe)
