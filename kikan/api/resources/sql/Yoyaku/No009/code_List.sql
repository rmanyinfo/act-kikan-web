-- No.9 サポートサービス入力：コードの一覧（提携企業 TKIGYO、発注書備考 SHBIKO・確認書備考 SKBIKO。現行 GetCodeList2・m_code_SSBikoInit）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu ORDER BY cd
