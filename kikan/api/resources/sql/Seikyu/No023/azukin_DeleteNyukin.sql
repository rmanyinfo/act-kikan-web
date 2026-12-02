-- 預り金の削除（現行 DeleteAzukarikin の4つ目：入金。枝番に関係なく全部）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
DELETE FROM f_nyukin WHERE snendo = :nendo AND srenbn = :renbn
