-- 顧客に預り金の残りがあるか。現行 FuncAzukinDataGet（顧客CD を文字列で埋め込んでいたのをバインドに）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT ynendo FROM f_yoyakukyotu
LEFT JOIN f_seikyu ON f_yoyakukyotu.ynendo = f_seikyu.snendo AND f_yoyakukyotu.yrenbn = f_seikyu.srenbn
WHERE f_yoyakukyotu.moyonm = '預り金' AND f_yoyakukyotu.kokcd = :kokcd AND f_seikyu.azuzan > 0
