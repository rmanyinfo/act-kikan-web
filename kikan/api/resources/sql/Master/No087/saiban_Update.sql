-- 年度更新。現行 saibanKanriUpdate（clsDbs.updateData で SQL を文字列で作っていた）。更新日（rewymd）は現行も書かない
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_saibankanri SET siyouy = :siyouy, newno = :newno
 WHERE saisyu = 'NYUNO' OR saisyu = 'RYONO' OR saisyu = 'SIRENO' OR saisyu = 'YOYANO'
