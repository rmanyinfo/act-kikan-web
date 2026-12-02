-- 預り金の予約共通の更新（返金のとき。現行 UpdateYoyakuKyotu：入金金額＝預り金残高の表示、最終更新日。ほかは読んだ値のまま）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
UPDATE f_yoyakukyotu SET nyukin = :nyukin, rewymd = :rewymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn
