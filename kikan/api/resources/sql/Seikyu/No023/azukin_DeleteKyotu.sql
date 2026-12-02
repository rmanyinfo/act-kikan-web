-- 預り金の削除（現行 DeleteAzukarikin の1つ目：予約共通）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
DELETE FROM f_yoyakukyotu WHERE ynendo = :nendo AND yrenbn = :renbn
