-- 分割部屋設定の更新。現行 bnkHeyaMstUpdate（登録年月日・最終更新日も入力欄の値を書く）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_bunkatuheya SET buncd01 = :buncd01, buncd02 = :buncd02, buncd03 = :buncd03, buncd04 = :buncd04, buncd05 = :buncd05, buncd06 = :buncd06, buncd07 = :buncd07, buncd08 = :buncd08, buncd09 = :buncd09, buncd10 = :buncd10, buncd11 = :buncd11, buncd12 = :buncd12, buncd13 = :buncd13, buncd14 = :buncd14, buncd15 = :buncd15, buncd16 = :buncd16, buncd17 = :buncd17, buncd18 = :buncd18, buncd19 = :buncd19, buncd20 = :buncd20, buncd21 = :buncd21, buncd22 = :buncd22, buncd23 = :buncd23, buncd24 = :buncd24, buncd25 = :buncd25, buncd26 = :buncd26, buncd27 = :buncd27, buncd28 = :buncd28, buncd29 = :buncd29, buncd30 = :buncd30,
  biko = :biko, entymd = :entymd, rewymd = :rewymd
WHERE sisecd = :sisecd AND heyacd = :heyacd
