-- 施設マスタの1件（一覧の「選択」）。現行 clsMaster.shisetuMstRead（WHERE sisecd = '…' を文字列で作っていた）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_shisetu WHERE sisecd = :sisecd
