-- 予約共通の請求済額・請求状態（現行 UpdateYoyakuKyotu は画面で読んだ行を全部書き戻すが、請求で変わるのはこの2つ）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
UPDATE f_yoyakukyotu SET seisum = :seisum, seiinf = :seiinf WHERE ynendo = :ynendo AND yrenbn = :yrenbn
