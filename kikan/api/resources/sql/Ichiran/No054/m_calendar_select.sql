-- 現行リソース m_calendar_select.sql をそのまま写した。2026-12-04 古屋さん依頼「集計：No.54 施設別稼働率集計情報」
SELECT distinct taiym/100 as 年度
  FROM m_calendar
  order by 年度;
