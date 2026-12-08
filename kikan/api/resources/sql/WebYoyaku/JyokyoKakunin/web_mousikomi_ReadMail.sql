-- 現行 ST0003：メールの文に使う、利用者の Web申込（開催日・区分（午前→午後→夜間→ほか）・施設・部屋の順）
SELECT *,
       CASE WHEN siyouh1 = 'A' THEN 1
            WHEN siyouh1 = 'P' THEN 2
            WHEN siyouh1 = 'N' THEN 3
            ELSE 4 END AS siyouh
  FROM web_mousikomi
 WHERE kokcd = :kokcd
 ORDER BY staymd, siyouh, sisecd, heyacd
