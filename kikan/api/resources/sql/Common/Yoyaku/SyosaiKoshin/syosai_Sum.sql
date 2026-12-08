-- 現行 Act.DBAccess の Resources\f_yoyakusyosaiSQL\f_yoyakusyosai_Sum.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
-- 同じ名前のパラメータを2回使えないので、サブクエリの側を :q_ynendo・:q_yrenbn にした
SELECT 
  f_yoyakusyosai.ynendo,
  f_yoyakusyosai.yrenbn,
  sum(f_yoyakusyosai.skijyr) AS skijyr,
  sum(f_yoyakusyosai.schokr) AS schokr,
  sum(f_yoyakusyosai.sskijyg) AS syosir,
  sum(f_yoyakusyosai.bihinr) AS bihinr,
  sum(f_yoyakusyosai.reir) AS reir,
  sum(f_yoyakusyosai.denkir) AS denkir,
  sum(f_yoyakusyosai.suidor) AS suidor,
  sum(f_yoyakusyosai.telr) AS telr,
  sum(f_yoyakusyosai.reihosei) AS reihosei,
  sum(f_yoyakusyosai.cyusyar) AS cyusyar,
  sum(f_yoyakusyosai.zatur) AS zatur,
  sum(f_yoyakusyosai.penar) AS penar,
  sum(f_yoyakusyosai.akijun) AS akijun,
  sum(f_yoyakusyosai.pkijun) AS pkijun,
  sum(f_yoyakusyosai.nkijun) AS nkijun,
  sum(f_yoyakusyosai.akihon) AS akihon,
  sum(f_yoyakusyosai.pkihon) AS pkihon,
  sum(f_yoyakusyosai.nkihon) AS nkihon,
  sum(f_yoyakusyosai.kihonr) AS kihonr,
  sum(f_yoyakusyosai.knukir) AS knukir,
  sum(f_yoyakusyosai.skijyr) +
  sum(f_yoyakusyosai.schokr) +
  sum(f_yoyakusyosai.syosir) +
  sum(f_yoyakusyosai.bihinr) +
  sum(f_yoyakusyosai.reir) +
  sum(f_yoyakusyosai.denkir) +
  sum(f_yoyakusyosai.suidor) +
  sum(f_yoyakusyosai.telr) +
  sum(f_yoyakusyosai.reihosei) +
  sum(f_yoyakusyosai.cyusyar) +
  sum(f_yoyakusyosai.zatur) +
  sum(f_yoyakusyosai.penar) -
  sum(f_yoyakusyosai.warikin) AS gokeir,
  COALESCE(q.jiyokn,0) AS jiyokn,
  max(f_yoyakusyosai.wariflg) AS wariflg,
  sum(f_yoyakusyosai.warikin) AS warikin,
  sum(f_yoyakusyosai.sschokg) AS sschokg,
  sum(f_yoyakusyosai.mchosgk) AS mchosgk,
  sum(f_yoyakusyosai.kchosgk) AS kchosgk,
  sum(f_yoyakusyosai.sschosgk) AS sschosgk,
  sum(f_yoyakusyosai.syochosgk) AS syochosgk,
  sum(f_yoyakusyosai.bichosgk) AS bichosgk,
  sum(f_yoyakusyosai.zachosgk) AS zachosgk
FROM
  f_yoyakusyosai
LEFT JOIN
  (SELECT 
     a.ynendo,
     a.yrenbn,
     count(*) AS jiyokn
   FROM
     f_yoyakusyosai AS a
   WHERE
     a.ynendo = :q_ynendo AND 
     a.yrenbn = :q_yrenbn AND
     a.kyaflg = 0 AND 
     a.torflg = 0
   GROUP BY 
     a.ynendo,
     a.yrenbn
  ) AS q ON q.ynendo = f_yoyakusyosai.ynendo AND 
       q.yrenbn = f_yoyakusyosai.yrenbn
WHERE
  f_yoyakusyosai.ynendo = :ynendo AND 
  f_yoyakusyosai.yrenbn = :yrenbn
GROUP BY 
  f_yoyakusyosai.ynendo,
  f_yoyakusyosai.yrenbn,
  q.jiyokn
