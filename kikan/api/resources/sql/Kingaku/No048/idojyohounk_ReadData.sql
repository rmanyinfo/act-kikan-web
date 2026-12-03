-- f_idojyohounk_ReadData（異動情報）。現行 Act.Kakutei.NyukinNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
SELECT 
  overlay(overlay(Trim(to_char(f_idojyohounk.entymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 年月日,
  overlay(overlay(Trim(to_char(f_idojyohounk.enttim, '000000')) placing ':' from 5 for 0) placing ':' from 3 for 0) AS 時分秒,
  f_idojyohounk.title AS イベント,
  overlay(overlay(Trim(to_char(f_idojyohounk.kakymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 対象入金確定日,
  f_idojyohounk.seikyuno AS 対象請求書番号,
  CASE WHEN f_idojyohounk.sumi = 0 Then FALSE ELSE TRUE END AS 済
FROM 
  f_idojyohounk 