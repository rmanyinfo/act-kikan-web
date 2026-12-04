-- 結合した部屋（現行 Resources\m_bunkatuheya_read2.sql）。分割部屋 1〜30 の条件は呼ぶ側で足す（現行の @ADDSQL。値はバインド）
-- 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約の結合）
SELECT a.heyacd AS ketuheyacd, b.heyanm AS ketuheyanm
FROM m_bunkatuheya AS a
LEFT JOIN m_heya AS b ON a.sisecd = b.sisecd AND a.heyacd = b.heyacd
WHERE a.sisecd = :sisecd
