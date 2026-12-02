-- 休館情報の更新。現行 btnKupdate_Click（最終更新日は書かない）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_shisetu SET
  kyubs11 = :kyubs11, kyube11 = :kyube11, kyubs21 = :kyubs21, kyube21 = :kyube21,
  kyubw11 = :kyubw11, kyubw21 = :kyubw21, kyubw31 = :kyubw31, kyubw41 = :kyubw41, kyubw51 = :kyubw51,
  kyubd11 = :kyubd11, kyubd21 = :kyubd21, tekib1 = :tekib1,
  kyubs12 = :kyubs12, kyube12 = :kyube12, kyubs22 = :kyubs22, kyube22 = :kyube22,
  kyubw12 = :kyubw12, kyubw22 = :kyubw22, kyubw32 = :kyubw32, kyubw42 = :kyubw42, kyubw52 = :kyubw52,
  kyubd12 = :kyubd12, kyubd22 = :kyubd22, tekib2 = :tekib2
 WHERE sisecd = :sisecd
