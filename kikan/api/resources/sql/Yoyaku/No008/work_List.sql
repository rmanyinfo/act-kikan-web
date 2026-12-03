-- 作業用の予約詳細（現行 w_yoyakusyosai_ReadList：画面を開いたときの印 sdhms とログインした人で読む）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
-- 部屋名は、新規作成で一覧に足したときと同じく使用日で heyanm〜heyanm4 を選ぶ（現行 btnNew_Click は部屋のコンボの名前）
SELECT w.*, s.sisenm,
  CASE
    WHEN w.siyoub >= h.hntekib2 THEN
      CASE WHEN w.siyoub >= h.hntekib3 THEN CASE WHEN w.siyoub >= h.hntekib4 THEN h.heyanm4 ELSE h.heyanm3 END ELSE h.heyanm2 END
    ELSE h.heyanm
  END AS heyanm
FROM w_yoyakusyosai w
LEFT JOIN m_shisetu s ON s.sisecd = w.sisecd
LEFT JOIN m_heya h ON h.sisecd = w.sisecd AND h.heyacd = w.heyacd
WHERE w.sdhms = :sdhms AND w.opeid = :opeid
ORDER BY w.yoyeda
