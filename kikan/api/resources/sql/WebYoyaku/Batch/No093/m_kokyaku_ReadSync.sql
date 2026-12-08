-- 基幹の顧客（削除していないもの）と担当者 1 番のメール・電話（現行 2・3 の内側の SELECT）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 CusSyncProg の FrmMain.vb）
SELECT mm.kokcd, mm.kokkj, mm.kokkn, f.mail1 AS mail1_1, f.rentel AS daitel
  FROM m_kokyaku AS mm
  LEFT JOIN f_tanto AS f ON mm.kokcd = f.kokcd AND f.no = 1
 WHERE mm.delflg = 0
 ORDER BY mm.kokcd
