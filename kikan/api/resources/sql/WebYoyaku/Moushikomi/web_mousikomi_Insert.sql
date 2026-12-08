-- 現行 RV0004：WEB申込（web_mousikomi）に部屋・日・区分ごとに 1 行足す。ustatus・cflg は 0
INSERT INTO web_mousikomi
       (wentymd, wenthms, wno, kokcd, kokkj, kokkn, mail1, mail2, daitel,
        sisecd, heyacd, staymd, youbcd, siyouh1, siyouh2, detailtxt, ustatus, cflg)
VALUES (:wentymd, :wenthms, :wno, :kokcd, :kokkj, :kokkn, :mail1, :mail2, :daitel,
        :sisecd, :heyacd, :staymd, :youbcd, :siyouh1, :siyouh2, :detailtxt, 0, '0')
