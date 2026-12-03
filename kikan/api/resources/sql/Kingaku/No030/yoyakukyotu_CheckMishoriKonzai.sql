-- f_yoyakukyotu_CheckMishoriKonzai（未処理と処理中の混在。現行のリソースをそのまま写した）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
SELECT COUNT(*) AS 件数
 FROM f_yoyakukyotu
  WHERE endymd = :endymd and kakflg = :kakflg AND moyonm != 'サポートサービス預り金' AND moyonm != 'サポートサービス確定' AND dankai != '7'
