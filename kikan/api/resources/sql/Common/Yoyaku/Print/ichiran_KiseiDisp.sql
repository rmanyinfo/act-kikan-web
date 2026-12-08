-- 予約詳細枝番情報一覧の「他規制」（現行 Act.Yoyaku.ShisetuYoyaku Resources/f_yoyakujyokyo_ReadKiseiDisp.sql をそのまま）
--   現行の @yoyano・@yoyeda・@symd・@eymd は、同じ名前を2回使えないので :y1～ :e1～ :s1～ :t1～ にした（値は同じものを入れる）
--   P・音規制 P の「他規制CD」は現行どおり A の条件で出す（並び順にだけ使う）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT *  FROM 
(
SELECT 
 f_yoyakujyokyo.taiymd as 規制日,
 	CASE WHEN f_yoyakujyokyo.c_yoyano1 = :y1 AND f_yoyakujyokyo.c_yoyeda1 = :e1 then
		'A'
	END AS 時間帯1,
'' AS 時間帯2,
 	CASE WHEN f_yoyakujyokyo.c_yoyano1 = :y2 AND f_yoyakujyokyo.c_yoyeda1 = :e2 then
		f_yoyakujyokyo.kisei1
	END AS 他規制CD,
 	CASE WHEN f_yoyakujyokyo.c_yoyano1 = :y3 AND f_yoyakujyokyo.c_yoyeda1 = :e3 then
		m1.eisukn
	END AS 他規制
FROM
  f_yoyakujyokyo
LEFT JOIN m_code as m1 ON f_yoyakujyokyo.kisei1 = m1.cd AND m1.cdsyu = 'KISEI' 
WHERE  c_yoyano1 = :y4 and c_yoyeda1 = :e4 AND m1.eisukn <> '' and taiymd BETWEEN :s1 AND :t1

UNION ALL

SELECT 
 f_yoyakujyokyo.taiymd as 規制日,
 	CASE WHEN f_yoyakujyokyo.c_yoyano2 = :y5 AND f_yoyakujyokyo.c_yoyeda2 = :e5 then
		'P'
	END AS 時間帯1,
'' AS 時間帯2,
 	CASE WHEN f_yoyakujyokyo.c_yoyano1 = :y6 AND f_yoyakujyokyo.c_yoyeda1 = :e6 then
		f_yoyakujyokyo.kisei2
	END AS 他規制CD,
 	CASE WHEN f_yoyakujyokyo.c_yoyano2 = :y7 AND f_yoyakujyokyo.c_yoyeda2 = :e7 then
		m2.eisukn
	END AS 他規制
FROM
  f_yoyakujyokyo
LEFT JOIN m_code as m2 ON f_yoyakujyokyo.kisei2 = m2.cd AND  m2.cdsyu = 'KISEI' 
WHERE  c_yoyano2 = :y8 and c_yoyeda2 = :e8 AND m2.eisukn <> '' and taiymd BETWEEN :s2 AND :t2

UNION ALL

SELECT 
 f_yoyakujyokyo.taiymd as 規制日,
 	CASE WHEN f_yoyakujyokyo.c_yoyano3 = :y9 AND f_yoyakujyokyo.c_yoyeda3 = :e9 then
		'N'
	END AS 時間帯1,
'' AS 時間帯2,
 	CASE WHEN f_yoyakujyokyo.c_yoyano3 = :y10 AND f_yoyakujyokyo.c_yoyeda3 = :e10 then
		f_yoyakujyokyo.kisei3
	END AS 他規制CD,
 	CASE WHEN f_yoyakujyokyo.c_yoyano3 = :y11 AND f_yoyakujyokyo.c_yoyeda3 = :e11 then
		m3.eisukn
	END AS 他規制
FROM
  f_yoyakujyokyo
LEFT JOIN m_code as m3 ON f_yoyakujyokyo.kisei3 = m3.cd AND  m3.cdsyu = 'KISEI' 
WHERE  c_yoyano3 = :y12 and c_yoyeda3 = :e12 AND m3.eisukn <> '' and taiymd BETWEEN :s3 AND :t3

UNION ALL

SELECT 
 f_yoyakujyokyo.taiymd as 規制日,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano1 = :y13 AND f_yoyakujyokyo.o_c_yoyeda1 = :e13 then
		'A'
	END AS 時間帯1,
'' AS 時間帯2,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano1 = :y14 AND f_yoyakujyokyo.o_c_yoyeda1 = :e14 then
		f_yoyakujyokyo.o_kisei1
	END AS 他規制CD,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano1 = :y15 AND f_yoyakujyokyo.o_c_yoyeda1 = :e15 then
		m1.eisukn
	END AS 他規制
FROM
  f_yoyakujyokyo
LEFT JOIN m_code as m1 ON f_yoyakujyokyo.o_kisei1 = m1.cd AND m1.cdsyu = 'KISEI' 
WHERE  o_c_yoyano1 = :y16 and o_c_yoyeda1 = :e16 AND m1.eisukn <> '' and taiymd BETWEEN :s4 AND :t4

UNION ALL

SELECT 
 f_yoyakujyokyo.taiymd as 規制日,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano2 = :y17 AND f_yoyakujyokyo.o_c_yoyeda2 = :e17 then
		'P'
	END AS 時間帯1,
'' AS 時間帯2,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano1 = :y18 AND f_yoyakujyokyo.o_c_yoyeda1 = :e18 then
		f_yoyakujyokyo.o_kisei2
	END AS 他規制CD,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano2 = :y19 AND f_yoyakujyokyo.o_c_yoyeda2 = :e19 then
		m2.eisukn
	END AS 他規制
FROM
  f_yoyakujyokyo
LEFT JOIN m_code as m2 ON f_yoyakujyokyo.o_kisei2 = m2.cd AND  m2.cdsyu = 'KISEI' 
WHERE  o_c_yoyano2 = :y20 and o_c_yoyeda2 = :e20 AND m2.eisukn <> '' and taiymd BETWEEN :s5 AND :t5

UNION ALL

SELECT 
 f_yoyakujyokyo.taiymd as 規制日,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano3 = :y21 AND f_yoyakujyokyo.o_c_yoyeda3 = :e21 then
		'N'
	END AS 時間帯1,
'' AS 時間帯2,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano3 = :y22 AND f_yoyakujyokyo.o_c_yoyeda3 = :e22 then
		f_yoyakujyokyo.o_kisei3
	END AS 他規制CD,
 	CASE WHEN f_yoyakujyokyo.o_c_yoyano3 = :y23 AND f_yoyakujyokyo.o_c_yoyeda3 = :e23 then
		m3.eisukn
	END AS 他規制
FROM
  f_yoyakujyokyo
LEFT JOIN m_code as m3 ON f_yoyakujyokyo.o_kisei3 = m3.cd AND  m3.cdsyu = 'KISEI' 
WHERE  o_c_yoyano3 = :y24 and o_c_yoyeda3 = :e24 AND m3.eisukn <> '' and taiymd BETWEEN :s6 AND :t6
) as a 
ORDER BY a.他規制CD
