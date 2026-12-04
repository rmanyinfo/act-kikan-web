// 統合メニューの各ボタンを押したときの動き
// no は「20261126プログラム一覧.xlsx」の No.。
//   ready    … Web版で動くもの
//   notyet   … これから作る画面（押すと「準備中」）
//   excluded … プログラム一覧でグレー（移行しないもの）。ボタンは現行と同じように出し、押すと「移行対象外」
// 画面ができたら、ここの kind を ready にして、MenuForm.tsx の openScreen に処理を足す。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』

export type MenuActionKind = 'ready' | 'notyet' | 'excluded'

export interface MenuAction {
  /** プログラム一覧の No. */
  no: number
  /** 画面名（プログラム一覧の名称） */
  title: string
  kind: MenuActionKind
  /** 作った画面のアドレス（kind が ready のとき） */
  href?: string
}

export const MENU_ACTIONS: Record<string, MenuAction> = {
  // ── 予約タブ ＜予約処理＞
  btnYoyakuDaicyo: { no: 5, title: '予約台帳', kind: 'ready', href: '#/yoyaku/no005' }, // 2026-12-04 古屋さん依頼「台帳も作って」
  btnMemoSyokai: { no: 7, title: '台帳メモ照会', kind: 'ready', href: '#/yoyaku/no007' }, // 2026-12-03
  btnShisetuYoyaku: { no: 8, title: '施設予約', kind: 'ready', href: '#/yoyaku/no008' }, // 2026-12-03 区切り1（表示）
  btnYoyakuSyokai: { no: 12, title: '予約照会', kind: 'ready', href: '#/yoyaku/no012' }, // 2026-12-03
  btnYoyakuHenkoRireki: { no: 13, title: '予約変更履歴', kind: 'ready', href: '#/yoyaku/no013' }, // 2026-12-03
  // 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」：顧客登録は詳細表示まで
  btnKokyakuTouroku: { no: 14, title: '顧客登録', kind: 'ready', href: '#/yoyaku/no014' },
  btnKokyakuSyokai: { no: 15, title: '顧客照会', kind: 'ready', href: '#/yoyaku/no015' },
  btnMitumoriSakusei: { no: 16, title: '見積のみ登録', kind: 'ready', href: '#/yoyaku/no016' }, // 2026-12-03 古屋さん依頼「No.16 見積のみ登録」
  btnMitumoriSyokai: { no: 18, title: '見積照会', kind: 'ready', href: '#/yoyaku/no018' }, // 2026-12-03
  btnCancelMatiNyuryoku: { no: 19, title: 'キャンセル待ち入力', kind: 'ready', href: '#/yoyaku/no019' }, // 2026-12-03
  btnCancelMatiSyokai: { no: 20, title: 'キャンセル待ち照会', kind: 'ready', href: '#/yoyaku/no020' }, // 2026-12-03
  // ── 予約タブ ＜WEB予約＞
  btnCyokuZen: { no: 21, title: '直前割引予約管理', kind: 'notyet' },
  btnWebKanri: { no: 22, title: 'Web管理ログイン', kind: 'excluded' },
  // ── 予約タブ ＜請求・入金処理＞
  btnRyokinJoho: { no: 23, title: '請求情報', kind: 'ready', href: '#/seikyu/no023' }, // 2026-12-02 区切り1（表示）
  btnSonotaKakutei: { no: 24, title: 'その他使用料', kind: 'ready', href: '#/kingaku/no024' }, // 2026-12-03 お金：No.24
  btnSeikyuKensaku: { no: 25, title: '請求データ検索', kind: 'ready', href: '#/seikyu/no025' }, // 2026-12-04 お金：No.25
  btnSeikyuTaishoKensaku: { no: 26, title: '請求対象検索', kind: 'ready', href: '#/seikyu/no026' }, // 2026-12-04 お金：No.26
  btnNyukinIchiran: { no: 27, title: '入金一覧表', kind: 'ready', href: '#/kingaku/no027' }, // 2026-12-04 お金：No.27
  btnMiNyukinIchiran: { no: 28, title: '未入金一覧表', kind: 'ready', href: '#/kingaku/no028' }, // 2026-12-04 お金：No.28
  // ── 予約タブ ＜入金・収入確定処理＞
  btnNyukinKakutei: { no: 29, title: '入金確定', kind: 'ready', href: '#/kingaku/no029' }, // 2026-12-04 お金：No.29
  btnShunyuKakutei: { no: 30, title: '収入確定', kind: 'ready', href: '#/kingaku/no030' }, // 2026-12-04 お金：No.30
  // ── 予約タブ ＜一覧表・データ出力＞
  btnIventIchiran: { no: 31, title: 'イベント一覧表', kind: 'ready', href: '#/ichiran/no031' }, // 2026-12-04 一覧：No.31
  btnYoyakuJokyoIchiran: { no: 32, title: '予約状況一覧表', kind: 'ready', href: '#/ichiran/no032' }, // 2026-12-04 一覧：No.32
  btnShisetuYoyakuJoho: { no: 33, title: '施設予約情報', kind: 'ready', href: '#/ichiran/no033' }, // 2026-12-04 一覧：No.33
  btnAzoneReidan: { no: 34, title: 'Aゾーン冷暖房指示書', kind: 'ready', href: '#/ichiran/no034' }, // 2026-12-04 集計：No.34
  btnYoyakuAtenaJoho: { no: 35, title: '予約宛名情報', kind: 'ready', href: '#/ichiran/no035' }, // 2026-12-04 一覧：No.35
  // 現行もメーラーを起動するだけ（mailto:）なので、Web版でもそのまま動かす
  btnMail: { no: 36, title: 'メール送信', kind: 'ready' },
  // ── サポートタブ
  btnSupHacchu: { no: 37, title: 'サポートサービス発注', kind: 'ready', href: '#/yoyaku/no037' }, // 2026-12-04 サポート：No.37
  btnSupKensaku: { no: 39, title: 'サポートサービス検索', kind: 'ready', href: '#/ichiran/no039' }, // 2026-12-04 サポート：No.39
  btnSupSyunyu: { no: 40, title: 'サポートサービス収入確定・支払', kind: 'ready', href: '#/ichiran/no040' }, // 2026-12-04 サポート：No.40
  btnSupDay: { no: 41, title: '日別サービス提供一覧', kind: 'ready', href: '#/ichiran/no041' }, // 2026-12-04 サポート：No.41
  btnSupMon: { no: 42, title: '提携企業別月間集計', kind: 'ready', href: '#/ichiran/no042' }, // 2026-12-04 サポート：No.42
  btnSupSum: { no: 43, title: 'サポートサービス実績集計', kind: 'ready', href: '#/ichiran/no043' }, // 2026-12-04 サポート：No.43
  btnSSNSum: { no: 44, title: '年度別実績一覧', kind: 'ready', href: '#/ichiran/no044' }, // 2026-12-04 サポート：No.44
  // ── 集計・チェック関係タブ
  btnNyukinzumigakumisyoriIchiran: { no: 45, title: '入金済額未処理一覧', kind: 'ready', href: '#/kingaku/no045' }, // 2026-12-04 お金：No.45
  btnKanpuIchiran: { no: 46, title: '還付一覧表', kind: 'ready', href: '#/kingaku/no046' }, // 2026-12-04 お金：No.46
  btnMiKanpuIchiran: { no: 47, title: '未還付一覧表', kind: 'ready', href: '#/kingaku/no047' }, // 2026-12-04 お金：No.47
  btnNyuKakNikkei: { no: 48, title: '入金日計表チェック', kind: 'ready', href: '#/kingaku/no048' }, // 2026-12-04 お金：No.48
  btnShuKakNikkei: { no: 49, title: '収入日計表チェック', kind: 'ready', href: '#/kingaku/no049' }, // 2026-12-04 お金：No.49
  btnZandakaCheck: { no: 50, title: '残高チェック表', kind: 'ready', href: '#/kingaku/no050' }, // 2026-12-04 お金：No.50
  btnNyukinKakuteiJoho: { no: 51, title: '入金確定情報', kind: 'ready', href: '#/kingaku/no051' }, // 2026-12-04 お金：No.51
  btnSyunyuKakuteiJoho: { no: 52, title: '収入確定情報', kind: 'ready', href: '#/kingaku/no052' }, // 2026-12-04 お金：No.52
  btnSiyoryoShukei: { no: 53, title: '施設使用料集計表', kind: 'ready', href: '#/ichiran/no053' }, // 2026-12-04 集計：No.53
  btnKadorituSyukeiJoho: { no: 54, title: '施設別稼働率集計情報', kind: 'ready', href: '#/ichiran/no054' }, // 2026-12-04 集計：No.54
  btnShisetuKadoritu: { no: 55, title: '部屋別稼働率集計情報', kind: 'ready', href: '#/ichiran/no055' }, // 2026-12-04 集計：No.55
  btnGenmenSochiIchiran: { no: 56, title: '減免措置一覧表', kind: 'ready', href: '#/ichiran/no056' }, // 2026-12-04 集計：No.56
  btnBihinbetuShiyoZisseki: { no: 57, title: '備品別使用実績一覧表', kind: 'ready', href: '#/ichiran/no057' }, // 2026-12-04 集計：No.57
  btnRyokinHosyo: { no: 58, title: '補償金請求明細', kind: 'ready', href: '#/ichiran/no058' }, // 2026-12-04 一覧：No.58
  btnIventLayoutShiji: { no: 59, title: 'レイアウト指示書', kind: 'ready', href: '#/ichiran/no059' }, // 2026-12-04 集計：No.59
  btnGekkanRiyoYoyaku: { no: 60, title: '月間利用予定表', kind: 'ready', href: '#/ichiran/no060' }, // 2026-12-04 一覧：No.60
  btnIventMoyoshiYotei: { no: 61, title: '催物予定表（技術用）', kind: 'ready', href: '#/ichiran/no061' }, // 2026-12-04 集計：No.61
  btnDataMake: { no: 62, title: 'データ抽出（CSV出力）', kind: 'ready', href: '#/ichiran/no062' }, // 2026-12-04 CSV：No.62
}

/** 台帳ダイレクト表示（日付を選ぶと予約台帳を開く）の区分。現行の rbt1〜5 → 引数 "1"〜"5" */
export const DAICYO_RADIO_KBN: Record<string, string> = {
  rbt1: '1',
  rbt2: '2',
  rbt3: '3',
  rbt4: '4',
  rbt5: '5',
}
