-- 見積照会の明細（現行 f_mitumori_Syosai_Read.sql。@YOYBN・@MITUBN は下の WHERE の印に置き換えて値はバインドで渡す）
-- 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
SELECT 
  f_mitumori.moyonm AS 催物名,
  f_mitumori.kokcd AS 顧客コード,
  f_mitumori.kokkj AS 顧客名漢字,
  overlay(overlay(Trim(to_char(f_mitumori.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日,
  overlay(overlay(Trim(to_char(f_mitumori.endtmd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 終了日,
  f_mitumori.kokpst AS 郵便番号,
  f_mitumori.addr1||f_mitumori.addr2||f_mitumori.addr3 AS 住所,
--  f_mitumori.addr4 AS 住所方書,
  f_yoyakukyotu.addr4 AS 住所方書,
  f_mitumori.rensyo AS 所属,
    f_mitumorisyo.recno AS No,
  overlay(overlay(Trim(to_char(f_mitumorisyo.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 利用日,
  f_mitumorisyo.meikbn AS 明細区分,
  f_mitumorisyo.heyam AS "ご利用施設・ご利用備品等",
  f_mitumorisyo.suryo AS 数量,
  f_mitumorisyo.suryoa AS 午前,
  f_mitumorisyo.suryop AS 午後,
  f_mitumorisyo.suryon AS 夜間,
  f_mitumorisyo.suryoe AS 延長,
  f_mitumorisyo.tanka AS 単価,
  f_mitumorisyo.mitgak AS 金額,
  f_mitumorisyo.biko AS 備考1,
  f_mitumorisyo.tani AS 単位,
  f_mitumori.siser AS 施設見積額,
  f_mitumori.syosir AS 諸室見積額,
  f_mitumori.reir AS 冷暖房見積額,
  COALESCE(f_mitumori.cyusyar,0) AS 駐車場見積額,
  f_mitumori.bihinr AS 備品見積額,
  COALESCE(f_mitumori.zatur,0) AS 雑収入,
--  trim(to_char(COALESCE(f_mitumori.cyusyar,0) + COALESCE(f_mitumori.zatur,0) + COALESCE(f_mitumori.sonotr,0),'0')) AS 使用料,
--  COALESCE(f_mitumori.cyusyar,0) + COALESCE(f_mitumori.zatur,0) + COALESCE(f_mitumori.sonotr,0) AS 使用料,
  COALESCE(f_mitumori.sonotr,0) AS 使用料,
  f_mitumori.genmri AS 減免率,
  f_mitumori.gokeir AS 合計見積額,
    trim(to_char(f_mitumori.ynendo, '00'))||trim(to_char(f_mitumori.yrenbn, '00000')) AS 予約番号, 
  f_mitumori.mituno AS 見積番号, 
  f_mitumori.biko2 AS 備考2, 
  f_mitumori.memo AS メモ, 
  f_mitumori.supkin AS サポート金額, 
  overlay(overlay(Trim(to_char(f_mitumori.entymd , '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)AS 印刷日, 
  overlay(overlay(Trim(to_char(f_mitumori.rewymd , '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)AS 更新日, 
  f_mitumori.dayvis AS 日付,
  f_mitumorisyo.tesugk as 手数料 
  FROM 
  f_mitumori
LEFT JOIN
  f_yoyakukyotu ON
  f_yoyakukyotu.ynendo = f_mitumori.ynendo AND
  f_yoyakukyotu.yrenbn = f_mitumori.yrenbn
LEFT JOIN
  f_mitumorimeisai ON 
  f_mitumori.mituno = f_mitumorimeisai.mituno
LEFT JOIN
  f_mitumorisyo ON
  f_mitumorimeisai.mituno = f_mitumorisyo.mituno AND
  f_mitumorimeisai.mitued = f_mitumorisyo.mitued
WHERE
  1 = 1
  /*WHERE*/
GROUP BY
  f_mitumori.moyonm,
  f_mitumori.kokcd,
  f_mitumori.kokkj,
  overlay(overlay(Trim(to_char(f_mitumori.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0),
  overlay(overlay(Trim(to_char(f_mitumori.endtmd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0),
  f_mitumori.kokpst,
  f_mitumori.addr1||f_mitumori.addr2||f_mitumori.addr3,
  f_yoyakukyotu.addr4,
  f_mitumori.rensyo,
    f_mitumorisyo.recno,
  overlay(overlay(Trim(to_char(f_mitumorisyo.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0),
  f_mitumorisyo.heyam,
  f_mitumorisyo.meikbn,
  f_mitumorisyo.suryo,
  f_mitumorisyo.suryoa,
  f_mitumorisyo.suryop,
  f_mitumorisyo.suryon,
  f_mitumorisyo.suryoe,
  f_mitumorisyo.tanka,
  f_mitumorisyo.mitgak,
  f_mitumorisyo.biko,
  f_mitumorisyo.tani,
  f_mitumori.siser,
  f_mitumori.syosir,
  f_mitumori.reir,
  f_mitumori.cyusyar,
  f_mitumori.bihinr,
  f_mitumori.zatur,
 -- trim(to_char(COALESCE(f_mitumori.cyusyar,0) + COALESCE(f_mitumori.zatur,0) + COALESCE(f_mitumori.sonotr,0),'0')),
 -- COALESCE(f_mitumori.cyusyar,0) + COALESCE(f_mitumori.zatur,0) + COALESCE(f_mitumori.sonotr,0),
  COALESCE(f_mitumori.sonotr,0),
  f_mitumori.genmri,
  f_mitumori.gokeir,
    trim(to_char(f_mitumori.ynendo, '00'))||trim(to_char(f_mitumori.yrenbn, '00000')), 
  f_mitumori.mituno,
  f_mitumori.biko2, 
  f_mitumori.memo, 
  f_mitumori.supkin, 
  f_mitumori.entymd, 
  f_mitumori.rewymd, 
  f_mitumori.dayvis,
  f_mitumorisyo.tesugk
