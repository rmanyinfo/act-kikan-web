-- 請求対象検索：予約ごとの請求（現行 seikyuSql「WHERE s.snendo = … AND s.srenbn = …」を 1 件ずつ読んでいたもの、
-- と f_seikyuDAO.FuncF_SEIKYU_READLIST（ORDER BY seieda）の最後の請求）。Web版はまとめて読む
-- 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
SELECT snendo, srenbn, seieda, seisyu, gokeir
FROM f_seikyu
WHERE snendo * 100000 + srenbn = ANY(CAST(:keys AS integer[]))
ORDER BY snendo, srenbn, seieda
