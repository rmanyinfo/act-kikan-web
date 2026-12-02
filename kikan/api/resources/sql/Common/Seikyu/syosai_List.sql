-- 予約詳細（請求金額の計算に使う列）
-- 2026-12-02 古屋さん依頼「請求の照合」
SELECT yoyeda, siyoub, sisecd, heyacd, siyouh1, siyouh2, torflg, seiinf, kihonr, skijyr, penar, warikin, nyujou1, nyujou2, nyujou3
FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY yoyeda
