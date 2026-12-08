-- 変更申込書用データ（現行 Resources\f_yoyakuhenko_Insert.sql。文字をつないでいたのを :名前 にした）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
-- inji（印字）は 'true' か 'false' の文字で渡す（変更取消申込書だけ行ごとに変わる。ほかは現行どおり False）
INSERT INTO f_yoyakuhenko ( hen_ymdhms, hen_out, hen_ope, ynendo, yrenbn, yoyeda,  sisecd ,  heyacd ,  sisenm ,  heyanm ,  siyoub ,  youbcd ,  siyouh , statim, endtim,  canflg , torflg, inji )
                   VALUES (:hen_ymdhms,:hen_out,:hen_ope,:ynendo,:yrenbn,:yoyeda,:sisecd,:heyacd,:sisenm,:heyanm,:siyoub,:youbcd,:siyouh,:statim,:endtim,:canflg,:torflg,CAST(:inji AS boolean) );
