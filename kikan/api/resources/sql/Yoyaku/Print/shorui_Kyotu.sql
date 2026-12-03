-- 帳票（申込書・確認書・変更確認書・仮予約確認書・事業計画書）の予約共通（現行 f_yoyaku_Read。予約番号は文字でつないでいたのを ynendo・yrenbn で絞る）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 終了日, 
  f_yoyakukyotu.ninzu AS 使用人数,
  f_yoyakukyotu.sisecd1 AS 施設コード1,
  f_yoyakukyotu.sisecd2 AS 施設コード2,
  f_yoyakukyotu.sisecd3 AS 施設コード3,
  f_yoyakukyotu.sisecd4 AS 施設コード4,
  f_yoyakukyotu.sisecd5 AS 施設コード5,
  f_yoyakukyotu.saiji AS 催事規模,
  f_yoyakukyotu.dankai AS 予約段階コード,
  dankai.nihong AS 予約段階,
  f_yoyakukyotu.moyonm AS 催物名,
  f_yoyakukyotu.mokucd AS 目的コード,
  f_yoyakukyotu.koukai AS 公開可否,
  f_yoyakukyotu.telkbn AS 電話料徴収区分,
  f_yoyakukyotu.kokcd AS 顧客コード,
  f_yoyakukyotu.kokkj AS 顧客名,
  f_yoyakukyotu.kokkn AS 顧客名カナ,
  f_yoyakukyotu.kokpst AS 郵便番号,
  f_yoyakukyotu.addr1 AS 県,
  f_yoyakukyotu.addr2 AS 市区,
  f_yoyakukyotu.addr3 AS 町村番地,
  f_yoyakukyotu.addr4 AS 方書,
  f_yoyakukyotu.daikj AS 代表者名,
  f_yoyakukyotu.daikn AS 代表者名カナ,
  f_yoyakukyotu.daiyak AS 役職,
  f_yoyakukyotu.renkj AS 連絡者名,
  f_yoyakukyotu.renkn AS 連絡者名カナ,
  f_yoyakukyotu.rensyo AS 所属,
  f_yoyakukyotu.rentel AS 電話番号,
  f_yoyakukyotu.renfax AS FAX番号,
  f_yoyakukyotu.renkei AS 携帯番号,
  f_yoyakukyotu.mail1 AS メールアドレス1,
  f_yoyakukyotu.mail2 AS メールアドレス2,
  f_yoyakukyotu.kyosai AS 共催者コード,
  f_yoyakukyotu.genmcd AS 減免理由コード,
  genmen.nihong AS 減免理由,
  f_yoyakukyotu.genmri AS 減免率,
  f_yoyakukyotu.kounou AS 後納区分,
  f_yoyakukyotu.tantcd1 AS 担当者コード1,
  f_yoyakukyotu.tantcd2 AS 担当者コード2,
  f_yoyakukyotu.seichg AS 請求変更区分,
  f_yoyakukyotu.seibun AS 請求分割区分,
  f_yoyakukyotu.seiinf AS 請求状態コード,
  seisyu.nihong AS 請求状態,
  f_yoyakukyotu.nyukin AS 入金金額,
  f_yoyakukyotu.skijyr AS 施設基準料,
  f_yoyakukyotu.schokr AS 施設超過料,
  f_yoyakukyotu.syosir AS 諸室使用料,
  f_yoyakukyotu.bihinr AS 備品使用料,
  f_yoyakukyotu.reir AS 冷暖房使用料,
  f_yoyakukyotu.denkir AS 電気使用料,
  f_yoyakukyotu.suidor AS 水道使用料,
  f_yoyakukyotu.telr AS 電話使用料,
  f_yoyakukyotu.skijyr AS 空調使用料,
  f_yoyakukyotu.penar AS ペナルティ料,
  f_yoyakukyotu.zatur AS 雑収入,
  f_yoyakukyotu.cyusyar AS 駐車場使用料,
  f_yoyakukyotu.gokeir AS 合計使用料,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.yoyakb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 予約年月日,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.jigyob, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 事業計画書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.sinseb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 許可申請書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kyokab, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用許可書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.chgsib, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 変更申請書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.chgkyb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 変更許可書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.karitb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 仮取消日,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.torib, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 許可取消日,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.mitub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 見積書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kypymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 仮予約確認書,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kysymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 仮予約締日,
  f_yoyakukyotu.torflg AS 取消フラグ,
  f_yoyakukyotu.sinkbn AS 申請書有無区分,
  f_yoyakukyotu.biko1 AS 備考1,
  f_yoyakukyotu.biko2 AS 備考2,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kaikin, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 解禁日,
  f_yoyakukyotu.kakflg AS 収入確定,
  *
FROM
  f_yoyakukyotu
LEFT JOIN
  m_kokyaku ON
  f_yoyakukyotu.kyosai = m_kokyaku.kokcd
LEFT JOIN
  m_code as dankai ON
  f_yoyakukyotu.dankai = dankai.cd AND 
  dankai.cdsyu = 'DANKAI'
LEFT JOIN
  m_code as genmen ON
  f_yoyakukyotu.genmcd = to_number(genmen.cd,'0000000') AND 
  genmen.cdsyu = 'GENMCD'
LEFT JOIN
  m_code as seisyu ON
  f_yoyakukyotu.seiinf = seisyu.cd AND 
  seisyu.cdsyu = 'SEISYU'
WHERE f_yoyakukyotu.ynendo = :yn AND f_yoyakukyotu.yrenbn = :yr
