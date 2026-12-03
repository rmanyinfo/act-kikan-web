-- maeuke_nyuget（入金確定日の入金（前受金・未収金）。@NYUYMD）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
SELECT DISTINCT 
  False as 選択,
  CASE WHEN f_nyukin.kakflg = 0 THEN '処理前' 
       WHEN f_nyukin.kakflg = 1 THEN '処理中' 
	   WHEN f_nyukin.kakflg = 2 THEN '確定済' 
       ELSE '確定取消' END 状態,
  CASE WHEN f_yoyakukyotu.gyocd != 12 THEN 0 
       ELSE 1 END 顧客種別CD,
  CASE WHEN f_yoyakukyotu.gyocd != 12 THEN '一般のみ' 
       ELSE '財団のみ' END 顧客種別,
  Trim(to_char(f_nyukin.nnendo, '00')) || Trim(to_char(f_nyukin.nrenbn, '000000')) AS 入金番号,
  overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 入金日,
  CASE WHEN f_nyukin.syorib = 0 THEN ''
       ELSE overlay(overlay(Trim(to_char(f_nyukin.syorib, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) END 入金処理日,
  Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) || '-' || Trim(to_char(f_nyukin.seieda,'00')) AS 請求書番号,
  f_nyukin.nyuho AS 入金方法CD,
  CASE WHEN f_nyukin.nyuho = 0 THEN '現金' 
       WHEN f_nyukin.nyuho = 1 THEN '振込' 
       ELSE '他' END 入金方法,
  CASE WHEN f_nyukin.nyuho = 1 THEN f_nyukin.nyukoz END 入金先口座,
  CASE WHEN f_nyukin.nyuho = 1 THEN m_code_kouza.nihong END 口座,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 利用終了日,
  f_yoyakukyotu.kokcd AS 顧客コード,
  CASE WHEN f_seikyu.seikj != '' THEN f_seikyu.seikj 
       ELSE '*' || f_seikyu_rireki.seikj END 顧客名,
  f_nyukin.gokkin AS 合計,

  CASE WHEN f_seikyu.seisyu = 'S' or f_seikyu_rireki.seisyu = 'S' THEN
--請求種別が'S'の時
		CASE WHEN f_seikyu.seikj != '' THEN 
--請求が削除されていない時、f_seikyuを参照する
				CASE WHEN f_nyukin.gokkin >= 0 THEN 
--gokkinが0以上（0含む）の時
						CASE WHEN f_nyukin.gokkin = f_seikyu.gokeis THEN 
--gokkinとgokeisが同じ時
								CASE WHEN f_nyukin.gokkin >= f_seikyu.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu.ssryo ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
--kakymdがendymdより小さい時（前受金扱い）
										CASE WHEN f_nyukin.sazukin = 0 THEN
--f_nyukinにsnend,srenbn,seiedaが全て同じで、gokkin＜0のものがあるか確認
												CASE WHEN COALESCE(n3.count,0) <> 0 THEN
--ある場合、f_seikyuのssryoを比較する
														CASE WHEN f_seikyu.ssryo = 0
--f_seikyu.ssryo = 0の場合、前受金をそのまま出力
															THEN f_nyukin.gokkin - f_nyukin.azukin
--f_seikyu.ssryo = 0でない場合
															ELSE 
--f_nyukin.zandakとf_seikyu.ssryoを比較する
																CASE WHEN f_nyukin.zandak >= f_seikyu.ssryo
--f_nyukin.zandak>=f_seikyu.ssryoの時、前受金をそのまま出力
																	THEN f_nyukin.gokkin - f_nyukin.azukin
--f_nyukin.zandak<f_seikyu.ssryoの時、前受金または未収金からサポート預り金を減算する
																	ELSE f_nyukin.gokkin - f_nyukin.azukin - ( f_seikyu.ssryo - f_nyukin.zandak )
																END
														END
--ない場合、前受金をそのまま出力
													ELSE f_nyukin.gokkin - f_nyukin.azukin
												END
--sazukinが0でない場合、gokkinからsazukin（とazukin）を引いて出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.sazukin ,0) 
										END
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 0 
								END
						END
					ELSE 
--gokkinが0以下の時
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu.gokeis THEN
--gokkin（*-1）とgokeisが同じ時
								CASE WHEN f_nyukin.gokkin * (-1) >= f_seikyu.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu.ssryo ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
--kakymdがendymdより小さい時（前受金扱い）
										CASE WHEN COALESCE(n1.sazukin ,0) = 0 
--sazukinが0の場合、gokkinからazukinを引いてそのまま出力
											THEN f_nyukin.gokkin - f_nyukin.azukin
--sazukinが0でない場合、gokkinからsazukin（とazukin）を加算して出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(n1.sazukin ,0) 
										END
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 0 
								END
						END 
				END
			ELSE 
--請求が削除されている時、f_seikyu_rirekiを参照する
				CASE WHEN f_nyukin.gokkin >= 0 THEN 
--gokkinが0以上（0含む）の時
						CASE WHEN f_nyukin.gokkin = f_seikyu_rireki.gokeis THEN 
--gokkinとgokeisが同じ時
								CASE WHEN f_nyukin.gokkin >= f_seikyu_rireki.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu_rireki.ssryo ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
--kakymdがendymdより小さい時（前受金扱い）
										CASE WHEN f_nyukin.sazukin = 0 THEN
--f_nyukinにsnend,srenbn,seiedaが全て同じで、gokkin＜0のものがあるか確認
												CASE WHEN COALESCE(n3.count,0) <> 0 THEN
--ある場合、f_seikyuのssryoを比較する
														CASE WHEN f_seikyu_rireki.ssryo = 0
--f_seikyu.ssryo = 0の場合、前受金をそのまま出力
															THEN f_nyukin.gokkin - f_nyukin.azukin
--f_seikyu.ssryo = 0でない場合
															ELSE 
--f_nyukin.zandakとf_seikyu.ssryoを比較する
																CASE WHEN f_nyukin.zandak >= f_seikyu_rireki.ssryo
--f_nyukin.zandak>=f_seikyu.ssryoの時、前受金をそのまま出力
																	THEN f_nyukin.gokkin - f_nyukin.azukin
--f_nyukin.zandak<f_seikyu.ssryoの時、前受金または未収金からサポート預り金を減算する
																	ELSE f_nyukin.gokkin - f_nyukin.azukin - ( f_seikyu_rireki.ssryo - f_nyukin.zandak )
																END
														END
--ない場合、前受金をそのまま出力
													ELSE f_nyukin.gokkin - f_nyukin.azukin
												END
--sazukinが0でない場合、gokkinからsazukin（とazukin）を引いて出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.sazukin ,0) 
										END
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 0 
								END
						END
					ELSE 
