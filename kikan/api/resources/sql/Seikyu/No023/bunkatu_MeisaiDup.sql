-- 主室の明細が別の請求にもあるか（現行 f_seikyumeisai_chk.sql。あれば内訳指定の行をピンクにする）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
SELECT a.snendo, a.srenbn, a.bisykb, a.mei1
FROM (
  SELECT x.snendo, x.srenbn, x.bisykb, x.mei1, x.seieda, x.siyoym
  FROM f_seikyumeisai AS x
  WHERE x.snendo = :snendo AND x.srenbn = :srenbn AND x.bisykb = '' AND x.mei1 = :mei1
  GROUP BY x.snendo, x.srenbn, x.bisykb, x.mei1, x.seieda, x.siyoym
) AS a
WHERE a.snendo = :snendo2 AND a.srenbn = :srenbn2 AND a.siyoym = :siyoym AND a.bisykb = '' AND a.mei1 = :mei12 AND a.seieda <> :seieda
GROUP BY a.snendo, a.srenbn, a.bisykb, a.mei1
HAVING count(*) >= 1
