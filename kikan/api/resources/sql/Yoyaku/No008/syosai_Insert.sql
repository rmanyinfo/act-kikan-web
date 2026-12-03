-- 作業用の予約詳細を予約詳細に書く（現行 SyosaiDispTouroku の INSERT INTO f_yoyakusyosai）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
INSERT INTO f_yoyakusyosai (ynendo, yrenbn, yoyeda, siyoub, youbcd, siyouh1, siyouh2, statim, endtim, sisecd, heyacd, entymd,
  ryoh1, ryoh2, ryoh3, enchoa, enchob, kihonr, akihon, pkihon, nkihon, skijyr, akijun, pkijun, nkijun, schokr, atanka, ptanka, ntanka,
  junbih, rihah1, rihah2, honh1, honh2, tekyoh, sueokih, kyukbn, kyurit, gokeir, genmcd, genmri, zei1, zei2, otoflg)
VALUES (:ynendo, :yrenbn, :yoyeda, :siyoub, :youbcd, :siyouh1, :siyouh2, :statim, :endtim, :sisecd, :heyacd, :entymd,
  :ryoh1, :ryoh2, :ryoh3, :enchoa, :enchob, :kihonr, :akihon, :pkihon, :nkihon, :skijyr, :akijun, :pkijun, :nkijun, :schokr, :atanka, :ptanka, :ntanka,
  :junbih, :rihah1, :rihah2, :honh1, :honh2, :tekyoh, :sueokih, :kyukbn, :kyurit, :gokeir, :genmcd, :genmri, :zei1, :zei2, :otoflg)
