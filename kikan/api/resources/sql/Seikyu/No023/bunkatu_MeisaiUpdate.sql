-- 分割元の請求明細の更新（現行 f_seikyumeisai_update.sql のうち、分割で変わる列だけ）
-- 現行は夜間（suryon）と延長（suryoe）を入れ違えて書いていた。Web版は正しく書く（確認事項 25）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
UPDATE f_seikyumeisai
SET suryo = :suryo, suryoa = :suryoa, suryop = :suryop, suryon = :suryon, suryoe = :suryoe, tanka = :tanka, siryo = :siryo, biko = :biko
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda AND recno = :recno
