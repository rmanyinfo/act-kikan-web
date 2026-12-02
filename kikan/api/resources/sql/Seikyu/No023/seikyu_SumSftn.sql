-- 市負担の請求の使用料合計（現行 Resources/SumSFTNNyukinZ.sql。請求番号で絞る）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
SELECT COALESCE(sum(gokeir), 0) AS goukei FROM f_seikyu WHERE seisyu = 'C' AND snendo = :snendo AND srenbn = :srenbn
