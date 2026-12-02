-- 予約をほかの人が編集中か。現行 f_dispchkDAO.FuncDispchkOtherEditNameGet
-- Web版は、古い印（:cutoff より前）はないものとして扱う（確認事項 18 のおすすめ A。仮）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT loginname FROM f_dispchk
WHERE yoybn = :yoybn AND (entymd::bigint * 1000000 + enttim) >= :cutoff
ORDER BY entymd, enttim
