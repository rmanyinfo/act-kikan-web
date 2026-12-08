-- 研修交流センター鍵使用書（No.11 打合せ）のデータ（現行 Act.Yoyaku.ShisetuYoyakuSyosai Resources/Read_YoyakuSyosai.sql）
--   現行は LoadDataTable で「予約年度・予約連番・予約枝番」の条件を外側に付けていた。Web版は WHERE に足す（同じ結果）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT
  f_yoyakukyotu.dankai AS 段階,
  f_yoyakukyotu.endymd AS 最終日,
  f_yoyakukyotu.moyonm AS 催事名,
  f_yoyakukyotu.kokcd AS 顧客番号,
  f_yoyakukyotu.kokkj AS 顧客名,
  f_yoyakukyotu.nyukin AS 入金済額,
  f_yoyakukyotu.gokeir AS 使用料合計,
  f_yoyakukyotu.seisum AS 主請求済額,
  f_yoyakukyotu.biko1 AS 予約備考,
  f_yoyakukyotu.seikyubiko AS 請求備考,
  f_yoyakukyotu.ssryo AS SS,
  f_yoyakukyotu.kounou AS 後納,
  f_yoyakukyotu.seiinf AS 請求状態,
  f_yoyakusyosai.ynendo AS 予約年度,
  f_yoyakusyosai.yrenbn AS 予約連番,
  f_yoyakusyosai.yoyeda AS 予約枝番,
  f_yoyakusyosai.siyoub AS 使用日,
  f_yoyakusyosai.youbcd AS 曜日コード,
  m_shisetu.sisenm AS 施設名,
      CASE
        WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib2 THEN
            CASE
                WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib3 THEN
                    CASE
                        WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib4
                            THEN m_heya.heyanm4
                        ELSE
                            m_heya.heyanm3
                    END
                ELSE
                    m_heya.heyanm2
            END
        ELSE
            m_heya.heyanm
    END AS 部屋名,
  f_yoyakusyosai.statim AS 開始時間,
  f_yoyakusyosai.endtim AS 終了時間,
  f_yoyakusyosai.wariflg AS 直前割引,
  f_yoyakusyosai.saidisp AS 催事表示,
  f_yoyakusyosai.saihsk AS 催事補足,
  f_yoyakusyosai.nyukan AS 入館時間,
  f_yoyakusyosai.j_sta AS 準備開始,
  f_yoyakusyosai.j_end AS 準備終了,
  f_yoyakusyosai.r_sta1 AS リハ開始,
  f_yoyakusyosai.r_end1 AS リハ終了,
  f_yoyakusyosai.kaijou1 AS 開場時間1,
  f_yoyakusyosai.h_sta1 AS 本番1開始,
  f_yoyakusyosai.h_end1 AS 本番1終了,
  f_yoyakusyosai.t_sta AS 撤去開始,
  f_yoyakusyosai.t_end AS 撤去終了,
  f_yoyakusyosai.kaijou2 AS 開場時間2,
  f_yoyakusyosai.h_sta2 AS 本番2開始,
  f_yoyakusyosai.h_end2 AS 本番2終了,
  f_yoyakusyosai.taikan AS 退館時間,
  f_yoyakusyosai.timedisp AS 時間表示,
  f_yoyakusyosai.timehsk AS 時間備考,
  f_yoyakusyosai.nyujou1 AS 入場料1,
  f_yoyakusyosai.rayout AS レイアウト,
  f_yoyakusyosai.nyujou2 AS 入場料2,
  f_yoyakusyosai.yotenin1 AS 使用予定人数1,
  f_yoyakusyosai.yotenin2 AS 使用予定人数2,
  f_yoyakusyosai.bihinsiyo AS 備品使用,
  f_yoyakusyosai.bihflg AS 備品一覧,
  f_yoyakusyosai.eizosiji AS 映像指示,
  f_yoyakusyosai.eizohsk AS 映像補足,
  f_yoyakusyosai.cablesiji AS ケーブル指示,
  f_yoyakusyosai.cablehsk AS ケーブル補足,
  f_yoyakusyosai.mochisiji AS 持込指示,
  f_yoyakusyosai.pcflg AS PC,
  f_yoyakusyosai.pjflg AS PJ,
  f_yoyakusyosai.mochihsk AS 持込補足,
  f_yoyakusyosai.eatsiji AS 飲食指示,
  f_yoyakusyosai.eathsk AS 飲食補足,
  f_yoyakusyosai.gyonm AS 業者名,
  f_yoyakusyosai.buppsiji AS 物品販売指示,
  f_yoyakusyosai.bupphsk AS 物品販売補足,
  f_yoyakusyosai.nimosiji AS 事前荷物着指示,
  f_yoyakusyosai.nimohsk AS 事前荷物着補足,
  f_yoyakusyosai.biko AS 打合備考
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND
                   f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn
LEFT JOIN
  m_shisetu AS m_shisetu ON f_yoyakusyosai.sisecd = m_shisetu.sisecd
LEFT JOIN
  m_heya AS m_heya ON f_yoyakusyosai.sisecd = m_heya.sisecd AND
                      f_yoyakusyosai.heyacd = m_heya.heyacd
WHERE
  f_yoyakukyotu.dankai != 'M' AND
  f_yoyakusyosai.kyaflg = 0 AND
  f_yoyakusyosai.torflg = 0
  AND f_yoyakusyosai.ynendo = :yn AND f_yoyakusyosai.yrenbn = :yr AND f_yoyakusyosai.yoyeda = :ye
