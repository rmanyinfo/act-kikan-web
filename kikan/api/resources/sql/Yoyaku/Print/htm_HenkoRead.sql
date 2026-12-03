-- 変更取消申込書の「変更前」の行（現行 Resources\f_henkoRead.sql。文字をつないでいたのを :名前 にした）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT 
    a.hen_ymdhms as 変更年月日,
    a.yoyeda as 枝番,
    a.hen_out as 出力書式,
    a.hen_ope as オペレータ,
    a.sisecd as 施設コード,
    a.heyacd as 部屋コード,
    a.sisenm as 使用施設,
    a.heyanm as 使用部屋,
    a.siyoub as 使用日,
    a.youbcd as 曜日,
    a.siyouh as 時間帯,
    a.statim as 開始時刻,
    a.endtim as 終了時刻,
    a.canflg as キャン中,
    a.torflg as 取消,
    a.inji as 印字,
  CASE when b.timkbn = 1 Then '12:00'
  ELSE '12:30'
  END AS 時間区分
FROM   f_yoyakuhenko as a
LEFT JOIN
 m_heya as b ON a.sisecd = b.sisecd AND a.heyacd = b.heyacd 
WHERE  a.ynendo = :yn AND a.yrenbn = :yr AND a.hen_ymdhms = :ymdhms ORDER BY a.yoyeda
