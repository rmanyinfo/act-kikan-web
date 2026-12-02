-- 採番の最終値（トランザクションの中で FOR UPDATE。同時の登録は待たせる）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
SELECT newno, maxno, siyouy FROM m_saibankanri WHERE saisyu = :saisyu FOR UPDATE
