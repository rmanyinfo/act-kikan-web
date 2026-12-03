-- 応対備考の新規（現行 f_yoyakuBiko_Insert）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）応対編集」
INSERT INTO f_yoyakubiko (yoyano, bikokb, entymd, enthms, tantcd, biko, updymd)
VALUES (:yoyano, :bikokb, :entymd, :enthms, :tantcd, :biko, :updymd)
