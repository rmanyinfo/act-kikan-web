-- 照合用：予約詳細のうち、使用料を計算して保存したもの（取消・キャンセル待ちでない、時間帯あり）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT s.*, k.dankai, k.saiji, k.mokucd FROM f_yoyakusyosai s
INNER JOIN f_yoyakukyotu k ON k.ynendo = s.ynendo AND k.yrenbn = s.yrenbn
WHERE s.rewymd BETWEEN :from AND :to AND s.torflg <> 2 AND s.kyaflg <> 1 AND s.siyouh1 <> ''
ORDER BY s.ynendo, s.yrenbn, s.yoyeda
