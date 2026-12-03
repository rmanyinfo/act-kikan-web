-- 現行リソース Read_All_Month.sql を写した。期間の置きかえの印はバインド（:s1・:e1 …）にする。ほかの置きかえの印は画面の選択で決まった文字（コントローラで置きかえ）。2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」
/*　BASE　*/
SELECT 
  overlay(BASE.使用年月日 placing '/' from 5 for 0) AS 年月日,
  COALESCE(DAIH_GOKEI.合計,0) AS 大ホール合計,
  COALESCE(CHUH_GOKEI.合計,0) AS 中ホール合計,
  COALESCE(TENJI_GOKEI.合計,0) AS 展示合計,
  COALESCE(KONG_GOKEI.合計,0) AS コングレス合計,
  COALESCE(KENSYU_GOKEI.合計,0) AS 研修交流合計,
  COALESCE(OKUGAI_GOKEI.設備,0) AS 屋外設備合計,
  (COALESCE(DAIH_GOKEI.合計,0) + 
   COALESCE(CHUH_GOKEI.合計,0) + 
   COALESCE(TENJI_GOKEI.合計,0) + 
   COALESCE(KONG_GOKEI.合計,0) + 
   COALESCE(KENSYU_GOKEI.合計,0) + 
   COALESCE(OKUGAI_GOKEI.設備,0)) AS 小計,
  COALESCE(BASE.駐車場,0) AS 駐車場,
  (COALESCE(DAIH_GOKEI.合計,0) + 
   COALESCE(CHUH_GOKEI.合計,0) + 
   COALESCE(TENJI_GOKEI.合計,0) + 
   COALESCE(KONG_GOKEI.合計,0) + 
   COALESCE(KENSYU_GOKEI.合計,0) +
   COALESCE(OKUGAI_GOKEI.設備,0) +
   COALESCE(BASE.駐車場,0)) AS 合計,
   COALESCE(BASE.雑収入,0) AS 雑収入,
  
  COALESCE(DAIH_KOUEKI.合計,0) AS 大ホール公益,
  COALESCE(CHUH_KOUEKI.合計,0) AS 中ホール公益,
  COALESCE(TENJI_KOUEKI.合計,0) AS 展示公益,
  COALESCE(KONG_KOUEKI.合計,0) AS コングレス公益,
  COALESCE(KENSYU_KOUEKI.合計,0) AS 研修交流公益,
  COALESCE(OKUGAI_KOUEKI.設備,0) AS 屋外設備公益,
  (COALESCE(DAIH_KOUEKI.合計,0) + 
   COALESCE(CHUH_KOUEKI.合計,0) + 
   COALESCE(TENJI_KOUEKI.合計,0) + 
   COALESCE(KONG_KOUEKI.合計,0) + 
   COALESCE(KENSYU_KOUEKI.合計,0) + 
   COALESCE(OKUGAI_KOUEKI.設備,0)) AS 小計公益,
  COALESCE(BASE_KOUEKI.駐車場,0) AS 駐車場公益,
  (COALESCE(DAIH_KOUEKI.合計,0) + 
   COALESCE(CHUH_KOUEKI.合計,0) + 
   COALESCE(TENJI_KOUEKI.合計,0) + 
   COALESCE(KONG_KOUEKI.合計,0) + 
   COALESCE(KENSYU_KOUEKI.合計,0) +
   COALESCE(OKUGAI_KOUEKI.設備,0) +
   COALESCE(BASE_KOUEKI.駐車場,0)) AS 合計公益,
  COALESCE(BASE_KOUEKI.雑収入,0) AS 雑収入公益,

  COALESCE(DAIH_SYUEKI.合計,0) AS 大ホール収益,
  COALESCE(CHUH_SYUEKI.合計,0) AS 中ホール収益,
  COALESCE(TENJI_SYUEKI.合計,0) AS 展示収益,
  COALESCE(KONG_SYUEKI.合計,0) AS コングレス収益,
  COALESCE(KENSYU_SYUEKI.合計,0) AS 研修交流収益,
  COALESCE(OKUGAI_SYUEKI.設備,0) AS 屋外設備収益,
  (COALESCE(DAIH_SYUEKI.合計,0) + 
   COALESCE(CHUH_SYUEKI.合計,0) + 
   COALESCE(TENJI_SYUEKI.合計,0) + 
   COALESCE(KONG_SYUEKI.合計,0) + 
   COALESCE(KENSYU_SYUEKI.合計,0) + 
   COALESCE(OKUGAI_SYUEKI.設備,0)) AS 小計収益,
  COALESCE(BASE_SYUEKI.駐車場,0) AS 駐車場収益,
  (COALESCE(DAIH_SYUEKI.合計,0) + 
   COALESCE(CHUH_SYUEKI.合計,0) + 
   COALESCE(TENJI_SYUEKI.合計,0) + 
   COALESCE(KONG_SYUEKI.合計,0) + 
   COALESCE(KENSYU_SYUEKI.合計,0) +
   COALESCE(OKUGAI_SYUEKI.設備,0) +
   COALESCE(BASE_SYUEKI.駐車場,0)) AS 合計収益,
  COALESCE(BASE_SYUEKI.雑収入,0) AS 雑収入収益,

   COALESCE(DAIH_SFTNG.市負担,0) AS 大ホール市負担,
   COALESCE(CHUH_SFTNG.市負担,0) AS 中ホール市負担,
   COALESCE(TENJI_SFTNG.市負担,0) AS 展示市負担,
   COALESCE(KONG_SFTNG.市負担,0) AS コングレス市負担,
   COALESCE(KENSYU_SFTNG.市負担,0) AS 研修交流市負担,
   COALESCE(OKUGAI_SFTNG.市負担,0) AS 屋外設備市負担,
   (COALESCE(DAIH_SFTNG.市負担,0) +
   COALESCE(CHUH_SFTNG.市負担,0) +
   COALESCE(TENJI_SFTNG.市負担,0) +
   COALESCE(KONG_SFTNG.市負担,0) +
   COALESCE(KENSYU_SFTNG.市負担,0) + 
   COALESCE(OKUGAI_SFTNG.市負担,0)) AS 小計市負担,
   COALESCE(BASE_SFTNG.駐車場,0) AS 駐車場市負担,
  (COALESCE(DAIH_SFTNG.市負担,0) +
   COALESCE(CHUH_SFTNG.市負担,0) +
   COALESCE(TENJI_SFTNG.市負担,0) +
   COALESCE(KONG_SFTNG.市負担,0) +
   COALESCE(KENSYU_SFTNG.市負担,0) + 
   COALESCE(OKUGAI_SFTNG.市負担,0)+ 
   COALESCE(BASE_SFTNG.駐車場,0)) AS 合計市負担
   --COALESCE(BASE.雑収入,0) AS 雑収入市負担

