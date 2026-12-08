-- 現行 Act.DBAccess の Resources\f_yoyakuhenkorirekiSQL\f_yoyakuhenkorireki_Insert.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
INSERT INTO f_yoyakuhenkorireki(
            ynendo, yrenbn, yoyeda, chgymd, chgcd, chgnm, chgkbn, maesuj, 
            maekbn, atosuj, atokbn, wsid, rewymd, entymd)
    VALUES (:ynendo, :yrenbn, :yoyeda, :chgymd, :chgcd, :chgnm, :chgkbn, :maesuj, 
            :maekbn, :atosuj, :atokbn, :wsid, :rewymd, :entymd);
