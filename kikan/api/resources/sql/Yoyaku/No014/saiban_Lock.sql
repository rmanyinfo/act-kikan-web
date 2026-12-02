-- 採番管理の読込（登録のとき、トランザクションの中で）。現行 m_saibankanri_Read.sql と同じ行を読む。
-- 現行は Serializable のトランザクションで読んでいた。Web版は同時に登録されたときに確実に待つよう FOR UPDATE を付ける
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT newno FROM m_saibankanri WHERE saisyu = :saisyu FOR UPDATE
