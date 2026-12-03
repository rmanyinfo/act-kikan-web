-- No.9 サポートサービス入力：予約共通（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu のうち、この画面で使う列）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT ynendo, yrenbn, kokcd, kokkj, kokkn, renkj, renkn, rentel, renkei, renfax, mail1, kokpst, addr1, addr2, addr3, addr4,
       moyonm, staymd, endymd, dankai, gyocd, ssryo
  FROM f_yoyakukyotu
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn
