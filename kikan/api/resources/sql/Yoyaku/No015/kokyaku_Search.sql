-- 顧客照会の検索（現行 Resources/m_kokyaku_Read.sql をそのまま。条件と並び順は Repository で後ろに付ける）
-- 現行 LoadDataTable と同じく「SELECT * FROM (この SQL) AS Q WHERE … ORDER BY …」の形で使う
-- 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
SELECT
  jikocd AS 事故CD,
  gyocd AS 業種コード,
  m_code.nihong AS 事故名称,
  m_kokyaku.kokcd AS 顧客CD,
  kokkj AS 顧客名称漢字,
  kokkn AS 顧客名称カナ,
  kokpst AS 顧客郵便番号,
  addr1 AS 都道府県,
  addr2 AS 市町村郡,
  addr3 AS 町村以下,
  addr4 AS 顧客住所方書き,
  biko AS 備考,
  daikj AS 代表者漢字,
  daikn AS 代表者カナ,
  daiyak AS 代表者役職,
  daikin AS 代表者勤務先,
  daitel AS 代表者電話番号,
  daifax AS 代表者ＦＡＸ,
  f_tanto.no AS 連絡者No,
  f_tanto.renkj AS 連絡者名漢字,
  f_tanto.renkn AS 連絡者名カナ,
  f_tanto.rensyo AS 連絡者所属,
  f_tanto.mail1 AS 連絡者メールアドレス１,
  f_tanto.mail2 AS 連絡者メールアドレス２,
  f_tanto.rentel AS 連絡者電話番号,
  f_tanto.renfax AS 連絡者ＦＡＸ,
  f_tanto.renkei AS 連絡者携帯番号,
  genmcd AS 減免理由,
  genmri AS 減免率,
  ryucd AS 留意区分,
  tantcd AS 担当者,
  otoflg AS 音注意,
  sftnflg AS 市負担可,
  syuflg AS 収益団体,
  m_kokyaku.delflg AS 削除FLG
FROM m_kokyaku
LEFT JOIN m_code ON m_kokyaku.jikocd = m_code.cd AND m_code.cdsyu = 'JIKOCD'
LEFT JOIN f_tanto ON m_kokyaku.kokcd = f_tanto.kokcd AND f_tanto.delflg = '0'
