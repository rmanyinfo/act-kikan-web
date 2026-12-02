-- 運用条件マスタの読込。現行 unyoJyokenMstRead（SELECT * FROM m_unyojyoken。先頭の1行を使う）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_unyojyoken ORDER BY recno LIMIT 1
