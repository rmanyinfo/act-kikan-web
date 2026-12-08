// 予約状況確認（/status/）の画面どうしで使う型
//   API（kikan/api の /api/webyoyaku/no125・no126・no127）が返す形
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」

/** 申込 1 件の表示（現行 ST0001.tpl・ST0002.tpl の列） */
export interface StRow {
  /** wentymd-wenthms-wno */
  key: string
  /** e 終了・0 受付手続中・c 予約確定・1 キャンセル済・2 キャンセル手続中・3 キャンセル停止中・9 NG */
  status: string
  statusName: string
  /** 開催日（現行 %Y/%m/%e。1 桁の日は前が空白） */
  date: string
  week: string
  apn: string
  part: string
  room: string
}
/** ST0001：assign＝「キャンセル」、stop＝「停止」、''＝「-」 */
export interface ListRow extends StRow {
  btn: 'assign' | 'stop' | ''
}
/** ST0002：申込内容（キャンセル・停止） */
export interface ConfirmRow extends StRow {
  kind: string
}
/** 選んだもの（キーの並び） */
export interface StSel {
  assign: string[]
  stop: string[]
}

/** 現行 cngrow：表の行（見出しの行を 0 として）の奇数番目に色を付ける＝本文の 1・3・5 … 行目 */
export const stripe = (i: number) => (i % 2 === 0 ? { backgroundColor: '#FAEDDE' } : undefined)
