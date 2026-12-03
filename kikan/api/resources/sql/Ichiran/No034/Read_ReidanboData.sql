-- 現行リソース Read_ReidanboData.sql を写した（現行は LoadDataTable で「使用日 = 予約年月日」を外から付ける）。2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」
SELECT 
  m_heya.syukbn AS 区分,
  f_yoyakukyotu.dankai AS 段階,
  f_yoyakukyotu.moyonm AS 催事名,
  m_shisetu.sisenm AS 施設名,
  m_heya.heyanm AS 部屋名,
  f_yoyakusyosai.siyoub AS 使用日,
  f_yoyakusyosai.siyouh1 AS 時間帯1,
  f_yoyakusyosai.siyouh2 AS 時間帯2,
  CASE f_yoyakusyosai.ninzu1 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.ninzu1,'FM999,999,999') END AS 使用人数1,
  CASE f_yoyakusyosai.ninzu2 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.ninzu2,'FM999,999,999') END AS 使用人数2,
  CASE f_yoyakusyosai.ninzu3 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.ninzu3,'FM999,999,999') END AS 使用人数3,
  CASE f_yoyakusyosai.statim WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.statim,'99:99') END AS 入館時間,
  CASE f_yoyakusyosai.statim WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.statim,'99:99') END AS 開始,
  CASE f_yoyakusyosai.endtim WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.endtim,'99:99') END AS 終了,
  f_yoyakusyosai.h_sta1 AS 本番課金1,
  f_yoyakusyosai.h_sta2 AS 本番課金2,
  f_yoyakusyosai.h_sta3 AS 本番課金3,
  f_yoyakusyosai.r_sta1 AS リハ課金1,
  f_yoyakusyosai.r_sta2 AS リハ課金2,
  f_yoyakusyosai.r_sta3 AS リハ課金3,
  CASE f_yoyakusyosai.reista1 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reista1,'99:99') END AS 冷暖房開始時間1,
  CASE f_yoyakusyosai.reiend1 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reiend1,'99:99') END AS 冷暖房終了時間1,
  CASE f_yoyakusyosai.reista2 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reista2,'99:99') END AS 冷暖房開始時間2,
  CASE f_yoyakusyosai.reiend2 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reiend2,'99:99') END AS 冷暖房終了時間2,
  CASE f_yoyakusyosai.reista3 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reista3,'99:99') END AS 冷暖房開始時間3,
  CASE f_yoyakusyosai.reiend3 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reiend3,'99:99') END AS 冷暖房終了時間3,
  f_yoyakusyosai.ynendo AS 予約年度,
  f_yoyakusyosai.yrenbn AS 予約連番,
  f_yoyakusyosai.yoyeda AS 予約枝番,
  f_yoyakusyosai.sisecd AS 施設コード,
  f_yoyakusyosai.heyacd AS 部屋コード
FROM
  f_yoyakusyosai
LEFT JOIN
  m_heya ON f_yoyakusyosai.sisecd = m_heya.sisecd AND
            f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_shisetu ON f_yoyakusyosai.sisecd = m_shisetu.sisecd
LEFT JOIN
  f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND
                   f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn                    
WHERE 
  f_yoyakusyosai.kyaflg = 0 AND
  f_yoyakusyosai.torflg = 0 AND
  (f_yoyakukyotu.dankai='1' Or f_yoyakukyotu.dankai='2' Or f_yoyakukyotu.dankai='3' Or f_yoyakukyotu.dankai='4' Or f_yoyakukyotu.dankai='5')
 AND
  (f_yoyakusyosai.sisecd like '%01%' or f_yoyakusyosai.sisecd like '%02%' or f_yoyakusyosai.sisecd like '%03%')
