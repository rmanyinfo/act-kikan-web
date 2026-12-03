-- f_nyukin_ReadCount（入金日計表の総ページ数を数えるときに足す行数＝その日の入金方法・口座の組の数）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
-- 現行は nyuymd = '@NYUYMD'（入金確定日を入れている。入金日と比べるのは現行どおり）
select distinct 
  nyuho,nyukoz
FROM f_nyukin
WHERE 
  nyuymd = :nyuymd
