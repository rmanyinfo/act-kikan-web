-- 現行 FormShisetuKadoritu_Load の CREATE TEMPORARY TABLE tmp_tenjicnt12 AS の SELECT をそのまま写した（Web版は一時テーブルを作らず WITH で使う）。2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」
SELECT TAIYM , TAIYMD, max(DANKAI1) as DANKAI1,max(DANKAI2) as DANKAI2,max(DANKAI3) as DANKAI3  FROM tmp_tenjicnt11    Group by TAIYM, TAIYMD   order by TAIYM, TAIYMD
