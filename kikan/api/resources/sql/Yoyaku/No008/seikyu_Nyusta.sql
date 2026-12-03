-- 入金状態ごとの件数（現行 f_seikyu_ReadCHK を nyusta 0・1・2 で3回）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT count(*) FILTER (WHERE nyusta = 0) AS mino, count(*) FILTER (WHERE nyusta = 1) AS ichibu, count(*) FILTER (WHERE nyusta = 2) AS kano FROM f_seikyu WHERE snendo = :snendo AND srenbn = :srenbn
