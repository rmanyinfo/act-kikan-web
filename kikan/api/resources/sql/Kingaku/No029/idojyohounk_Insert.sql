-- f_idojyohounk_insert（入金日計表の異動情報「入金再確定」）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
INSERT INTO f_idojyohounk (
            entymd, enttim, title, kakymd, seikyuno, sumi)
    VALUES (:entymd, :enttim, :title, :kakymd, :seikyuno, :sumi )
