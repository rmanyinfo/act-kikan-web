-- コンボの候補（「*」で始まる名前を除く。現行 m_code_TantoComboInit・YusenComboInit・SaiJiNComboInit・RyuuiComboInit）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT cd, nihong, suuji FROM m_code WHERE cdsyu = :cdsyu AND nihong NOT LIKE '*%' ORDER BY cd
