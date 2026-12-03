-- 現行リソース Read_NotHall_Month.sql を写した。期間の置きかえの印はバインド（:s1・:e1 …）にする。ほかの置きかえの印は画面の選択で決まった文字（コントローラで置きかえ）。2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」
/*　BASE　*/
SELECT 
  overlay(BASE.使用年月日 placing '/' from 5 for 0) AS 年月日,
  COALESCE(TENJI_GOKEI.施設,0) AS 展示施設,
  COALESCE(TENJI_GOKEI.設備,0) AS 展示設備,
  COALESCE(TENJI_GOKEI.冷暖房,0) AS 展示冷暖房,
  (COALESCE(TENJI_GOKEI.施設,0) + 
   COALESCE(TENJI_GOKEI.設備,0) + 
   COALESCE(TENJI_GOKEI.冷暖房,0)) AS 展示合計,
  COALESCE(KONG_GOKEI.施設,0) AS コングレス施設,
  COALESCE(KONG_GOKEI.設備,0) AS コングレス設備,
  (COALESCE(KONG_GOKEI.施設,0) + 
   COALESCE(KONG_GOKEI.設備,0)) AS コングレス合計,
  COALESCE(KENSYU_GOKEI.施設,0) AS 研修交流施設,
  COALESCE(KENSYU_GOKEI.設備,0) AS 研修交流設備,
  (COALESCE(KENSYU_GOKEI.施設,0) + 
   COALESCE(KENSYU_GOKEI.設備,0)) AS 研修交流合計,
  COALESCE(OKUGAI_GOKEI.設備,0) AS 屋外設備,

  COALESCE(TENJI_KOUEKI.施設,0) AS 展示施設公益,
  COALESCE(TENJI_KOUEKI.設備,0) AS 展示設備公益,
  COALESCE(TENJI_KOUEKI.冷暖房,0) AS 展示冷暖房公益,
  (COALESCE(TENJI_KOUEKI.施設,0) + 
   COALESCE(TENJI_KOUEKI.設備,0) + 
   COALESCE(TENJI_KOUEKI.冷暖房,0)) AS 展示合計公益,
  COALESCE(KONG_KOUEKI.施設,0) AS コングレス施設公益,
  COALESCE(KONG_KOUEKI.設備,0) AS コングレス設備公益,
  (COALESCE(KONG_KOUEKI.施設,0) + 
   COALESCE(KONG_KOUEKI.設備,0)) AS コングレス合計公益,
  COALESCE(KENSYU_KOUEKI.施設,0) AS 研修交流施設公益,
  COALESCE(KENSYU_KOUEKI.設備,0) AS 研修交流設備公益,
  (COALESCE(KENSYU_KOUEKI.施設,0) + 
   COALESCE(KENSYU_KOUEKI.設備,0)) AS 研修交流合計公益,
  COALESCE(OKUGAI_KOUEKI.設備,0) AS 屋外設備公益,

  COALESCE(TENJI_SYUEKI.施設,0) AS 展示施設収益,
  COALESCE(TENJI_SYUEKI.設備,0) AS 展示設備収益,
  COALESCE(TENJI_SYUEKI.冷暖房,0) AS 展示冷暖房収益,
  (COALESCE(TENJI_SYUEKI.施設,0) + 
   COALESCE(TENJI_SYUEKI.設備,0) + 
   COALESCE(TENJI_SYUEKI.冷暖房,0)) AS 展示合計収益,
  COALESCE(KONG_SYUEKI.施設,0) AS コングレス施設収益,
  COALESCE(KONG_SYUEKI.設備,0) AS コングレス設備収益,
  (COALESCE(KONG_SYUEKI.施設,0) + 
   COALESCE(KONG_SYUEKI.設備,0)) AS コングレス合計収益,
  COALESCE(KENSYU_SYUEKI.施設,0) AS 研修交流施設収益,
  COALESCE(KENSYU_SYUEKI.設備,0) AS 研修交流設備収益,
  (COALESCE(KENSYU_SYUEKI.施設,0) + 
   COALESCE(KENSYU_SYUEKI.設備,0)) AS 研修交流合計収益,
  COALESCE(OKUGAI_SYUEKI.設備,0) AS 屋外設備収益

FROM
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
WHERE
  f_yoyakukyotu.dankai IN ('1','2','3','4','5') AND
  NOT (f_yoyakusyosai.torflg = 2 AND f_yoyakusyosai.penar = 0) AND 
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS BASE

/*　展示合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備,
  sum(f_yoyakusyosai.reir + f_yoyakusyosai.reihosei) AS 冷暖房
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備,
  sum(f_yoyakusyosai.reir + f_yoyakusyosai.reihosei) AS 冷暖房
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備,
  sum(f_yoyakusyosai.reir + f_yoyakusyosai.reihosei) AS 冷暖房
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

/*　コングレス合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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

/*　研修交流合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar) AS 施設,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備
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