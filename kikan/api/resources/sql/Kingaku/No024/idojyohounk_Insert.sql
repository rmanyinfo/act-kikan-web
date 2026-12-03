-- 異動情報（現行 f_idojyohounk_insert.sql。文字を埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
INSERT INTO f_idojyohounk (entymd, enttim, title, kakymd, seikyuno, sumi) VALUES (:entymd, :enttim, :title, :kakymd, :seikyuno, :sumi)
