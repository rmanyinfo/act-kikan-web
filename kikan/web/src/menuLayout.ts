// 統合メニュー（現行 Act.Menu.TougouMenu の FormMenu.Designer.vb）の配置と文言
// Designer から機械的に書き出したもの。位置・大きさ・文言・色は現行のまま（単位はピクセル、フォントはポイント）。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
//   作り直すときは、このファイルを手で直さず、Designer から書き出し直してください。

export type MenuNodeKind = 'button' | 'label' | 'group' | 'radio' | 'date' | 'tab' | 'tabs'

export interface MenuNode {
  name: string
  kind: MenuNodeKind
  x?: number
  y?: number
  w?: number
  h?: number
  text?: string
  pt?: number
  bold?: boolean
  font?: string
  bg?: string
  checked?: boolean
  children?: MenuNode[]
}

/** フォームの大きさ（現行 ClientSize） */
export const MENU_FORM_SIZE = { w: 1064, h: 1039 }

/** フォーム直下の部品（「メニュー」の見出し・「終了」ボタン・タブ） */
export const MENU_LAYOUT: MenuNode[] = [
  { name: 'btnEnd', kind: 'button', x: 951, y: 1, w: 95, h: 36, text: '終了' },
  { name: 'Label2', kind: 'label', x: 12, y: 9, w: 69, h: 19, text: 'メニュー', pt: 14.25, bold: true },
  { name: 'TabControl1', kind: 'tabs', x: 12, y: 41, w: 1040, h: 985, children: [
      { name: 'TabYoyaku', kind: 'tab', x: 4, y: 22, w: 1032, h: 959, text: '予　約', bg: 'rgb(255,242,204)', children: [
          { name: 'btnMail', kind: 'button', x: 531, y: 844, w: 170, h: 41, text: 'メール送信', pt: 11.25, bg: '#ffffff' },
          { name: 'GroupBox1', kind: 'group', x: 29, y: 48, w: 469, h: 220, text: '予約台帳', children: [
              { name: 'Label58', kind: 'label', x: 206, y: 177, w: 100, h: 15, text: '台帳メモの照会', pt: 11.25 },
              { name: 'GroupBox2', kind: 'group', x: 24, y: 71, w: 438, h: 81, text: '台帳ダイレクト表示※日付操作でジャンプします', pt: 11.25, children: [
                  { name: 'dtpDate', kind: 'date', x: 262, y: 47, w: 160, h: 23, pt: 12, font: 'ＭＳ ゴシック' },
                  { name: 'rbt5', kind: 'radio', x: 149, y: 49, w: 63, h: 19, text: 'その他' },
                  { name: 'rbt4', kind: 'radio', x: 287, y: 22, w: 133, h: 19, text: '研修交流4F5F6F' },
                  { name: 'rbt3', kind: 'radio', x: 149, y: 22, w: 117, h: 19, text: '研修交流2F3F' },
                  { name: 'rbt2', kind: 'radio', x: 17, y: 49, w: 80, h: 19, text: 'コングレス' },
                  { name: 'rbt1', kind: 'radio', x: 17, y: 22, w: 108, h: 19, text: '大中展示イベ', checked: true }
              ] },
              { name: 'btnMemoSyokai', kind: 'button', x: 24, y: 164, w: 170, h: 41, text: '台帳メモ照会', pt: 11.25, bg: '#ffffff' },
              { name: 'btnYoyakuDaicyo', kind: 'button', x: 24, y: 18, w: 170, h: 41, text: '予約台帳', pt: 11.25, bg: '#ffffff' },
              { name: 'Label6', kind: 'label', x: 200, y: 31, w: 220, h: 15, text: '空き状況照会・新規予約・メモ入力', pt: 11.25 }
          ] },
          { name: 'btnWebKanri', kind: 'button', x: 25, y: 888, w: 170, h: 41, text: 'Web管理ログイン', pt: 11.25, bg: '#ffffff' },
          { name: 'btnCyokuZen', kind: 'button', x: 25, y: 836, w: 170, h: 41, text: '直前割引管理', pt: 11.25, bg: '#ffffff' },
          { name: 'btnAzoneReidan', kind: 'button', x: 531, y: 729, w: 170, h: 41, text: 'Aゾーン冷暖房指示書', pt: 11.25, bg: '#ffffff' },
          { name: 'btnYoyakuAtenaJoho', kind: 'button', x: 531, y: 781, w: 170, h: 41, text: '予約宛名情報\n（封筒印刷データ）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnShisetuYoyakuJoho', kind: 'button', x: 531, y: 677, w: 170, h: 41, text: '施設予約情報\n（WEBカレンダー用）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnYoyakuJokyoIchiran', kind: 'button', x: 531, y: 625, w: 170, h: 41, text: '予約状況一覧表\n（台帳チェック用）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnIventIchiran', kind: 'button', x: 531, y: 573, w: 170, h: 41, text: 'イベント一覧表\n（各所配布用）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSonotaKakutei', kind: 'button', x: 531, y: 100, w: 170, h: 41, text: 'その他使用料\n（登録処理含む）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnShunyuKakutei', kind: 'button', x: 531, y: 463, w: 170, h: 41, text: '収入確定', pt: 11.25, bg: '#ffffff' },
          { name: 'btnNyukinKakutei', kind: 'button', x: 531, y: 411, w: 170, h: 41, text: '入金確定', pt: 11.25, bg: '#ffffff' },
          { name: 'btnMiNyukinIchiran', kind: 'button', x: 531, y: 309, w: 170, h: 41, text: '未入金一覧表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnNyukinIchiran', kind: 'button', x: 531, y: 257, w: 170, h: 41, text: '入金一覧表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnRyokinJoho', kind: 'button', x: 531, y: 48, w: 170, h: 41, text: '請求情報\n（請求・入金・預り金）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSeikyuTaishoKensaku', kind: 'button', x: 531, y: 204, w: 170, h: 41, text: '請求対象検索', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSeikyuKensaku', kind: 'button', x: 531, y: 152, w: 170, h: 41, text: '請求データ検索', pt: 11.25, bg: '#ffffff' },
          { name: 'Label30', kind: 'label', x: 714, y: 322, w: 173, h: 15, text: '未入金データの一覧表出力', pt: 11.25 },
          { name: 'Label31', kind: 'label', x: 714, y: 270, w: 188, h: 15, text: '日別入金データの一覧表出力', pt: 11.25 },
          { name: 'Label29', kind: 'label', x: 210, y: 901, w: 183, h: 15, text: 'WEB管理ログイン画面へ移行', pt: 11.25 },
          { name: 'Label28', kind: 'label', x: 210, y: 849, w: 214, h: 15, text: '直前割引管理ログイン画面へ移行', pt: 11.25 },
          { name: 'Label27', kind: 'label', x: 714, y: 794, w: 158, h: 15, text: '封筒印刷用データの抽出', pt: 11.25 },
          { name: 'Label26', kind: 'label', x: 714, y: 744, w: 169, h: 15, text: '日別冷暖房指示書の出力', pt: 11.25 },
          { name: 'Label25', kind: 'label', x: 714, y: 690, w: 293, h: 15, text: '予約状況データ・WEBデータ更新（HPカレンダー）', pt: 11.25 },
          { name: 'Label24', kind: 'label', x: 714, y: 638, w: 263, h: 15, text: '受付日・使用日指定による予約状況データ', pt: 11.25 },
          { name: 'Label23', kind: 'label', x: 714, y: 586, w: 116, h: 15, text: '日別イベントデータ', pt: 11.25 },
          { name: 'Label22', kind: 'label', x: 714, y: 476, w: 143, h: 15, text: '日毎収入データの確定', pt: 11.25 },
          { name: 'Label21', kind: 'label', x: 714, y: 424, w: 143, h: 15, text: '日毎入金データの確定', pt: 11.25 },
          { name: 'Label20', kind: 'label', x: 714, y: 217, w: 209, h: 15, text: '請求書作成が必要な予約の表示', pt: 11.25 },
          { name: 'Label19', kind: 'label', x: 714, y: 165, w: 109, h: 15, text: '請求情報の検索', pt: 11.25 },
          { name: 'Label18', kind: 'label', x: 714, y: 113, w: 195, h: 15, text: 'コピー代等使用料の入金・確定', pt: 11.25 },
          { name: 'Label17', kind: 'label', x: 714, y: 66, w: 265, h: 15, text: '請求書作成・検索・入金処理・預り金処理', pt: 11.25 },
          { name: 'Label16', kind: 'label', x: 11, y: 809, w: 103, h: 15, text: '＜WEB予約＞', pt: 11.25, bold: true },
          { name: 'Label15', kind: 'label', x: 207, y: 751, w: 132, h: 15, text: 'キャンセル待ちの照会', pt: 11.25 },
          { name: 'Label14', kind: 'label', x: 207, y: 701, w: 132, h: 15, text: 'キャンセル待ちの入力', pt: 11.25 },
          { name: 'Label13', kind: 'label', x: 207, y: 640, w: 205, h: 15, text: '作成済み見積情報の検索・照会', pt: 11.25 },
          { name: 'Label12', kind: 'label', x: 207, y: 587, w: 199, h: 15, text: '見積のみ発行（施設押さえなし）', pt: 11.25 },
          { name: 'Label11', kind: 'label', x: 207, y: 525, w: 147, h: 15, text: '顧客情報の検索・照会', pt: 11.25 },
          { name: 'Label10', kind: 'label', x: 207, y: 473, w: 147, h: 15, text: '顧客情報の登録・修正', pt: 11.25 },
          { name: 'Label9', kind: 'label', x: 207, y: 411, w: 169, h: 15, text: '予約内容の変更履歴確認', pt: 11.25 },
          { name: 'Label8', kind: 'label', x: 207, y: 359, w: 147, h: 15, text: '予約情報の検索・照会', pt: 11.25 },
          { name: 'Label7', kind: 'label', x: 207, y: 307, w: 266, h: 15, text: '新規予約・備品予約・サポートサービス入力', pt: 11.25 },
          { name: 'Label5', kind: 'label', x: 515, y: 536, w: 165, h: 15, text: '＜一覧表・データ出力＞', pt: 11.25, bold: true },
          { name: 'Label4', kind: 'label', x: 515, y: 382, w: 176, h: 15, text: '＜入金・収入確定処理＞', pt: 11.25, bold: true },
          { name: 'Label3', kind: 'label', x: 515, y: 20, w: 144, h: 15, text: '＜請求・入金処理＞', pt: 11.25, bold: true },
          { name: 'Label1', kind: 'label', x: 11, y: 20, w: 103, h: 15, text: '＜予約処理＞', pt: 11.25, bold: true },
          { name: 'btnMitumoriSyokai', kind: 'button', x: 25, y: 627, w: 170, h: 41, text: '見積照会', pt: 11.25, bg: '#ffffff' },
          { name: 'btnMitumoriSakusei', kind: 'button', x: 25, y: 574, w: 170, h: 41, text: '見積のみ登録', pt: 11.25, bg: '#ffffff' },
          { name: 'btnCancelMatiSyokai', kind: 'button', x: 25, y: 740, w: 170, h: 41, text: 'キャンセル待ち照会', pt: 11.25, bg: '#ffffff' },
          { name: 'btnCancelMatiNyuryoku', kind: 'button', x: 25, y: 688, w: 170, h: 41, text: 'キャンセル待ち入力', pt: 11.25, bg: '#ffffff' },
          { name: 'btnYoyakuSyokai', kind: 'button', x: 25, y: 346, w: 170, h: 41, text: '予約照会', pt: 11.25, bg: '#ffffff' },
          { name: 'btnKokyakuTouroku', kind: 'button', x: 25, y: 460, w: 170, h: 41, text: '顧客情報登録', pt: 11.25, bg: '#ffffff' },
          { name: 'btnKokyakuSyokai', kind: 'button', x: 25, y: 512, w: 170, h: 41, text: '顧客照会', pt: 11.25, bg: '#ffffff' },
          { name: 'btnYoyakuHenkoRireki', kind: 'button', x: 25, y: 398, w: 170, h: 41, text: '予約変更履歴', pt: 11.25, bg: '#ffffff' },
          { name: 'btnShisetuYoyaku', kind: 'button', x: 25, y: 294, w: 170, h: 41, text: '施設予約', pt: 11.25, bg: '#ffffff' }
      ] },
      { name: 'TabSupport', kind: 'tab', x: 4, y: 22, w: 1032, h: 959, text: 'サポート', bg: 'rgb(185,209,234)', children: [
          { name: 'Label59', kind: 'label', x: 207, y: 526, w: 237, h: 30, text: '利用終了日による月別／利用エリア別\n件数・サポートサービス料・手数料金額', pt: 11.25 },
          { name: 'btnSSNSum', kind: 'button', x: 25, y: 520, w: 170, h: 41, text: '年度別実績一覧', pt: 11.25, bg: '#ffffff' },
          { name: 'Label56', kind: 'label', x: 207, y: 457, w: 127, h: 15, text: '実績集計資料出力', pt: 11.25 },
          { name: 'btnSupMon', kind: 'button', x: 25, y: 361, w: 170, h: 41, text: '提携企業別月間集計', pt: 11.25, bg: '#ffffff' },
          { name: 'Label32', kind: 'label', x: 207, y: 376, w: 281, h: 15, text: '月ごとの提携企業別サービス提供一覧表出力', pt: 11.25 },
          { name: 'Label33', kind: 'label', x: 207, y: 313, w: 248, h: 15, text: '日別の一覧表出力（警備用・チェック用）', pt: 11.25 },
          { name: 'Label34', kind: 'label', x: 207, y: 218, w: 219, h: 15, text: '提携業者への支払処理・収入確定', pt: 11.25 },
          { name: 'Label35', kind: 'label', x: 207, y: 134, w: 266, h: 15, text: '条件設定によるサポートサービス情報の照会', pt: 11.25 },
          { name: 'Label36', kind: 'label', x: 207, y: 50, w: 147, h: 15, text: '発注書・確認書の出力', pt: 11.25 },
          { name: 'btnSupDay', kind: 'button', x: 25, y: 300, w: 170, h: 41, text: '日別サービス提供一覧', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSupSum', kind: 'button', x: 25, y: 444, w: 170, h: 41, text: 'サポートサービス\n実績集計', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSupHacchu', kind: 'button', x: 25, y: 37, w: 170, h: 41, text: 'サポートサービス発注', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSupSyunyu', kind: 'button', x: 25, y: 205, w: 170, h: 41, text: 'サポートサービス\n収入確定・支払', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSupKensaku', kind: 'button', x: 25, y: 121, w: 170, h: 41, text: 'サポートサービス検索', pt: 11.25, bg: '#ffffff' }
      ] },
      { name: 'TabSyukeiCHK', kind: 'tab', x: 4, y: 22, w: 1032, h: 959, text: '集計・チェック関係', bg: 'rgb(169,208,142)', children: [
          { name: 'btnNyukinzumigakumisyoriIchiran', kind: 'button', x: 34, y: 58, w: 170, h: 41, text: '入金済額未処理一覧', pt: 11.25, bg: '#ffffff' },
          { name: 'Label50', kind: 'label', x: 217, y: 64, w: 194, h: 30, text: '使用料0円の未還付・ペナ入力\n忘れチェック', pt: 11.25 },
          { name: 'Label57', kind: 'label', x: 712, y: 364, w: 116, h: 15, text: '市負担請求データ', pt: 11.25 },
          { name: 'btnRyokinHosyo', kind: 'button', x: 525, y: 351, w: 170, h: 41, text: '補償金請求明細', pt: 11.25, bg: '#ffffff' },
          { name: 'btnDataMake', kind: 'button', x: 527, y: 675, w: 170, h: 41, text: 'データ抽出', pt: 11.25, bg: '#ffffff' },
          { name: 'btnMiKanpuIchiran', kind: 'button', x: 34, y: 169, w: 170, h: 41, text: '未還付一覧表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnKanpuIchiran', kind: 'button', x: 34, y: 113, w: 170, h: 41, text: '還付一覧表', pt: 11.25, bg: '#ffffff' },
          { name: 'Label53', kind: 'label', x: 712, y: 586, w: 223, h: 15, text: '舞台技術用予定表（月別・施設別)', pt: 11.25 },
          { name: 'Label54', kind: 'label', x: 712, y: 527, w: 173, h: 15, text: '月間利用予定表（全施設）', pt: 11.25 },
          { name: 'Label55', kind: 'label', x: 712, y: 471, w: 222, h: 15, text: '委託業者指示書、週間予定表　他', pt: 11.25 },
          { name: 'Label52', kind: 'label', x: 511, y: 423, w: 87, h: 15, text: '＜予定表＞', pt: 11.25, bold: true },
          { name: 'Label51', kind: 'label', x: 710, y: 302, w: 131, h: 15, text: '備品使用実績データ', pt: 11.25 },
          { name: 'Label49', kind: 'label', x: 710, y: 243, w: 101, h: 15, text: '減免措置データ', pt: 11.25 },
          { name: 'Label46', kind: 'label', x: 710, y: 127, w: 91, h: 15, text: '入場者数入り', pt: 11.25 },
          { name: 'Label47', kind: 'label', x: 710, y: 71, w: 157, h: 15, text: '月毎施設使用料集計表', pt: 11.25 },
          { name: 'Label48', kind: 'label', x: 511, y: 23, w: 108, h: 15, text: '＜集計データ＞', pt: 11.25, bold: true },
          { name: 'Label44', kind: 'label', x: 217, y: 570, w: 101, h: 15, text: '収入確定データ', pt: 11.25 },
          { name: 'Label45', kind: 'label', x: 217, y: 510, w: 101, h: 15, text: '入金確定データ', pt: 11.25 },
          { name: 'Label43', kind: 'label', x: 217, y: 444, w: 158, h: 15, text: '会計端末との誤差チェック', pt: 11.25 },
          { name: 'Label40', kind: 'label', x: 217, y: 384, w: 164, h: 15, text: '収入日計表の誤差チェック', pt: 11.25 },
          { name: 'Label41', kind: 'label', x: 217, y: 328, w: 164, h: 15, text: '入金日計表の誤差チェック', pt: 11.25 },
          { name: 'Label42', kind: 'label', x: 18, y: 280, w: 225, h: 15, text: '＜入金・収入確定データチェック＞', pt: 11.25, bold: true },
          { name: 'Label37', kind: 'label', x: 217, y: 182, w: 203, h: 15, text: '還付処理前データの一覧表出力', pt: 11.25 },
          { name: 'Label38', kind: 'label', x: 217, y: 126, w: 173, h: 15, text: '還付済データの一覧表出力', pt: 11.25 },
          { name: 'Label39', kind: 'label', x: 18, y: 23, w: 165, h: 15, text: '＜還付・未還付データ＞', pt: 11.25, bold: true },
          { name: 'btnSiyoryoShukei', kind: 'button', x: 525, y: 58, w: 170, h: 41, text: '施設使用料集計表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnShisetuKadoritu', kind: 'button', x: 525, y: 174, w: 170, h: 41, text: '部屋別稼働率集計情報', pt: 11.25, bg: '#ffffff' },
          { name: 'btnIventLayoutShiji', kind: 'button', x: 527, y: 458, w: 170, h: 41, text: 'レイアウト指示書', pt: 11.25, bg: '#ffffff' },
          { name: 'btnIventMoyoshiYotei', kind: 'button', x: 527, y: 573, w: 170, h: 41, text: '催物予定表（技術用）', pt: 11.25, bg: '#ffffff' },
          { name: 'btnGekkanRiyoYoyaku', kind: 'button', x: 527, y: 514, w: 170, h: 41, text: '月間利用予定表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnKadorituSyukeiJoho', kind: 'button', x: 525, y: 114, w: 170, h: 41, text: '施設別稼働率集計情報', pt: 11.25, bg: '#ffffff' },
          { name: 'btnGenmenSochiIchiran', kind: 'button', x: 525, y: 230, w: 170, h: 41, text: '減免措置一覧表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnBihinbetuShiyoZisseki', kind: 'button', x: 525, y: 289, w: 170, h: 41, text: '備品別使用実績一覧表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnZandakaCheck', kind: 'button', x: 34, y: 431, w: 170, h: 41, text: '残高チェック表', pt: 11.25, bg: '#ffffff' },
          { name: 'btnNyuKakNikkei', kind: 'button', x: 34, y: 315, w: 170, h: 41, text: '入金日計表チェック', pt: 11.25, bg: '#ffffff' },
          { name: 'btnShuKakNikkei', kind: 'button', x: 34, y: 371, w: 170, h: 41, text: '収入日計表チェック', pt: 11.25, bg: '#ffffff' },
          { name: 'btnSyunyuKakuteiJoho', kind: 'button', x: 34, y: 557, w: 170, h: 41, text: '収入確定情報', pt: 11.25, bg: '#ffffff' },
          { name: 'btnNyukinKakuteiJoho', kind: 'button', x: 34, y: 497, w: 170, h: 41, text: '入金確定情報', pt: 11.25, bg: '#ffffff' }
      ] }
  ] }
]