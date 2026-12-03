-- 現行テンプレート「イベント一覧表.xlsx」の設定シート **CommandText をそのまま写した（**Sort：使用日,施設コード,部屋コード）。2026-12-04 古屋さん依頼「一覧：No.31 イベント一覧表」
SELECT 
case when A.SIYOUB = 0 then '' else 
overlay(overlay(Trim(to_char(A.SIYOUB, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) end as 使用日, 
COALESCE( B.MOYONM, '') As イベント名,
B.KOKCD as 顧客コード, 
A.SISECD as 施設コード, 
C.SISENM as 施設名, 
A.HEYACD as 部屋コード, 
D.HEYANM as 部屋名,
CASE A.STATIM WHEN 0 THEN '' ELSE to_char(A.STATIM,'99:99') END AS 開始時刻,
CASE A.ENDTIM WHEN 0 THEN '' ELSE to_char(A.ENDTIM,'99:99') END AS 終了時刻,
B.KOKKJ as 主催者, 
A.TORFLG as 取消フラグ,
B.DANKAI as 段階,
CASE A.H_STA1 WHEN 0 THEN '' ELSE to_char(A.H_STA1,'99:99') END AS 開演1,
CASE A.H_STA2 WHEN 0 THEN '' ELSE to_char(A.H_STA2,'99:99') END AS 開演2,
CASE A.H_STA2 WHEN 0 THEN '' ELSE to_char(A.H_STA3,'99:99') END AS 開演3,
CASE A.H_STA1 WHEN 0 THEN '' ELSE to_char(A.H_END1,'99:99') END AS 終演1,
CASE A.H_STA2 WHEN 0 THEN '' ELSE to_char(A.H_END2,'99:99') END AS 終演2,
CASE A.H_STA2 WHEN 0 THEN '' ELSE to_char(A.H_END3,'99:99') END AS 終演3, 
CASE A.NYUJOU1 WHEN 0 THEN '' ELSE to_char(A.NYUJOU1,'FM9,999,999') END AS 入場料1,
CASE A.NYUJOU2 WHEN 0 THEN '' ELSE to_char(A.NYUJOU2,'FM9,999,999') END AS 入場料2,
CASE A.NYUJOU2 WHEN 0 THEN '' ELSE to_char(A.NYUJOU3,'FM9,999,999') END AS 入場料3,
A.NINZU1 as 入場予定人数1,
A.NINZU2 as 入場予定人数2,
A.NINZU3 as 入場予定人数3,
to_char(B.YNENDO,'FM09') || to_char(B.YRENBN,'FM09999') AS 予約No,
overlay(overlay(Trim(to_char(B.STAYMD, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 利用開始日,
overlay(overlay(Trim(to_char(B.ENDYMD, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 利用終了日
FROM ((f_yoyakusyosai A INNER JOIN f_yoyakukyotu B 
ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)) 
LEFT JOIN m_shisetu C ON A.SISECD = C.SISECD) 
LEFT JOIN m_heya D ON (A.HEYACD = D.HEYACD) AND (A.SISECD = D.SISECD)
