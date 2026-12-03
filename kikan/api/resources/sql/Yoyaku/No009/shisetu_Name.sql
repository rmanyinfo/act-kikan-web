-- No.9 サポートサービス入力：施設名（現行 kensakuShisetu）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT sisenm FROM m_shisetu WHERE sisecd = :sisecd LIMIT 1
