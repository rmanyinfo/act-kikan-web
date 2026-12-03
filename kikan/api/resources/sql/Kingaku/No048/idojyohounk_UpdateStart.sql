-- f_idojyohounk_UpdateStart（異動情報の済。@SUMI・@ENTYMD・@ENTTIM はバインドにした）。現行 Act.Kakutei.NyukinNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
UPDATE f_idojyohounk SET 
  sumi = :sumi
WHERE entymd = :entymd AND enttim = :enttim