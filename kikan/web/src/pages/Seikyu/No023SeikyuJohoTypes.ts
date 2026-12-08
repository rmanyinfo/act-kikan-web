// No.23 料金情報の画面で使う型・定数・表示の関数（2026-12-08 ソース整理：No023SeikyuJoho.tsx の頭から、中身はそのまま移した）
import { type Message } from '../../api'
import { type KanriColumn, type KanriRow } from '../Common/KanriList'

export const TITLE = '料金情報'
export const API = '/seikyu/no023'

export const NYUSTA = ['未納', '一部', '過納', '完納']
export const SEIKBN = ['通常', '還付']
export const NYUHO = ['現金', '振込']

export interface Code {
  cd: string
  nihong: string | null
}
export interface Combos {
  seisyu: Code[]
  nyukoz: Code[]
  toriyu: Code[]
  azukbn: Code[]
}

/** 料金情報検索結果の1行 */
export interface ResultRow {
  seisyu: string
  seisyunm: string
  seikbn: number
  bunkbn: number
  seino: string
  seikj: string
  gokeis: number
  seikyb: number
  nouki: number
  gokein: number
  nyuymd: number
  nyuho: number
  nyusta: number
  syorib: number
}

export interface Uchi {
  [k: string]: number
}
export interface Yoyaku {
  yoyano: string
  kokcd: string
  kokkj: string
  moyonm: string
  kounou: string
  genm: string
  genmri: string
  tekiflg: number
  saiji: number
  dankainm: string
  staymd: number
  endymd: number
  jikai: string
  jikainm: string
  seisaku: boolean
  seikyubiko: string
  kakflg: number
  sftng: number
  uchi: Uchi
}
export interface Seikyu {
  seisyu: string
  seisyunm: string
  seikbn: number
  bunkbn: number
  gokeis: number
  gokein: number
  kanpu: number
  seizan: number
  seikj: string
  seikn: string
  seitel: string
  seipst: string
  addr1: string
  addr2: string
  addr3: string
  addr4: string
  hakosu: number
  seino: string
  seikyb: number
  nouki: number
  gokeir: number
  seigaku: number
  kabusk: number
  kongos: number
  azuzan: number
  sftngSei: number
  konkas: number
  konkak: number
  uchi: Uchi
}
export interface NyukinDetail {
  no: string
  nyuymd: number
  gokkin: number
  zandak: number
  nyuho: number
  nyukoz: number
  biko: string
  ryoeda: number
  torkbn: number
  jyoyano: string
  kakflg: number
  kakymd: number
}
export interface Nyukin {
  nos: string[]
  count: number
  nyusyunm: string
  detail: NyukinDetail
}
export interface SearchRes {
  kind: 'yoyano' | 'kokcd' | 'aimai' | 'azukin' | 'none'
  yoyano?: string
  kokcd?: string
  rows: ResultRow[]
  gokei?: { seizai: number; nouzai: number; minyu: number }
  mino?: boolean
  rirekiAri?: boolean
  azukinAri?: boolean
  yoyaku?: Yoyaku
  messages?: Message[]
}
export interface DetailRes {
  yoyano: string
  /** 入金登録のとき、画面を開いたあとに予約共通が変わっていないかを見る（区切り3） */
  kyotuHash?: string
  rirekiAri: boolean
  yoyaku: Yoyaku | null
  seikyu: Seikyu | null
  nyukin: Nyukin | null
}
export type RirekiDetail = Record<string, string | number>

