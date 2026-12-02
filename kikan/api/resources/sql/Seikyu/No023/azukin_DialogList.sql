-- 預り金ありの一覧（現行 FormSeikyuAzukin の azukinSql と WHERE moyonm = '預り金' AND kokcd = …）
-- 現行は並び順の指定なし。Web 版は請求番号・入金番号の順にした
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
SELECT f_yoyakukyotu.moyonm, f_yoyakukyotu.kokcd,
  trim(to_char(f_seikyu.snendo,'00')) || trim(to_char(f_seikyu.srenbn,'00000')) || '-' || trim(to_char(f_seikyu.seieda,'00')) AS seino,
  trim(to_char(f_nyukin.nnendo,'00')) || '-' || trim(to_char(f_nyukin.nrenbn,'000000')) AS nyukinno,
  f_nyukin.azukbn, f_nyukin.nyuymd, f_nyukin.azukin, f_seikyu.azuzan, f_nyukin.nyuho, f_nyukin.nyukoz, f_nyukin.rewymd, f_nyukin.biko
FROM f_yoyakukyotu
LEFT JOIN f_seikyu ON f_yoyakukyotu.ynendo = f_seikyu.snendo AND f_yoyakukyotu.yrenbn = f_seikyu.srenbn
LEFT JOIN f_nyukin ON f_yoyakukyotu.ynendo = f_nyukin.snendo AND f_yoyakukyotu.yrenbn = f_nyukin.srenbn
WHERE f_yoyakukyotu.moyonm = '預り金' AND f_yoyakukyotu.kokcd = :kokcd
ORDER BY f_seikyu.snendo, f_seikyu.srenbn, f_seikyu.seieda, f_nyukin.nnendo, f_nyukin.nrenbn
