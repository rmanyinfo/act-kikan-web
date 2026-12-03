-- 異動情報（入金）。現行 施設予約の Resources\f_idojyohounk_insert.sql（文字で埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
INSERT INTO f_idojyohounk (entymd, enttim, title, kakymd, seikyuno, sumi)
VALUES (:entymd, :enttim, :title, :kakymd, :seikyuno, :sumi)