UNION
SELECT 
  m_heya.syukbn AS 区分,
  f_yoyakukyotu.dankai AS 段階,
  f_yoyakukyotu.moyonm AS 催事名,
  m_shisetu.sisenm AS 施設名,
  m_heya.heyanm AS 部屋名,
  f_yoyakusyosai.siyoub AS 使用日,
  f_yoyakusyosai.siyouh1 AS 時間帯1,
  f_yoyakusyosai.siyouh2 AS 時間帯2,
  CASE f_yoyakusyosai.ninzu1 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.ninzu1,'FM999,999,999') END AS 使用人数1,
  CASE f_yoyakusyosai.ninzu2 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.ninzu2,'FM999,999,999') END AS 使用人数2,
  CASE f_yoyakusyosai.ninzu3 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.ninzu3,'FM999,999,999') END AS 使用人数3,
  CASE f_yoyakusyosai.statim WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.statim,'99:99') END AS 入館時間,
  CASE f_syoshituyoyaku.statim WHEN 0 THEN '' ELSE to_char(f_syoshituyoyaku.statim,'99:99') END AS 開始,
  CASE f_syoshituyoyaku.endtim WHEN 0 THEN '' ELSE to_char(f_syoshituyoyaku.endtim,'99:99') END AS 終了,
  f_yoyakusyosai.h_sta1 AS 本番課金1,
  f_yoyakusyosai.h_sta2 AS 本番課金2,
  f_yoyakusyosai.h_sta3 AS 本番課金3,
  f_yoyakusyosai.r_sta1 AS リハ課金1,
  f_yoyakusyosai.r_sta2 AS リハ課金2,
  f_yoyakusyosai.r_sta3 AS リハ課金3,
  CASE f_yoyakusyosai.reista1 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reista1,'99:99') END AS 冷暖房開始時間1,
  CASE f_yoyakusyosai.reiend1 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reiend1,'99:99') END AS 冷暖房終了時間1,
  CASE f_yoyakusyosai.reista2 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reista2,'99:99') END AS 冷暖房開始時間2,
  CASE f_yoyakusyosai.reiend2 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reiend2,'99:99') END AS 冷暖房終了時間2,
  CASE f_yoyakusyosai.reista3 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reista3,'99:99') END AS 冷暖房開始時間3,
  CASE f_yoyakusyosai.reiend3 WHEN 0 THEN '' ELSE to_char(f_yoyakusyosai.reiend3,'99:99') END AS 冷暖房終了時間3,
  f_syoshituyoyaku.ynendo AS 予約年度,
  f_syoshituyoyaku.yrenbn AS 予約連番,
  f_syoshituyoyaku.yoyeda AS 予約枝番,
  f_syoshituyoyaku.syosis AS 施設コード,
  f_syoshituyoyaku.syohey AS 部屋コード
FROM
  f_syoshituyoyaku
LEFT JOIN
  m_heya ON f_syoshituyoyaku.syosis = m_heya.sisecd AND
            f_syoshituyoyaku.syohey = m_heya.heyacd
LEFT JOIN
  m_shisetu ON f_syoshituyoyaku.syosis = m_shisetu.sisecd
LEFT JOIN
  f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_syoshituyoyaku.ynendo AND
                   f_yoyakukyotu.yrenbn = f_syoshituyoyaku.yrenbn
LEFT JOIN
  f_yoyakusyosai ON f_yoyakusyosai.ynendo = f_syoshituyoyaku.ynendo AND
                    f_yoyakusyosai.yrenbn = f_syoshituyoyaku.yrenbn AND
                    f_yoyakusyosai.yoyeda = f_syoshituyoyaku.yoyeda
WHERE 
 f_yoyakusyosai.kyaflg = 0 AND
  f_yoyakusyosai.torflg = 0 AND
  (f_yoyakukyotu.dankai='1' Or f_yoyakukyotu.dankai='2' Or f_yoyakukyotu.dankai='3' Or f_yoyakukyotu.dankai='4' Or f_yoyakukyotu.dankai='5')
AND
  (f_syoshituyoyaku.syosis like '%01%' or f_syoshituyoyaku.syosis like '%02%' or f_syoshituyoyaku.syosis like '%03%')

ORDER BY 入館時間 ,開始,予約年度,予約連番,予約枝番