--gokkinが0以下の時
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu_rireki.gokeis THEN
--gokkin（*-1）とgokeisが同じ時
								CASE WHEN f_nyukin.gokkin * (-1) >= f_seikyu_rireki.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu_rireki.ssryo ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE 0 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
 								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
--kakymdがendymdより小さい時（前受金扱い）
										CASE WHEN COALESCE(n1.sazukin ,0) = 0 
--sazukinが0の場合、gokkinからazukinを引いてそのまま出力
											THEN f_nyukin.gokkin - f_nyukin.azukin
--sazukinが0でない場合、gokkinからsazukin（とazukin）を加算して出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(n1.sazukin ,0) 
										END
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 0 
								END
						END 
				END
		END 
	ELSE
--請求種別が'S'でない時（触らない）
		CASE WHEN f_seikyu.seikj != '' THEN 
				CASE WHEN f_nyukin.gokkin >= 0 THEN 
						CASE WHEN f_nyukin.gokkin = f_seikyu.gokeis THEN 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu.ssryo ,0) 
									ELSE 0 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu.ssryo ,0) 
										END
									ELSE 0 
								END
						END
					ELSE 
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu.gokeis THEN
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu.ssryo ,0) 
									ELSE 0 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu.ssryo ,0) 
										END
									ELSE 0 
								END
						END 
				END
			ELSE 
				CASE WHEN f_nyukin.gokkin >= 0 THEN 
						CASE WHEN f_nyukin.gokkin = f_seikyu_rireki.gokeis THEN 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu_rireki.ssryo ,0) 
									ELSE 0 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu_rireki.ssryo ,0) 
										END
									ELSE 0 
								END
						END
					ELSE 
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu_rireki.gokeis THEN
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu_rireki.ssryo ,0) 
									ELSE 0 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu_rireki.ssryo ,0) 
										END
									ELSE 0 
								END
						END
				END
		END
END 前受金,
CASE WHEN f_seikyu.seisyu = 'S' or f_seikyu_rireki.seisyu = 'S' THEN
--請求種別が'S'の時
		CASE WHEN f_seikyu.seikj != '' THEN 
--請求が削除されていない時、f_seikyuを参照する
				CASE WHEN f_nyukin.gokkin >= 0 THEN 
--gokkinが0以上（0含む）の時
						CASE WHEN f_nyukin.gokkin = f_seikyu.gokeis THEN 
--gokkinとgokeisが同じ時
								CASE WHEN f_nyukin.gokkin >= f_seikyu.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu.ssryo ,0) 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
									THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 
										CASE WHEN f_nyukin.sazukin = 0 THEN
--f_nyukinにsnend,srenbn,seiedaが全て同じで、gokkin＜0のものがあるか確認
												CASE WHEN COALESCE(n3.count,0) <> 0 THEN
--ある場合、f_seikyuのssryoを比較する
														CASE WHEN f_seikyu.ssryo = 0
--f_seikyu.ssryo = 0の場合、未収金をそのまま出力
															THEN f_nyukin.gokkin - f_nyukin.azukin
--f_seikyu.ssryo = 0でない場合
															ELSE 
--f_nyukin.zandakとf_seikyu.ssryoを比較する
																CASE WHEN f_nyukin.zandak >= f_seikyu.ssryo
--f_nyukin.zandak>=f_seikyu.ssryoの時、未収金をそのまま出力
																	THEN f_nyukin.gokkin - f_nyukin.azukin
--f_nyukin.zandak<f_seikyu.ssryoの時、未収金からサポート預り金を減算する
																	ELSE f_nyukin.gokkin - f_nyukin.azukin - ( f_seikyu.ssryo - f_nyukin.zandak )
																END
														END
--ない場合、未収金をそのまま出力
													ELSE f_nyukin.gokkin - f_nyukin.azukin
												END
--sazukinが0でない場合、gokkinからsazukin（とazukin）を引いて出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.sazukin ,0) 
										END
								END
						END
					ELSE 
--gokkinが0以下の時
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu.gokeis  THEN
--gokkin（*-1）とgokeisが同じ時
								CASE WHEN f_nyukin.gokkin * (-1) >= f_seikyu.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu.ssryo ,0) 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
									THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 
										CASE WHEN COALESCE(n1.sazukin ,0) = 0 
--sazukinが0の場合、gokkinからazukinを引いてそのまま出力
											THEN f_nyukin.gokkin - f_nyukin.azukin
--sazukinが0でない場合、gokkinからsazukin（とazukin）を加算して出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(n1.sazukin ,0) 
										END
								END
						END
				END
			ELSE 
--請求が削除されている時、f_seikyu_rirekiを参照する
				CASE WHEN f_nyukin.gokkin >= 0 THEN 
--gokkinが0以上（0含む）の時
						CASE WHEN f_nyukin.gokkin = f_seikyu_rireki.gokeis THEN 
--gokkinとgokeisが同じ時
								CASE WHEN f_nyukin.gokkin >= f_seikyu_rireki.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu_rireki.ssryo ,0) 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
									THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
									ELSE
										CASE WHEN f_nyukin.sazukin = 0 THEN
--f_nyukinにsnend,srenbn,seiedaが全て同じで、gokkin＜0のものがあるか確認
												CASE WHEN COALESCE(n3.count,0) <> 0 THEN
--ある場合、f_seikyuのssryoを比較する
														CASE WHEN f_seikyu_rireki.ssryo = 0
--f_seikyu.ssryo = 0の場合、未収金をそのまま出力
															THEN f_nyukin.gokkin - f_nyukin.azukin
--f_seikyu.ssryo = 0でない場合
															ELSE 
--f_nyukin.zandakとf_seikyu.ssryoを比較する
																CASE WHEN f_nyukin.zandak >= f_seikyu_rireki.ssryo
--f_nyukin.zandak>=f_seikyu.ssryoの時、未収金をそのまま出力
																	THEN f_nyukin.gokkin - f_nyukin.azukin
--f_nyukin.zandak<f_seikyu.ssryoの時、未収金からサポート預り金を減算する
																	ELSE f_nyukin.gokkin - f_nyukin.azukin - ( f_seikyu_rireki.ssryo - f_nyukin.zandak )
																END
														END
--ない場合、未収金をそのまま出力
													ELSE f_nyukin.gokkin - f_nyukin.azukin
												END
--sazukinが0でない場合、gokkinからsazukin（とazukin）を引いて出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.sazukin ,0) 
										END
								END
						END
					ELSE 
--gokkinが0以下の時
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu_rireki.gokeis  THEN
--gokkin（*-1）とgokeisが同じ時
								CASE WHEN f_nyukin.gokkin * (-1) >= f_seikyu_rireki.ssryo THEN
--gokkinがssryoと同じか大きい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu_rireki.ssryo ,0) 
										END
									ELSE
--gokkinがssryoより小さい時
										CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
											THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_nyukin.gokkin ,0) 
										END
								END
							ELSE 
--gokkinとgokeisが同じでない時
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
--kakymdがendymdより小さい時（前受金扱い）
									THEN 0 
--kakymdがendymdより大きい時（未収金扱い）
									ELSE 
										CASE WHEN COALESCE(n1.sazukin ,0) = 0 
--sazukinが0の場合、gokkinからazukinを引いてそのまま出力
											THEN f_nyukin.gokkin - f_nyukin.azukin
--sazukinが0でない場合、gokkinからsazukin（とazukin）を加算して出力
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(n1.sazukin ,0) 
										END
								END
						END
				END
		END
	ELSE
--請求種別が'S'でない時（触らない）
		CASE WHEN f_seikyu.seikj != '' THEN
				CASE WHEN f_nyukin.gokkin >= 0 THEN
						CASE WHEN f_nyukin.gokkin = f_seikyu.gokeis THEN 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu.ssryo ,0) 
								END
							ELSE
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE 
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu.ssryo ,0) 
										END
								END
						END
					ELSE 
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu.gokeis  THEN
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu.ssryo ,0) 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0
									ELSE
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu.ssryo ,0) 
										END
								END
						END 
				END
			ELSE 
				CASE WHEN f_nyukin.gokkin >= 0 THEN
						CASE WHEN f_nyukin.gokkin = f_seikyu_rireki.gokeis THEN 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu_rireki.ssryo ,0) 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin - COALESCE(f_seikyu_rireki.ssryo ,0) 
										END
								END
						END
					ELSE 
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu_rireki.gokeis  THEN
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu_rireki.ssryo ,0) 
								END
							ELSE 
								CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd 
									THEN 0 
									ELSE 
										CASE WHEN f_nyukin.sazukin = 0 
											THEN f_nyukin.gokkin - f_nyukin.azukin
											ELSE f_nyukin.gokkin - f_nyukin.azukin + COALESCE(f_seikyu_rireki.ssryo ,0) 
										END
								END
						END 
				END
		END
END 未収金,
CASE WHEN f_seikyu.seisyu = 'S' or f_seikyu_rireki.seisyu = 'S' THEN
--請求種別が'S'の時
		CASE WHEN f_seikyu.seikj != '' THEN
--請求が削除されていない時、f_seikyuを参照する
				CASE WHEN f_nyukin.gokkin >= 0 THEN
--gokkinが0以上（0含む）の時
					 	CASE WHEN f_nyukin.gokkin = f_seikyu.gokeis THEN 
--gokkinとgokeisが同じ時
								CASE WHEN f_nyukin.gokkin >= f_seikyu.ssryo
--gokkinがssryoと同じか大きい時、ssryoを出力
									THEN COALESCE(f_seikyu.ssryo ,0) 
--gokkinがssryoより小さい時、gokkinを出力
									ELSE COALESCE(f_nyukin.gokkin ,0) 
								END
--gokkinとgokeisが違う場合
							ELSE 
--f_nyukin.sazukinの内容検証
								CASE WHEN f_nyukin.sazukin = 0 THEN
--f_nyukin.sazukinが0の場合
										CASE WHEN COALESCE(n3.count,0) <> 0 THEN
--ある場合、f_seikyuのssryoを比較する
												CASE WHEN f_seikyu.ssryo = 0
--f_seikyu.ssryo = 0の場合、0をサポート預り金へセット
														THEN 0
--f_seikyu.ssryo = 0でない場合
														ELSE 
--f_nyukin.zandakとf_seikyu.ssryoを比較する
															CASE WHEN f_nyukin.zandak >= f_seikyu.ssryo
--f_nyukin.zandak>=f_seikyu.ssryoの時、0をサポート預り金へセット
																THEN 0
--f_nyukin.zandak<f_seikyu.ssryoの時、f_seikyu.ssryo-f_nyukin.zandakをサポート預り金へセットする
																ELSE f_seikyu.ssryo - f_nyukin.zandak
															END
												END
--ない場合、前受金をそのまま出力
											ELSE 0
										END
--sazukinが0でない場合、sazukinを出力
									ELSE COALESCE(f_nyukin.sazukin ,0)
								END
						END
					ELSE 
--gokkinが0以下の時
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu.gokeis THEN
--gokkin（*-1）とgokeisが同じ時
								CASE WHEN f_nyukin.gokkin * (-1) >= f_seikyu.ssryo
--gokkinがssryoと同じか大きい時、ssryo(*-1)を出力
 									THEN COALESCE(f_seikyu.ssryo ,0) * (-1) 
--gokkinがssryoより小さい時、gokkin(*-1)を出力
									ELSE COALESCE(f_nyukin.gokkin ,0) 
								END
--gokkinとgokeisが違う場合、sazukin(*-1)を出力
							ELSE COALESCE(n1.sazukin ,0) * (-1) 
						END 
				END
			ELSE 
--請求が削除されている時、f_seikyu_rirekiを参照する
				CASE WHEN f_nyukin.gokkin >= 0 THEN  
--gokkinが0以上（0含む）の時
						CASE WHEN f_nyukin.gokkin = f_seikyu_rireki.gokeis THEN
--gokkinとgokeisが同じ時
								CASE WHEN f_nyukin.gokkin >= f_seikyu_rireki.ssryo
--gokkinがssryoと同じか大きい時、ssryoを出力
 									THEN COALESCE(f_seikyu_rireki.ssryo ,0)
--gokkinがssryoより小さい時、gokkinを出力
									ELSE COALESCE(f_nyukin.gokkin ,0)
								END
--gokkinとgokeisが違う場合、sazukinを出力
							ELSE 
--f_nyukin.sazukinの内容検証
								CASE WHEN f_nyukin.sazukin = 0 THEN
--f_nyukin.sazukinが0の場合
										CASE WHEN COALESCE(n3.count,0) <> 0 THEN
--ある場合、f_seikyuのssryoを比較する
												CASE WHEN f_seikyu_rireki.ssryo = 0
--f_seikyu.ssryo = 0の場合、0をサポート預り金へセット
														THEN 0
--f_seikyu.ssryo = 0でない場合
														ELSE 
--f_nyukin.zandakとf_seikyu.ssryoを比較する
															CASE WHEN f_nyukin.zandak >= f_seikyu_rireki.ssryo
--f_nyukin.zandak>=f_seikyu.ssryoの時、0をサポート預り金へセット
																THEN 0
--f_nyukin.zandak<f_seikyu.ssryoの時、f_seikyu.ssryo-f_nyukin.zandakをサポート預り金へセットする
																ELSE f_seikyu_rireki.ssryo - f_nyukin.zandak
															END
												END
--ない場合、前受金をそのまま出力
											ELSE 0
										END
--sazukinが0でない場合、sazukinを出力
									ELSE COALESCE(f_nyukin.sazukin ,0)
								END
						END
					ELSE 
--gokkinが0以下の時
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu_rireki.gokeis THEN
--gokkin（*-1）とgokeisが同じ時
								CASE WHEN f_nyukin.gokkin * (-1) >= f_seikyu_rireki.ssryo
--gokkinがssryoと同じか大きい時、ssryo(*-1)を出力
									THEN COALESCE(f_seikyu_rireki.ssryo ,0) * (-1)
--gokkinがssryoより小さい時、gokkin(*-1)を出力
									ELSE COALESCE(f_nyukin.gokkin ,0) 
								END
--gokkinとgokeisが違う場合、sazukin(*-1)を出力
							ELSE COALESCE(n1.sazukin ,0) * (-1)
						END
				END
		END
	ELSE
--請求種別が'S'でない時（触らない）
		CASE WHEN f_seikyu.seikj != '' THEN
				CASE WHEN f_nyukin.gokkin >= 0 THEN
						CASE WHEN f_nyukin.gokkin = f_seikyu.gokeis
							THEN COALESCE(f_seikyu.ssryo ,0) 
							ELSE f_nyukin.sazukin 
						END
					ELSE 
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu.gokeis
							THEN COALESCE(f_seikyu.ssryo ,0)  * (-1)
							ELSE f_nyukin.sazukin 
						END 
				END
			ELSE 
				CASE WHEN f_nyukin.gokkin >= 0 THEN
						CASE WHEN f_nyukin.gokkin = f_seikyu_rireki.gokeis
							THEN COALESCE(f_seikyu_rireki.ssryo ,0)
							ELSE f_nyukin.sazukin 
						END
					ELSE
						CASE WHEN f_nyukin.gokkin * (-1) = f_seikyu_rireki.gokeis
							THEN COALESCE(f_seikyu_rireki.ssryo ,0)  * (-1)
							ELSE f_nyukin.sazukin
						END
				END
		END
