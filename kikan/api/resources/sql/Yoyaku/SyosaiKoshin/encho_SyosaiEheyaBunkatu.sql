-- 現行 f_yoyakusyosaiDAO.Yoyakujyokyo_Update2／Update4（＊部屋の前後延長の印）の SQL。現行は値を文字で埋め込んでいたが、Web版はバインドで渡す
-- 「X.buncd01 = 値 or … or X.buncd30 = 値」は「値 IN (X.buncd01, …, X.buncd30)」と同じ結果なのでまとめた
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
-- Update2（＊部屋に延長の印が無いとき）の1本目：＊部屋 :hecd に掛かる部屋を含む分割部屋の、同じ予約・同じ使用日の詳細
SELECT e.heyacd, A.enchob, A.enchoa, A.ryoh1, A.ryoh2 FROM f_yoyakusyosai AS A
RIGHT JOIN m_eheya AS e ON e.sisecd = :sisecd AND e.eheyacd = :hecd
LEFT JOIN m_bunkatuheya AS X ON (X.sisecd = e.sisecd AND e.heyacd IN (X.buncd01, X.buncd02, X.buncd03, X.buncd04, X.buncd05, X.buncd06, X.buncd07, X.buncd08, X.buncd09, X.buncd10, X.buncd11, X.buncd12, X.buncd13, X.buncd14, X.buncd15, X.buncd16, X.buncd17, X.buncd18, X.buncd19, X.buncd20, X.buncd21, X.buncd22, X.buncd23, X.buncd24, X.buncd25, X.buncd26, X.buncd27, X.buncd28, X.buncd29, X.buncd30))
WHERE A.ynendo = :ynendo AND A.yrenbn = :yrenbn AND A.sisecd = X.sisecd AND A.heyacd = X.heyacd AND A.torflg = 0 AND A.siyoub = :siyoub
