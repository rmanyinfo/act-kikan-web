-- ダミーの予約詳細の追加（現行 f_SupportsKakuteiDAO・f_SupportsSiharaiDAO の INSERT 文の列だけ。ほかの列は表の既定値）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
INSERT INTO f_yoyakusyosai (ynendo, yrenbn, yoyeda, siyoub, youbcd, siyouh1, statim, endtim, sisecd, heyacd, ryoh1, tantou1, honh1, h_sta1, h_end1,
  telkbn, bihinr, zatur, gokeir, seiinf, bihflg, entymd)
VALUES (:ynendo, :yrenbn, 1, :siyoub, :youbcd, 'A', 900, 1230, '21', '7101', 'A', :tantou1, 'A', 900, 1230, 2, 0, 0, :gokeir, 'S', 1, :entymd)
