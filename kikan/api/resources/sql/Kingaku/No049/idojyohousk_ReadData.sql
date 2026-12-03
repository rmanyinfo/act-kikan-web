-- f_idojyohousk_ReadData（異動情報）。現行 Act.Kakutei.ShunyuNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」
SELECT 
  overlay(overlay(Trim(to_char(f_idojyohousk.entymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 年月日,
  overlay(overlay(Trim(to_char(f_idojyohousk.enttim, '000000')) placing ':' from 5 for 0) placing ':' from 3 for 0) AS 時分秒,
  f_idojyohousk.title AS イベント,
  overlay(overlay(Trim(to_char(f_idojyohousk.kakymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 対象収入確定日,
  CASE WHEN f_idojyohousk.sumi = 0 Then FALSE ELSE TRUE END AS 済
FROM 
  f_idojyohousk 