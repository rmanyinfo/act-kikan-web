-- 予約変更履歴の追加（現行 f_yoyakuhenkorireki_Insert.sql。予約共通を追加したときの「予約番号」の1行）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
INSERT INTO f_yoyakuhenkorireki (ynendo, yrenbn, yoyeda, chgymd, chgcd, chgnm, chgkbn, maesuj, maekbn, atosuj, atokbn, wsid, rewymd, entymd)
VALUES (:ynendo, :yrenbn, :yoyeda, :chgymd, :chgcd, :chgnm, :chgkbn, :maesuj, :maekbn, :atosuj, :atokbn, :wsid, :rewymd, :entymd)
