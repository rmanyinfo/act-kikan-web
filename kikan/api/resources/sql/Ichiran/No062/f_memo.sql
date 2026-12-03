SELECT 
    f_memo.taiymd AS 対象日付,
    f_memo.tkbn AS 使用時間帯,
    m_shisetu.sisenm AS 施設名,
    m_heya.heyanm AS 部屋名,
    f_memo.inptim AS 初回登録日時分秒,
    A.nihong AS 初回登録担当者,
    f_memo.updtim AS 更新日時分秒,
    B.nihong AS 最新更新担当者,
    C.nihong AS メモ1登録担当者,
    I.nihong AS メモ種別1,
    D.nihong AS メモ1担当者,
    replace(f_memo.memo1,CHR(13)||CHR(10),'') AS メモ1,
    E.nihong AS メモ2登録担当者,
    J.nihong AS メモ種別2,
    F.nihong AS メモ2担当者,
    replace(f_memo.memo2,CHR(13)||CHR(10),'') AS メモ2,
    G.nihong AS メモ3登録担当者,
    K.nihong AS メモ種別3,
    H.nihong AS メモ3担当者,
    replace(f_memo.memo3,CHR(13)||CHR(10),'') AS メモ3,
    f_memo.cmflg AS キャンセル待ちフラグ
FROM
   f_memo 
LEFT JOIN m_code A ON 
f_memo.inpcd =  A.cd AND A.cdsyu ='OPECD'
LEFT JOIN m_code B ON 
f_memo.updcd =  B.cd AND B.cdsyu ='OPECD'
LEFT JOIN m_code C ON 
f_memo.inpcd1 =  C.cd AND C.cdsyu ='OPECD'
LEFT JOIN m_code D ON 
f_memo.tantcd1 =  D.cd AND D.cdsyu ='OPECD'
LEFT JOIN m_code E ON 
f_memo.inpcd2 =  E.cd AND E.cdsyu ='OPECD'
LEFT JOIN m_code F ON 
f_memo.tantcd2 =  F.cd AND F.cdsyu ='OPECD'
LEFT JOIN m_code G ON 
f_memo.inpcd3 =  G.cd AND G.cdsyu ='OPECD'
LEFT JOIN m_code H ON 
f_memo.tantcd3 =  H.cd AND H.cdsyu ='OPECD'
LEFT JOIN m_code I ON 
f_memo.memosyu1 =  I.cd AND I.cdsyu ='MEMO'
LEFT JOIN m_code J ON 
f_memo.memosyu2 =  J.cd AND J.cdsyu ='MEMO'
LEFT JOIN m_code K ON 
f_memo.memosyu3 =  K.cd AND K.cdsyu ='MEMO'
LEFT JOIN m_shisetu ON
  f_memo.sisecd = m_shisetu.sisecd
LEFT JOIN m_heya ON
  f_memo.heyacd = m_heya.heyacd
ORDER BY 対象日付