-- 予約詳細の音注意（現行 施設予約の Resources\f_yoyakusyosai_oto_Update2.sql）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE f_yoyakusyosai SET
  otoflg = :otoflg,
  rewymd = :rewymd
WHERE
  ynendo = :ynendo and
  yrenbn = :yrenbn and
  yoyeda = :yoyeda
