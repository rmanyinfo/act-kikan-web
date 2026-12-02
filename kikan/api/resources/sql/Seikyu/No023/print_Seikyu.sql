-- 請求書用の請求（現行 ReadSeikyuJhoho.sql を LoadDataTable の「請求番号 = '…'」で絞ったもの）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT * FROM (
SELECT 
  overlay(overlay(Trim(to_char(f_seikyu.seikyb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 請求日,
  Trim(to_char(f_seikyu.snendo,'00')) || Trim(to_char(f_seikyu.srenbn, '00000')) || '-' || Trim(to_char(f_seikyu.seieda,'00')) AS "請求番号",
  f_seikyu.seisyu AS 請求種類,
  CASE WHEN f_seikyu.seisyu = '3' THEN '３割'
       WHEN f_seikyu.seisyu = '7' THEN '７割'
       WHEN f_seikyu.seisyu = 'Z' THEN '全額'
       WHEN f_seikyu.seisyu = 'S' THEN '精算'
       ELSE ''
       END 請求種類名称,
  f_seikyu.seikbn AS 請求区分,
  f_seikyu.bunkbn AS 分割区分,
  f_seikyu.bunkok AS 分割先顧客コード,
  f_yoyakukyotu.kokcd AS 顧客コード,
  f_yoyakukyotu.daikj AS 予約代表者名,
  m_kokyaku.daikj AS 顧客代表者名,
  f_seikyu.seikj AS 請求者名漢字,
  f_seikyu.seipst AS 請求先郵便番号,
  f_seikyu.addr1 || ' ' || f_seikyu.addr2 || ' ' || f_seikyu.addr3 AS 住所,
  f_seikyu.addr4 AS 住所方書,
  f_seikyu.seigaku AS 請求額,
  f_seikyu.bunsei AS 今回分割先請求額,
  f_seikyu.kabusk AS 過不足額,
  f_seikyu.gokeis AS 合計請求額,
  Trim(to_char(f_yoyakukyotu.ynendo,'00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号,
  f_yoyakukyotu.moyonm AS 催物名称,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用開始日,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用終了日,
  overlay(overlay(Trim(to_char(f_seikyu.nouki, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 納期,
  f_seikyu.sisetr AS 施設使用料,
  f_seikyu.syosir AS 諸室使用料,
  f_seikyu.bihinr AS 備品使用料,
  f_seikyu.reir AS 冷暖房使用料,
  f_seikyu.sonotr AS その他使用料,
  f_seikyu.sonots AS その他使用料S,
  f_seikyu.cyusyar AS 駐車場使用料,
  f_seikyu.ssryo AS サポートサービス料,
  f_seikyu.gokeir AS 使用料合計,
  f_seikyu.nougak AS 納入済額,
  f_seikyu.mchosgk AS 特別割引,
  f_seikyu.kchosgk AS 特別加算,

    f_yoyakukyotu.skijyr AS skijyr,
		f_yoyakukyotu.schokr AS schokr,
			f_yoyakukyotu.penar AS penar,
				f_yoyakukyotu.warikin AS warikin,
					f_yoyakukyotu.sschosgk AS sschosgk,

	f_yoyakukyotu.syosir AS syosir,
		f_yoyakukyotu.syoencho AS syoencho,
			f_yoyakukyotu.syochosgk AS syochosgk,

	f_yoyakukyotu.bihinr AS bihinr,
		f_yoyakukyotu.bichosgk AS bichosgk,
	f_yoyakukyotu.denkir AS denkir,
		f_yoyakukyotu.suidor AS suidor,

	f_yoyakukyotu.zachosgk AS zachosgk,

	f_yoyakukyotu.ssryo AS ssryo,
	f_yoyakukyotu.sftng AS sftnflg,
	f_yoyakukyotu.sftng AS sftng,
	f_seikyu.syozei AS 内消費税額

FROM
  f_seikyu
LEFT JOIN
  f_yoyakukyotu ON f_seikyu.snendo = f_yoyakukyotu.ynendo AND 
                   f_seikyu.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN
  m_kokyaku ON f_seikyu.bunkok = m_kokyaku.kokcd
) AS t WHERE 請求番号 = :seino
