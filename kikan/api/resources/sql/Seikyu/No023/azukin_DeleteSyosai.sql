-- 預り金の削除（現行 DeleteAzukarikin の2つ目：予約詳細）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
DELETE FROM f_yoyakusyosai WHERE ynendo = :nendo AND yrenbn = :renbn
