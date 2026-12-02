-- 照合用：請求（分割でない・請求区分 0）のうち、その予約の最後の請求で、請求のあとに予約共通・予約詳細が変わっていないもの
-- 前の請求の種類（請求状態として計算に渡されていたもの）も付ける
-- 2026-12-02 古屋さん依頼「請求：予約が変わっていない f_seikyu の行で照合（読むだけ）」
-- 2026-12-02 追記：催物名（moyonm）も返す。サポートサービス確定・支払・その他使用料・月極駐車場などのダミー予約は
--   請求入力の計算でなく確定の処理が請求を作るため、照合では別に数える（docs/解析/入金・確定.md 3 章）
SELECT s.snendo, s.srenbn, s.seieda, s.seisyu, s.gokeir, s.sisetr, s.entymd, k.moyonm,
  (SELECT p.seisyu FROM f_seikyu p WHERE p.snendo = s.snendo AND p.srenbn = s.srenbn AND p.seieda < s.seieda AND p.bunkbn = 0 ORDER BY p.seieda DESC LIMIT 1) AS prev_seisyu
FROM f_seikyu s
INNER JOIN f_yoyakukyotu k ON k.ynendo = s.snendo AND k.yrenbn = s.srenbn
WHERE s.seikbn = 0 AND s.bunkbn = 0 AND s.seisyu IN ('S', 'Z', '7', '3') AND s.entymd BETWEEN :from AND :to
  AND s.seieda = (SELECT max(m.seieda) FROM f_seikyu m WHERE m.snendo = s.snendo AND m.srenbn = s.srenbn)
  AND k.rewymd <= s.entymd
  AND NOT EXISTS (SELECT 1 FROM f_yoyakusyosai y WHERE y.ynendo = s.snendo AND y.yrenbn = s.srenbn AND y.rewymd > s.entymd)
ORDER BY s.snendo, s.srenbn