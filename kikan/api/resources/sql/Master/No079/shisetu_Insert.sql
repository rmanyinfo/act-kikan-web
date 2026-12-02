-- 施設基本情報の新規登録。現行 btnBaddnew_Click（clsDbs.addnewData）。休館情報はすべて 0
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO m_shisetu (sisecd, sisenm, post, addr1, tel,
  kyubs11, kyube11, kyubs21, kyube21, kyubw11, kyubw21, kyubw31, kyubw41, kyubw51, kyubd11, kyubd21, tekib1,
  kyubs12, kyube12, kyubs22, kyube22, kyubw12, kyubw22, kyubw32, kyubw42, kyubw52, kyubd12, kyubd22, tekib2,
  entymd, rewymd)
VALUES (:sisecd, :sisenm, :post, :addr1, :tel,
  0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
  0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
  :entymd, :rewymd)
