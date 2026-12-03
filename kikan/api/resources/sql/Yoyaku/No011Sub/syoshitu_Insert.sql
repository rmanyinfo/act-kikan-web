-- 諸室予約の追加（現行 Act.DBAccess の f_syoshituyoyaku_Insert をそのまま写したもの）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）諸室」
INSERT INTO f_syoshituyoyaku(
            ynendo, yrenbn, yoyeda, redno, syosis, syohey, statim, endtim,
            gaisen, siyour, rewymd, entymd)
    VALUES (:ynendo, :yrenbn, :yoyeda, :redno, :syosis, :syohey, :statim, :endtim,
            :gaisen, :siyour, :rewymd, :entymd)
