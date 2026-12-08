-- 処理した指示を処理済み（delflg = 1）にする（現行 ResUpdateProc_NEW の sSQLDEL）
-- 現行は「何番目の申込か」の番号で指示を選んでいた（くせ 2）。Web版は処理した指示そのもの（読んだ行の値）を済みにする
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE web_siji SET delflg = 1
 WHERE entymd = :entymd AND enthms = :enthms AND wentymd = :wentymd AND wenthms = :wenthms
   AND kokcd = :kokcd AND siji = :siji AND wno = :wno AND delflg = 0
