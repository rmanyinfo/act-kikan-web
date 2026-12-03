-- 帳票を出したあとの予約共通（現行 btnPrtKeikaku・btnPrtMoushikomi・btnPrtKakunin・btnPrtHenkou・btnPrtKKakunin の UPDATE をまとめたもの）
--   変えない列は今の値をそのまま渡す（:up_ymsflg = 1 のときだけ ymsflg を 1 にする）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
UPDATE f_yoyakukyotu SET
  jigyob = :jigyob, sinseb = :sinseb, kyokab = :kyokab, chgkyb = :chgkyb, kyokno = :kyokno, kypymd = :kypymd, kysymd = :kysymd, dankai = :dankai,
  ymsflg = CASE WHEN :up_ymsflg = 1 THEN 1 ELSE ymsflg END
WHERE ynendo = :yn AND yrenbn = :yr