/** 請求情報修正で直せる欄（2026-12-02 区切り2） */
export interface EditForm {
  seikj: string
  seikn: string
  seitel: string
  seipst: string
  addr1: string
  addr2: string
  addr3: string
  addr4: string
  seikyb: string // yyyy-MM-dd（日付の入力欄）
  nouki: string
}
export const EMPTY_EDIT: EditForm = { seikj: '', seikn: '', seitel: '', seipst: '', addr1: '', addr2: '', addr3: '', addr4: '', seikyb: '', nouki: '' }
export interface SeikyuJRow {
  seikyujno: number
  kokpst: string | null
  addr1: string | null
  addr2: string | null
  addr3: string | null
  addr4: string | null
  seikj: string | null
  seikn: string | null
  seitel: string | null
  delflg: string | null
}
/** 預り金情報の欄（区切り4） */
export interface AzuForm {
  seino: string
  seieda: string
  kokcd: string
  kokkj: string
  nyuymd: string // yyyy-MM-dd
  azkbn: string
  nyukin: string
  azuzan: string
  nyuho: string
  nyukoz: string
  biko: string
  kakutei: boolean
  kakymd: string
  nyukinno: string
  henkinymd: number
}
export const EMPTY_AZU: AzuForm = {
  seino: '', seieda: '', kokcd: '', kokkj: '', nyuymd: '', azkbn: '', nyukin: '', azuzan: '', nyuho: '', nyukoz: '', biko: '',
  kakutei: false, kakymd: '', nyukinno: '', henkinymd: 0,
}
/** 呼び出した預り金（API の azukin） */
export interface AzuData {
  seino: string
  seieda: string
  kokcd: string
  kokkj: string
  azuzan: number
  nyuymd: number
  nyukin: number | null
  azkbn: string
  nyuho: string
  nyukoz: string
  biko: string
  kakutei: boolean
  kakymd: number
  nyukinno: string
  henkinymd: number
}
/** 預り金ありの1行 */
export interface AzuListRow {
  seino: string
  nyukinno: string
  azukbn: string
  nyuymd: number
  azukin: number
  azuzan: number
  nyuho: number
  nyukoz: number
  rewymd: number
  biko: string
}
/** 請求書発行の画面（区切り5a。API の print-info） */
export interface PrintMeisai {
  no: number
  recno: number
  siyou: string
  siyouSame: boolean
  name: string
  suryo: string
  a: string
  p: string
  n: string
  e: string
  tanka: string
  kin: string
  biko: string
}
export interface PrintInfo {
  seino: string
  seikyb: string
  nouki: string
  siyobs: string
  siyobe: string
  kokcd: string
  kokkj: string
  moyonm: string
  seisyu: string
  bunkbn: number
  sisetu: number
  bihin: number
  sonota: number
  syositu: number
  rei: number
  ssryo: number
  seigaku: number
  gokeis: number
  meisai: PrintMeisai[]
}
/** 20261201 → 2026-12-01（日付の入力欄） */
export const ymdInput = (v: number) => {
  if (!v || v <= 0) return ''
  const t = String(v).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
export const inputYmd = (v: string) => Number(v.replace(/-/g, '') || 0)
/**
 * 日付の欄に出す値。空なら今日（2026/12/07 現行アプリとの見比べ：現行の DateTimePicker は空にできず、クリアで今日を入れる
 * （SubSeikyuKinInfoDispSet・SubNyukinInfoDispSet・SubAzukinInfoDispSet の clear：.Value = ymd）。見せるだけで、持っている値は変えない
 */
export const orToday = (v: string) => {
  if (v !== '') return v
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export const n0 = (v: number | undefined | null) => (v === undefined || v === null ? '' : v.toLocaleString('ja-JP'))
/** 20261201 → 2026/12/01（0 は空。現行 FuncIntToYmd） */
export const ymd = (v: number | undefined | null) => {
  if (!v || v <= 0) return ''
  const t = String(v).padStart(8, '0')
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}

/** 入金履歴の 1 行（API nyukin-rireki） */
export type NyrRow = {
  syorib: number; no: string; nyusyu: string; nyuho: string; nyukoz: string; nyuymd: number
  gokkin: number; zandak: number; sta: string; torkbn: string; jyoyano: string; biko: string
}
/** 入金履歴の列（現行 FormNyuukinrireki.Designer の列） */
export const NYR_COLS: [string, number][] = [
  ['入金処理日', 95], ['入金番号', 90], ['入金種別', 80], ['入金方法', 70], ['口座', 130], ['入金日', 95],
  ['入金額', 95], ['請求残高', 95], ['状態', 55], ['取消理由', 110], ['充当先予約番号', 110], ['備考', 250],
]

/**
 * 料金情報の一覧の列（現行 FormSeikyuNyuryoku.Designer の dgvRresult と FuncRyokinResultDataSet）。
 * 先頭は「選択」のボタンの列（btnRsele・見出し " "・幅 70）。幅・寄せは現行どおり（請求番号・請求日・納期日は幅の指定なし＝既定の 100）。
 * 2026-12-04 古屋さん依頼「選択ボタンと数字の違いが」「ボタンとかも」
 */
export const COLS: KanriColumn[] = [
  { key: '選択', caption: ' ', width: 70, button: '選択' },
  { key: '請求種類', caption: '請求種類', width: 90, align: 'center' },
  { key: '区分', caption: '区分', width: 70, align: 'center' },
  { key: '分割', caption: '分割', width: 70, align: 'center' },
  { key: '請求番号', caption: '請求番号', width: 100, align: 'center' },
  { key: '請求者名', caption: '請求者名', width: 260, align: 'left' },
  { key: '請求金額', caption: '請求金額', width: 90, align: 'right' },
  { key: '請求日', caption: '請求日', width: 100, align: 'center' },
  { key: '納期日', caption: '納期日', width: 100, align: 'center' },
  { key: '入金済額', caption: '入金済額', width: 90, align: 'right' },
  { key: '最新入金日', caption: '最新入金日', width: 120, align: 'center' },
  { key: '入金方法', caption: '入金方法', width: 90, align: 'center' },
  { key: '状態', caption: '状態', width: 70, align: 'center' },
  { key: '入金処理日', caption: '入金処理日', width: 120, align: 'center' },
]

/** 一覧の表示（現行 FuncRyokinResultDataSet）。未納の行は最新入金日・入金方法を空にする */
export const toKanri = (r: ResultRow): KanriRow => {
  const nyusta = NYUSTA[r.nyusta] ?? ''
  const mino = nyusta === NYUSTA[0]
  return {
    _row: r,
    請求種類: r.seisyunm,
    区分: SEIKBN[r.seikbn] ?? '',
    分割: String(r.bunkbn),
    請求番号: r.seino,
    請求者名: r.seikj,
    請求金額: n0(r.gokeis),
    請求日: ymd(r.seikyb),
    納期日: ymd(r.nouki),
    入金済額: n0(r.gokein),
    最新入金日: mino ? '' : ymd(r.nyuymd),
    入金方法: mino || r.nyuymd <= 0 ? '' : (NYUHO[r.nyuho] ?? ''),
    状態: nyusta,
    入金処理日: ymd(r.syorib),
  }
}

/**
 * 請求書削除・入金処理するのボタン（現行 SubbtnSdeleteSet）
 *   一覧の中で、分割でない一番大きい請求番号の行を選び、それが未納で、そのあとの分割の請求が全部未納なら削除できる。
 *   金額 0 で完納の分割でない請求も削除できる。入金処理は、その状態が完納でなければ押せる。
 */
export function sdeleteState(rows: ResultRow[], sel: number): { sdelete: boolean; nnyusyo: boolean } {
  let lastRow = -1
  let bunkbn = 0
  let status = ''
  let sbango = '0000000-00'
  for (let i = rows.length - 1; i >= 0; i--) {
    if (sbango < rows[i].seino && rows[i].bunkbn === 0) {
      sbango = rows[i].seino
      bunkbn = rows[i].bunkbn
      status = NYUSTA[rows[i].nyusta] ?? ''
      lastRow = i
    }
  }
  let bunAll = true
  for (let i = rows.length - 1; i >= 0; i--) {
    if (sbango < rows[i].seino && rows[i].bunkbn === 1 && NYUSTA[rows[i].nyusta] !== '未納') bunAll = false
  }
  let sdelete = sel === lastRow && bunkbn === 0 && status === '未納' && bunAll
  if (!sdelete) {
    const r = rows[sel]
    status = NYUSTA[r.nyusta] ?? ''
    if (r.bunkbn === 0 && r.gokeis === 0 && status === '完納') sdelete = true
  }
  return { sdelete, nnyusyo: status !== '完納' }
}
