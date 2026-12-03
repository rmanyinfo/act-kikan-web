SELECT 
    f_sonotashiyoryo.siyoub AS 使用日,
    f_sonotashiyoryo.basyo AS 収入場所,
    f_sonotashiyoryo.kokcd AS 顧客コード,
    f_sonotashiyoryo.kokkj AS 顧客名漢字,
    A.nihong AS 備品種別,
    f_sonotashiyoryo.suryo AS 数量,
    f_sonotashiyoryo.tanka AS 単価,
    f_sonotashiyoryo.siryo AS 使用料金,
    Trim(to_char(f_sonotashiyoryo.ryono, '00000')) || '-' || Trim(to_char(f_sonotashiyoryo.ryoeda,'00')) AS 領収書番号,
    CASE WHEN f_sonotashiyoryo.kakflg = 0 THEN '未確定' 
                                          ELSE '確定済' 
    END AS 確定フラグ,
    f_sonotashiyoryo.kakymd AS 確定年月日,
    f_sonotashiyoryo.syozei AS その他うち消費税
FROM
   f_sonotashiyoryo 
LEFT JOIN m_code A ON 
'BIHSYB' = A.cdsyu AND
f_sonotashiyoryo.bihsyb =  A.cd
ORDER BY 使用日