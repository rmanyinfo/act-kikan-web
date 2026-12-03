SELECT 
 '' AS DMY,  
  CASE WHEN f_yoyakukyotu.dankai = '1' THEN CASE WHEN f_yoyakukyotu.kypymd = 0 Then '引合い'
	                                                                       ELSE '仮予約' END
       WHEN f_yoyakukyotu.dankai = '2' THEN CASE WHEN f_yoyakukyotu.jigyob = 0 Then '事業計'
	                                                                       ELSE CASE WHEN f_yoyakukyotu.jkcflg = 0 Then '計到待'
                                                                                                                       ELSE CASE WHEN f_yoyakukyotu.jksflg = 0 Then '計決中'
                                                                                                                                                               ELSE '計決済' END END END
       WHEN f_yoyakukyotu.dankai = '3' THEN CASE WHEN f_yoyakukyotu.sinseb = 0 Then '申請書'
                                                                               ELSE CASE WHEN f_yoyakukyotu.ymcflg = 0 Then '申到待'
                                                                                                                       ELSE CASE WHEN f_yoyakukyotu.ymsflg = 0 Then '申決中'
                                                                                                                                                               ELSE '申決済' END END END
       WHEN f_yoyakukyotu.dankai = '4' THEN '本予約'
       WHEN f_yoyakukyotu.dankai = '5' THEN 'イベ済'
       WHEN f_yoyakukyotu.dankai = '7' THEN '取消'
       WHEN f_yoyakukyotu.dankai = '8' THEN 'キャ待'
       WHEN f_yoyakukyotu.dankai = '9' THEN '点検'
       WHEN f_yoyakukyotu.dankai = 'A' THEN 'その他'
       WHEN f_yoyakukyotu.dankai = 'M' THEN '見積'
       WHEN f_yoyakukyotu.dankai = 'H' THEN '弾込'
                                       ELSE '' 
  END  予約段階, 
  gyosyu.nihong AS 業種
  @item
 
FROM
   f_yoyakukyotu

LEFT JOIN
  m_code as saiji ON
  f_yoyakukyotu.saiji = to_number(saiji.cd,'0000000') AND 
  saiji.cdsyu = 'SAIJI'
LEFT JOIN
  m_code as mokuteki ON
  f_yoyakukyotu.mokucd = to_number(mokuteki.cd,'0000000') AND 
  mokuteki.cdsyu = 'MOKUCD'
LEFT JOIN 
  m_code as tanto1 ON 
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'0000000') AND 
  tanto1.cdsyu = 'OPECD'
LEFT JOIN 
  m_code as tanto2 ON 
  f_yoyakukyotu.tantcd2 =  to_number(tanto2.cd,'0000000') AND 
  tanto2.cdsyu = 'OPECD'
LEFT JOIN 
  m_code as gyosyu ON 
  f_yoyakukyotu.gyocd =  to_number(gyosyu.cd,'0000000') AND 
  gyosyu.cdsyu = 'GYOCD'
LEFT JOIN
  m_code as genmen ON 
  f_yoyakukyotu.genmcd = to_number(genmen.cd,'0000000') AND 
  genmen.cdsyu = 'GENMCD'
LEFT JOIN m_code as A ON f_yoyakukyotu.ryukbn = A.cd AND A.cdsyu = 'RYUCD'
    
LEFT JOIN 
 ( SELECT E.nihong AS 業種,  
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
LEFT JOIN f_tanto  ON m_kokyaku.kokcd = f_tanto.kokcd AND f_tanto.delflg = '0' ) as 顧客 ON f_yoyakukyotu.kokcd = 顧客.顧客コード 

LEFT JOIN
(SELECT snendo,srenbn,seieda,seisyu,seikbn,bunkbn,bunkok,seipst,addr1,addr2,addr3,addr4,seikj,seitel,seikyb,nouki,nyusta,nougak,rewymd,deltan,sisetr,syosis,bihins,reis,denkis,sonots,ssryo,gokeis,syozei FROM 
 (SELECT snendo,srenbn,seieda,seisyu,seikbn,bunkbn,bunkok,seipst,addr1,addr2,addr3,addr4,seikj,seitel,seikyb,nouki,nyusta,nougak,rewymd,deltan,sisetr,syosis,bihins,reis,denkis,sonots,ssryo,gokeis,syozei FROM f_seikyu
 UNION ALL 
 SELECT snendo,srenbn,seieda,seisyu,seikbn,bunkbn,bunkok,seipst,addr1,addr2,addr3,addr4,seikj,seitel,seikyb,nouki,nyusta,nougak,rewymd,deltan,sisetr,syosis,bihins,reis,denkis,sonots,ssryo,gokeis,syozei FROM f_seikyu_rireki) sk2 ) sk ON
  f_yoyakukyotu.ynendo = sk.snendo AND 
  f_yoyakukyotu.yrenbn = sk.srenbn 
LEFT JOIN 
  m_code as skt ON COALESCE(sk.deltan,'0') = skt.cd AND skt.cdsyu = 'OPECD'
LEFT JOIN
(SELECT snendo,srenbn,seieda,recno,siyoym,mei1,mei2,suryo,tani,tanka,siryo,biko,suryoa,suryop,suryon,suryoe,bisykb,hsiscd,hheycd,penkbn FROM 
 (SELECT snendo,srenbn,seieda,recno,siyoym,mei1,mei2,suryo,tani,tanka,siryo,biko,suryoa,suryop,suryon,suryoe,bisykb,hsiscd,hheycd,penkbn FROM f_seikyumeisai
 UNION ALL 
 SELECT snendo,srenbn,seieda,recno,siyoym,mei1,mei2,suryo,tani,tanka,siryo,biko,suryoa,suryop,suryon,suryoe,bisykb,hsiscd,hheycd,penkbn FROM f_seikyumeisai_rireki) skm2 ) skm ON
  sk.snendo = skm.snendo AND 
  sk.srenbn = skm.srenbn AND 
  sk.seieda = skm.seieda 
LEFT JOIN m_code as Sei1 ON sk.seisyu = Sei1.cd AND Sei1.cdsyu = 'SEISYU'

LEFT JOIN
  f_nyukin ON 
  sk.snendo = f_nyukin.snendo AND 
  sk.srenbn = f_nyukin.srenbn AND 
  sk.seieda = f_nyukin.seieda 
LEFT JOIN m_code as Nyu1 ON f_nyukin.nyukoz = to_number(Nyu1.cd,'0000000') AND Nyu1.cdsyu = 'NYUKOZ'



ORDER BY f_yoyakukyotu.ynendo, f_yoyakukyotu.yrenbn, sk.seieda, skm.recno, f_nyukin.nrenbn
