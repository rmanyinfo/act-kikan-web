-- 請求先住所（現行 f_seikyujyusyoDAO.ReadSeikyuJ）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
SELECT * FROM f_seikyujyusyo WHERE kokcd = :kokcd AND seikyujno = :seikyujno
