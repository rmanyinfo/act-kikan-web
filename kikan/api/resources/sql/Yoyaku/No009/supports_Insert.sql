-- No.9 サポートサービス入力：追加した行（現行 f_supportsDAO.InsertSupportService。発注・確定・請求の列は 0、登録日も 0＝現行どおり）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
INSERT INTO f_supports(
       ynendo, yrenbn, suppno, kokcd, kokkj, kokkn, kokpst, addr1, addr2, addr3, addr4, renkj, renkn, rentel, renfax, renkei,
       mail1, rhsiscd, tsymd, tstime, kstime, ketime, moymd, heymd, cdmen, cdsbt, cdsvn, tanka, suryo, servgk, tesugk, tkigyo,
       hsiscd, hheycd, biko, hacyuno, hacymd, hakymd, hahymd, torflg, kakymd, kakflg, rewtan, rewymd, entymd, mituflg,
       dnendo, drenbn, nnendo, nrenbn, sihaymd, sdnendo, sdrenbn, snnendo, snrenbn, kakbiko
) VALUES (
       :ynendo, :yrenbn, :suppno, :kokcd, :kokkj, :kokkn, :kokpst, :addr1, :addr2, :addr3, :addr4, :renkj, :renkn, :rentel, :renfax, :renkei,
       :mail1, :rhsiscd, :tsymd, :tstime, :kstime, :ketime, :moymd, :heymd, :cdmen, :cdsbt, :cdsvn, :tanka, :suryo, :servgk, :tesugk, :tkigyo,
       :hsiscd, :hheycd, :biko, 0, 0, 0, 0, :torflg, 0, 0, 0, :rewymd, 0, :mituflg,
       0, 0, 0, 0, 0, 0, 0, 0, 0, :kakbiko
)
