-- No.9 サポートサービス入力：直した行・取り消した行（現行 suppUpdate。現行は値を文字でつないでいた）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
UPDATE f_supports
   SET kokcd = :kokcd, kokkj = :kokkj, kokkn = :kokkn, kokpst = :kokpst, addr1 = :addr1, addr2 = :addr2, addr3 = :addr3, addr4 = :addr4,
       renkj = :renkj, renkn = :renkn, rentel = :rentel, renfax = :renfax, renkei = :renkei, mail1 = :mail1, rhsiscd = :rhsiscd,
       tsymd = :tsymd, tstime = :tstime, kstime = :kstime, ketime = :ketime, moymd = :moymd, heymd = :heymd,
       cdmen = :cdmen, cdsbt = :cdsbt, cdsvn = :cdsvn, tanka = :tanka, suryo = :suryo, tesugk = :tesugk, servgk = :servgk,
       tkigyo = :tkigyo, hsiscd = :hsiscd, hheycd = :hheycd, biko = :biko, torflg = :torflg, rewymd = :rewymd, mituflg = :mituflg,
       kakbiko = :kakbiko
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND suppno = :suppno
