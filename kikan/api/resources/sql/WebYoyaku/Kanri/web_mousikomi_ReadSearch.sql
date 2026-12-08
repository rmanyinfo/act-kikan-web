-- No.134 MN0002 予約一覧：Web申込の検索（現行 MN0002/default.php が組み立てていた WHERE と同じ）
--   条件ごとに「_on = 0 なら使わない」。値は No133KanriService::listParams が現行と同じ作り方で作る
--   申込番号の範囲は現行の式のまま（(日 >= 開始日 AND 時刻 >= 開始時刻) OR 日 >= 開始日+1 など）
SELECT *
  FROM web_mousikomi
 WHERE (CAST(:wf_on AS int) = 0 OR (wentymd >= :wf_ymd AND wenthms >= :wf_hms) OR (wentymd >= :wf_ymd1))
   AND (CAST(:wt_on AS int) = 0 OR (wentymd <= :wt_ymd AND wenthms <= :wt_hms) OR (wentymd <= :wt_ymd1))
   AND (CAST(:e_on AS int) = 0 OR staymd < :e_ymd)
   AND (CAST(:a_on AS int) = 0 OR (staymd >= :a_ymd AND mflg != '1'))
   AND (CAST(:c_on AS int) = 0 OR (staymd >= :c_ymd AND mflg = '1'))
   AND (CAST(:us_on AS int) = 0 OR ustatus = :us_val)
   AND (CAST(:kok_on AS int) = 0 OR kokcd LIKE :kok_like)
   AND (CAST(:sf_on AS int) = 0 OR staymd >= :sf_ymd)
   AND (CAST(:st_on AS int) = 0 OR staymd <= :st_ymd)
 ORDER BY wentymd DESC, wenthms DESC, kokcd DESC, wno
