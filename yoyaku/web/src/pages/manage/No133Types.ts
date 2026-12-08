// Web管理（/manage/）の画面どうしで使う型
//   API（kikan/api の /api/webyoyaku/no133〜no137）が返す形
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）

/** 表の 1 行（現行 MN0002〜MN0004.tpl の列） */
export interface MnRow {
  wentymd: number
  wenthms: number
  wno: number
  kokcd: string
  /** e 終了・0 受付手続中・c 予約確定・1 CAN・2 キャン手続中・3 キャン停止中・9 NG */
  status: string
  statusName: string
  /** 直前割引（ステータスを青で出す） */
  waribiki: boolean
  /** 開催日（現行 %Y/%m/%e。1 桁の日は前が空白） */
  date: string
  week: string
  /** 時間帯（区分 1・区分 2 を全角空白でつないだもの） */
  apn: string
  part: string
  room: string
}

/** 申込を指すもの（現行の GET の wentymd・wenthms・wno） */
export interface MnKey {
  wentymd: string
  wenthms: string
  wno: string
}

/** MN0004 に渡すもの（現行は MN0003 の form の POST） */
export interface MnResult {
  rows: MnRow[]
  kokkj: string
  btn: string
  isemail: string[]
  email1: string
  email2: string
  title: string
  message: string
}

/** 申込番号の時刻（現行 string_format:"%06d"） */
export const hms6 = (n: number) => String(n).padStart(6, '0')
