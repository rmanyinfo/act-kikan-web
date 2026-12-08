-- 現行 RV0004：指示DB（web_siji）に 1 行足す。wno は 0、siji は 0
INSERT INTO web_siji (entymd, enthms, wentymd, wenthms, wno, kokcd, siji)
VALUES (:entymd, :enthms, :wentymd, :wenthms, 0, :kokcd, '0')
