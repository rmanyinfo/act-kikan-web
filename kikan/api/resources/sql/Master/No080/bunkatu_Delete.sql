-- 部屋を消したとき、分割部屋設定も消す。現行 clsMaster.bnkHeyaMstDelete
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_bunkatuheya WHERE sisecd = :sisecd AND heyacd = :heyacd
