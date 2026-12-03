-- 現行テンプレート「予約宛名情報.xlsx」の設定シート **CommandText をそのまま写した（**Sort は無い）。2026-12-04 古屋さん依頼「一覧：No.35 予約宛名情報」
SELECT 
  Trim(to_char(A.ynendo,'00')) || Trim(to_char(A.yrenbn,'00000')) AS 予約番号, 
  A.staymd AS 使用開始日,
  A.endymd AS 使用終了日,
  REPLACE(A.kokpst,'-','') AS 郵便番号,
  A.addr1 AS 住所１,
  A.addr2 AS 住所２,
  A.addr3 AS 住所３,
  A.addr4 AS 住所４, 
  A.kokcd AS 顧客コード,
  A.kokkj AS 顧客名,
  A.rensyo AS 連絡者所属, 
  A.renkj AS 連絡者名, 
  A.dankai AS 段階
FROM
  f_yoyakukyotu A
ORDER BY
  A.ynendo,
  A.yrenbn,
  A.kokcd
