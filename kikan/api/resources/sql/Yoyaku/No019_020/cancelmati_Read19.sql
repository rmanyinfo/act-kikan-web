-- キャンセル待ち 1 件（現行 Act.Yoyaku.CancelMatiNyuryoku の Resources/f_cancelmati_Read.sql。現行は「入力日時 = 'yyyy/MM/dd HH:mm:ss'」で絞っていた）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT
  trim(to_char(f_cancelmati.enttim, '0000/00/00 00:00:00')) AS 入力日時,
  trim(to_char(f_cancelmati.tantou, '00000')) AS 担当者コード,
  trim(to_char(f_cancelmati.ynendo, '00')) || trim(to_char(f_cancelmati.yrenbn, '00000')) AS 予約番号,
  trim(to_char(f_cancelmati.yoyeda, '00')) AS 予約枝番,
  f_cancelmati.sisecd AS 施設コード,
  f_cancelmati.heyacd AS 部屋コード,
  trim(to_char(f_cancelmati.siyoub, '0000/00/00'))  AS 使用日,
  f_cancelmati.siyouh1 AS 使用時間帯１,
  f_cancelmati.siyouh2 AS 使用時間帯２,
  f_cancelmati.kokcd AS 顧客コード,
  f_cancelmati.kokkj AS 顧客名,
  f_cancelmati.renkj AS 連絡者名漢字,
  f_cancelmati.rentel AS 連絡者電話番号,
  f_cancelmati.biko AS 備考
FROM
  f_cancelmati
WHERE
  f_cancelmati.enttim = :enttim
