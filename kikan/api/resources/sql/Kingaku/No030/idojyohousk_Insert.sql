-- f_idojyohousk_insert（収入日計表の異動情報「収入再確定」）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
INSERT INTO f_idojyohousk ( entymd, enttim, title, kakymd, sumi )
    VALUES ( :entymd, :enttim, :title, :kakymd, :sumi );
