-- 現行 f_yoyakusyosaiDAO.Yoyakujyokyo_Update2／Update4（＊部屋の前後延長の印）の SQL。現行は値を文字で埋め込んでいたが、Web版はバインドで渡す
-- 「X.buncd01 = 値 or … or X.buncd30 = 値」は「値 IN (X.buncd01, …, X.buncd30)」と同じ結果なのでまとめた
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
-- Update2 の1本目：＊部屋（m_eheya の eheyacd）に掛かる部屋の予約状況のうち、延長の印があるもの
SELECT J.taiymd, e.sisecd, e.heyacd, e.eheyacd, J.men1, J.aen1, J.men2, J.aen2, J.men3, J.aen3
FROM m_eheya AS e RIGHT JOIN f_yoyakujyokyo AS J ON
  J.sisecd = e.sisecd AND J.heyacd = e.eheyacd AND J.taiymd = :taiymd AND
  (J.men1 = 1 OR J.aen1 = 1 OR J.men2 = 1 OR J.aen2 = 1 OR J.men3 = 1 OR J.aen3 = 1)
WHERE e.sisecd = :sisecd AND e.eheyacd = :eheyacd
