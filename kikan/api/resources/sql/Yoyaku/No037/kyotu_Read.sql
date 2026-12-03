-- 予約共通（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu の、この画面で使う列。見積の作成にも使う）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT ynendo, yrenbn, dankai, tantcd1, kokcd, kokkj, kokkn, kokpst, addr1, addr2, addr3, daikj, daikn, daiyak, daitel, daifax,
       renkj, renkn, rensyo, rentel, renfax, renkei, mail1, mail2, moyonm, staymd, endymd
  FROM f_yoyakukyotu
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn
