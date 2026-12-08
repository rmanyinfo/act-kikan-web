// 研修交流センター申込（/reservation/）の画面どうしで使う型・小さな関数
//   API（kikan/api の /api/webyoyaku/no110〜no123）が返す形と、画面の中で持つ入力の形
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import type { NowInfo } from '../../components/NowDate'
import { ITEMFORMS_CHK, type Apn, type Vals } from './No114Rv0003Bihin'

export type { Apn, Vals }

/** RV0001 の年月の選択肢（/no110/init） */
export interface Init {
  years: { year: number; months: number[] }[]
}
export interface Cell {
  label: string
  cls: string
  date: string | null
  slots: string[]
}
export interface R2 {
  sysYear: string
  sysMon: string
  comm: string
  cals: { cd: string; name: string; url: string; weeks: Cell[][] }[]
  now: NowInfo
}
export type Opt = [number, string]
export interface Box {
  taiymd: string
  cd: string
  name: string
  apn: Apn
  kind: string
  /** 選択肢の種類（options のキー）。午後＋夜間の夜間の枠だけ kind（'P'）と違い 'N' */
  opt: string
  rowspan: number | null
  endDef: number
  holyday: boolean
  w: number
}
export interface R3 {
  boxes: Box[]
  options: Record<string, { comming: Opt[]; start: Opt[]; end: Opt[] }>
  actions: { name: string; enabled: boolean }[]
  itemDsp: Record<string, string>
  client: { uid: string; name: string; email: string }
  tkn: string
}

/** 選んだ日・区分 [日][部屋] => 区分の並び（A・P・N の順） */
export type Heya = Record<string, Record<string, Apn[]>>
/** 区分ごとの値 [日|部屋|区分] */
export type ByBox<T> = Record<string, T>
export const bk = (b: { taiymd: string; cd: string; apn: string }) => `${b.taiymd}|${b.cd}|${b.apn}`

export interface F3 {
  comming: ByBox<string>
  start: ByBox<string>
  end: ByBox<string>
  leave: ByBox<string>
  leaveDis: ByBox<boolean>
  isdsp: ByBox<boolean>
  ename: ByBox<string>
  isenamedsp: ByBox<boolean>
  do_not_need: string
  action_name: string
  do_follow: boolean
  email2: string
}

export const LIMIT = 6
export const WEEK = ['日', '月', '火', '水', '木', '金', '土']
export const APN_JP: Record<Apn, string> = { A: '午前', P: '午後', N: '夜間' }
/** 備品入力で入れた値 [日][部屋][区分] => 項目 => 値 */
export type Items = Record<string, Record<string, Record<string, Vals>>>

/** 現行：reg_ のどれか（設定済の判定の項目）に値があれば「設定済」 */
export function isSet(items: Items, taiymd: string, cd: string): boolean {
  const x = items[taiymd]?.[cd]
  if (!x) return false
  return Object.values(x).some((v) => ITEMFORMS_CHK.some((k) => !!v[k]))
}

