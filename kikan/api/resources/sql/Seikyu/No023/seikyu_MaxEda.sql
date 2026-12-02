-- 請求枝番の最大（現行 f_yoyakusyosai_GetSeikyuMaxEda.sql：請求と請求履歴の両方から）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
SELECT COALESCE(max(seieda), 0) AS maxeda FROM (
  SELECT seieda FROM f_seikyu WHERE snendo = :snendo AND srenbn = :srenbn
  UNION ALL
  SELECT seieda FROM f_seikyu_rireki WHERE snendo = :snendo2 AND srenbn = :srenbn2
) AS seikyu
