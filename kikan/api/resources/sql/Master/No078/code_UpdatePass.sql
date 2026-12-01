-- パスワードだけを更新する（新しいパスワードが入力されたときだけ使う）
-- 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
UPDATE m_code SET pass = :pass WHERE cdsyu = :cdsyu AND cd = :cd
