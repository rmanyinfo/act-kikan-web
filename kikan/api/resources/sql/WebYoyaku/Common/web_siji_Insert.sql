-- 現行 RV0004・DC0003・ST0003：指示DB（web_siji）に 1 行足す（連携バッチが読む）
--   siji：0 申込、1 キャンセル受付、2 キャンセル停止受付
--   kokcd：現行は sprintf("%d") で入れていたので、先頭の 0 が落ちた形（000123 → 123）。WebBaseRepository::insertSiji で同じ形にする
INSERT INTO web_siji (entymd, enthms, wentymd, wenthms, wno, kokcd, siji)
VALUES (:entymd, :enthms, :wentymd, :wenthms, :wno, :kokcd, :siji)
