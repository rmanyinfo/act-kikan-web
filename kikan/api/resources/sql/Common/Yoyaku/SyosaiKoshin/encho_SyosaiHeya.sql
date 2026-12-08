-- 現行 f_yoyakusyosaiDAO.Yoyakujyokyo_Update2／Update4（＊部屋の前後延長の印）の SQL。現行は値を文字で埋め込んでいたが、Web版はバインドで渡す
-- 「X.buncd01 = 値 or … or X.buncd30 = 値」は「値 IN (X.buncd01, …, X.buncd30)」と同じ結果なのでまとめた
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
-- Update2 の3本目：元部屋そのものの、同じ予約の詳細（使用日は見ない。現行どおり）
SELECT A.enchob, A.enchoa, A.ryoh1, A.ryoh2 FROM f_yoyakusyosai AS A
WHERE A.ynendo = :ynendo AND A.yrenbn = :yrenbn AND A.sisecd = :sisecd AND A.heyacd = :hecd AND A.torflg = 0
