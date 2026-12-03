-- 支払取消：予約の提携企業のサポートの支払日を 0 にする（現行 Btn_siharai_torikesi_Click。ダミーの番号は消さない）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
UPDATE f_supports SET sihaymd = 0 WHERE f_supports.ynendo = :ynendo AND f_supports.yrenbn = :yrenbn AND f_supports.tkigyo = :tkigyo
