-- f_idojyohousk_UpdateStart（異動情報の済。@SUMI・@ENTYMD・@ENTTIM はバインドにした）。現行 Act.Kakutei.ShunyuNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」
UPDATE f_idojyohousk SET 
  sumi = :sumi
WHERE entymd = :entymd AND enttim = :enttim