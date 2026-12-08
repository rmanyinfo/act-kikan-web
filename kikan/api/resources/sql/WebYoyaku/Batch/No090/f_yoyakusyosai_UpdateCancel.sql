-- 予約詳細をキャン中（1）・キャン中取消（0）にする（現行 SetCancel。現行は列名と値を文字でつないでいた。Web版は :t1〜:t3 で時間帯を選ぶ）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE f_yoyakusyosai
   SET canflg1 = CASE WHEN :t1 = 1 THEN :kbn ELSE canflg1 END,
       canflg2 = CASE WHEN :t2 = 1 THEN :kbn ELSE canflg2 END,
       canflg3 = CASE WHEN :t3 = 1 THEN :kbn ELSE canflg3 END
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
