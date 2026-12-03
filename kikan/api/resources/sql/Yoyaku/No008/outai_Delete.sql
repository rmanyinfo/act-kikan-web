-- 応対備考の削除（現行 f_yoyakuBiko_Delete）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）応対編集」
DELETE FROM f_yoyakubiko
WHERE yoyano = :yoyano AND bikokb = :bikokb AND entymd = :entymd AND enthms = :enthms AND tantcd = :tantcd
