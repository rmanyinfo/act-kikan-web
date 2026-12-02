-- 請求書の発行回数を1つ増やし、うち消費税を書き直す（現行 f_seikyu_UpdateHakosu.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
UPDATE f_seikyu SET hakosu = COALESCE(hakosu, 0) + 1, syozei = trunc(((COALESCE(gokeis, 0) * 10) / 110), 0)
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
