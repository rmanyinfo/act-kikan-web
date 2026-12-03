-- 現行リソース m_calendar_select.sql を写した。そのまま写した。2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」
SELECT distinct taiym/100 as 年度
  FROM m_calendar
  order by 年度;
