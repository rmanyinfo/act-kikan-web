-- 領収書用の入金（現行 readryosyujhoho.sql を「入金番号 = 年度 AND 入金連番 = 連番」で絞ったもの）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT * FROM (
SELECT 
  f_nyukin.nnendo as 入金番号,
  f_nyukin.nrenbn as 入金連番,
  trim(to_char(f_nyukin.snendo, '00')) || trim(to_char(f_nyukin.srenbn, '00000')) || '-' || trim(to_char(f_nyukin.seieda, '00')) as 請求番号,
  trim(to_char(f_nyukin.ryono, '00000000')) || '-' || trim(to_char(f_nyukin.ryoeda, '00')) AS 領収番号,
  f_seikyu.seipst AS 請求先郵便番号,
  f_seikyu.addr1 || ' ' || f_seikyu.addr2 || ' ' || f_seikyu.addr3 AS 請求先住所,
  f_seikyu.addr4 AS 住所方書,
  f_seikyu.seikj || '　様' AS 請求者名,
  f_nyukin.gokkin AS 合計入金額,
  f_yoyakukyotu.moyonm AS 催物名,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用開始日,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用終了日,
  f_nyukin.siskin AS 施設入金額,
  f_nyukin.syokin AS 諸室入金額,
  f_nyukin.bihkin AS 備品入金額,
  f_nyukin.reikin AS 冷暖房入金額,
  f_nyukin.denkin AS 電気水道入金額,
  f_nyukin.takin AS その他入金額,
  f_nyukin.sazukin AS サポートサービス預り金入金額,
  m_shisetu1.sisenm AS 施設名１,
  m_shisetu2.sisenm AS 施設名２,
  m_shisetu3.sisenm AS 施設名３,
  m_shisetu4.sisenm AS 施設名４,
  m_shisetu5.sisenm AS 施設名５,
  overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)  AS 入金日, 
    CASE WHEN f_nyukin.syozei = 0 Then
       trunc(((COALESCE(f_nyukin.gokkin ,0) * 10 ) / 110),0)
  ELSE
       f_nyukin.syozei 
  END as 内消費税額
FROM
  f_nyukin
LEFT JOIN
  f_seikyu ON f_seikyu.snendo = f_nyukin.snendo AND
              f_seikyu.srenbn = f_nyukin.srenbn AND
              f_seikyu.seieda = f_nyukin.seieda
LEFT JOIN
  m_kokyaku ON m_kokyaku.kokcd = f_seikyu.bunkok
LEFT JOIN
  f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_nyukin.snendo AND
                   f_yoyakukyotu.yrenbn = f_nyukin.srenbn
LEFT JOIN
  m_shisetu AS m_shisetu1 ON m_shisetu1.sisecd = f_yoyakukyotu.sisecd1
LEFT JOIN
  m_shisetu AS m_shisetu2 ON m_shisetu2.sisecd = f_yoyakukyotu.sisecd2
LEFT JOIN
  m_shisetu AS m_shisetu3 ON m_shisetu3.sisecd = f_yoyakukyotu.sisecd3
LEFT JOIN
  m_shisetu AS m_shisetu4 ON m_shisetu4.sisecd = f_yoyakukyotu.sisecd4
LEFT JOIN
  m_shisetu AS m_shisetu5 ON m_shisetu5.sisecd = f_yoyakukyotu.sisecd5
) AS t WHERE 入金番号 = :nnendo AND 入金連番 = :nrenbn
