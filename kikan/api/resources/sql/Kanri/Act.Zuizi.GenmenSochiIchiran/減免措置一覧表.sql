-- 現行テンプレート「減免措置一覧表.xlsx」の設定シート **CommandText をそのまま写した（起動時の列だけに使う。現行も表示は get_data.sql）。2026-12-04 古屋さん依頼「集計：No.56 減免措置一覧表」
SELECT 
 A.YOYANO as 予約No, 
 A.TAIYM as 年月, 
 A.KOKKJ as 顧客名称,
 B.MOYONM as 催物名,
 A.SISECD as 施設コード, 
 D.SISENM as 施設名, 
 A.HEYACD as 部屋コード,
 E.HEYANM as 部屋名称,
 taisyo AS 対象,
 overlay(overlay(Trim(to_char(A.SIYOUB, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 使用日, 
 A.GENMCD as 減免コード,
 C.NIHONG as 減免理由, 
 A.GENMRI as 減免率, 
 A.SEIKIR as 正規料金, 
 A.GENMR as 減免額,
 SEIKIR-GENMR AS 納付額
FROM (((SELECT B.siyoub AS taiym, B.SISECD, 
to_number(Trim(to_char(A.ynendo,'00')) 
 || Trim(to_char(A.yrenbn,'00000')),'0000000') AS yoyano, 
B.SIYOUB,
B.HEYACD,
C.KOKKJ,
C.DAIKJ,
A.GENMCD,
A.GENMRI,
CASE B.bihflg WHEN 1 THEN '備品' ELSE '' END AS taisyo,
A.TANKA AS seikir,
A.TANKA - C.BIHINR AS siyour,
C.BIHINR AS genmr 
FROM f_bihinyoyaku A INNER JOIN f_yoyakusyosai B ON (A.YOYEDA = B.YOYEDA) 
AND (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) INNER JOIN f_yoyakukyotu C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO)
WHERE C.DANKAI<>'7' AND C.DANKAI<>'M' AND A.GENMCD<>0)
 A LEFT JOIN (SELECT TO_NUMBER(YNENDO || to_char(YRENBN,'FM09999'),'999999999999') AS YOYANO, MOYONM
FROM f_yoyakukyotu) B ON A.YOYANO = B.YOYANO) 
LEFT JOIN (SELECT TO_NUMBER(CD,'99999999') AS GENMCD,NIHONG FROM m_code 
WHERE CDSYU='GENMCD' AND CD<>'') C ON A.GENMCD = C.GENMCD) 
LEFT JOIN m_shisetu D ON A.SISECD = D.SISECD 
LEFT JOIN m_heya E 
ON (A.HEYACD = E.HEYACD) AND (A.SISECD = E.SISECD)