FROM
(
/*　*******************************************************************************駐車場/雑収入　*/
/*　合計ベース　*/
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.cyusyar) AS 駐車場,
  sum(f_yoyakusyosai.zatur) AS 雑収入
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS BASE

/*　公益ベース　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.cyusyar) AS 駐車場,
  sum(f_yoyakusyosai.zatur) AS 雑収入
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS BASE_KOUEKI ON BASE.使用年月日 = BASE_KOUEKI.使用年月日

/*　収益ベース　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.cyusyar) AS 駐車場,
  sum(f_yoyakusyosai.zatur) AS 雑収入
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS BASE_SYUEKI ON BASE.使用年月日 = BASE_SYUEKI.使用年月日

/*　市負担ベース　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.cyusyar) AS 駐車場,
  sum(f_yoyakusyosai.zatur) AS 雑収入
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
   f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS BASE_SFTNG ON BASE.使用年月日 = BASE_SFTNG.使用年月日

/*　*******************************************************************************大ホール　*/
/*　大ホール合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakusyosai.sisecd = '02' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS DAIH_GOKEI ON BASE.使用年月日 = DAIH_GOKEI.使用年月日

/*　大ホール公益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur - f_yoyakusyosai.sftng) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakusyosai.sisecd = '02' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS DAIH_KOUEKI ON BASE.使用年月日 = DAIH_KOUEKI.使用年月日

/*　大ホール収益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakusyosai.sisecd = '02' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS DAIH_SYUEKI ON BASE.使用年月日 = DAIH_SYUEKI.使用年月日

/*　大ホール市負担　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.sftng) AS 市負担
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakusyosai.sisecd = '02' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS DAIH_SFTNG ON BASE.使用年月日 = DAIH_SFTNG.使用年月日

/*　*******************************************************************************中ホール　*/
/*　中ホール合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakusyosai.sisecd = '01' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS CHUH_GOKEI ON BASE.使用年月日 = CHUH_GOKEI.使用年月日

/*　中ホール公益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur - f_yoyakusyosai.sftng) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakusyosai.sisecd = '01' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS CHUH_KOUEKI ON BASE.使用年月日 = CHUH_KOUEKI.使用年月日

/*　中ホール収益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakusyosai.sisecd = '01' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS CHUH_SYUEKI ON BASE.使用年月日 = CHUH_SYUEKI.使用年月日

/*　中ホール市負担　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.sftng) AS 市負担
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakusyosai.sisecd = '01' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS CHUH_SFTNG ON BASE.使用年月日 = CHUH_SFTNG.使用年月日

/*　*******************************************************************************展示　*/
/*　展示合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakusyosai.sisecd = '11' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS TENJI_GOKEI ON BASE.使用年月日 = TENJI_GOKEI.使用年月日

/*　展示公益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur - f_yoyakusyosai.sftng) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakusyosai.sisecd = '11' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS TENJI_KOUEKI ON BASE.使用年月日 = TENJI_KOUEKI.使用年月日

/*　展示収益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakusyosai.sisecd = '11' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS TENJI_SYUEKI ON BASE.使用年月日 = TENJI_SYUEKI.使用年月日

/*　展示市負担　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.sftng) AS 市負担
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakusyosai.sisecd = '11' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS TENJI_SFTNG ON BASE.使用年月日 = TENJI_SFTNG.使用年月日

/*　*******************************************************************************コングレス　*/
/*　コングレス合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakusyosai.sisecd = '03' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KONG_GOKEI ON BASE.使用年月日 = KONG_GOKEI.使用年月日

/*　コングレス公益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur - f_yoyakusyosai.sftng) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakusyosai.sisecd = '03' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KONG_KOUEKI ON BASE.使用年月日 = KONG_KOUEKI.使用年月日

/*　コングレス収益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakusyosai.sisecd = '03' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KONG_SYUEKI ON BASE.使用年月日 = KONG_SYUEKI.使用年月日

/*　コングレス市負担　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.sftng) AS 市負担
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakusyosai.sisecd = '03' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KONG_SFTNG ON BASE.使用年月日 = KONG_SFTNG.使用年月日

/*　*******************************************************************************研修交流　*/
/*　研修交流合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakusyosai.sisecd = '21' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KENSYU_GOKEI ON BASE.使用年月日 = KENSYU_GOKEI.使用年月日

/*　研修交流公益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur - f_yoyakusyosai.sftng) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakusyosai.sisecd = '21' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KENSYU_KOUEKI ON BASE.使用年月日 = KENSYU_KOUEKI.使用年月日

/*　研修交流収益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.gokeir - f_yoyakusyosai.cyusyar - f_yoyakusyosai.zatur) AS 合計
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakusyosai.sisecd = '21' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KENSYU_SYUEKI ON BASE.使用年月日 = KENSYU_SYUEKI.使用年月日

/*　研修交流市負担　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.sftng) AS 市負担
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakusyosai.sisecd = '21' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS KENSYU_SFTNG ON BASE.使用年月日 = KENSYU_SFTNG.使用年月日

/*　*******************************************************************************屋外　*/
/*　屋外合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakusyosai.sisecd NOT IN('02','01','11','03','21') AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS OKUGAI_GOKEI ON BASE.使用年月日 = OKUGAI_GOKEI.使用年月日

/*　屋外公益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor - f_yoyakusyosai.sftng) AS 設備
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 0 AND
  f_yoyakusyosai.sisecd NOT IN('02','01','11','03','21') AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS OKUGAI_KOUEKI ON BASE.使用年月日 = OKUGAI_KOUEKI.使用年月日

/*　屋外収益　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.rieflg = 1 AND
  f_yoyakusyosai.sisecd NOT IN('02','01','11','03','21') AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS OKUGAI_SYUEKI ON BASE.使用年月日 = OKUGAI_SYUEKI.使用年月日

/*　屋外市負担　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.sftng) AS 市負担
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.sftnflg = 1 AND
  f_yoyakusyosai.sisecd NOT IN('02','01','11','03','21') AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS OKUGAI_SFTNG ON BASE.使用年月日 = OKUGAI_SFTNG.使用年月日