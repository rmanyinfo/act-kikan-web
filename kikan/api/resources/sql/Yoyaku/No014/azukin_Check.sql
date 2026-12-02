-- 預り金の残り（現行 FormKokyakuTouroku.vb chkAzuzan の SQL。あれば「返金予定」、なければ「なし」）
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT ynendo FROM f_yoyakukyotu
LEFT JOIN f_seikyu ON f_yoyakukyotu.ynendo = f_seikyu.snendo AND f_yoyakukyotu.yrenbn = f_seikyu.srenbn
WHERE f_yoyakukyotu.moyonm = '預り金' AND f_yoyakukyotu.kokcd = :kokcd AND f_seikyu.azuzan > 0
