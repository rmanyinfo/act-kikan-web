-- 採番の最終値を読む（予約番号・入金番号の見込み。現行 FuncYoyakuSaibanShori・FuncNyukinSaibanShori は読むだけ）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
SELECT newno, maxno, siyouy FROM m_saibankanri WHERE saisyu = :saisyu
