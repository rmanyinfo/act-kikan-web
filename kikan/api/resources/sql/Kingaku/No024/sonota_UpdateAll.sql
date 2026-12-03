-- その他使用料の更新（現行 f_sonotashiyoryo_Update.sql：確定・確定取消で使う）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_sonotashiyoryo
   SET entno = :entno, snendo = :snendo, srenbn = :srenbn, seieda = :seieda, siyoub = :siyoub, basyo = :basyo,
       kokcd = :kokcd, kokkj = :kokkj, bihsyb = :bihsyb, suryo = :suryo, tani = :tani, tanka = :tanka, siryo = :siryo,
       rewymd = :rewymd, entymd = :entymd, ryosyu = :ryosyu, ryono = :ryono, ryoeda = :ryoeda, kakflg = :kakflg, kakymd = :kakymd, zei = :zei
 WHERE id = :id