END AS サポート預り金,
 
    f_nyukin.azukin AS 預り金,
  CASE WHEN f_nyukin.kakymd = 0 THEN ''
       ELSE overlay(overlay(Trim(to_char(f_nyukin.kakymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) END 入金確定日,
  f_yoyakukyotu.moyonm AS 催物名,
  f_nyukin.gokkin - f_nyukin.azukin AS 施設使用料,
  f_nyukin.kakflg AS 確定処理フラグ,
  f_nyukin.nyukbn AS 入金区分,
  CASE WHEN f_seikyu.seikj != '' 
       THEN 
  CASE WHEN f_seikyu.seisyu = 'C' THEN 9
       ELSE 1 
  END
       ELSE 
  CASE WHEN f_seikyu_rireki.seisyu = 'C' THEN 9
       ELSE 1 
  END
  END 請求順,
  
       
  CASE WHEN f_nyukin.nyukoz = '1' THEN 1
       WHEN f_nyukin.nyukoz = '8' THEN 2
	   WHEN f_nyukin.nyukoz = '2' THEN 3
	   WHEN f_nyukin.nyukoz = '3' THEN 4
	   WHEN f_nyukin.nyukoz = '4' THEN 5
	   WHEN f_nyukin.nyukoz = '5' THEN 6
	   WHEN f_nyukin.nyukoz = '6' THEN 7
	   WHEN f_nyukin.nyukoz = '7' THEN 8
	   ELSE f_nyukin.nyukoz END 入金先口座S ,
	   
  CASE WHEN f_seikyu.seikj != '' 
       THEN 
  CASE WHEN f_seikyu.seisyu = '3' THEN '3割' 
       WHEN f_seikyu.seisyu = '7' THEN '7割' 
       WHEN f_seikyu.seisyu = 'Z' THEN '全額' 
	   WHEN f_seikyu.seisyu = 'S' THEN '精算' 
       ELSE '市負担' 
  END  
       ELSE 
  CASE WHEN f_seikyu_rireki.seisyu = '3' THEN '3割' 
       WHEN f_seikyu_rireki.seisyu = '7' THEN '7割' 
       WHEN f_seikyu_rireki.seisyu = 'Z' THEN '全額' 
	   WHEN f_seikyu_rireki.seisyu = 'S' THEN '精算' 
       ELSE '市負担' 
  END  
  END 請求種類
  
FROM 
  f_nyukin
LEFT JOIN f_yoyakukyotu ON 
  f_nyukin.snendo = f_yoyakukyotu.ynendo AND
  f_nyukin.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN f_seikyu ON 
  f_nyukin.snendo = f_seikyu.snendo AND
  f_nyukin.srenbn = f_seikyu.srenbn AND 
  f_nyukin.seieda = f_seikyu.seieda 
LEFT JOIN f_seikyu_rireki ON 
  f_nyukin.snendo = f_seikyu_rireki.snendo AND
  f_nyukin.srenbn = f_seikyu_rireki.srenbn AND 
  f_nyukin.seieda = f_seikyu_rireki.seieda 
LEFT JOIN 
  (
    SELECT 
      *
    FROM m_code
    WHERE cdsyu = 'NYUKOZ'
  ) AS m_code_kouza ON
  f_nyukin.nyukoz = cast(m_code_kouza.cd as integer)
LEFT JOIN f_nyukin as n1 ON 
  f_nyukin.snendo = n1.snendo AND
  f_nyukin.srenbn = n1.srenbn AND
  f_nyukin.seieda = n1.seieda AND
  f_nyukin.gokkin = n1.gokkin * (-1) AND 
  n1.sazukin != 0
LEFT JOIN ( 
SELECT n2.snendo,n2.srenbn,n2.seieda,n2.nnendo,n2.nrenbn,count(*) FROM f_nyukin as n2
WHERE 
  n2.gokkin < 0 GROUP BY n2.snendo,n2.srenbn,n2.seieda,n2.nnendo,n2.nrenbn ) as n3 ON
  f_nyukin.snendo = n3.snendo AND
  f_nyukin.srenbn = n3.srenbn AND
  f_nyukin.seieda = n3.seieda AND
  f_nyukin.nnendo & f_nyukin.nrenbn < n3.nnendo & n3.nrenbn 
WHERE 
   f_nyukin.kakflg = 2 AND 
  (f_nyukin.gokkin >= 0 OR (f_nyukin.gokkin < 0 and f_nyukin.seikbn = 0)) AND 
  ((f_seikyu.seikbn = 0 AND f_yoyakukyotu.moyonm != '月極駐車場') OR 
  (f_seikyu.seikbn = 1 AND f_yoyakukyotu.moyonm = '月極駐車場' AND f_nyukin.nyukbn = 0) OR
  (f_seikyu.seikbn = 0 AND f_yoyakukyotu.moyonm != '預り金') OR 
  (f_seikyu.seikbn = 1 AND f_yoyakukyotu.moyonm = '預り金' AND f_nyukin.nyukbn = 0) OR
  (f_nyukin.seikbn = 0 AND f_yoyakukyotu.moyonm != '預り金') OR 
  (f_nyukin.seikbn = 1 AND f_yoyakukyotu.moyonm = '預り金' AND f_nyukin.nyukbn = 0)) AND
  f_yoyakukyotu.moyonm != 'サポートサービス確定' AND
   f_nyukin.kakymd = :nyuymd
    AND NOT f_yoyakukyotu.kokcd LIKE '12%'