-- 顧客（現行 m_kokyakuDAO.ReadKokyaku → m_kokyaku_Read.sql。使う列だけ）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT kokcd, kokkj, renkj_1, renkj_2, renkj_3, renkj_4, renkj_5 FROM m_kokyaku WHERE kokcd = :kokcd
