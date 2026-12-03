-- 現行リソース Read_Hall_Month.sql を写した。期間の置きかえの印はバインド（:s1・:e1 …）にする。ほかの置きかえの印は画面の選択で決まった文字（コントローラで置きかえ）。2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」
/*　BASE　*/
SELECT 
  overlay(BASE.使用年月日 placing '/' from 5 for 0) AS 年月日,
  COALESCE(DAIH_GOKEI.施設,0) AS 大ホール施設,
  COALESCE(DAIH_GOKEI.諸室,0) AS 大ホール諸室,
  COALESCE(DAIH_GOKEI.設備,0) AS 大ホール設備,
  COALESCE(DAIH_GOKEI.冷暖房,0) AS 大ホール冷暖房,
  (COALESCE(DAIH_GOKEI.施設,0) + 
   COALESCE(DAIH_GOKEI.諸室,0) + 
   COALESCE(DAIH_GOKEI.設備,0) + 
   COALESCE(DAIH_GOKEI.冷暖房,0)) AS 大ホール合計,
  COALESCE(CHUH_GOKEI.施設,0) AS 中ホール施設,
  COALESCE(CHUH_GOKEI.諸室,0) AS 中ホール諸室,
  COALESCE(CHUH_GOKEI.設備,0) AS 中ホール設備,
  COALESCE(CHUH_GOKEI.冷暖房,0) AS 中ホール冷暖房,
  (COALESCE(CHUH_GOKEI.施設,0) + 
   COALESCE(CHUH_GOKEI.諸室,0) + 
   COALESCE(CHUH_GOKEI.設備,0) + 
   COALESCE(CHUH_GOKEI.冷暖房,0)) AS 中ホール合計,

  COALESCE(DAIH_KOUEKI.施設,0) AS 大ホール施設公益,
  COALESCE(DAIH_KOUEKI.諸室,0) AS 大ホール諸室公益,
  COALESCE(DAIH_KOUEKI.設備,0) AS 大ホール設備公益,
  COALESCE(DAIH_KOUEKI.冷暖房,0) AS 大ホール冷暖房公益,
  (COALESCE(DAIH_KOUEKI.施設,0) + 
   COALESCE(DAIH_KOUEKI.諸室,0) + 
   COALESCE(DAIH_KOUEKI.設備,0) + 
   COALESCE(DAIH_KOUEKI.冷暖房,0)) AS 大ホール合計公益,
  COALESCE(CHUH_KOUEKI.施設,0) AS 中ホール施設公益,
  COALESCE(CHUH_KOUEKI.諸室,0) AS 中ホール諸室公益,
  COALESCE(CHUH_KOUEKI.設備,0) AS 中ホール設備公益,
  COALESCE(CHUH_KOUEKI.冷暖房,0) AS 中ホール冷暖房公益,
  (COALESCE(CHUH_KOUEKI.施設,0) + 
   COALESCE(CHUH_KOUEKI.諸室,0) + 
   COALESCE(CHUH_KOUEKI.設備,0) + 
   COALESCE(CHUH_KOUEKI.冷暖房,0)) AS 中ホール合計公益,

  COALESCE(DAIH_SYUEKI.施設,0) AS 大ホール施設収益,
  COALESCE(DAIH_SYUEKI.諸室,0) AS 大ホール諸室収益,
  COALESCE(DAIH_SYUEKI.設備,0) AS 大ホール設備収益,
  COALESCE(DAIH_SYUEKI.冷暖房,0) AS 大ホール冷暖房収益,
  (COALESCE(DAIH_SYUEKI.施設,0) + 
   COALESCE(DAIH_SYUEKI.諸室,0) + 
   COALESCE(DAIH_SYUEKI.設備,0) + 
   COALESCE(DAIH_SYUEKI.冷暖房,0)) AS 大ホール合計収益,
  COALESCE(CHUH_SYUEKI.施設,0) AS 中ホール施設収益,
  COALESCE(CHUH_SYUEKI.諸室,0) AS 中ホール諸室収益,
  COALESCE(CHUH_SYUEKI.設備,0) AS 中ホール設備収益,
  COALESCE(CHUH_SYUEKI.冷暖房,0) AS 中ホール冷暖房収益,
  (COALESCE(CHUH_SYUEKI.施設,0) + 
   COALESCE(CHUH_SYUEKI.諸室,0) + 
   COALESCE(CHUH_SYUEKI.設備,0) + 
   COALESCE(CHUH_SYUEKI.冷暖房,0)) AS 中ホール合計収益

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
  f_yoyakukyotu.dankai IN ('1','2','3','4','5','7') AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS BASE

/*　大ホール合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar + f_yoyakusyosai.telr) AS 施設,
  sum(f_yoyakusyosai.syosir) AS 諸室,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備,
  sum(f_yoyakusyosai.reir + f_yoyakusyosai.reihosei) AS 冷暖房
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar + f_yoyakusyosai.telr) AS 施設,
  sum(f_yoyakusyosai.syosir) AS 諸室,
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar + f_yoyakusyosai.telr) AS 施設,
  sum(f_yoyakusyosai.syosir) AS 諸室,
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
  f_yoyakusyosai.sisecd = '02' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS DAIH_SYUEKI ON BASE.使用年月日 = DAIH_SYUEKI.使用年月日

/*　中ホール合計　*/
LEFT JOIN
(
SELECT 
  substring(trim(to_char(@SIYOUB, '99999999')),1,6) AS 使用年月日,
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar + f_yoyakusyosai.telr) AS 施設,
  sum(f_yoyakusyosai.syosir) AS 諸室,
  sum(f_yoyakusyosai.bihinr + f_yoyakusyosai.denkir + f_yoyakusyosai.suidor) AS 設備,
  sum(f_yoyakusyosai.reir + f_yoyakusyosai.reihosei) AS 冷暖房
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar + f_yoyakusyosai.telr) AS 施設,
  sum(f_yoyakusyosai.syosir) AS 諸室,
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
  sum(f_yoyakusyosai.skijyr + f_yoyakusyosai.schokr + f_yoyakusyosai.penar + f_yoyakusyosai.telr) AS 施設,
  sum(f_yoyakusyosai.syosir) AS 諸室,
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
  f_yoyakusyosai.sisecd = '01' AND
  f_yoyakukyotu.kokcd <> '999998' AND
  @MONKIKAN 
  @GYOCD
GROUP BY
  substring(trim(to_char(@SIYOUB, '99999999')),1,6)
) AS CHUH_SYUEKI ON BASE.使用年月日 = CHUH_SYUEKI.使用年月日