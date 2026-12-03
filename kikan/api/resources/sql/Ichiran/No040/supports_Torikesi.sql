-- 確定取消：予約のサポートを確定取消にする（現行 Btn_torikesi_Click。ダミーの番号は消さない）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
UPDATE f_supports SET kakflg = 3 WHERE f_supports.ynendo = :ynendo AND f_supports.yrenbn = :yrenbn
