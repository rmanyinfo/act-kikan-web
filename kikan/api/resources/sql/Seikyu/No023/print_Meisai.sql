-- 請求書用の請求明細（現行 ReadSeikyuMeisaiJhoho.sql を「請求番号 = '…'」で絞り、レコード番号の順）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT * FROM (
SELECT 
  Trim(to_char(f_seikyumeisai.snendo,'00')) || Trim(to_char(f_seikyumeisai.srenbn, '00000')) || '-' || Trim(to_char(f_seikyumeisai.seieda,'00')) AS "請求番号",
  overlay(overlay(Trim(to_char(f_seikyumeisai.siyoym, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用日,
  f_seikyumeisai.sisecd AS 施設コード,
  f_seikyumeisai.heyacd AS 部屋コード,
  f_seikyumeisai.bisykb AS 備品諸室区分,
  f_seikyumeisai.hsiscd AS 保管場所施設コード,
  f_seikyumeisai.hheycd AS 保管場所部屋コード,
  f_seikyumeisai.recno AS レコード番号,
  f_seikyumeisai.mei1 AS 名称１,
  f_seikyumeisai.mei2 AS 名称２,
  f_seikyumeisai.suryo AS 数量,
  f_seikyumeisai.suryoa AS 午前,
  f_seikyumeisai.suryop AS 午後,
  f_seikyumeisai.suryon AS 夜間,
  f_seikyumeisai.suryoe AS 延長,
  f_seikyumeisai.tanka AS 単価,  
  f_seikyumeisai.siryo AS 金額,
  f_seikyumeisai.biko AS 備考,
  f_seikyumeisai.penkbn AS ペナルティ区分
FROM
  f_seikyumeisai
) AS t WHERE 請求番号 = :seino ORDER BY レコード番号
