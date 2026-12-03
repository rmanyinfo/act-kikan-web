-- キャンセル待ちがあるか（現行 CheckCancelMati の f_cancelmati_Read。部屋の条件はリポジトリで足す：{HEYA}）
-- 時間帯の条件：予約の時間帯1 が Z なら、待ちの時間帯に A・P・N・Z のどれかがあるもの。そうでなければ時間帯1・2 のどちらかが重なるもの（空は '-'）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT 1 AS ari FROM f_cancelmati
WHERE f_cancelmati.siyoub = :siyoub AND f_cancelmati.sisecd = :sisecd AND {HEYA}
  AND ( (:z = 1 AND (f_cancelmati.siyouh1 IN ('A','P','N') OR f_cancelmati.siyouh2 IN ('A','P','N') OR f_cancelmati.siyouh1 = 'Z'))
     OR (:z2 = 0 AND (f_cancelmati.siyouh1 = :h1 OR f_cancelmati.siyouh1 = :h2 OR f_cancelmati.siyouh2 = :h1b OR f_cancelmati.siyouh2 = :h2b OR f_cancelmati.siyouh1 = 'Z')) )
LIMIT 1
