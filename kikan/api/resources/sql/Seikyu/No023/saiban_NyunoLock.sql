-- 入金番号の採番（現行 FuncNyukinSaibanShori：m_saibankanri の NYUNO）。トランザクションの中で読み、同時の登録は待たせる
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
SELECT newno, maxno, siyouy FROM m_saibankanri WHERE saisyu = 'NYUNO' FOR UPDATE
