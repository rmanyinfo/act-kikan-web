-- 申込の区分（1 日・1 部屋ずつ）（現行 ResUpdateProc_NEW の区分のループ・ChkAkiProc）
-- 現行は並びの指定が無かった（ふつうは登録の順）。Web版は枝番の順がいつも同じになるよう wno の順にした
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT wno, sisecd, heyacd, staymd, siyouh1, siyouh2, youbcd
  FROM web_mousikomi
 WHERE wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd
 ORDER BY wno
