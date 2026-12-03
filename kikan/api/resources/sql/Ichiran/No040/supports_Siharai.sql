-- 支払：予約の提携企業のサポートに支払日・ダミーの予約番号・入金番号を書く（現行 Btn_siharai_Click）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
UPDATE f_supports SET sihaymd = :sihaymd, sdnendo = :sdnendo, sdrenbn = :sdrenbn, snnendo = :snnendo, snrenbn = :snrenbn
 WHERE f_supports.ynendo = :ynendo AND f_supports.yrenbn = :yrenbn AND f_supports.tkigyo = :tkigyo
