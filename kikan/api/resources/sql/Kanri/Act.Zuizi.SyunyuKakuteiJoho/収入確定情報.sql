-- 現行テンプレート「収入確定情報.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
  f_seikyu.snendo AS 年度,
  f_seikyu.srenbn AS 連番,
  f_seikyu.seieda AS 請求枝番,
  f_seikyu.seisyu AS 請求種類,
  f_seikyu.seikbn AS 請求区分,
  f_seikyu.bunkbn AS 分割区分,
  f_seikyu.bunkok AS 分割先顧客コード,
  f_seikyu.seikj AS 請求者名漢字,
  f_seikyu.seikn AS 請求者名カナ,
  f_seikyu.seipst AS 請求先郵便番号,
  f_seikyu.addr1 AS 都道府県,
  f_seikyu.addr2 AS 市区都町,
  f_seikyu.addr3 AS 市町村以下,
  f_seikyu.addr4 AS 住所方書き,
  f_seikyu.seitel AS 請求者電話番号,
  f_seikyu.sisetr AS 施設使用料,
  f_seikyu.syosir AS 諸室使用料,
  f_seikyu.bihinr AS 備品使用料,
  f_seikyu.reir AS 冷暖房使用料,
  f_seikyu.sonotr AS その他使用料,
  f_seikyu.gokeir AS 使用料合計,
  f_seikyu.seigaku AS 請求額,
  f_seikyu.bunsei AS 今回分割先請求額,
  f_seikyu.kabusk AS 過不足額,
  f_seikyu.kongos AS 今後請求額,
  f_seikyu.azukin AS 預かり金相殺額,
  f_seikyu.azuzan AS 預かり金残高,
  f_seikyu.kijuns AS 施設基準請求額,
  f_seikyu.chokas AS 施設超過請求額,
  f_seikyu.syosis AS 諸室請求額,
  f_seikyu.bihins AS 備品請求額,
  f_seikyu.reis AS 冷暖房請求額,
  f_seikyu.denkis AS 電気水道請求額,
  f_seikyu.sonots AS その他請求額,
  f_seikyu.gokeis AS 合計請求額,
  f_seikyu.seikyb AS 請求日,
  f_seikyu.nouki AS 納期,
  f_seikyu.seiflg AS 請求書発行フラグ,
  f_seikyu.hakosu AS 発行枚数,
  f_seikyu.sisetn AS 施設入金額,
  f_seikyu.syosin AS 諸室入金額,
  f_seikyu.bihinn AS 備品入金額,
  f_seikyu.rein AS 冷暖房入金額,
  f_seikyu.sonotn AS その他入金額,
  f_seikyu.gokein AS 合計入金額,
  f_seikyu.nyusta AS 入金状態,
  f_seikyu.nougak AS 納入済額,
  f_seikyu.rewymd AS 最終更新日,
  f_seikyu.entymd AS 登録年月日,
  f_yoyakukyotu.kakflg AS 確定FLG,
  f_yoyakukyotu.endymd AS 使用終了日,
  f_yoyakukyotu.gokeir  - f_yoyakukyotu.ssryo - f_yoyakukyotu.zatur as 予約施設使用料,
  f_yoyakukyotu.zatur as 予約雑収入,
    CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
         THEN COALESCE(前受金,0) 
         ELSE COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0)
    END as 前受金,
       
    CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
         THEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0)
         ELSE 0
    END as 未収金,
  f_yoyakukyotu.rieflg AS 利益,
 CASE WHEN f_yoyakusyosai.zei1 = 0 THEN 5
      ELSE f_yoyakusyosai.zei1 END 税率
FROM 
  f_yoyakukyotu
LEFT JOIN f_yoyakusyosai
ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo
AND f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
AND f_yoyakusyosai.yoyeda = 1
LEFT JOIN f_seikyu ON 
  f_yoyakukyotu.ynendo = f_seikyu.snendo AND
  f_yoyakukyotu.yrenbn = f_seikyu.srenbn
             LEFT JOIN ( SELECT snendo AS 予約年度, srenbn AS 予約連番, sum(maeuke) AS 前受金, sum(maeukec) AS 前受金C
                           FROM ( SELECT f_nyukin.snendo, 
                                         f_nyukin.srenbn, 
                                         CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd or (f_nyukin.kakymd > f_yoyakukyotu.endymd and 0 > f_nyukin.gokkin and f_nyukin.seikbn <> 0) 
                                              THEN f_nyukin.gokkin - f_nyukin.sazukin
                                              ELSE 0 END maeuke, 
                                         CASE WHEN f_seikyu.seisyu = 'C' AND (f_nyukin.kakymd <= f_yoyakukyotu.endymd or (f_nyukin.kakymd > f_yoyakukyotu.endymd and 0 > f_nyukin.gokkin and f_nyukin.seikbn <> 0)) 
                                              THEN f_nyukin.gokkin - f_nyukin.sazukin
                                              ELSE 0 END maeukec 
                                    FROM f_nyukin 
                                         LEFT JOIN f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_nyukin.snendo AND 
                                                                    f_yoyakukyotu.yrenbn = f_nyukin.srenbn 
                                         RIGHT JOIN f_seikyu ON f_seikyu.snendo = f_nyukin.snendo AND 
                                                               f_seikyu.srenbn = f_nyukin.srenbn AND 
                                                               f_seikyu.seieda = f_nyukin.seieda 
                                ) AS f_nyukin_huriwake GROUP BY snendo, srenbn 
                       ) AS f_nyukin_syukei ON f_nyukin_syukei.予約年度 = f_yoyakukyotu.ynendo AND 
                                               f_nyukin_syukei.予約連番 = f_yoyakukyotu.yrenbn 
WHERE f_seikyu.seisyu = 'S' AND f_seikyu.bunkbn = 0 and ( f_yoyakukyotu.moyonm <> '預り金' and f_yoyakukyotu.moyonm <> 'サポートサービス確定' ) 
ORDER BY f_yoyakukyotu.endymd, f_seikyu.snendo, f_seikyu.srenbn, f_seikyu.seieda
