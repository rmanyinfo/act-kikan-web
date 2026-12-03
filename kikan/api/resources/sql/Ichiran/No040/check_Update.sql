-- 収入チェック表のあと、予約のサポートを処理中にする（現行 Btn_check_hyou_Click。確定済は除く）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
UPDATE f_supports SET kakflg = 1 FROM f_yoyakukyotu
 WHERE f_yoyakukyotu.ynendo = f_supports.ynendo AND f_yoyakukyotu.yrenbn = f_supports.yrenbn AND f_supports.kakflg <> 2
   AND f_supports.ynendo = :ynendo AND f_supports.yrenbn = :yrenbn
