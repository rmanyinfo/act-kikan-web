-- 異動情報（入金）。現行 f_idojyohounkDAO.FuncIdojyohounkAddNew（文字列で埋め込んでいたのをバインドに）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
INSERT INTO f_idojyohounk (entymd, enttim, title, kakymd, seikyuno, sumi)
VALUES (:entymd, :enttim, :title, :kakymd, :seikyuno, :sumi)
