-- 確定未処理の入金日（現行 RightUpDisp の中の文字の SQL。20180515 預り金・サポートサービス支払を外したもの）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
Select nyuymd From f_nyukin LEFT JOIN f_yoyakukyotu ON f_nyukin.snendo = f_yoyakukyotu.ynendo AND f_nyukin.srenbn = f_yoyakukyotu.yrenbn 
Where f_nyukin.kakflg <> 2 And ( f_yoyakukyotu.moyonm != '預り金' AND f_yoyakukyotu.moyonm != 'サポートサービス支払' ) 
AND f_nyukin.nyuymd <=  :kakymd group by f_nyukin.nyuymd ORDER by f_nyukin.nyuymd desc
