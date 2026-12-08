-- 現行 DC0003：直前割引の申込（web_mousikomi）を区分ごとに 1 行足す。部屋（sisecd・heyacd）は入れない（表の既定の 0）
--   ustatus 0（受付手続中）、cflg 1（直前割引）。siyouh1 は A・P・N
INSERT INTO web_mousikomi
       (wentymd, wenthms, wno, kokcd, kokkj, kokkn, mail1, mail2, daitel,
        piano, fcnt, staymd, youbcd, siyouh1, ustatus, cflg, atime, stime, etime,
        ltime, nflg, ename, syn, per, pname, bamp, gamp, mamp, mixer, mcnt, isetc, isetd, eflg,
        target, attend, fee, layout, food, baggage, cellochaircnt, basschaircnt, memo)
VALUES (:wentymd, :wenthms, :wno, :kokcd, :kokkj, :kokkn, :mail1, :mail2, :daitel,
        :piano, :fcnt, :staymd, :youbcd, :siyouh1, 0, '1', :atime, :stime, :etime,
        :ltime, :nflg, :ename, :syn, :per, :pname, :bamp, :gamp, :mamp, :mixer, :mcnt, :isetc, :isetd, :eflg,
        :target, :attend, :fee, :layout, :food, :baggage, :cellochaircnt, :basschaircnt, :memo)
