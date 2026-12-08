// No.8 施設予約の画面で使う型・定数・表示の関数（2026-12-08 ソース整理：No008ShisetuYoyaku.tsx の頭から、中身はそのまま移した）
import { type Message } from '../../api'

export const TITLE = '施設予約'
export const API = '/yoyaku/no008'
// 書類（区切り6b 2026-12-03）：ボタン → [種類, 帳票名（PrintDataForm に渡す名前）, ファイル名（テンプレート名）]
export type ShoruiKind = 'keikaku' | 'moushikomi' | 'kakunin' | 'henkou' | 'kkakunin'
export const SHORUI: Record<string, [ShoruiKind, string, string]> = {
  btnPrtKeikaku: ['keikaku', '事業計画書', '事業計画書ご案内'],
  btnPrtMoushikomi: ['moushikomi', '予約申込書', 'ご予約申込書送付ご案内'],
  btnPrtKakunin: ['kakunin', '予約確認書', 'ご予約確認書送付ご案内'],
  btnPrtHenkou: ['henkou', '変更確認書', 'ご予約変更確認書送付ご案内'],
  btnPrtKKakunin: ['kkakunin', '仮予約確認書', '仮予約確認書送付ご案内'],
}

export interface Code {
  cd: string
  nm: string
  suuji?: number
}
export interface Combos {
  genmen: Code[]
  saiji: Code[]
  tanto: Code[]
  tantoOld: Code[]
  mokuteki: Code[]
  yusen: Code[]
  naiyo: Code[]
  ryuui: Code[]
  outai: Code[]
  shisetu: Code[]
}
export interface Syosai {
  eda: string
  yoyeda: number
  /** 作業用の詳細（新規作成で足して、まだ登録していない） */
  work: boolean
  sisenm: string
  heyanm: string
  siyou: string
  youbi: string
  h1: string
  h2: string
  sta: string
  end: string
  torflg: number
  uchi: string
  syo: string
  bih: string
  zatu: string
  ryo: string
  memo: string
  can: string
}
export interface Seikyu {
  eda: string
  syurui: string
  kin: string
  seikyb: string
  nouki: string
  nyuymd: string
  jotai: string
}
export type K = Record<string, string | number>
/** 画面の値（サーバーへ送る形。No.11 と同じ） */
export interface Form {
  tx: Record<string, string>
  sel: Record<string, string>
  chk: Record<string, boolean>
}
/** サーバーからの確認（現行の MessageBox） */
export interface Confirm {
  id: string
  title: string
  message: string
  yesNo: boolean
  okText?: string | null
  cancelText?: string | null
  defaultCancel: boolean
  proceedOnCancel: boolean
}
export type PostResult =
  | { ok: true; message: string; warnings: Message[]; form: Form }
  | { ok: false; messages: Message[]; confirm: Confirm | null; form: Form | null; warnings: Message[]; reloadGrid?: boolean }
export type Mode = '登録' | '点検' | '弾込' | '取消'
export const EMPTY: Form = { tx: {}, sel: {}, chk: {} }
export const today = () => {
  const d = new Date()
  return `${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}/${String(d.getDate()).padStart(2, '0')}`
}
export interface Yoyaku {
  yoyano: string
  /** 採番した新しい予約番号（予約共通がまだ無い） */
  isNew: boolean
  /** 作業用の詳細がある */
  hasWork: boolean
  /** 現行 DaiSyoSai（false なら登録するまで詳細を開けない） */
  daiSyoSai: boolean
  token: string
  k: K
  seikyuZG: number
  alert: string
  mituno: string
  /** 予約の見積の件数（現行 intMituCnt）。2026-12-03 No.18 見積照会で追加 */
  mituCnt: number
  syosai: Syosai[]
  seikyu: Seikyu[]
  alertS: string
  alertS2: string
  cancelmati: boolean
  supports: { n: number; mihac: number }
  can: string
  net: string
  azukin: boolean
  biko1: string
  kakutei: boolean
  kakflg2: boolean
  btn: Record<string, boolean>
  messages: Message[]
}
export interface Tanto {
  no: number
  renkj: string
  renkn: string
  rensyo: string
  rentel: string
  renfax: string
  renkei: string
  mail1: string
  seijno: string
}
export interface Kokyaku extends Record<string, unknown> {
  tanto: Tanto[]
  alert: string
  azukin: boolean
}

/** 顧客を読むと顧客の値になる欄（直した値は捨てる） */
export const REN_TX = ['cmbRenkj', 'txtRenkn', 'txtRensyo', 'txtTelNum', 'txtFaxNum', 'txtKeiNum', 'txtMail1', 'txtSeiJno']
// 顧客備考・請求備考は「直した」に数えない（現行 btnTouroku_Color_CHG2：備考更新ボタンだけを赤紫にする）2026-12-03 区切り5
export const BIKO_TX = ['txtBiko2', 'txtbiko3']
export const KOK_TX = ['txtKokkj', 'txtKokkn', 'txtKokRya', 'txtZipNum', 'txtAddr1', 'txtAddr2', 'txtAddr3', 'txtAddr4', 'txtDaikj', 'txtDaikn', 'txtDaiyak', 'txtBiko2', ...REN_TX]
/** 直したあと押せない帳票・料金情報のボタン（現行 disp1・disp2・btnRyokin） */
export const DIRTY_OFF = ['btnRyokin', 'btnPrtKeikaku', 'btnPrtKeikakuHT', 'btnPrtMoushikomi', 'btnPrtKakunin', 'btnPrtHenkou', 'btnHTMout']
export const n0 = (v: unknown) => Number(v ?? 0).toLocaleString('ja-JP')
export const opt = (cs: Code[] | undefined) => (cs ?? []).map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
/** コンボの選び方：コードを数で比べる（現行 CInt(...) = 値） */
export const pick = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => Number(c.cd) === Number(v) && String(v) !== '')?.cd ?? ''
export const pickS = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => c.cd === String(v ?? ''))?.cd ?? ''
/** 画面を開いたときの印（現行 strsdhms = Now.ToString("yyMMddHHmmss")） */
export const makeSdhms = () => {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return `${p(d.getFullYear() % 100)}${p(d.getMonth() + 1)}${p(d.getDate())}${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`
}
export const isoToday = () => today().replace(/\//g, '-')
