-- 同じ日・施設・部屋のキャンセル待ち（現行 GetCancelMatisu.sql を LoadDataTable の形で絞ったもの）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT * FROM (
SELECT
  f_cancelmati.siyoub AS 使用日,
  f_cancelmati.sisecd AS 施設コード,
  f_cancelmati.heyacd AS 部屋コード,
  f_cancelmati.siyouh1 AS 使用時間帯１,
  f_cancelmati.siyouh2 AS 使用時間帯２
FROM
  f_cancelmati
) AS Q WHERE 使用日 = :siyoub AND 施設コード = :sisecd AND 部屋コード = :heyacd
