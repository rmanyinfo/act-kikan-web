// 直前割引予約（/discount/）の画面どうしで使う型・小さな関数
//   API（kikan/api の /api/webyoyaku/no103・no104・no107）が返す形と、画面の中で持つ入力の形
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import type { NowInfo } from '../../components/NowDate'
import type { ByBox } from '../reservation/No110Types'

export type Apn = 'A' | 'P' | 'N'
export const APNS: Apn[] = ['A', 'P', 'N']
export const APN_JP: Record<Apn, string> = { A: '午前', P: '午後', N: '夜間' }
export const WEEK = ['日', '月', '火', '水', '木', '金', '土']
/** 一度に選べる区分の数（現行 discount.js） */
export const LIMIT = 3

/** DC0001 の表の 1 行（/no103/init） */
export interface Row {
  taiymd: string
  m: number
  d: number
  w: number
  holyday: boolean
  /** 今日、または 21 時を過ぎた明日（全部 ×） */
  closed: boolean
  can: Record<Apn, boolean>
}
export interface Init {
  rows: Row[]
  now: NowInfo
}

/** 選んだ区分 [日] => 区分 */
export type Sel = Record<string, Apn[]>

export type Opt = [number, string]
export interface Box {
  taiymd: string
  apn: Apn
  /** 時刻の選択肢の組（Z・AP・PN・A・P・N）。午後＋夜間の夜間の枠は 'P'（現行のまま） */
  kind: string
  /** 選択肢の種類（options のキー）。午後＋夜間の夜間の枠だけ kind と違い 'N' */
  opt: string
  endDef: number
  holyday: boolean
  y: number
  m: number
  d: number
  w: number
}
export interface R4 {
  boxes: Box[]
  options: Record<string, { comming: Opt[]; start: Opt[]; end: Opt[] }>
  actions: { key: number; name: string; enabled: boolean }[]
  msg: string
  client: { uid: string; name: string; email: string }
  tkn: string
}

/** 区分ごとの値のキー [日|区分] */
export const bk = (b: { taiymd: string; apn: string }) => `${b.taiymd}|${b.apn}`

/** DC0001_detail の入力 */
export interface F4 {
  comming: ByBox<string>
  start: ByBox<string>
  end: ByBox<string>
  leave: ByBox<string>
  leaveDis: ByBox<boolean>
  isdsp: ByBox<boolean>
  ename: ByBox<string>
  isenamedsp: ByBox<boolean>
  piano: ByBox<boolean>
  action_name: string
  email2: string
}

/** DC0001_item（備品入力）の 1 区分の値。名前は現行の項目名（送るときに reg_ を付ける） */
export interface Item {
  target: string
  attend: string
  fee: string
  layout: string
  food: string
  baggage: string
  isfcnt: boolean
  fcnt: string
  syn: boolean
  cellochair: boolean
  cellochaircnt: string
  basschair: boolean
  basschaircnt: string
  memochk: boolean
  memo: string
}
export const emptyItem = (): Item => ({
  target: '0', attend: '', fee: '', layout: '0', food: '2', baggage: '0',
  isfcnt: false, fcnt: '0', syn: false, cellochair: false, cellochaircnt: '1', basschair: false, basschaircnt: '1', memochk: false, memo: '',
})
/** [日|区分] => 備品の値。null＝まだ「詳細の登録を終了する」をしていない */
export type Items = Record<string, Item> | null

/** 日付の表示（現行 date_format:'%Y年%m月%d日'|regex_replace:'/0([0-9])月/':' $1月'） */
export function ymdJp(taiymd: string): string {
  return `${taiymd.slice(0, 4)}年${taiymd.slice(4, 6)}月${taiymd.slice(6, 8)}日`.replace(/0([0-9])月/, ' $1月')
}
/** 曜日の色（祝日・日曜は red、土曜は blue） */
export function dayColor(holyday: boolean, w: number): string {
  return holyday || w === 0 ? 'red' : w === 6 ? 'blue' : ''
}
