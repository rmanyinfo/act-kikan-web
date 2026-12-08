-- キャンセル・キャンセル取消をする申込（現行 SetCancel）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT sisecd, heyacd, staymd, siyouh1, siyouh2
  FROM web_mousikomi
 WHERE wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd AND wno = :wno
