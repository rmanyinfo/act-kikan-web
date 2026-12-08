-- 指示の申込をまとめて 1 件にする（現行 ResUpdateProc_NEW の sSQL。区分の数・最初と最後の利用日・時間帯・施設と部屋・直前割引・確定キャンセル・顧客名）
-- 現行は値を文字でつないでいた。Web版はバインド
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT wentymd, wenthms, kokcd, COUNT(*) AS maxeda, MIN(staymd) AS staymd, MAX(staymd) AS endymd,
       CONCAT(MAX(siyouh1), MAX(siyouh2)) AS timekb, MAX(sisecd) AS sisecd, MAX(heyacd) AS heyacd, cflg, mflg, kokkj
  FROM web_mousikomi
 WHERE wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd
 GROUP BY wentymd, wenthms, kokcd, cflg, mflg, kokkj
 ORDER BY wentymd, wenthms
