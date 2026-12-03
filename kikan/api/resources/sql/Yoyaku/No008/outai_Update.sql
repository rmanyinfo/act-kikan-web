-- 応対備考の更新（現行 f_yoyakuBiko_Update。担当は更新した人になる）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）応対編集」
UPDATE f_yoyakubiko SET biko = :biko, tantcd = :tantcd, updymd = :updymd
WHERE yoyano = :yoyano AND entymd = :entymd AND enthms = :enthms AND bikokb = :bikokb
