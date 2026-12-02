-- 予約共通の入金額を足す（現行は読んだ行を全部書き戻していた。Web 版は入金で変わる列だけ）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
UPDATE f_yoyakukyotu SET nyukin = nyukin + :gokkin, rewymd = :rewymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn
