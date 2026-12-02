-- 伝票番号の採番管理（入金番号・領収書番号・予約番号・指令番号）。現行 saibanNendoKoushin の saibanKanriRead（1種類ずつ読んでいた）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT saisyu, siyouy, newno FROM m_saibankanri WHERE saisyu IN ('NYUNO', 'RYONO', 'YOYANO', 'SIRENO') ORDER BY saisyu
