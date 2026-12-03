-- 登録通番の行（登録・削除・領収書のときに今の状態を確かめる）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT id, entno, snendo, srenbn, seieda, siyoub, basyo, kokcd, kokkj, bihsyb, suryo, tani, tanka, siryo, ryosyu, ryono, ryoeda, kakflg, kakymd, zei
  FROM f_sonotashiyoryo WHERE entno = :entno ORDER BY id
