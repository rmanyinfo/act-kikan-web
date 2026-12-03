-- 確定・取消・チェック表の対象の行（画面の一覧の通番。FOR UPDATE で読む）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT id, entno, COALESCE(snendo, 0) AS snendo, COALESCE(srenbn, 0) AS srenbn, COALESCE(seieda, 0) AS seieda, siyoub, basyo, kokcd, kokkj, bihsyb,
       suryo, tani, tanka, siryo, rewymd, entymd, ryosyu, ryono, ryoeda, kakflg, kakymd, zei
  FROM f_sonotashiyoryo WHERE id = ANY (CAST(:ids AS integer[])) ORDER BY siyoub, id FOR UPDATE
