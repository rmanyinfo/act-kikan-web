-- その日・施設・部屋の予約（現行 Read_CheckYoyaku.sql を LoadDataTable の形で絞ったもの。並びは指定しない＝現行どおり）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT * FROM (
SELECT
  f_yoyakukyotu.dankai AS 段階,
  f_yoyakusyosai.ynendo AS 予約年度,
  f_yoyakusyosai.yrenbn AS 予約連番,
  f_yoyakusyosai.yoyeda AS 予約枝番,
  f_yoyakusyosai.siyoub AS 使用日,
  f_yoyakusyosai.siyouh1 AS 使用時間帯１,
  f_yoyakusyosai.siyouh2 AS 使用時間帯２,
  f_yoyakusyosai.sisecd AS 施設コード,
  f_yoyakusyosai.heyacd AS 部屋コード
FROM
  f_yoyakusyosai
LEFT JOIN
  f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND
                   f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn
WHERE
  f_yoyakukyotu.dankai != 'M' AND
  f_yoyakusyosai.kyaflg = 0 AND
  f_yoyakusyosai.torflg = 0
) AS Q WHERE 使用日 = :siyoub AND 施設コード = :sisecd AND 部屋コード = :heyacd
