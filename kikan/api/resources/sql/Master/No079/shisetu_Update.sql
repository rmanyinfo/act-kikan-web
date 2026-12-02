-- 施設基本情報の更新。現行 btnBupdate_Click（最終更新日はシステム日付。2018.01.31[017]）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_shisetu SET sisenm = :sisenm, post = :post, addr1 = :addr1, tel = :tel, entymd = :entymd, rewymd = :rewymd
 WHERE sisecd = :sisecd
