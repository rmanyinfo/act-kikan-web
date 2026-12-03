-- 作業用の予約詳細の追加（現行 btnNew_Click の INSERT INTO w_yoyakusyosai。分割部屋は税率を入れない＝0）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
INSERT INTO w_yoyakusyosai (sdhms, opeid, ynendo, yrenbn, yoyeda, siyoub, youbcd, siyouh1, siyouh2, statim, endtim, sisecd, heyacd, entymd,
  ryoh1, ryoh2, ryoh3, enchoa, enchob, kihonr, akihon, pkihon, nkihon, skijyr, akijun, pkijun, nkijun, schokr, atanka, ptanka, ntanka,
  junbih, rihah1, rihah2, honh1, honh2, tekyoh, sueokih, kyukbn, kyurit, gokeir, genmcd, genmri, zei1, zei2)
VALUES (:sdhms, :opeid, :ynendo, :yrenbn, :yoyeda, :siyoub, :youbcd, :siyouh1, :siyouh2, :statim, :endtim, :sisecd, :heyacd, :entymd,
  :ryoh1, :ryoh2, :ryoh3, :enchoa, :enchob, :kihonr, :akihon, :pkihon, :nkihon, :skijyr, :akijun, :pkijun, :nkijun, :schokr, :atanka, :ptanka, :ntanka,
  :junbih, :rihah1, :rihah2, :honh1, :honh2, :tekyoh, :sueokih, :kyukbn, :kyurit, :gokeir, :genmcd, :genmri, :zei1, :zei2)
