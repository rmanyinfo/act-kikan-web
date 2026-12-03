-- 現行リソース join_f_yoya_syosai_seikyu_c.sql を写し、現行が後ろに足す条件・並びを入れた（期間はバインド）。2026-12-04 古屋さん依頼「一覧：No.58 補償金請求明細」
SELECT f_yoyakukyotu.ynendo,
f_yoyakukyotu.yrenbn,
f_yoyakukyotu.endymd,
f_yoyakukyotu.kokkj,
f_yoyakukyotu.tekiflg,
f_yoyakusyosai.youbcd,
f_yoyakusyosai.sisecd,
f_yoyakusyosai.junbih,
f_yoyakusyosai.honh1,
f_yoyakusyosai.honh2,
f_yoyakusyosai.honh3,
f_yoyakusyosai.rihah1,
f_yoyakusyosai.rihah2,
f_yoyakusyosai.rihah3,
f_yoyakusyosai.tekyoh,
f_yoyakusyosai.sueokih,
f_yoyakusyosai.siyoub,
f_yoyakusyosai.siyouh1,
f_yoyakusyosai.siyouh2,
f_yoyakusyosai.akijun,
f_yoyakusyosai.pkijun,
f_yoyakusyosai.nkijun,
f_yoyakusyosai.kgritu,
f_yoyakusyosai.skijyr,
f_seikyu.seisyu,
f_seikyu.snendo,
f_seikyu.srenbn,
f_seikyu.seieda
FROM  ( f_yoyakukyotu inner join f_yoyakusyosai  on  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn) 
Inner join f_seikyu on f_yoyakusyosai.yrenbn=f_seikyu.srenbn And f_yoyakusyosai.ynendo=f_seikyu.snendo 
 Where :s <= f_yoyakukyotu.endymd
 AND f_yoyakukyotu.endymd <= :e
 AND f_yoyakusyosai.tekiflg = '1' AND f_seikyu.seisyu='C'
 ORDER BY f_yoyakusyosai.siyoub  ASC, f_yoyakusyosai.sisecd DESC
