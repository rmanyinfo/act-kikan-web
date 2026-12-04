-- 台帳メモ（1 部屋の期間）。現行は日・時間帯ごとに f_memoDAO.ReadMemo で 1 件ずつ読んでいた。読む行は同じ
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT taiymd, tkbn, updtim, updcd, memosyu1, memosyu2, memosyu3 FROM f_memo
WHERE taiymd >= :staiymd AND taiymd <= :etaiymd AND sisecd = :sisecd AND heyacd = :heyacd
