-- 備品ご利用明細書（No.11 備品明細）のデータ（現行 Resources/Read_BihinMeisai.sql）
--   現行は LoadDataTable で「予約年度・予約連番・予約枝番」の条件を外側に付けていた。Web版は WHERE に足す（同じ結果）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT
  f_yoyakusyosai.ynendo AS 予約年度,
  f_yoyakusyosai.yrenbn AS 予約連番,
  f_yoyakusyosai.yoyeda AS 予約枝番,
  Trim(to_char(f_yoyakusyosai.ynendo,'00')) || Trim(to_char(f_yoyakusyosai.yrenbn, '00000')) || '-' || Trim(to_char(f_yoyakusyosai.yoyeda,'000')) AS 予約番号,
  f_yoyakukyotu.kokkj AS 顧客名,
  overlay(overlay(Trim(to_char(f_yoyakusyosai.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 利用日,
  f_yoyakukyotu.moyonm AS 催物名,
  m_shisetu.sisenm || ' ' || m_heya.heyanm AS 施設名,
  m_code2.nihong AS 機材,
  m_code1.nihong AS 備品名,
  f_bihinyoyaku.kikacd AS 規格,
  m_bihinkyotu.kikanm AS 規格名,
  f_bihinyoyaku.hsiscd AS 保管施設コード,
  m_shisetu_hokan.sisenm AS 保管施設名,
  f_bihinyoyaku.hheycd AS 保管部屋コード,
  m_heya_hokan.heyanm AS 保管部屋名,
  f_bihinyoyaku.tanka AS 単価,
  f_bihinyoyaku.chozen AS 前,
  f_bihinyoyaku.gozen AS 朝,
  f_bihinyoyaku.gogo AS 昼,
  f_bihinyoyaku.yakan AS 夜,
  f_bihinyoyaku.chogo AS 後,
  f_bihinyoyaku.jitusu AS 合計,
  f_bihinyoyaku.bihryo AS 使用料,
  CASE WHEN f_bihinyoyaku.genmri = 0 THEN NULL ELSE f_bihinyoyaku.genmri END AS 減免率
FROM
  f_bihinyoyaku
LEFT JOIN
  m_bihinkyotu ON cast(f_bihinyoyaku.syosyb AS integer) = m_bihinkyotu.syosyb AND
                  f_bihinyoyaku.daibun = m_bihinkyotu.daibun AND
                  f_bihinyoyaku.chubun = m_bihinkyotu.chubun AND
                  f_bihinyoyaku.syobun = m_bihinkyotu.syobun AND
                  f_bihinyoyaku.kikacd = m_bihinkyotu.kikacd AND
                  f_bihinyoyaku.hsiscd = m_bihinkyotu.hsiscd AND
                  f_bihinyoyaku.hheycd = m_bihinkyotu.hheycd
LEFT JOIN
  f_yoyakusyosai ON f_bihinyoyaku.ynendo = f_yoyakusyosai.ynendo AND
                    f_bihinyoyaku.yrenbn = f_yoyakusyosai.yrenbn AND
                    f_bihinyoyaku.yoyeda = f_yoyakusyosai.yoyeda
LEFT JOIN
  f_yoyakukyotu ON f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND
                   f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn
LEFT JOIN
  m_shisetu AS m_shisetu ON f_yoyakusyosai.sisecd = m_shisetu.sisecd
LEFT JOIN
  m_shisetu AS m_shisetu_hokan ON f_bihinyoyaku.hsiscd = m_shisetu_hokan.sisecd
LEFT JOIN
  m_heya AS m_heya ON f_yoyakusyosai.sisecd = m_heya.sisecd AND
                      f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_heya AS m_heya_hokan ON f_bihinyoyaku.hsiscd = m_heya_hokan.sisecd AND
                            f_bihinyoyaku.hheycd = m_heya_hokan.heyacd
LEFT JOIN
  m_code AS m_code1 ON 'BIHSYB' = m_code1.cdsyu AND
                       (f_bihinyoyaku.daibun || f_bihinyoyaku.chubun || f_bihinyoyaku.syobun) = m_code1.cd
LEFT JOIN
  m_code AS m_code2 ON 'BIHKBN' = m_code2.cdsyu AND
                        f_bihinyoyaku.bihkbn = cast(m_code2.cd AS integer)
WHERE
  f_yoyakusyosai.torflg != 2
  AND f_yoyakusyosai.ynendo = :yn AND f_yoyakusyosai.yrenbn = :yr AND f_yoyakusyosai.yoyeda = :ye
ORDER BY
  f_bihinyoyaku.bihtbn