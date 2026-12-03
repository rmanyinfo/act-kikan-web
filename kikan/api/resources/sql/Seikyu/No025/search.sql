-- 請求データ検索（現行 FormSeikyuKensaku.searchSql。LoadDataTable で「SELECT * FROM (この SQL) AS Q WHERE …」として読む）
-- WHERE・並びはリポジトリで足す（値はすべてバインド）
-- 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
SELECT * FROM (
SELECT
 trim(to_char(f_seikyu.snendo,'00')) || trim(to_char(f_seikyu.srenbn,'00000')) ||  trim(to_char(f_seikyu.seieda,'00')) AS 予約番号,
 trim(to_char(f_seikyu.snendo,'00')) || trim(to_char(f_seikyu.srenbn,'00000')) || '-' || trim(to_char(f_seikyu.seieda,'00')) AS 請求番号,
 f_seikyu.seikj AS 顧客名称,
 f_yoyakukyotu.endymd AS 利用終了日,
 (case when f_seikyu.seisyu = 'Z' then '全額' when f_seikyu.seisyu = 'S' then '精算' when f_seikyu.seisyu = 'C' then '市負担' when f_seikyu.seisyu = '3' then '３割' else '７割' end)  AS 種類,
 f_seikyu.seikn AS コキャクメイショウ,
 f_seikyu.gokeis AS 請求金額,
 f_seikyu.seikyb AS 請求日,
 f_seikyu.nouki AS 納期,
 f_nyukin_ext.nyuymd AS 最新入金日,
 f_seikyu.gokein AS 入金額,
 f_seikyu.gokeis - f_seikyu.gokein AS 残高,
 f_yoyakukyotu.moyonm AS 催物名称,
 (case when f_seikyu.nyusta = '0' then '未納' when f_seikyu.nyusta = '1' then '一部' when f_seikyu.nyusta = '2' then '過納' else '完納' end)  AS 状態,
 f_seikyu.hakosu AS 発行数
FROM f_seikyu
LEFT JOIN f_yoyakukyotu
ON f_yoyakukyotu.ynendo = f_seikyu.snendo
AND f_yoyakukyotu.yrenbn = f_seikyu.srenbn
LEFT JOIN f_yoyakusyosai
ON f_yoyakusyosai.ynendo = f_seikyu.snendo
AND f_yoyakusyosai.yrenbn = f_seikyu.srenbn
AND f_yoyakusyosai.yoyeda = 1
LEFT JOIN( SELECT
	MAX(nyuymd) AS nyuymd,snendo,srenbn,seieda
	FROM f_nyukin
	 GROUP BY snendo,srenbn,seieda) AS f_nyukin_ext
ON f_nyukin_ext.snendo = f_seikyu.snendo
AND f_nyukin_ext.srenbn = f_seikyu.srenbn
AND f_nyukin_ext.seieda = f_seikyu.seieda
) AS Q
