-- 現行 f_yoyakusyosaiDAO.Yoyakujyokyo_Update2／Update4（＊部屋の前後延長の印）の SQL。現行は値を文字で埋め込んでいたが、Web版はバインドで渡す
-- 「X.buncd01 = 値 or … or X.buncd30 = 値」は「値 IN (X.buncd01, …, X.buncd30)」と同じ結果なのでまとめた
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
-- Update4 の1本目：同じ予約・使用日・施設で、延長がある＊部屋の詳細
SELECT e.heyacd, e.heyacd2, e.eheyacd, A.enchob, A.enchoa, A.ryoh1, A.ryoh2 FROM f_yoyakusyosai AS A
RIGHT JOIN m_eheya AS e ON e.sisecd = A.sisecd AND e.eheyacd = A.heyacd
WHERE A.ynendo = :ynendo AND A.yrenbn = :yrenbn AND A.siyoub = :siyoub AND
  A.sisecd = :sisecd AND (A.enchob <> 0 OR A.enchoa <> 0) AND A.torflg = 0
