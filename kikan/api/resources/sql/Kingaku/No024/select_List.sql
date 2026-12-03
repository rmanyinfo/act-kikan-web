-- 入金一覧（現行 f_sonotashiyoryo_select.sql ＋ setdgvSelect の条件）。登録通番ごとにまとめる
--   現行の条件は「siyoub = 入金日 Or ( 前日 AND 未確定 ) And basyo = 'A'」の形で、AND が先に結び付く（前日未確定表示のときは、
--   入金日の分は場所で絞られない）。その結び付きのまま写した。
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT
 f_sonotashiyoryo.snendo as 年度,
 f_sonotashiyoryo.srenbn as 連番,
 f_sonotashiyoryo.seieda as 枝番,
 f_sonotashiyoryo.entno as 登録通番,
 f_sonotashiyoryo.kakflg as 処理フラグ,
 f_sonotashiyoryo.kakymd as 確定日,
 f_sonotashiyoryo.ryosyu as 領収書発行フラグ,
 f_sonotashiyoryo.ryono as 領収書番号,
 f_sonotashiyoryo.ryoeda as 領収書枝番,
 f_sonotashiyoryo.basyo as 入金場所,
 f_sonotashiyoryo.kokcd as 顧客コード,
 f_sonotashiyoryo.kokkj as 顧客名称,
 sum(f_sonotashiyoryo.siryo) as 金額,
 (case when f_sonotashiyoryo.kakflg = '0' then '処理前'
       when f_sonotashiyoryo.kakflg = '1' then '処理中'
       when f_sonotashiyoryo.kakflg = '2' then '確定済'
       else '確定取消' end) as 状態,
 (case when f_sonotashiyoryo.siyoub = :sdate then '*'
       else '' end ) as 前日未確定
FROM
 f_sonotashiyoryo
GROUP BY
 f_sonotashiyoryo.snendo, f_sonotashiyoryo.srenbn, f_sonotashiyoryo.seieda, f_sonotashiyoryo.entno, f_sonotashiyoryo.kakflg,
 f_sonotashiyoryo.kakymd, f_sonotashiyoryo.ryosyu, f_sonotashiyoryo.ryono, f_sonotashiyoryo.ryoeda, f_sonotashiyoryo.basyo,
 f_sonotashiyoryo.siyoub, f_sonotashiyoryo.kokcd, f_sonotashiyoryo.kokkj
HAVING ( :mika = 0 AND siyoub = :siyoub AND ( :basyo = '' OR basyo = :basyo2 ) )
    OR ( :mika2 = 1 AND ( siyoub = :siyoub2 OR ( siyoub = :sdate2 AND ( kakflg = 0 OR kakflg = 1 OR kakflg = 3 ) AND ( :basyo3 = '' OR basyo = :basyo4 ) ) ) )
