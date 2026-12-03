-- 部屋の時間区分（現行 f_henkoRead の CASE と同じ。画面の一覧から「変更後」を作るときに使う）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT CASE when b.timkbn = 1 Then '12:00' ELSE '12:30' END AS 時間区分 FROM (SELECT 1) AS x LEFT JOIN m_heya AS b ON b.sisecd = :sisecd AND b.heyacd = :heyacd LIMIT 1
