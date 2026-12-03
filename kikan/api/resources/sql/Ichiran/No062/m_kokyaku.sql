SELECT 
 '' AS DMY,  
  E.nihong AS 業種,  
  m_kokyaku.kokcd AS 顧客コード, 
  kokkj AS 顧客名漢字, 
  kokkn AS 顧客名カナ, 
  kokpst AS 〒, 
  addr1 AS 県, 
  addr2 AS 市区, 
  addr3 AS 町村番地, 
  addr4 AS 方書, 
  daikj AS 代表者漢字, 
  daikn AS 代表者カナ, 
  daiyak AS 役職, 
  daikin AS 勤務先, 
  daitel AS 電話番号, 
  daifax AS FAX, 
  A.nihong AS 留意区分, 
  B.nihong AS 担当者名, 
  CASE WHEN m_kokyaku.otoflg = 0 
       THEN '音注意なし' 
       ELSE '音注意あり'
  END AS 音注意, 
  CASE WHEN m_kokyaku.sftnflg = 0 
       THEN '市負担不可' 
       ELSE '市負担可'
  END AS 市負担可, 
  CASE WHEN m_kokyaku.syuflg = 0 
       THEN '公益' 
       ELSE '収益'
  END AS 収益団体,
  genmri AS 減免率, 
  C.nihong AS 減免理由, 
  biko AS 顧客備考, 
  CASE WHEN m_kokyaku.delflg = 0 
       THEN '表示' 
       ELSE '非表示'
  END AS 照会対象外,
  jikocd AS 事故コード, 
  D.nihong AS 違反内容, 
  f_tanto.no AS No, 
  f_tanto.renkj AS 連絡者名漢字, 
  f_tanto.renkn AS 連絡者名カナ, 
  f_tanto.rensyo AS 所属, 
  f_tanto.rentel AS 担当者電話番号, 
  f_tanto.renfax AS 担当者FAX, 
  f_tanto.renkei AS 携帯, 
  f_tanto.mail1 AS メールアドレス１, 
  f_tanto.mail2 AS メールアドレス２
FROM m_kokyaku 
LEFT JOIN m_code A ON m_kokyaku.ryucd = A.cd AND A.cdsyu = 'RYUCD'
LEFT JOIN m_code B ON Trim(to_char(m_kokyaku.tantcd, '00000')) = B.cd AND B.cdsyu = 'OPECD'
LEFT JOIN m_code C ON m_kokyaku.genmcd = C.cd AND C.cdsyu = 'GENMCD'
LEFT JOIN m_code D ON m_kokyaku.jikocd = D.cd AND D.cdsyu = 'JIKOCD'
LEFT JOIN m_code E ON m_kokyaku.gyocd = E.cd AND E.cdsyu = 'GYOCD'
LEFT JOIN f_tanto  ON m_kokyaku.kokcd = f_tanto.kokcd AND f_tanto.delflg = '0'
ORDER BY  m_kokyaku.gyocd,m_kokyaku.kokcd,f_tanto.no