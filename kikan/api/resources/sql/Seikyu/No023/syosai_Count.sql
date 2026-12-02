-- 予約詳細があるか（現行 ReadYoyakuSyosaiListSiyoub。使用開始日・終了日は予約共通のものを出すが、詳細がなければ出さない）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT count(*) AS cnt FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn
