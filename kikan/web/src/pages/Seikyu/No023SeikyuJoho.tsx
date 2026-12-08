// No.23 請求情報（画面の題名は「料金情報」。現行 Act.Seikyu.SeikyuNyuryoku の FormSeikyuNyuryoku）
//
// 区切り1（表示）で現行のまま再現したもの：
//   ・検索（btnKread_Click）：予約番号 → その予約の請求、顧客CD → その顧客の全予約の請求、
//     どちらも空なら請求者名・催物名・請求金額のあいまい検索（完納除く）。見つからなければ「該当する請求データがありません。」
//     預り金のダミー予約の番号なら「預り金番号で検索されました。…」
//   ・料金情報検索結果（未納の行は最新入金日・入金方法を空に）、合計（請求済額・納入済額・未入金）、未納の表示
//   ・予約情報（次回請求種類）、請求備考、予約使用料
//   ・行を選ぶと、請求情報・請求金額情報・請求内訳・入金情報（複数入金は入金番号で選び直せる）を出す（FuncRyokinGridSelectSet）
//     複数入金なら「複数入金があります。…」（入金履歴の画面は区切り3）
//   ・削除情報表示（削除された請求をグレー・赤字で出す。もう一度押すと戻る）・削除情報照会（削除済請求情報）
//   ・編集中の印（ほかの人が同じ予約を開いていれば「編集中：名前」。請求書作成・修正・削除・入金処理は押せない）
//     Web版は、画面を閉じたとき・別の予約に移ったときに消し、12時間より古い印はないものとして扱う（確認事項 18。仮）
// 入金履歴（FormNyuukinrireki）は 2026-12-03 に作成（古屋さん依頼「お金：No.23 請求情報の残り」）
// 区切り2：請求書作成・修正・削除／区切り3：入金・取消入金／区切り4：預り金／区切り5：請求書・領収書・請求分割（2026-12-02）
// 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
import { type KeyboardEvent as ReactKeyboardEvent, useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, apiSendOnUnload, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no023.json'
import sakujyoLayout from '../../layouts/no023_FormSeikyuSakujyo.json'
import seikyujLayout from '../../layouts/no023_FormSeikyuJyusyoTourokuSub.json'
import azukinLayout from '../../layouts/no023_FormSeikyuAzukin.json'
import printLayout from '../../layouts/no023_FormSeikyuSyuturyoku.json'
import bunkatuLayout from '../../layouts/no023_FormSeikyuBunkatu.json'
import nyrLayout from '../../layouts/no023_FormNyuukinrireki.json'
import No023Bunkatu, { type BunkatuHeader } from './No023Bunkatu'
import No025SeikyuKensaku from './No025SeikyuKensaku'
import No026SeikyuTaisho from './No026SeikyuTaisho'
import no025Layout from '../../layouts/no025.json'
import no026Layout from '../../layouts/no026.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import GridButton from '../../components/GridButton'

const TITLE = '料金情報'
const API = '/seikyu/no023'

const NYUSTA = ['未納', '一部', '過納', '完納']
const SEIKBN = ['通常', '還付']
const NYUHO = ['現金', '振込']

interface Code {
  cd: string
  nihong: string | null
}
interface Combos {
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

interface Uchi {
  [k: string]: number
}
interface Yoyaku {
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
interface Seikyu {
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
interface NyukinDetail {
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
interface Nyukin {
  nos: string[]
  count: number
  nyusyunm: string
  detail: NyukinDetail
}
interface SearchRes {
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
interface DetailRes {
  yoyano: string
  /** 入金登録のとき、画面を開いたあとに予約共通が変わっていないかを見る（区切り3） */
  kyotuHash?: string
  rirekiAri: boolean
  yoyaku: Yoyaku | null
  seikyu: Seikyu | null
  nyukin: Nyukin | null
}
type RirekiDetail = Record<string, string | number>

/** 請求情報修正で直せる欄（2026-12-02 区切り2） */
interface EditForm {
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
const EMPTY_EDIT: EditForm = { seikj: '', seikn: '', seitel: '', seipst: '', addr1: '', addr2: '', addr3: '', addr4: '', seikyb: '', nouki: '' }
interface SeikyuJRow {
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
interface AzuForm {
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
const EMPTY_AZU: AzuForm = {
  seino: '', seieda: '', kokcd: '', kokkj: '', nyuymd: '', azkbn: '', nyukin: '', azuzan: '', nyuho: '', nyukoz: '', biko: '',
  kakutei: false, kakymd: '', nyukinno: '', henkinymd: 0,
}
/** 呼び出した預り金（API の azukin） */
interface AzuData {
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
interface AzuListRow {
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
interface PrintMeisai {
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
interface PrintInfo {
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
const ymdInput = (v: number) => {
  if (!v || v <= 0) return ''
  const t = String(v).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const inputYmd = (v: string) => Number(v.replace(/-/g, '') || 0)
/**
 * 日付の欄に出す値。空なら今日（2026/12/07 現行アプリとの見比べ：現行の DateTimePicker は空にできず、クリアで今日を入れる
 * （SubSeikyuKinInfoDispSet・SubNyukinInfoDispSet・SubAzukinInfoDispSet の clear：.Value = ymd）。見せるだけで、持っている値は変えない
 */
const orToday = (v: string) => {
  if (v !== '') return v
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

const n0 = (v: number | undefined | null) => (v === undefined || v === null ? '' : v.toLocaleString('ja-JP'))
/** 20261201 → 2026/12/01（0 は空。現行 FuncIntToYmd） */
const ymd = (v: number | undefined | null) => {
  if (!v || v <= 0) return ''
  const t = String(v).padStart(8, '0')
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}

/** 入金履歴の 1 行（API nyukin-rireki） */
type NyrRow = {
  syorib: number; no: string; nyusyu: string; nyuho: string; nyukoz: string; nyuymd: number
  gokkin: number; zandak: number; sta: string; torkbn: string; jyoyano: string; biko: string
}
/** 入金履歴の列（現行 FormNyuukinrireki.Designer の列） */
const NYR_COLS: [string, number][] = [
  ['入金処理日', 95], ['入金番号', 90], ['入金種別', 80], ['入金方法', 70], ['口座', 130], ['入金日', 95],
  ['入金額', 95], ['請求残高', 95], ['状態', 55], ['取消理由', 110], ['充当先予約番号', 110], ['備考', 250],
]

/**
 * 料金情報の一覧の列（現行 FormSeikyuNyuryoku.Designer の dgvRresult と FuncRyokinResultDataSet）。
 * 先頭は「選択」のボタンの列（btnRsele・見出し " "・幅 70）。幅・寄せは現行どおり（請求番号・請求日・納期日は幅の指定なし＝既定の 100）。
 * 2026-12-04 古屋さん依頼「選択ボタンと数字の違いが」「ボタンとかも」
 */
const COLS: KanriColumn[] = [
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
const toKanri = (r: ResultRow): KanriRow => {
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

interface Props {
  user: LoginUser
  /** 呼び出し元から渡された予約番号・請求番号（「1234567-01」）。現行の起動引数 */
  yoyano: string
  seino: string
  onClose: () => void
}

export default function No023SeikyuJoho({ user, yoyano: argYoyano, seino: argSeino, onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  // cancel：キャンセルを押したときの処理（区切り4で追加。現行の「預り金として登録しますか？」のキャンセルなど）
  const [confirm, setConfirm] = useState<{ title: string; message: string; then: () => void; cancel?: () => void } | null>(null)
  const [busy, setBusy] = useState(false)

  // 検索
  const [kyoyano, setKyoyano] = useState('')
  const [kkokcd, setKkokcd] = useState('')
  // 2026/12/07 現行アプリとの見比べ：「施設予約」は、開いた直後・クリアのあと（SubSearchInfoDispSet(used)）は押せる。
  // 予約番号・顧客コードの文字が変わると（txtKyoyano/txtKkokcd_TextChanged → SubCheckShisetsuYoyaku）両方入っているときだけ押せる
  const [shisetuOn, setShisetuOn] = useState(true)
  // 値が変わったときだけ見る（開発の StrictMode で効果が 2 回走っても変わらないように）。クリアのあとの 1 回は押せるにする
  const shisetuReset = useRef(false)
  const shisetuPrev = useRef({ y: '', k: '' })
  // 2026/12/07 現行アプリとの見比べ：「クリア」は Designer で押せない（btnClear.Enabled = False）。検索すると押せる（btnKread_Click）。そのあと押せなくはしない
  const [clearOn, setClearOn] = useState(false)
  useEffect(() => {
    const p = shisetuPrev.current
    if (p.y === kyoyano && p.k === kkokcd) return
    shisetuPrev.current = { y: kyoyano, k: kkokcd }
    if (shisetuReset.current) {
      shisetuReset.current = false
      setShisetuOn(true)
      return
    }
    setShisetuOn(kyoyano.trim() !== '' && kkokcd.trim() !== '')
  }, [kyoyano, kkokcd])
  const [kokcdLocked, setKokcdLocked] = useState(false)
  const [kseikj, setKseikj] = useState('')
  const [kmoyonm, setKmoyonm] = useState('')
  const [kgokeis, setKgokeis] = useState('')
  const [kannogai, setKannogai] = useState(false)
  const [editName, setEditName] = useState('')

  // 結果
  const [res, setRes] = useState<SearchRes | null>(null)
  const [rireki, setRireki] = useState<ResultRow[] | null>(null) // 削除情報表示中
  const [rirekiAri, setRirekiAri] = useState(false)
  const [sel, setSel] = useState<number>(-1)
  const [rirekiSel, setRirekiSel] = useState<number>(-1)
  const [yoyaku, setYoyaku] = useState<Yoyaku | null>(null)
  const [detail, setDetail] = useState<DetailRes | null>(null)
  const [nyukinSel, setNyukinSel] = useState<NyukinDetail | null>(null)
  const [rirekiDlg, setRirekiDlg] = useState<RirekiDetail | null>(null)
  // 入金履歴（現行 FormNyuukinrireki）。選んで戻ると、その入金番号と入金種別を入金情報に出す
  const [nyr, setNyr] = useState<{ row: ResultRow; bunkbn: number; rows: NyrRow[] } | null>(null)
  const [nyrSel, setNyrSel] = useState(-1)
  const [nyusyuOv, setNyusyuOv] = useState<string | null>(null)
  const yoyanoRef = useRef<HTMLInputElement>(null)

  const fail = useCallback((e: unknown) => {
    if (e instanceof ApiError) setMessages(e.messages)
    else setMessages([{ title: 'エラー', message: String(e) }])
  }, [])

  /** 編集中の印（現行 FuncDispchkCheck・SubEditTantoDisp） */
  const lock = useCallback(async (yoyano: string) => {
    try {
      const r = await apiSend<{ editName: string }>('POST', `${API}/lock`, { yoyano })
      setEditName(r.editName)
    } catch (e) {
      fail(e)
    }
  }, [fail])

  const clearResult = () => {
    setEditMode(false)
    setCreateMode(false)
    setRes(null)
    setRireki(null)
    setRirekiAri(false)
    setSel(-1)
    setRirekiSel(-1)
    setYoyaku(null)
    setDetail(null)
    setNyukinSel(null)
  }

  /** 検索（現行 btnKread_Click）。戻り値は一覧 */
  const search = useCallback(async (q: { yoyano: string; kokcd: string; seikj: string; moyonm: string; gokeis: string; kannogai: boolean }): Promise<ResultRow[]> => {
    setBusy(true)
    clearResult()
    try {
      if (q.yoyano.trim() !== '') await lock(q.yoyano.trim())
      const p = new URLSearchParams({ yoyano: q.yoyano, kokcd: q.kokcd, seikj: q.seikj, moyonm: q.moyonm, gokeis: q.gokeis, kannogai: q.kannogai ? '1' : '0' })
      const r = await apiGet<SearchRes>(`${API}/search?${p.toString()}`)
      setClearOn(true)
      if (r.kind === 'none') return []
      setRes(r)
      if (r.yoyano) setKyoyano(r.yoyano)
      if (r.kokcd) {
        setKkokcd(r.kokcd)
        setKokcdLocked(r.kind !== 'kokcd' && r.kind !== 'aimai')
      }
      setRirekiAri(!!r.rirekiAri)
      setYoyaku(r.yoyaku ?? null)
      if (r.messages?.length) setMessages(r.messages)
      return r.rows
    } catch (e) {
      if (e instanceof ApiError) {
        setMessages(e.messages)
      } else fail(e)
      return []
    } finally {
      setBusy(false)
      setTimeout(() => yoyanoRef.current?.focus(), 0)
    }
  }, [fail, lock])

  /** 行を選んだとき（現行 FuncRyokinGridSelectSet） */
  const select = useCallback(async (rows: ResultRow[], i: number, fromClick: boolean) => {
    const row = rows[i]
    if (!row) return
    setSel(i)
    const yoyano = row.seino.split('-')[0]
    setKyoyano(yoyano)
    await lock(yoyano)
    try {
      const d = await apiGet<DetailRes>(`${API}/detail?seino=${encodeURIComponent(row.seino)}`)
      setDetail(d)
      setNyukinSel(d.nyukin?.detail ?? null)
      setNyusyuOv(null)
      if (d.rirekiAri) setRirekiAri(true)
      if (d.yoyaku) {
        setYoyaku(d.yoyaku)
        setKkokcd(d.yoyaku.kokcd)
      }
      // 2017.08.22 複数入金ありなら、入金履歴を見るか聞く（行をクリックしたときだけ）
      if (fromClick && d.nyukin && d.nyukin.count > 1) {
        setConfirm({
          title: '複数入金',
          message: '複数入金があります。\n入金状況を確認または選択してから処理を行って下さい。',
          then: () => void openNyr(rows[i]),
        })
      }
    } catch (e) {
      fail(e)
    }
  }, [fail, lock])

  // 起動（現行 Load・Shown）
  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
    const seino = argSeino.trim()
    const sp = seino.split('-')
    if (seino !== '' && Number(sp[0]) > 0) {
      // 請求番号あり：その予約で検索して、その行を選ぶ（FuncRyokinGridSeleSet）
      const y = sp[0].length <= 7 ? sp[0].padStart(7, '0').slice(-7) : sp[0].substring(0, 7)
      const target = `${y}-${String(Number(sp[1] ?? 0)).padStart(2, '0')}`
      setKyoyano(y)
      void search({ yoyano: y, kokcd: '', seikj: '', moyonm: '', gokeis: '', kannogai: false }).then((rows) => {
        const i = rows.findIndex((r) => r.seino === target)
        if (i >= 0) void select(rows, i, false)
      })
    } else if (Number(argYoyano) > 0) {
      const y = String(Number(argYoyano)).padStart(7, '0')
      setKyoyano(y)
      void search({ yoyano: y, kokcd: '', seikj: '', moyonm: '', gokeis: '', kannogai: false })
    }
    // ブラウザのタブ・ウィンドウを閉じる／再読み込みするときも、自分の印を消す
    // 2026-12-04 古屋さん依頼（抜け漏れ調査 3-1「編集中の印が、タブを閉じたときに消えない」）
    const onPageHide = () => apiSendOnUnload('DELETE', `${API}/lock`)
    window.addEventListener('pagehide', onPageHide)
    // 閉じたら自分の印を消す（現行 Closing・Disposed の FuncBeforeDispchkDelete）
    return () => {
      window.removeEventListener('pagehide', onPageHide)
      void apiSend('DELETE', `${API}/lock`, {}).catch(() => undefined)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])


  // ── 区切り2：請求情報修正・請求書削除（2026-12-02 古屋さん依頼「No.23 請求情報 区切り2」）
  const [editMode, setEditMode] = useState(false)
  const [ef, setEf] = useState<EditForm>(EMPTY_EDIT)
  const [seikyujDlg, setSeikyujDlg] = useState<SeikyuJRow[] | null>(null)
  const [seikyujSel, setSeikyujSel] = useState(-1)

  /** 選び直し（現行：登録・更新・削除のあとに検索し直して、その行を選ぶ） */
  const reload = async (seino: string | null) => {
    const y = seino ? seino.split('-')[0] : kyoyano
    const rows2 = await search({ yoyano: y, kokcd: '', seikj: '', moyonm: '', gokeis: '', kannogai: false })
    if (seino) {
      const i = rows2.findIndex((r) => r.seino === seino)
      if (i >= 0) await select(rows2, i, false)
    }
  }

  /** 請求情報修正（現行 btnSedit_Click）：もう一度押すと、確認して元に戻す */
  const toggleEdit = () => {
    if (!editMode) {
      if (!seikyu) return
      setEf({
        seikj: seikyu.seikj, seikn: seikyu.seikn, seitel: seikyu.seitel, seipst: seikyu.seipst,
        addr1: seikyu.addr1, addr2: seikyu.addr2, addr3: seikyu.addr3, addr4: seikyu.addr4,
        seikyb: ymdInput(seikyu.seikyb), nouki: ymdInput(seikyu.nouki),
      })
      setEditMode(true)
      return
    }
    setConfirm({ title: '請求書修正', message: '入力中の内容は全てクリアされますが、よろしいですか？', then: () => setEditMode(false) })
  }

  /** 登録/更新（修正のとき。現行 btnSregist_Click の update） */
  const saveEdit = () =>
    setConfirm({
      title: '請求書更新',
      message: '修正登録します。\n\nよろしいですか？',
      then: async () => {
        if (!seikyu) return
        try {
          const r = await apiSend<{ messages: Message[] }>('PUT', `${API}/seikyu`, {
            seino: seikyu.seino, ...ef, seikyb: inputYmd(ef.seikyb), nouki: inputYmd(ef.nouki),
          })
          setEditMode(false)
          await reload(seikyu.seino)
          setMessages(r.messages)
        } catch (e) {
          fail(e)
        }
      },
    })

  /** 請求書削除（現行 btnSdelete_Click） */
  const deleteSeikyu = async () => {
    if (!seikyu) return
    try {
      const c = await apiGet<{ ok: boolean; message?: string }>(`${API}/delete-check?seino=${encodeURIComponent(seikyu.seino)}`)
      if (!c.ok) return // 分割の子の請求：現行どおり何もしない
      setConfirm({
        title: '請求書削除',
        message: c.message ?? '',
        then: async () => {
          try {
            const r = await apiSend<{ messages: Message[] }>('DELETE', `${API}/seikyu`, { seino: seikyu.seino })
            setMessages(r.messages)
            await reload(null)
          } catch (e) {
            fail(e)
          }
        },
      })
    } catch (e) {
      fail(e)
    }
  }

  // ── 区切り2b：請求書作成（現行 btnScreate_Click・cmbSKseisyu_SelectedValueChanged・btnSregist_Click の作成）
  const [createMode, setCreateMode] = useState(false)
  const [cSeisyu, setCSeisyu] = useState('3')
  const [cSeikbn, setCSeikbn] = useState(0)
  const [cDisp, setCDisp] = useState<Record<string, number> | null>(null)

  const calcCreate = async (seisyu: string, seikbn: number, keepSeikbn = false) => {
    try {
      const r = await apiSend<{ disp: Record<string, number>; nouki: number | null; seikyusaki: EditForm | null; seikbn: number }>('POST', `${API}/calc`, {
        yoyano: kyoyano, seisyu, seikbn,
      })
      setCDisp(r.disp)
      setEf((x) => ({
        ...x,
        ...(r.seikyusaki ? { ...r.seikyusaki, seikyb: x.seikyb, nouki: x.nouki } : {}),
        ...(r.nouki ? { nouki: ymdInput(r.nouki) } : {}),
      }))
      if (!keepSeikbn) setCSeikbn(r.seikbn)
    } catch (e) {
      fail(e)
    }
  }

  const toggleCreate = async () => {
    if (createMode) {
      setConfirm({ title: '請求書作成', message: '入力中の内容は全てクリアされますが、よろしいですか？', then: () => setCreateMode(false) })
      return
    }
    try {
      const r = await apiGet<{ seikyusaki: EditForm; today: number; messages?: Message[] }>(`${API}/create-init?yoyano=${encodeURIComponent(kyoyano)}`)
      setEf({ ...r.seikyusaki, seikyb: ymdInput(r.today), nouki: ymdInput(r.today) })
      if (r.messages?.length) setMessages(r.messages)
      setCreateMode(true)
      setCSeisyu('3')
      setCSeikbn(0)
      // Web版は選んだ時点（3割）で計算する（現行は種類を選び直すまで計算しない）
      await calcCreate('3', 0)
    } catch (e) {
      fail(e)
    }
  }

  const saveCreate = async () => {
    const body = { yoyano: kyoyano, seisyu: cSeisyu, seikbn: cSeikbn, ...ef, seikyb: inputYmd(ef.seikyb), nouki: inputYmd(ef.nouki) }
    try {
      const ck = await apiSend<{ ok: boolean; exists: boolean }>('POST', `${API}/seikyu`, { ...body, checkOnly: true })
      const name = combos?.seisyu.find((c) => c.cd === cSeisyu)?.nihong ?? ''
      const doSave = async () => {
        try {
          const r = await apiSend<{ messages: Message[]; seino: string }>('POST', `${API}/seikyu`, body)
          setCreateMode(false)
          await reload(r.seino)
          setMessages(r.messages)
        } catch (e) {
          fail(e)
        }
      }
      setConfirm({
        title: '請求書登録',
        message: `"${name}" 請求書を登録します。\n\nよろしいですか？`,
        then: () =>
          ck.exists
            ? setTimeout(() => setConfirm({ title: '請求書登録', message: `${name}は請求済ですが、登録しますか？`, then: () => void doSave() }), 0)
            : void doSave(),
      })
    } catch (e) {
      fail(e)
    }
  }

  // ── 区切り3：入金・取消入金（現行 btnNyukinInfoProcess_Click・btnNyukinInfoCancel_Click・btnNyukinInfoRegist_Click・
  //    btnNyukinInfoCancelRegist_Click・btnNyukinUPD_Click）。2026-12-02 古屋さん依頼「No.23 請求情報 区切り3」
  const [nyuMode, setNyuMode] = useState<null | 'add' | 'cancel'>(null)
  const [nf, setNf] = useState({ nyuymd: '', gokkin: '', nyuho: '', nyukoz: '', biko: '', kakutei: false, kakymd: '', torkbn: '', jyoyano: '', nyuzan: 0, nyusyu: '' })
  const [tk, setTk] = useState({ torkbn: '', jyoyano: '' })
  useEffect(() => {
    setTk({ torkbn: nyukinSel && nyukinSel.torkbn !== 0 ? String(nyukinSel.torkbn) : '', jyoyano: nyukinSel?.jyoyano ?? '' })
  }, [nyukinSel])
  const todayInput = () => {
    const d = new Date()
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  }
  const kozCd = (name: string) => combos?.nyukoz.find((c) => (c.nihong ?? '') === name)?.cd ?? ''

  /** 入金処理する（もう一度押すと入金をやめる） */
  const toggleNyukin = () => {
    const s = detail?.seikyu
    if (nyuMode === 'add' || !s) {
      setNyuMode(null)
      setJuto('')
      setAzukinAmt(0)
      return
    }
    const kanpu = s.seikbn === 1
    let nyuho = '0'
    let nyukoz = ''
    // 2017.07.28 市負担は「振込」「市負担」
    if (s.seisyu === 'C') {
      nyuho = '1'
      nyukoz = kozCd('市負担')
    }
    // 還付の請求は「振込」・最初の口座・確定処理日を指定
    if (kanpu) {
      nyuho = '1'
      nyukoz = combos?.nyukoz[0]?.cd ?? ''
    }
    setNf({ nyuymd: todayInput(), gokkin: String(s.seizan), nyuho, nyukoz, biko: '', kakutei: kanpu, kakymd: todayInput(), torkbn: '', jyoyano: '', nyuzan: 0, nyusyu: '完納' })
    setNyuMode('add')
  }

  /** 入金金額を入れ終わったとき（現行 txtNgokkin_Leave）：入金後残高・入金種別。多すぎるときは預り金の確認 */
  const leaveGokkin = () => {
    const s = detail?.seikyu
    if (nyuMode !== 'add' || !s) return
    const g = Number(nf.gokkin.replace(/,/g, '')) || 0
    const zan = s.seizan - g
    if (zan < 0) {
      // 現行：OK なら多い分を預り金として覚え（入金は請求残高の分だけ登録し、そのあと預り金の新規登録へ）、
      // キャンセルなら入金金額を請求残高に戻す（txtNgokkin_Leave）
      setNf((x) => ({ ...x, gokkin: String(g) }))
      setConfirm({
        title: '入金入力',
        message: `${(-zan).toLocaleString('ja-JP')}円 を預り金として登録しますか？`,
        then: () => setAzukinAmt(-zan),
        cancel: () => {
          setAzukinAmt(0)
          setNf((x) => ({ ...x, gokkin: String(s.seizan), nyuzan: 0, nyusyu: '完納' }))
        },
      })
      return
    }
    setAzukinAmt(0)
    setNf((x) => ({ ...x, gokkin: String(g), nyuzan: zan, nyusyu: zan === 0 ? '完納' : '一部入金' }))
  }

  /** 取消入金する（もう一度押すとやめる） */
  const toggleCancel = () => {
    const s = detail?.seikyu
    if (nyuMode === 'cancel' || !s || !nyukinSel) {
      setNyuMode(null)
      return
    }
    const price = nyukinSel.gokkin
    setNf({
      nyuymd: ymdInput(nyukinSel.nyuymd), gokkin: String(-price), nyuho: String(nyukinSel.nyuho), nyukoz: nyukinSel.nyuho === 0 ? '' : String(nyukinSel.nyukoz),
      biko: nyukinSel.no, kakutei: false, kakymd: ymdInput(nyukinSel.nyuymd), torkbn: '', jyoyano: '',
      nyuzan: s.gokeis - s.gokein + price, nyusyu: '取消',
    })
    setNyuMode('cancel')
    setMessages([{ title: '取消入金', message: '内容を確認・修正し取消入金登録を押下して下さい。' }])
  }

  /** 入金登録・取消入金登録 */
  const saveNyukin = async () => {
    const s = detail?.seikyu
    if (!s || !nyuMode) return
    const body = {
      // 現行：預り金として登録する分は入金金額から引く（btnNyukinInfoRegist_Click の gokkin -= _azukin）
      seino: s.seino, kind: nyuMode, gokkin: (Number(nf.gokkin.replace(/,/g, '')) || 0) - (nyuMode === 'add' ? azukinAmt : 0), nyuymd: inputYmd(nf.nyuymd),
      nyuho: nf.nyuho === '' ? null : Number(nf.nyuho), nyukoz: nf.nyukoz === '' ? null : Number(nf.nyukoz),
      biko: nf.biko, kakutei: nf.kakutei, kakymd: inputYmd(nf.kakymd), torkbn: Number(nf.torkbn || 0), jyoyano: nf.jyoyano,
      kyotuHash: detail?.kyotuHash ?? '',
      jutoSeino: nyuMode === 'add' ? juto : '',
    }
    try {
      const ck = await apiSend<{ shifutanConfirm: boolean; confirm: { title: string; message: string } }>('POST', `${API}/nyukin`, { ...body, checkOnly: true })
      const doSave = async () => {
        try {
          const r = await apiSend<{ nno: string; messages: Message[]; ryosyu?: boolean }>('POST', `${API}/nyukin`, body)
          setNyuMode(null)
          const amt = nyuMode === 'add' ? azukinAmt : 0
          setJuto('')
          setAzukinAmt(0)
          await reload(s.seino)
          if (amt > 0) {
            // 現行：入金のあと、多かった分の預り金を新規登録する状態にする（btnNyukinInfoRegist_Click の nyukin_addnew）
            await startFromNyukin(amt)
            setMessages([...r.messages, { title: '入金入力', message: '引き続き、預り金預り金区分を指定して預り金を新規登録して下さい。' }])
          } else if (r.ryosyu) {
            // 現行：現金の入金のあと、領収書を自動で印刷。Web 版は確認してから印刷の画面を開く（ポップアップを止められないよう、押したときに開く）
            // 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」：
            // 印刷しなかったとき・できなかったときは、現行どおり「領収書を発行しておりません。」を出す（btnNyukinInfoRegist_Click）
            setConfirm({
              title: '領収書',
              message: `入金番号 ${r.nno} の領収書を印刷します。`,
              then: () => void printRyosyu(r.nno, false, true),
              cancel: () => setMessages([{ title: '領収書', message: '領収書を発行しておりません。' }]),
            })
          } else if (r.messages.length) setMessages(r.messages)
        } catch (e) {
          fail(e)
        }
      }
      const askMain = () => setConfirm({ title: ck.confirm.title, message: ck.confirm.message, then: () => void doSave() })
      if (ck.shifutanConfirm) {
        setConfirm({ title: '入金入力', message: '市負担口座振込以外が選択されていますがよろしいですか？', then: () => setTimeout(askMain, 0) })
      } else {
        askMain()
      }
    } catch (e) {
      fail(e)
    }
  }

  /** 取消理由の「更新」（現行 btnNyukinUPD_Click） */
  const updateTkriyu = () => {
    if (!nyukinSel || !detail?.seikyu) return
    const seino = detail.seikyu.seino
    setConfirm({
      title: '取消理由更新',
      message: '入金情報の取消理由を更新します。',
      then: async () => {
        try {
          await apiSend('PUT', `${API}/nyukin-tkriyu`, { nno: nyukinSel.no, torkbn: Number(tk.torkbn || 0), jyoyano: tk.jyoyano })
          await reload(seino)
        } catch (e) {
          fail(e)
        }
      },
    })
  }
  // ── 区切り4：預り金（現行 btnAazusyo_Click・btnAsaiyobi_Click・btnAzukinInfoRegist_Click・btnAedit_Click・btnAdelete_Click・
  //    btnAhenkin_Click・btnAhenkintouroku_Click・btnAnyujyu_Click・FormSeikyuAzukin）。2026-12-02 古屋さん依頼「No.23 請求情報 区切り4」
  //    ready：預り金処理する（番号なし）／addnew：採番した／update：呼び出した預り金／henkin：返金の入力中／nyukin：入金の多い分から作る
  const [azuMode, setAzuMode] = useState<null | 'ready' | 'addnew' | 'update' | 'henkin' | 'nyukin'>(null)
  const [af, setAf] = useState<AzuForm>(EMPTY_AZU)
  /** 入金の多い分（預り金にする額。現行 _azukin） */
  const [azukinAmt, setAzukinAmt] = useState(0)
  /** 入金充当する預り金の番号（7桁。現行 txtAseino） */
  const [juto, setJuto] = useState('')
  const [azuDlg, setAzuDlg] = useState<{ kokcd: string; kokkj: string; rows: AzuListRow[] } | null>(null)
  const [azuDlgSel, setAzuDlgSel] = useState(-1)
  const azukbnName = (cd: string) => combos?.azukbn.find((c) => c.cd.trim() === cd.trim())?.nihong ?? ''
  const azuNum = (v: string) => Number(v.replace(/,/g, '')) || 0

  const clearAzu = () => {
    setAzuMode(null)
    setAf(EMPTY_AZU)
  }

  /** 預り金の表示（現行 FuncAzukinInfoDisp） */
  const toAzuForm = (d: AzuData, keep: Partial<AzuForm> = {}): AzuForm => ({
    seino: d.seino, seieda: d.seieda, kokcd: d.kokcd, kokkj: d.kokkj, nyuymd: ymdInput(d.nyuymd), azkbn: d.azkbn,
    nyukin: d.nyukin === null ? '' : String(d.nyukin), azuzan: String(d.azuzan), nyuho: d.nyuho, nyukoz: d.nyukoz, biko: d.biko,
    kakutei: d.kakutei, kakymd: d.kakymd > 0 ? ymdInput(d.kakymd) : todayInput(), nyukinno: d.nyukinno, henkinymd: d.henkinymd,
    ...keep,
  })

  /** 顧客名（現行 txtAkokcd_Leave：6桁にして顧客名を読む） */
  const loadKokkj = async (kokcd: string) => {
    if (kokcd.trim() === '') return
    const cd = String(Number(kokcd) || 0).padStart(6, '0')
    try {
      const r = await apiGet<{ kokkj: string }>(`${API}/azukin/kokkj?kokcd=${encodeURIComponent(cd)}`)
      setAf((x) => ({ ...x, kokcd: cd, kokkj: r.kokkj }))
    } catch (e) {
      fail(e)
    }
  }

  /** 預り金処理する（もう一度押すと、確認してやめる） */
  const toggleAzu = () => {
    if (azuMode !== null) {
      setConfirm({ title: '預り金入力', message: '入力中の内容は全てクリアされますが、よろしいですか？', then: clearAzu })
      return
    }
    // 2022.01.24 預り金ボタンが押されたらとにかく枝番に「01」
    setAf({ ...EMPTY_AZU, seieda: '01', nyuymd: todayInput(), kakymd: todayInput(), kokcd: kkokcd.trim() })
    setAzuMode('ready')
    if (kkokcd.trim() !== '') void loadKokkj(kkokcd)
  }

  /** 採番/呼出 */
  const saiyobi = async () => {
    try {
      if (af.seino.trim() === '') {
        const r = await apiGet<{ seino: string; seieda: string }>(`${API}/azukin/saiban`)
        setAf((x) => ({ ...x, seino: r.seino, seieda: r.seieda }))
        setAzuMode('addnew')
        return
      }
      const r = await apiGet<{ azukin: AzuData | null }>(`${API}/azukin?seino=${encodeURIComponent(af.seino)}&seieda=${encodeURIComponent(af.seieda)}`)
      if (!r.azukin) {
        // 預り金のダミー予約でない：現行は何も表示せず、番号なしの新規の状態に戻る
        setAf({ ...EMPTY_AZU, seieda: '01', nyuymd: todayInput(), kakymd: todayInput(), kokcd: kkokcd.trim() })
        setAzuMode('ready')
        return
      }
      setAf(toAzuForm(r.azukin, { nyukinno: r.azukin.nyukinno || af.nyukinno }))
      setAzuMode('update')
    } catch (e) {
      fail(e)
    }
  }

  /** 入金の多い分から預り金を作る状態（現行 btnNyukinInfoRegist_Click の nyukin_addnew） */
  const startFromNyukin = async (amt: number) => {
    try {
      const r = await apiGet<{ seino: string; seieda: string }>(`${API}/azukin/saiban`)
      setAf({
        ...EMPTY_AZU, seino: r.seino, seieda: r.seieda, kokcd: kkokcd.trim(), kokkj: yoyaku?.kokkj ?? '', nyuymd: nf.nyuymd, nyukin: String(amt),
        nyuho: nf.nyuho, nyukoz: nf.nyukoz, kakutei: nf.kakutei, kakymd: nf.kakymd,
      })
      setAzuMode('nyukin')
    } catch (e) {
      fail(e)
    }
  }

  const azuBody = () => ({
    seino: af.seino, seieda: af.seieda, kokcd: af.kokcd, kokkj: af.kokkj, nyuymd: inputYmd(af.nyuymd), azkbn: af.azkbn,
    nyukin: azuNum(af.nyukin), azuzan: azuNum(af.azuzan), nyuho: af.nyuho, nyukoz: af.nyukoz, biko: af.biko,
    kakutei: af.kakutei, kakymd: inputYmd(af.kakymd), nkakutei: nf.kakutei, nkakymd: inputYmd(nf.kakymd), nyukinno: af.nyukinno,
    mode: azuMode === 'nyukin' ? 'nyukin' : 'add',
  })

  /** 預り金の後始末（登録・更新・削除・返金のあと）：検索し直す（現行 btnKread_Click） */
  const afterAzu = async (msgs: Message[]) => {
    clearAzu()
    if (kyoyano.trim() !== '' || kkokcd.trim() !== '') await reload(sel >= 0 && rows[sel] ? rows[sel].seino : null)
    setMessages(msgs)
  }

  /** 新規登録 */
  const registAzu = async () => {
    try {
      const ck = await apiSend<{ confirm: { title: string; message: string } }>('POST', `${API}/azukin`, { ...azuBody(), checkOnly: true })
      setConfirm({
        title: ck.confirm.title,
        message: ck.confirm.message,
        then: async () => {
          try {
            const r = await apiSend<{ messages: Message[] }>('POST', `${API}/azukin`, azuBody())
            await afterAzu(r.messages)
          } catch (e) {
            fail(e)
          }
        },
      })
    } catch (e) {
      fail(e)
    }
  }

  /** 修正/更新 */
  const editAzu = () =>
    setConfirm({
      title: '預り金入力',
      message: '表示中の預り金を更新します。',
      then: async () => {
        try {
          const r = await apiSend<{ messages: Message[] }>('PUT', `${API}/azukin`, azuBody())
          await afterAzu(r.messages)
        } catch (e) {
          fail(e)
        }
      },
    })

  /** 預り金を削除 */
  const deleteAzu = () =>
    setConfirm({
      title: '預り金',
      message: 'この預り金を削除しますか？',
      then: async () => {
        try {
          const r = await apiSend<{ messages: Message[] }>('DELETE', `${API}/azukin`, { seino: af.seino })
          await afterAzu(r.messages)
        } catch (e) {
          fail(e)
        }
      },
    })

  /** 返金（もう一度押すと、呼び出し直してやめる） */
  const toggleHenkin = () => {
    if (azuMode !== 'henkin') {
      setAf((x) => ({ ...x, nyukin: String(-azuNum(x.azuzan)), azuzan: '0', azkbn: '5', nyuymd: todayInput(), kakutei: true, kakymd: todayInput() }))
      setAzuMode('henkin')
      setMessages([{ title: '返金', message: '内容を確認して「返金登録」ボタンを押下して下さい。中止する場合は返金ボタンを再押下してください。' }])
      return
    }
    void saiyobi()
  }

  /** 返金登録 */
  const registHenkin = () =>
    setConfirm({
      title: '預り金',
      message: '返金登録しますがよろしいですか？返金登録した預り金は削除できません',
      then: async () => {
        try {
          const r = await apiSend<{ messages: Message[] }>('POST', `${API}/azukin/henkin`, azuBody())
          await afterAzu(r.messages)
        } catch (e) {
          fail(e)
        }
      },
    })

  /** 入金充当：預り金の内容で入金の入力を始める。入金登録のときに預り金を消す */
  const startJuto = () => {
    const s = detail?.seikyu
    if (!s) return
    setConfirm({
      title: '預り金充当',
      message: `預り金を充当します。預り金${af.seino}-${af.seieda}は削除されます。入金情報の内容を確認して「入金登録」ボタンを押下してください。`,
      then: () => {
        const g = azuNum(af.nyukin)
        const zan = s.seizan - g
        setNf({
          nyuymd: af.nyuymd, gokkin: String(g), nyuho: af.nyuho, nyukoz: af.nyukoz, biko: `預り金からの充当：${af.seino}-${af.seieda}`,
          kakutei: false, kakymd: todayInput(), torkbn: '', jyoyano: '', nyuzan: zan > 0 ? zan : 0, nyusyu: zan > 0 ? '一部入金' : '完納',
        })
        setJuto(af.seino)
        setAzukinAmt(0)
        clearAzu()
        setNyuMode('add')
        if (zan < 0) {
          setConfirm({
            title: '入金入力',
            message: `${(-zan).toLocaleString('ja-JP')}円 を預り金として登録しますか？`,
            then: () => setAzukinAmt(-zan),
            cancel: () => setNf((x) => ({ ...x, gokkin: String(s.seizan) })),
          })
        }
      },
    })
  }

  /** 預り金あり（現行 FormSeikyuAzukin） */
  const openAzuDlg = async () => {
    try {
      const r = await apiGet<{ kokcd: string; kokkj: string; rows: AzuListRow[]; messages?: Message[] }>(`${API}/azukin/list?kokcd=${encodeURIComponent(kkokcd)}`)
      setAzuDlgSel(-1)
      setAzuDlg(r)
      if (r.messages?.length) setMessages(r.messages)
    } catch (e) {
      fail(e)
    }
  }

  /** 預り金ありの「預り金処理」（現行 btnZanzero_Click → FuncSetAzukin） */
  const pickAzu = async () => {
    const row = azuDlg?.rows[azuDlgSel]
    if (!row) return
    if (azukbnName(row.azukbn) === '返金済') setMessages([{ title: '返金済', message: '返金済の預り金です' }])
    const [no, eda] = row.seino.split('-')
    setAzuDlg(null)
    try {
      const r = await apiGet<{ azukin: AzuData | null }>(`${API}/azukin?seino=${encodeURIComponent(no)}&seieda=${encodeURIComponent(eda ?? '01')}`)
      if (r.azukin) {
        setAf(toAzuForm(r.azukin, { nyukinno: row.nyukinno }))
        setAzuMode('update')
      }
    } catch (e) {
      fail(e)
    }
  }

  /** 新規登録を押せるか（現行 FuncAzukinBlankCheck） */
  const azuRegistOk = (() => {
    if (azuMode === null || azuMode === 'update' || azuMode === 'henkin') return false
    if (af.nyukin.trim() === '') return false
    if (af.nyuho === '1' && af.nyukoz === '') return false
    if ((af.azkbn === '2' || af.azkbn === '4') && af.kokkj.trim() === '') return false
    if (af.azkbn === '3' && af.kokcd.trim() === '') return false
    return true
  })()

  /** 預り金区分を選んだとき（現行 cmbAazkbn_SelectedIndexChanged）。コードの値で分けている（現行のまま） */
  const changeAzkbn = (v: string) => {
    if (v === '6' && azuMode !== 'henkin') {
      setMessages([{ title: '禁止処理', message: '返金済は手動では登録できません。' }])
      setAf((x) => ({ ...x, azkbn: '5' }))
      return
    }
    setAf((x) => ({ ...x, azkbn: v, ...(v === '1' ? { kokcd: '' } : {}) }))
    if (v === '3' && af.kokcd.trim() !== '') void loadKokkj(af.kokcd)
  }

  // ── 区切り5a：請求書発行（現行 btnSseihak_Click → FormSeikyuSyuturyoku）。2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
  const [prt, setPrt] = useState<PrintInfo | null>(null)
  const [prtBiko, setPrtBiko] = useState<Record<number, string>>({})
  const [prtMeisai, setPrtMeisai] = useState(true)
  const [prtOut, setPrtOut] = useState(false)

  const openPrint = async () => {
    if (!seikyu) return
    try {
      const r = await apiGet<PrintInfo>(`${API}/print-info?seino=${encodeURIComponent(seikyu.seino)}`)
      setPrt(r)
      setPrtBiko(Object.fromEntries(r.meisai.map((m) => [m.recno, m.biko])))
      setPrtMeisai(true)
    } catch (e) {
      fail(e)
    }
  }

  /** 料金情報に戻る（現行：閉じたあと、選んでいた請求を表示し直す） */
  const closePrint = async () => {
    const seino = prt?.seino ?? null
    setPrt(null)
    if (seino) await reload(seino)
  }

  /** 備考更新（現行 btnBikoUpdate_Click：変わった行だけ更新） */
  const updatePrtBiko = () => {
    if (!prt) return
    const rows = prt.meisai.filter((m) => (prtBiko[m.recno] ?? '') !== m.biko).map((m) => ({ recno: m.recno, biko: prtBiko[m.recno] ?? '' }))
    if (rows.length === 0) {
      setMessages([{ title: '備考更新', message: '更新する備考はありません。' }])
      return
    }
    setConfirm({
      title: '備考更新',
      message: '備考を更新しますか？',
      then: async () => {
        try {
          const r = await apiSend<{ messages: Message[] }>('PUT', `${API}/print-biko`, { seino: prt.seino, rows })
          setPrt({ ...prt, meisai: prt.meisai.map((m) => ({ ...m, biko: prtBiko[m.recno] ?? m.biko })) })
          setMessages(r.messages)
        } catch (e) {
          fail(e)
        }
      },
    })
  }

  /** 請求書印刷（現行 btnOutput_Click：出力様式選択 → 印刷は2部（控え付き）、Excel・PDF は1部） */
  const outputPrint = async (mode: OutputMode) => {
    if (!prt) return
    // 未還付金（現行：一覧で区分が「還付」で状態が「未納」の請求の請求金額 × −1 の合計）
    const mikanpu = rows.filter((r) => r.seikbn === 1 && r.nyusta === 0).reduce((s, r) => s + -r.gokeis, 0)
    const body = { seino: prt.seino, meisai: prtMeisai, mikanpu }
    try {
      if (mode === 'excel') await downloadFile(`${API}/print`, { ...body, format: 'xlsx' }, '請求書.xlsx')
      else await openPrintPreview(`${API}/print`, { ...body, format: 'html' }, true)
      setMessages([{ title: '請求書', message: '請求書を発行しました。' }])
    } catch (e) {
      fail(e)
      setMessages((x) => [...x, { title: '請求書', message: '請求書の発行を行いませんでした。' }])
    }
  }

  // 区切り5b：領収書（現行 btnNryohak_Click → FuncPrintRyosyu）。現行は印刷だけ（出力様式選択は出さない）
  const [ryoNoDate, setRyoNoDate] = useState(false)
  const printRyosyu = async (nno: string, noDate: boolean, afterNyukin = false) => {
    try {
      await openPrintPreview(`${API}/ryosyu`, { nno, noDate }, true)
      setMessages([{ title: '領収書', message: '領収書を発行しました。' }])
      if (detail?.seikyu) await reload(detail.seikyu.seino)
    } catch (e) {
      fail(e)
      // 入金のあとの自動の領収書（現行 btnNyukinInfoRegist_Click）は、できなかったら「領収書を発行しておりません。」
      if (afterNyukin) setMessages((x) => [...x, { title: '領収書', message: '領収書を発行しておりません。' }])
    }
  }

  /** 住所自動入力（現行 btnSseipst_Click：7桁以上のときだけ。見つからなければ何もしない） */
  const autoAddr = async () => {
    if (ef.seipst.length < 7) return
    try {
      const r = await apiGet<{ addr1: string; addr2: string; addr3: string }>(`/yoyaku/no014/post?pst=${encodeURIComponent(ef.seipst)}`)
      setEf((x) => ({ ...x, addr1: r.addr1 ?? '', addr2: r.addr2 ?? '', addr3: r.addr3 ?? '' }))
    } catch {
      // 現行：見つからなくてもメッセージなし
    }
  }

  /** 請求先選択（現行 FormSeikyuJyusyoTourokuSub の「選択して戻る」） */
  const openSeikyuj = async () => {
    try {
      const r = await apiGet<{ rows: SeikyuJRow[] }>(`/yoyaku/no014/seikyuj?kokcd=${encodeURIComponent(kkokcd)}`)
      setSeikyujSel(-1)
      setSeikyujDlg(r.rows.filter((x) => String(x.delflg ?? '0') !== '1'))
    } catch (e) {
      fail(e)
    }
  }

  // No.25・No.26 を開いているか（2026-12-04 古屋さん依頼「お金：No.25・26 検索」）
  const [subSearch, setSubSearch] = useState<'no025' | 'no026' | null>(null)
  /**
   * No.25 で選んだ請求（予約番号 9 桁）：予約番号で検索し直し、その請求の行を選ぶ（現行 FuncRyokinGridSeleSet）
   * No.26 で選んだ予約（7 桁）：予約番号に入れて検索し直す（現行 btnSeikyuTarget_Click → btnKread_Click）
   */
  const pickSub = (no: string, kind: 'no025' | 'no026') => {
    setSubSearch(null)
    if (no === '') return
    const work = String(Number(no) || 0).padStart(9, '0')
    const y = kind === 'no025' ? work.substring(0, 7) : no
    setKyoyano(y)
    void search({ yoyano: y, kokcd: kokcdLocked ? '' : kkokcd, seikj: kseikj, moyonm: kmoyonm, gokeis: kgokeis, kannogai }).then((rows) => {
      if (kind !== 'no025') return
      const i = rows.findIndex((r) => r.seino === `${work.substring(0, 7)}-${work.substring(7)}`)
      if (i >= 0) void select(rows, i, false)
    })
  }

  const doSearch = () => void search({ yoyano: kyoyano, kokcd: kokcdLocked ? '' : kkokcd, seikj: kseikj, moyonm: kmoyonm, gokeis: kgokeis, kannogai })

  const clear = () => {
    clearResult()
    // 現行 SubDispClear → SubSearchInfoDispSet(used)：クリアのあとは押せる
    setShisetuOn(true)
    if (kyoyano !== '' || kkokcd !== '') shisetuReset.current = true
    setKyoyano('')
    setKkokcd('')
    setKokcdLocked(false)
    setKseikj('')
    setKmoyonm('')
    setKgokeis('')
    setKannogai(false)
    void lock('')
    setTimeout(() => yoyanoRef.current?.focus(), 0)
  }

  /** 削除情報表示（現行 btnDelDisp_Click）：もう一度押すと元の一覧に戻る */
  const toggleRireki = async () => {
    if (rireki) {
      setRireki(null)
      setRirekiSel(-1)
      return
    }
    let y = kyoyano
    if (!(Number(y) > 100000) && res && sel >= 0) y = res.rows[sel].seino.split('-')[0]
    try {
      const r = await apiGet<{ rows: ResultRow[] }>(`${API}/rireki?yoyano=${encodeURIComponent(y)}`)
      setRireki(r.rows)
      setRirekiSel(-1)
    } catch (e) {
      fail(e)
    }
  }

  const openRireki = async () => {
    if (!rireki || rirekiSel < 0) return
    try {
      setRirekiDlg(await apiGet<RirekiDetail>(`${API}/rireki-detail?seino=${encodeURIComponent(rireki[rirekiSel].seino)}`))
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnNyukinInfoFukunyu_Click：入金履歴を開く */
  const openNyr = async (row: ResultRow | undefined) => {
    if (!row) return
    try {
      const r = await apiGet<{ bunkbn: number; rows: NyrRow[] }>(`${API}/nyukin-rireki?seino=${encodeURIComponent(row.seino)}`)
      setNyrSel(-1)
      setNyr({ row, ...r })
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnRyoRet_Click：行を選んでいれば、その入金番号・入金種別を料金情報に戻す */
  const closeNyr = (pick: boolean) => {
    const r = pick ? nyr?.rows[nyrSel] : undefined
    setNyr(null)
    if (!r) return
    void changeNyukin(r.no)
    setNyusyuOv(r.nyusyu)
  }

  const changeNyukin = async (no: string) => {
    try {
      const r = await apiGet<{ nyukin: NyukinDetail | null }>(`${API}/nyukin?nno=${encodeURIComponent(no)}`)
      setNyukinSel(r.nyukin)
    } catch (e) {
      fail(e)
    }
  }

  const rows = res?.rows ?? []
  const gridRows = useMemo(() => (rireki ?? rows).map(toKanri), [rireki, rows])
  const seikyu = detail?.seikyu ?? null
  const editing = editName.trim() !== ''
  const inputting = editMode || createMode || nyuMode !== null || azuMode !== null
  // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行の枠ごとの使える・使えない（SubXXXDispSet の used／no_used）。
  // 使えない枠の中は、入力欄・ボタン・文字が全部灰色になる
  //   grpSeikyu（曖昧検索）：予約番号を入れたとき（txtKyoyano_TextChanged）と、修正・作成・入金・預り金の処理中（SubSearchInfoDispSet）
  //   grpRresult（料金情報検索結果）：検索するまでと、処理中（SubRyoukinResultDispSet）
  //   grpSinfo（請求情報）：検索するまでと、入金・預り金の処理中（SubSeikyuInfoDispSet）
  //   grpSKinfo（請求金額情報）：請求を選ぶまで。作成中は使える（SubSeikyuKinInfoDispSet）
  //   grpNinfo（入金情報）：請求を選ぶまでと、預り金の処理中（SubNyukinInfoDispSet・FuncNyukinInfoDisp）
  //   grpAinfo（預り金情報）：入金の処理中（btnNyukinInfoProcess_Click）
  const grpOff: Record<string, boolean> = {
    grpSeikyu: inputting || kyoyano.trim() !== '',
    grpRresult: !res || inputting,
    grpSinfo: !res || nyuMode !== null || azuMode !== null,
    grpSKinfo: !seikyu && !createMode,
    grpNinfo: !seikyu || azuMode !== null,
    grpAinfo: nyuMode !== null,
  }
  /** 作成中は計算した金額、それ以外は選んだ請求の金額 */
  const dv = (c: string, s: number | undefined) => (createMode ? n0(cDisp?.[c]) : n0(s))
  // ── 区切り5c：請求分割（現行 btnSKbunkatu_Click → FormSeikyuBunkatu）。2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c」
  const [bunHead, setBunHead] = useState<BunkatuHeader | null>(null)
  const openBunkatu = () => {
    if (!seikyu || !yoyaku) return
    const r = sel >= 0 && !rireki ? rows[sel] : undefined
    if (!r) return setMessages([{ title: '請求入力', message: '請求番号が選択されておりません。' }])
    if (r.bunkbn === 1) return setMessages([{ title: '請求入力', message: '分割元の請求ではありません。' }])
    if (NYUSTA[r.nyusta] !== '未納') return setMessages([{ title: '請求入力', message: '状態が未納ではありません。' }])
    setBunHead({
      seino: seikyu.seino, yoyano: seikyu.seino.split('-')[0], kokcd: yoyaku.kokcd, seisyu: seikyu.seisyu.trim(), seisyuNm: seikyu.seisyunm,
      siyobs: ymd(yoyaku.staymd), siyobe: ymd(yoyaku.endymd), moyonm: yoyaku.moyonm, kokkj: yoyaku.kokkj, seikyb: seikyu.seikyb, nouki: seikyu.nouki,
    })
  }

  // ボタンの状態（現行 SubSeikyuNyukinBtnSet ほか）
  const st = sel >= 0 && !rireki && rows[sel] ? sdeleteState(rows, sel) : { sdelete: false, nnyusyo: false }
  const selRow = sel >= 0 && !rireki ? rows[sel] : undefined
  const btn = {
    screate: !editing && !rireki && (sel >= 0 || !!yoyaku?.seisaku),
    sedit: !editing && !!seikyu,
    sdelete: !editing && !!seikyu && st.sdelete,
    sseihak: !!seikyu,
    skbunkatu: !editing && !!seikyu && seikyu.bunkbn === 0,
    nnyusyo: !editing && !!seikyu && (seikyu.seisyu === 'C' || st.nnyusyo),
    // 取消入金するは、編集中でも押せる（現行 SubSeikyuNyukinBtnSet は止めていない）
    ncancel: !!seikyu && !!selRow && selRow.gokeis !== 0 && !(NYUSTA[selRow.nyusta] === '未納' && selRow.syorib === 0),
    nryohak: !!nyukinSel && nyukinSel.gokkin > 0,
  }

  // 配置・文字・色は現行 FormSeikyuNyuryoku.Designer.vb どおり（layouts/no023.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const US = seikyu?.uchi
  const UY = yoyaku?.uchi
  const nyukozName = (cd: number) => combos?.nyukoz.find((c) => Number(c.cd) === cd)?.nihong ?? ''
  const opt = (list: Code[] | undefined) => (list ?? []).map((c) => ({ value: c.cd.trim(), label: c.nihong ?? '' }))
  const one = (label: string) => ({ value: label, items: [{ value: label, label }], noBlank: true, disabled: true })
  const num = (v: number | undefined | null): FieldBind => ({ value: n0(v), align: 'right' })
  /** 請求内訳（請求金額）：部品名 → 値の名前 */
  const US_KEY: Record<string, string> = {
    txtUSkijuns: 'kijuns', txtUSchokas: 'chokas', txtUSsyosis: 'syosis', txtUSsyoencho: 'syoencho', txtUSreis: 'reis', txtUSbihinn: 'bihins',
    txtUScyusyar: 'cyusyar', txtUSzatusyu: 'zatusyu', txtUSssryo: 'ssryo', txtUSwarikin: 'warikin', txtUSmchosgk: 'mchosgk', txtUSkchosgk: 'kchosgk',
    txtUSpenar: 'penar', txtUSsseikyuz: 'seigaku', txtUSbungaku: 'bunsei', txtUSgokeis: 'gokeis', txtUSkftng: 'kftng', txtUSsftng: 'sftng',
  }
  /** 請求内訳（予約使用料）：部品名 → 値の名前 */
  const UY_KEY: Record<string, string> = {
    txtUYskijyr: 'skijyr', txtUYschokr: 'schokr', txtUYsyosir: 'syosir', txtUYsyoenchor: 'syoencho', txtUYreir: 'reir', txtUYbihinr: 'bihinr',
    txtUYcyusyar: 'cyusyar', txtUYzatur: 'zatur', txtUYssryo: 'ssryo', txtUYwarikin: 'warikin', txtUYtokuwari: 'mchosgk', txtUYtokukasan: 'kchosgk',
    txtUYpenar: 'penar', txtUYgokeir: 'gokeir', txtUYkftng: 'kftng', txtUYsftng: 'sftng',
  }
  /** 請求者（修正・作成のときは入力欄） */
  const EF: Record<string, keyof EditForm> = {
    txtSseikj: 'seikj', txtSseikn: 'seikn', txtSseitel: 'seitel', mtbSseipst: 'seipst',
    txtSaddr1: 'addr1', txtSaddr2: 'addr2', txtSaddr3: 'addr3', txtSaddr4: 'addr4',
  }
  const seinoParts = (seikyu?.seino ?? '').split('-')
  const enterSearch = (e: ReactKeyboardEvent<HTMLInputElement>) => e.key === 'Enter' && doSearch()

  const field = (c: DCtl): FieldBind | undefined => {
    const usk = US_KEY[c.n]
    if (usk) return num(US ? Number(US[usk as keyof typeof US] ?? 0) : undefined)
    const uyk = UY_KEY[c.n]
    if (uyk) return num(UY ? Number(UY[uyk as keyof typeof UY] ?? 0) : undefined)
    const ek = EF[c.n]
    if (ek) {
      if (editMode || createMode) {
        return {
          value: ef[ek],
          // 現行 ClipDEL：貼り付けた改行は取る。電話番号は数字とハイフンだけ
          onChange: (v) => setEf((x) => ({ ...x, [ek]: ek === 'seitel' ? v.replace(/[\r\n]/g, '').replace(/[^0-9-]/g, '') : v.replace(/[\r\n]/g, '') })),
        }
      }
      // 2026/12/07 現行アプリとの見比べ：修正・作成のとき以外は読み取り専用（現行 SubSeikyuInfoDispSet(contents_no_used)：ReadOnly = True で灰色）
      return { value: seikyu ? String(seikyu[ek as keyof typeof seikyu] ?? '') : '', readOnly: true }
    }
    switch (c.n) {
      // 検索
      case 'txtKyoyano':
        return {
          value: kyoyano,
          inputRef: yoyanoRef,
          inputMode: 'numeric',
          maxLength: 9,
          onChange: (v) => setKyoyano(v.replace(/[^0-9]/g, '')),
          onBlur: () => void lock(kyoyano),
          onKeyDown: enterSearch,
        }
      case 'txtKkokcd':
        return { value: kkokcd, readOnly: kokcdLocked, maxLength: 6, inputMode: 'numeric', onChange: (v) => setKkokcd(v.replace(/[^0-9]/g, '')), onKeyDown: enterSearch }
      case 'txtKseikj':
        return { value: kseikj, onChange: setKseikj, onKeyDown: enterSearch }
      case 'txtKmoyonm':
        return { value: kmoyonm, onChange: setKmoyonm, onKeyDown: enterSearch }
      case 'txtKgokeis':
        return { value: kgokeis, align: 'right', inputMode: 'numeric', onChange: (v) => setKgokeis(v.replace(/[^0-9,]/g, '')), onKeyDown: enterSearch }
      case 'chkKkannogai':
        return { checked: kannogai, onCheck: setKannogai }
      // 料金情報検索結果
      case 'txtRseizai':
        return num(res?.gokei?.seizai)
      case 'txtRnouzai':
        return num(res?.gokei?.nouzai)
      case 'txtRminyu':
        return num(res?.gokei?.minyu)
      // 予約情報
      case 'txtYkokkj':
        return { value: yoyaku?.kokkj ?? '' }
      case 'txtYmoyonm':
        return { value: yoyaku?.moyonm ?? '' }
      case 'txtYsiyobs':
        return { value: ymd(yoyaku?.staymd) }
      case 'txtYsiyobe':
        return { value: ymd(yoyaku?.endymd) }
      case 'txtYkounou':
        return { value: yoyaku?.kounou ?? '', align: 'center' }
      case 'txtYgenm':
        return { value: yoyaku?.genm ?? '' }
      case 'txtYgenmri':
        return { value: yoyaku?.genmri ?? '', align: 'right' }
      case 'txtYdankai':
        return { value: yoyaku?.dankainm ?? '' }
      case 'txtYjsei':
        return { value: yoyaku?.jikainm ?? '' }
      case 'txtSbiko':
        return { value: yoyaku?.seikyubiko ?? '' }
      // 請求情報
      case 'txtSseisyu':
        return { value: createMode ? (combos?.seisyu.find((x) => x.cd.trim() === cSeisyu)?.nihong ?? '') : (seikyu?.seisyunm ?? ''), align: 'center' }
      case 'txtSgokeis':
        return num(seikyu?.gokeis)
      case 'txtSgokein':
        return num(seikyu?.gokein)
      case 'txtSkanpu':
        return num(seikyu?.kanpu)
      case 'txtSseizan':
        return num(seikyu?.seizan)
      case 'txtShcnt':
        return { value: seikyu ? String(seikyu.hakosu) : '', align: 'right' }
      // 請求金額情報
      case 'txtSKseino':
        return { value: createMode ? '' : (seikyu?.seino ?? '') }
      case 'cmbSKseisyu':
        if (createMode) {
          return {
            value: cSeisyu,
            noBlank: true,
            // 現行の作成で選べる種類（3割・7割・市負担・精算・全額）
            items: opt(combos?.seisyu.filter((x) => ['3', '7', 'C', 'S', 'Z'].includes(x.cd.trim()))),
            onChange: (v) => {
              setCSeisyu(v)
              void calcCreate(v, cSeikbn)
            },
          }
        }
        return one(seikyu?.seisyunm ?? '')
      case 'cmbSKseikbn':
        if (createMode) {
          return {
            value: String(cSeikbn),
            noBlank: true,
            items: SEIKBN.map((n, i) => ({ value: String(i), label: n })),
            onChange: (v) => {
              setCSeikbn(Number(v))
              void calcCreate(cSeisyu, Number(v), true)
            },
          }
        }
        return one(seikyu ? (SEIKBN[seikyu.seikbn] ?? '') : '')
      case 'dtpSKseiykyb':
        return editMode || createMode ? { value: ef.seikyb, onChange: (v) => setEf((x) => ({ ...x, seikyb: v })) } : { value: orToday(ymdInput(seikyu?.seikyb ?? 0)), disabled: true }
      case 'dtpSKnouki':
        return editMode || createMode ? { value: ef.nouki, onChange: (v) => setEf((x) => ({ ...x, nouki: v })) } : { value: orToday(ymdInput(seikyu?.nouki ?? 0)), disabled: true }
      case 'txtSKgokeir':
        return { value: dv('gokeir', seikyu?.gokeir), align: 'right' }
      case 'txtSKseigaku':
        return { value: dv('seigaku', seikyu?.seigaku), align: 'right' }
      case 'txtSKkabusk':
        return { value: dv('kabusk', seikyu?.kabusk), align: 'right' }
      case 'txtSKkongos':
        return { value: dv('kongos', seikyu?.kongos), align: 'right' }
      case 'txtSKazuzan':
        return { value: dv('azuzan', seikyu?.azuzan), align: 'right' }
      case 'txtSKsftng':
        return { value: dv('sftng', seikyu?.sftngSei), align: 'right' }
      case 'txtSKkonkas':
        return { value: dv('konkas', seikyu?.konkas), align: 'right' }
      case 'txtSKkonkak':
        return { value: dv('konkak', seikyu?.konkak), align: 'right' }
      // 請求内訳の見出し
      case 'txtUSseino':
        return { value: seinoParts[0] ?? '', align: 'center' }
      case 'txtUSseieda':
        return { value: seinoParts[1] ? String(Number(seinoParts[1])) : '', align: 'right' }
      case 'txtUSseisyu':
        return { value: seikyu?.seisyunm ?? '', align: 'center' }
      case 'txtUYyoyano':
        return { value: yoyaku?.yoyano ?? '', align: 'center' }
      case 'txtSeiuchiInfoTokuwariMes':
        return { value: '調整減算' }
      case 'txtSeiuchiInfoTokuwariMinus':
        return { value: '▲', align: 'center' }
      case 'txtSeiuchiInfoTokukasanMes':
        return { value: '調整加算' }
    }
    // 預り金情報（区切り4）。入力できるかは現行 SubAzukinInfoDispSet の create_used／edit_used と、返金のときの設定
    {
      const create = azuMode === 'ready' || azuMode === 'addnew' || azuMode === 'nyukin'
      const henkin = azuMode === 'henkin'
      const off = azuMode === null
      switch (c.n) {
        case 'txtAseino':
          return { value: af.seino, readOnly: azuMode !== 'ready', maxLength: 7, inputMode: 'numeric', onChange: (v) => setAf((x) => ({ ...x, seino: v.replace(/[^0-9]/g, '') })) }
        case 'txtAseieda':
          return { value: af.seieda, readOnly: azuMode !== 'ready', maxLength: 2, inputMode: 'numeric', onChange: (v) => setAf((x) => ({ ...x, seieda: v.replace(/[^0-9]/g, '') })) }
        case 'txtAkokcd':
          return {
            value: af.kokcd,
            readOnly: !create || af.azkbn === '1',
            maxLength: 6,
            inputMode: 'numeric',
            // 現行 txtAkokcd_TextChanged：顧客コードを入れると顧客名は消して入力できなくする
            onChange: (v) => setAf((x) => ({ ...x, kokcd: v.replace(/[^0-9]/g, ''), kokkj: '' })),
            onBlur: () => void loadKokkj(af.kokcd),
          }
        case 'txtAkokkj':
          return { value: af.kokkj, readOnly: !create || af.kokcd.trim() !== '', onChange: (v) => setAf((x) => ({ ...x, kokkj: v })) }
        case 'dtpAnyuymd':
          return { value: off ? orToday(af.nyuymd) : af.nyuymd, disabled: off, onChange: (v) => setAf((x) => ({ ...x, nyuymd: v })) }
        case 'cmbAazkbn':
          return { value: af.azkbn, disabled: off || henkin, items: opt(combos?.azukbn), onChange: changeAzkbn }
        case 'txtAnyukin':
          return {
            value: create ? af.nyukin : n0(af.nyukin === '' ? undefined : azuNum(af.nyukin)),
            align: 'right',
            readOnly: !create || azuMode === 'nyukin',
            inputMode: 'numeric',
            onChange: (v) => setAf((x) => ({ ...x, nyukin: v.replace(/[^0-9,-]/g, '') })),
          }
        case 'txtAazuzan':
          return { value: af.azuzan === '' ? '' : n0(azuNum(af.azuzan)), align: 'right' }
        case 'cmbAnyuho':
          return {
            value: af.nyuho,
            disabled: off || henkin,
            items: NYUHO.map((n, i) => ({ value: String(i), label: n })),
            // 現行 cmbAzukinInfoNyuho_SelectedIndexChanged：現金なら口座を空にして選べなくする
            onChange: (v) => setAf((x) => ({ ...x, nyuho: v, nyukoz: v === '0' ? '' : x.nyukoz })),
          }
        case 'cmbAazukoz':
          return { value: af.nyukoz, disabled: off || henkin || af.nyuho !== '1', items: opt(combos?.nyukoz), onChange: (v) => setAf((x) => ({ ...x, nyukoz: v })) }
        case 'txtAbiko':
          return { value: af.biko, readOnly: off, maxLength: 30, onChange: (v) => setAf((x) => ({ ...x, biko: v })) }
        case 'chkAkakymd':
          return { checked: af.kakutei, disabled: off, onCheck: (v) => setAf((x) => ({ ...x, kakutei: v })) }
        case 'dtpAkakymd':
          return { value: af.kakutei || !off ? af.kakymd : orToday(''), disabled: off, onChange: (v) => setAf((x) => ({ ...x, kakymd: v })) }
        case 'txtAnyukinno':
          return { value: af.nyukinno }
        case 'txtAhenkinymd':
          return { value: ymd(af.henkinymd) }
      }
    }
    // 入金情報
    if (nyuMode) {
      switch (c.n) {
        case 'dtpNnyuymd':
          return { value: nf.nyuymd, disabled: nyuMode === 'cancel', onChange: (v) => setNf((x) => ({ ...x, nyuymd: v })) }
        case 'cmbNnyusyu':
          return one(nf.nyusyu)
        case 'txtNgokkin':
          return {
            value: nf.gokkin,
            align: 'right',
            readOnly: nyuMode === 'cancel',
            inputMode: 'numeric',
            onChange: (v) => setNf((x) => ({ ...x, gokkin: v.replace(/[^0-9,-]/g, '') })),
            onBlur: leaveGokkin,
          }
        case 'txtNnyuzan':
          return num(nf.nyuzan)
        case 'cmbNnyuho':
          return {
            value: nf.nyuho,
            disabled: nyuMode === 'cancel',
            items: NYUHO.map((n, i) => ({ value: String(i), label: n })),
            onChange: (v) => setNf((x) => ({ ...x, nyuho: v, nyukoz: v === '0' ? '' : x.nyukoz })),
          }
        case 'cmbNnyukoz':
          return { value: nf.nyukoz, disabled: nyuMode === 'cancel' || nf.nyuho !== '1', items: opt(combos?.nyukoz), onChange: (v) => setNf((x) => ({ ...x, nyukoz: v })) }
        case 'cmbNnyuno':
          return { value: '', disabled: true, items: [] }
        case 'txtNbiko':
          return { value: nf.biko, onChange: (v) => setNf((x) => ({ ...x, biko: v })) }
        case 'chkNkakuteiymd':
          return { checked: nf.kakutei, onCheck: (v) => setNf((x) => ({ ...x, kakutei: v })) }
        case 'dtpNkakuteiymd':
          return { value: nf.kakymd, onChange: (v) => setNf((x) => ({ ...x, kakymd: v })) }
        case 'cmbTKriyu':
          return { value: nf.torkbn, disabled: nyuMode !== 'cancel', items: opt(combos?.toriyu), onChange: (v) => setNf((x) => ({ ...x, torkbn: v })) }
        case 'txtJyoyano':
          return { value: nf.jyoyano, disabled: nyuMode !== 'cancel', maxLength: 9, onChange: (v) => setNf((x) => ({ ...x, jyoyano: v.replace(/[^0-9]/g, '') })) }
        case 'txtNnyusu':
        case 'txtNhcnt':
          return { value: '' }
        case 'chkNryodatenon':
          return { checked: false, disabled: true }
      }
      return undefined
    }
    switch (c.n) {
      case 'dtpNnyuymd':
        return { value: orToday(ymdInput(nyukinSel?.nyuymd ?? 0)), disabled: true }
      case 'cmbNnyusyu':
        return one(nyusyuOv ?? detail?.nyukin?.nyusyunm ?? '')
      case 'txtNgokkin':
        return num(nyukinSel?.gokkin)
      case 'txtNnyuzan':
        return num(nyukinSel?.zandak)
      case 'cmbNnyuho':
        return one(nyukinSel ? (NYUHO[nyukinSel.nyuho] ?? '') : '')
      case 'cmbNnyukoz':
        return one(nyukinSel && nyukinSel.nyuho !== 0 ? nyukozName(nyukinSel.nyukoz) : '')
      case 'cmbNnyuno':
        return {
          value: nyukinSel?.no ?? '',
          noBlank: true,
          disabled: (detail?.nyukin?.count ?? 0) <= 1,
          items: (detail?.nyukin?.nos ?? []).map((no) => ({ value: no, label: no })),
          onChange: (v) => void changeNyukin(v),
        }
      case 'txtNnyusu':
        return { value: detail?.nyukin ? String(detail.nyukin.count) : '', align: 'right' }
      case 'txtNbiko':
        return { value: nyukinSel?.biko ?? '' }
      case 'chkNkakuteiymd':
        return { checked: !!nyukinSel && nyukinSel.kakflg !== 0, disabled: true }
      case 'dtpNkakuteiymd':
        return { value: orToday(nyukinSel && nyukinSel.kakflg !== 0 ? ymdInput(nyukinSel.kakymd) : ''), disabled: true }
      case 'txtNhcnt':
        return { value: nyukinSel ? String(nyukinSel.ryoeda) : '', align: 'right' }
      case 'chkNryodatenon':
        return { checked: ryoNoDate, disabled: !nyukinSel, onCheck: setRyoNoDate }
      // 取消理由がある入金は、取消理由・充当先を直して「更新」できる（現行 FuncNyukinInfoDisp・btnNyukinUPD）
      case 'cmbTKriyu':
        return { value: tk.torkbn, disabled: !nyukinSel || nyukinSel.torkbn === 0, items: opt(combos?.toriyu), onChange: (v) => setTk((x) => ({ ...x, torkbn: v })) }
      case 'txtJyoyano':
        return { value: tk.jyoyano, disabled: !nyukinSel || nyukinSel.torkbn === 0, maxLength: 9, onChange: (v) => setTk((x) => ({ ...x, jyoyano: v.replace(/[^0-9]/g, '') })) }
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      // 請求データ検索（No.25）・請求対象検索（No.26）：現行はこの画面の上に開く（ShowDialog・dllCall = "DLL"）。2026-12-04 古屋さん依頼「お金：No.25・26 検索」
      case 'btnSeikyuSearch':
        return setSubSearch('no025')
      case 'btnSeikyuTarget':
        return setSubSearch('no026')
      case 'btnShisetuYoyaku':
        // 現行 btnShisetuYoyaku_Click：予約番号があれば施設予約をその予約で開き、自分は閉じる（顧客番号は渡さない 2017-05-31）
        // 2026-12-03 古屋さん依頼「お金：No.23 請求情報の残り」
        if (parseInt(kyoyano, 10) > 0) window.location.hash = `#/yoyaku/no008?yoyano=${String(parseInt(kyoyano, 10)).padStart(7, '0')}`
        return
      case 'btnClear':
        return clear()
      case 'btnClose':
        return onClose()
      case 'btnKread':
        return doSearch()
      case 'btnRdelDisp':
        return void toggleRireki()
      case 'btnRdelInq':
        return void openRireki()
      case 'btnRazukinAri':
        return void openAzuDlg()
      case 'btnScreate':
        return void toggleCreate()
      case 'btnSedit':
        return toggleEdit()
      case 'btnSdelete':
        return void deleteSeikyu()
      case 'btnSregist':
        return createMode ? void saveCreate() : saveEdit()
      case 'btnSseihak':
        return void openPrint()
      case 'btnSKbunkatu':
        return openBunkatu()
      case 'btnSeiSel':
        return void openSeikyuj()
      case 'btnSseipst':
        return void autoAddr()
      case 'btnNnyusyo':
        return toggleNyukin()
      case 'btnNregist':
      case 'btnNcancelR':
        return void saveNyukin()
      case 'btnNcancel':
        return toggleCancel()
      case 'btnNryohak':
        return nyukinSel ? setConfirm({ title: '領収書', message: '領収書を印刷しますがよろしいですか？', then: () => void printRyosyu(nyukinSel.no, ryoNoDate) }) : undefined
      case 'btnNyukinUPD':
        return updateTkriyu()
      case 'btnNfukunyu':
        return void openNyr(rows[sel])
      case 'btnAazusyo':
        return toggleAzu()
      case 'btnAsaiyobi':
        return void saiyobi()
      case 'btnAregist':
        return void registAzu()
      case 'btnAedit':
        return editAzu()
      case 'btnAdelete':
        return deleteAzu()
      case 'btnAhenkin':
        return toggleHenkin()
      case 'btnAhenkintouroku':
        return registHenkin()
      case 'btnAnyujyu':
        return startJuto()
    }
  }
  const disabled = (n: string): boolean => {
    switch (n) {
      case 'btnShisetuYoyaku':
        return !shisetuOn
      case 'btnClear':
        return !clearOn
      case 'btnKread':
        return busy || inputting
      case 'btnRdelDisp':
        return !rirekiAri
      case 'btnRdelInq':
        return !rireki || rirekiSel < 0
      case 'btnRazukinAri':
        return !res?.azukinAri || inputting
      case 'btnScreate':
        return editMode || nyuMode !== null || (!btn.screate && !createMode)
      case 'btnSedit':
        return createMode || nyuMode !== null || (!btn.sedit && !editMode)
      case 'btnSdelete':
        return !btn.sdelete || inputting
      case 'btnSregist':
        return !(editMode || createMode)
      case 'btnSseihak':
        return !btn.sseihak
      case 'btnSKbunkatu':
        return !btn.skbunkatu
      case 'btnSeiSel':
      case 'btnSseipst':
        return !(editMode || createMode)
      case 'btnNnyusyo':
        return nyuMode === 'cancel' || (nyuMode !== 'add' && (!btn.nnyusyo || editMode || createMode))
      case 'btnNregist':
        return nyuMode !== 'add'
      case 'btnNcancel':
        return nyuMode === 'add' || (nyuMode !== 'cancel' && (!btn.ncancel || !nyukinSel))
      case 'btnNcancelR':
        return nyuMode !== 'cancel'
      case 'btnNryohak':
        return !btn.nryohak || nyuMode !== null
      case 'btnNyukinUPD':
        return !nyukinSel || nyukinSel.torkbn === 0 || nyuMode !== null
      // 預り金（区切り4。現行 SubAzukinInfoDispSet・btnAsaiyobi_Click・btnAhenkin_Click のボタンの有効・無効）
      case 'btnAazusyo':
        // 2026-12-04（開いたあとのボタン状態）：現行は開いた直後（SubDispClear）も、ほかの人が編集中でも（FuncRyokinGridSelectSet）押せる。
        // 検索の前に押すと、検索の顧客CD を入れて新しい預り金の準備（btnAazusyo_Click）。止めるのは修正・作成・入金の処理中だけ
        return editMode || createMode || nyuMode !== null || azuMode === 'nyukin'
      case 'btnAsaiyobi':
        return azuMode !== 'ready'
      case 'btnAregist':
        return !azuRegistOk
      case 'btnAedit':
      case 'btnAdelete':
        return azuMode !== 'update'
      case 'btnAhenkin':
        return !(azuMode === 'henkin' || (azuMode === 'update' && azuNum(af.azuzan) >= 1))
      case 'btnAhenkintouroku':
        return azuMode !== 'henkin'
      case 'btnAnyujyu':
        // 現行：呼び出したとき、選んでいる請求の請求残高が 0 より大きければ押せる
        return azuMode !== 'update' || !(seikyu && seikyu.seizan > 0)
    }
    return false
  }

  return (
    <div className="p-1">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        off={(n) => grpOff[n] ?? false}
        buttonClass={(n) => ((n === 'btnScreate' && createMode) || (n === 'btnSedit' && editMode) || (n === 'btnNnyusyo' && nyuMode === 'add') || (n === 'btnNcancel' && nyuMode === 'cancel') || (n === 'btnAazusyo' && azuMode !== null) ? 'win-on' : undefined)}
        text={(c) => (c.n === 'lblTanto' ? `編集中：${editName}` : c.n === 'grpRresult' ? `料金情報検索結果${rireki ? '（削除情報）' : ''}` : undefined)}
        show={{ lblTanto: editing, lblRmino: !!res?.mino, lblRsearch: busy, btnNfukunyu: (detail?.nyukin?.count ?? 0) > 1 && !nyuMode, DataGridView2: false }}
        render={{
          dgvRresult: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLS}
              rows={gridRows}
              rowKey={(r) => String(r['請求番号'])}
              storageKey="no023.result"
              hideToolbar
              startEmpty={false}
              selectedKey={rireki ? (rireki[rirekiSel]?.seino ?? null) : (rows[sel]?.seino ?? null)}
              // 選んだ行は緑（現行 _sele_backcolor_on = Lime）。削除情報表示中はほかの行が LightGray・文字は赤（現行 FuncRyokinResultDataSet）。
              // 押したセルだけ青い（現行 dgvRresult の SelectionMode は既定）。選ぶのは「選択」のボタンだけ（現行 dgvRresult_CellContentClick の列 0）。
              cellSelect
              rowStyle={(r) => {
                const row = r._row as ResultRow
                const on = rireki ? rireki[rirekiSel] === row : rows[sel] === row
                return rireki ? { background: on ? 'lime' : 'lightgray', color: 'red' } : on ? { background: 'lime' } : undefined
              }}
              onCellButton={(r) => {
                if (!r || inputting) return // 修正中・作成中・入金中は一覧を選べない（現行 SubRyoukinResultDispSet(no_used)）
                const row = r._row as ResultRow
                if (rireki) {
                  // 削除情報表示中：行を選ぶだけ（予約番号・編集中の印・削除情報照会）
                  const i = rireki.indexOf(row)
                  setRirekiSel(i)
                  const y = row.seino.split('-')[0]
                  setKyoyano(y)
                  void lock(y)
                } else {
                  const i = rows.indexOf(row)
                  if (i >= 0 && i !== sel) void select(rows, i, true)
                }
              }}
              onMessage={(title, message) => setMessages([{ title, message }])}
            />
          ),
          ststStatus: (
            <div className="win-status" style={{ width: '100%', height: '100%' }}>
              <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
              <span className="win-status-spring" />
              <span className="win-status-item">オペレーター名：{user.loginName}</span>
            </div>
          ),
        }}
      />
      {/* 請求データ検索（No.25）・請求対象検索（No.26）。2026-12-04 古屋さん依頼「お金：No.25・26 検索」 */}
      <WinDialog show={subSearch === 'no025'} layout={no025Layout as DLayout} onHide={() => setSubSearch(null)}>
        {subSearch === 'no025' && <No025SeikyuKensaku dll={{ onPick: (no) => pickSub(no, 'no025') }} onClose={() => setSubSearch(null)} />}
      </WinDialog>
      <WinDialog show={subSearch === 'no026'} layout={no026Layout as DLayout} onHide={() => setSubSearch(null)}>
        {subSearch === 'no026' && <No026SeikyuTaisho dll={{ onPick: (no) => pickSub(no, 'no026') }} onClose={() => setSubSearch(null)} />}
      </WinDialog>
      {/* 入金履歴（現行 FormNyuukinrireki。配置は layouts/no023_FormNyuukinrireki.json）。2026-12-03 古屋さん依頼「お金：No.23 請求情報の残り」 */}
      <WinDialog show={nyr !== null} layout={nyrLayout as DLayout} onHide={() => closeNyr(false)}>
        {nyr && (
          <DesignerForm
            layout={nyrLayout as DLayout}
            onButton={(n) => n === 'btnRyoRet' && closeNyr(true)}
            text={(c) => (c.n === 'lblNyukinCount' ? `${n0(nyr.rows.length)} 件` : undefined)}
            field={(c) => {
              const sp = nyr.row.seino.split('-')
              const T: Record<string, string> = {
                txtSeino: sp[0] ?? '', txtSeieda: sp[1] ?? '', txtSeisyu: nyr.row.seisyunm, txtSeikbn: SEIKBN[nyr.row.seikbn] ?? '',
                txtBunkatu: String(nyr.bunkbn), txtSeigaku: n0(nyr.row.gokeis), txtSeiykyb: ymd(nyr.row.seikyb), txtNouki: ymd(nyr.row.nouki),
              }
              return c.n in T ? { value: T[c.n] } : undefined
            }}
            render={{
              dgvNyukinList: (
                <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
                  <table style={{ tableLayout: 'fixed' }}>
                    <thead>
                      <tr>
                        {NYR_COLS.map(([h, w]) => (
                          <th key={h} style={{ width: w, cursor: 'default' }}>
                            {h}
                          </th>
                        ))}
                      </tr>
                    </thead>
                    <tbody>
                      {nyr.rows.map((r, i) => (
                        <tr
                          key={r.no}
                          className={i === nyrSel ? 'selected' : undefined}
                          onClick={() => setNyrSel(i)}
                          onDoubleClick={() => setNyrSel(i)}
                          style={{ cursor: 'pointer', background: i === nyrSel ? undefined : i % 2 === 1 ? 'lemonchiffon' : 'white' }}
                        >
                          <td className="text-center">{ymd(r.syorib)}</td>
                          <td className="text-center">{r.no}</td>
                          <td className="text-center">{r.nyusyu}</td>
                          <td className="text-center">{r.nyuho}</td>
                          <td className="text-center">{r.nyukoz}</td>
                          <td className="text-center">{ymd(r.nyuymd)}</td>
                          <td className="text-end">{n0(r.gokkin)}</td>
                          <td className="text-end">{n0(r.zandak)}</td>
                          <td className="text-center">{r.sta}</td>
                          <td>{r.torkbn}</td>
                          <td>{r.jyoyano}</td>
                          <td>{r.biko}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ),
            }}
          />
        )}
      </WinDialog>
      {/* 削除情報照会（現行 FormSeikyuSakujyo。配置は layouts/no023_FormSeikyuSakujyo.json） */}
      <WinDialog show={rirekiDlg !== null} layout={sakujyoLayout as DLayout} onHide={() => setRirekiDlg(null)}>
        {rirekiDlg && (
          <DesignerForm
            layout={sakujyoLayout as DLayout}
            onButton={(n) => n === 'btnClose' && setRirekiDlg(null)}
            field={(c) => {
              const r = rirekiDlg
              const money = (k: keyof RirekiDetail): FieldBind => ({ value: n0(Number(r[k])), align: 'right' })
              // 現行：DB にない欄（延長・駐車場・雑収入・割引・加算・ペナルティ・請求済額）は空
              const EMPTY_COL = ['txtSseenchos', 'txtSyoenchos', 'txtCyusyarS', 'txtZaturS', 'txtWarikinrS', 'txtTokuwarirS', 'txtTokukasanrS', 'txtPenarrS', 'txtSeizumi']
              if (EMPTY_COL.includes(c.n)) return { value: '' }
              const M: Record<string, keyof RirekiDetail> = {
                txtGokeir: 'gokeir', txtSeigaku: 'seigaku', txtKabusk: 'kabusk', txtKongos: 'kongos', txtAzuzan: 'azuzan', txtsftng: 'sftng',
                txtKonkas: 'konkas', txtKonkak: 'konkak', txtSisetrS: 'sisetr', txtSyosirS: 'syosir', txtReirS: 'reir', txtBihinrS: 'bihinr',
                txtSsrS: 'ssryor', txtBungaku: 'bunsei',
              }
              if (M[c.n]) return money(M[c.n])
              const T: Record<string, string> = {
                txtSeino: String(r.seino), txtHakodu: String(r.hakosu), txtRewymd: ymd(Number(r.rewymd)), txtDeltannm: String(r.deltannm),
                txtSeikj: String(r.seikj), txtSeikn: String(r.seikn), txtSeipst: String(r.seipst),
                txtAdder1: String(r.addr1), txtAdder2: String(r.addr2), txtAdder3: String(r.addr3), txtAdder4: String(r.addr4),
                txtSeisyu: String(r.seisyunm), txtSeikbn: String(r.seikbnnm), txtSeikyb: ymd(Number(r.seikyb)), txtNouki: ymd(Number(r.nouki)),
                txtTokuwarirS_Mes: '特別割引', txtTokukasanrS_Mes: '特別加算', txtTokuwarirS_Minus: '▲',
              }
              return c.n in T ? { value: T[c.n] } : undefined
            }}
          />
        )}
      </WinDialog>
      {/* 請求先選択（現行 FormSeikyuJyusyoTourokuSub。配置は layouts/no023_FormSeikyuJyusyoTourokuSub.json）
          Web 版は「選択して戻る」「閉じる（選択せず戻る）」だけ。請求先の登録・更新は顧客登録の画面で行う */}
      <WinDialog show={seikyujDlg !== null} layout={seikyujLayout as DLayout} title="請求先住所選択" onHide={() => setSeikyujDlg(null)}>
        <DesignerForm
          layout={seikyujLayout as DLayout}
          disabled={(n) => n === 'btnUpd' || n === 'btnClr' || n === 'btnPost'}
          onButton={(n) => {
            if (n === 'btnClose') return setSeikyujDlg(null)
            if (n !== 'btnChoice') return
            const r = seikyujDlg?.[seikyujSel]
            if (!r) {
              setMessages([{ title: '請求先住所選択', message: '請求先を選択してください。' }])
              return
            }
            setEf((x) => ({
              ...x, seipst: r.kokpst ?? '', addr1: r.addr1 ?? '', addr2: r.addr2 ?? '', addr3: r.addr3 ?? '', addr4: r.addr4 ?? '',
              seikj: r.seikj ?? '', seikn: r.seikn ?? '', seitel: r.seitel ?? '',
            }))
            setSeikyujDlg(null)
            setMessages([{ title: '請求先住所選択', message: `住所№ ${seikyujSel + 1} を選択します。` }])
          }}
          field={(c) => {
            const r = seikyujDlg?.[seikyujSel]
            const T: Record<string, string> = {
              txtKokcd: kkokcd, txtKokkj: yoyaku?.kokkj ?? '', txtCnt: String(seikyujDlg?.length ?? 0),
              txtKokpst: r?.kokpst ?? '', txtAddr1: r?.addr1 ?? '', txtAddr2: r?.addr2 ?? '', txtAddr3: r?.addr3 ?? '', txtAddr4: r?.addr4 ?? '',
              txtseikj: r?.seikj ?? '', txtseikn: r?.seikn ?? '', txtseitel: r?.seitel ?? '',
            }
            if (c.n === 'cmbNo') return r ? { value: String(r.seikyujno), items: [{ value: String(r.seikyujno), label: String(r.seikyujno) }], noBlank: true, disabled: true } : { disabled: true, items: [] }
            if (c.n === 'chkDel' || c.n === 'chkSDisp') return { checked: false, disabled: true }
            return c.n in T ? { value: T[c.n] } : undefined
          }}
          render={{
            dgvSeikyuJ: (
              <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
                <table style={{ tableLayout: 'fixed' }}>
                  <thead>
                    <tr>
                      {[['住所No', 60], ['郵便番号', 90], ['住所', 600], ['請求先名', 300], ['電話番号', 130]].map(([h, w]) => (
                        <th key={String(h)} style={{ width: Number(w), cursor: 'default' }}>
                          {h}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody>
                    {(seikyujDlg ?? []).map((r, i) => (
                      <tr key={r.seikyujno} className={i === seikyujSel ? 'selected' : undefined} onClick={() => setSeikyujSel(i)} style={{ cursor: 'pointer' }}>
                        <td className="text-center">{r.seikyujno}</td>
                        <td className="text-center">{r.kokpst}</td>
                        <td>{`${r.addr1 ?? ''}${r.addr2 ?? ''}${r.addr3 ?? ''}${r.addr4 ?? ''}`}</td>
                        <td>{r.seikj}</td>
                        <td>{r.seitel}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ),
          }}
        />
      </WinDialog>

      {/* 請求書出力（現行 FormSeikyuSyuturyoku。配置は layouts/no023_FormSeikyuSyuturyoku.json）。区切り5a */}
      <WinDialog show={prt !== null} layout={printLayout as DLayout} onHide={() => void closePrint()}>
        {prt && (
          <DesignerForm
            layout={printLayout as DLayout}
            onButton={(n) => (n === 'btnReturn' ? void closePrint() : n === 'btnBikoUpdate' ? updatePrtBiko() : n === 'btnOutput' ? setPrtOut(true) : undefined)}
            show={{ lblbunkatu: prt.bunkbn !== 0, lblMessage: false, chkPrnUtibun: false, rdbPrint: false, rdbExcel: false }}
            field={(c) => {
              const T: Record<string, string> = {
                txtSseino: prt.seino, txtSseikyb: prt.seikyb, txtSnouki: prt.nouki, txtSsiyobs: prt.siyobs, txtSsiyobe: prt.siyobe,
                txtSkokcd: prt.kokcd, txtSkokkj: prt.kokkj, txtSmoyonm: prt.moyonm,
              }
              const M: Record<string, number> = {
                txtUsisetu: prt.sisetu, txtUBihin: prt.bihin, txtUsiyo: prt.sonota, txtUsyositu: prt.syositu, txtUrei: prt.rei,
                txtUSssryo: prt.ssryo, txtUseigaku: prt.seigaku, txtUgokeis: prt.gokeis,
              }
              if (c.n in T) return { value: T[c.n] }
              if (c.n in M) return { value: n0(M[c.n]), align: 'right' }
              if (c.n === 'chkPrnMeisai') return { checked: prtMeisai, onCheck: setPrtMeisai }
              return undefined
            }}
            render={{
              dgvMeisai: (
                <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
                  <table style={{ tableLayout: 'fixed' }}>
                    <thead>
                      <tr>
                        {([['№', 50], ['利用日', 110], ['ご利用施設・ご利用備品等', 250], ['数量', 70], ['A', 50], ['P', 50], ['N', 50], ['延', 50], ['単価', 100], ['金額', 100], ['備考', 320]] as const).map(([h, w]) => (
                          <th key={h} style={{ width: w, cursor: 'default' }}>
                            {h}
                          </th>
                        ))}
                      </tr>
                    </thead>
                    <tbody>
                      {prt.meisai.map((m) => (
                        <tr key={m.recno}>
                          <td style={{ textAlign: 'right' }}>{m.no}</td>
                          {/* 現行：前の行と同じ利用日は白い字（見えない） */}
                          <td style={{ textAlign: 'center', color: m.siyouSame ? 'white' : undefined }}>{m.siyou}</td>
                          <td>{m.name}</td>
                          <td style={{ textAlign: 'right' }}>{m.suryo}</td>
                          <td style={{ textAlign: 'right' }}>{m.a}</td>
                          <td style={{ textAlign: 'right' }}>{m.p}</td>
                          <td style={{ textAlign: 'right' }}>{m.n}</td>
                          <td style={{ textAlign: 'right' }}>{m.e}</td>
                          <td style={{ textAlign: 'right' }}>{m.tanka}</td>
                          <td style={{ textAlign: 'right' }}>{m.kin}</td>
                          <td style={{ padding: 0 }}>
                            {/* 備考だけ直せる（現行：ReadOnly = False） */}
                            <input
                              className="win-input"
                              style={{ width: '100%', border: 0 }}
                              value={prtBiko[m.recno] ?? ''}
                              maxLength={50}
                              onChange={(ev) => setPrtBiko((x) => ({ ...x, [m.recno]: ev.target.value }))}
                            />
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ),
            }}
          />
        )}
      </WinDialog>
      {/* 請求分割（現行 FormSeikyuBunkatu。配置は layouts/no023_FormSeikyuBunkatu.json）。区切り5c */}
      <WinDialog show={bunHead !== null} layout={bunkatuLayout as DLayout}>
        {bunHead && (
          <No023Bunkatu
            head={bunHead}
            onClose={(ok) => {
              const s = bunHead.seino
              setBunHead(null)
              // 現行：登録したら画面をクリアして検索し直す
              if (ok) void reload(s)
            }}
          />
        )}
      </WinDialog>
      {/* 出力様式選択（現行 FormOutputSelect。請求書は PDF も選べる） */}
      <OutputSelectDialog
        show={prtOut}
        onClose={(mode) => {
          setPrtOut(false)
          if (mode) void outputPrint(mode)
        }}
      />
      {/* 預り金あり（現行 FormSeikyuAzukin。配置は layouts/no023_FormSeikyuAzukin.json）。区切り4 */}
      <WinDialog show={azuDlg !== null} layout={azukinLayout as DLayout} onHide={() => setAzuDlg(null)}>
        <DesignerForm
          layout={azukinLayout as DLayout}
          // 現行：預り金残高が 0 の行を選んだときは「預り金処理」を押せない
          disabled={(n) => n === 'btnZanzero' && !(azuDlg && azuDlgSel >= 0 && azuDlg.rows[azuDlgSel]?.azuzan !== 0)}
          onButton={(n) => (n === 'btnClose' ? setAzuDlg(null) : n === 'btnZanzero' ? void pickAzu() : undefined)}
          field={(c) => (c.n === 'txtKokcd' ? { value: azuDlg?.kokcd ?? '' } : c.n === 'txtKokkj' ? { value: azuDlg?.kokkj ?? '' } : undefined)}
          render={{
            dgvSeikyu: (
              <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
                <table style={{ tableLayout: 'fixed' }}>
                  <thead>
                    <tr>
                      {([[' ', 50], ['預り金番号', 110], ['入金番号', 100], ['預り金区分', 110], ['入金日', 100], ['預り額', 100], ['預り金残高', 110], ['入金方法', 100], ['口座', 100], ['最終更新日', 110], ['備考', 150]] as const).map(([h, w]) => (
                        <th key={h} style={{ width: w, cursor: 'default' }}>
                          {h}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody>
                    {(azuDlg?.rows ?? []).map((r, i) => (
                      <tr key={`${r.seino}_${r.nyukinno}_${i}`} style={i === azuDlgSel ? { background: 'lime' } : undefined}>
                        <td>
                          <GridButton onClick={() => setAzuDlgSel(i)}>
                            選択
                          </GridButton>
                        </td>
                        <td>{r.seino}</td>
                        <td>{r.nyukinno}</td>
                        <td>{azukbnName(r.azukbn)}</td>
                        <td>{ymd(r.nyuymd)}</td>
                        <td style={{ textAlign: 'right' }}>{n0(r.azukin)}</td>
                        <td style={{ textAlign: 'right' }}>{n0(r.azuzan)}</td>
                        <td>{r.nyuho === 0 ? '現金' : '振込'}</td>
                        <td>{r.nyukoz === 0 ? '' : nyukozName(r.nyukoz)}</td>
                        <td>{ymd(r.rewymd)}</td>
                        <td>{r.biko}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ),
          }}
        />
      </WinDialog>
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const then = confirm?.then
          const cancel = confirm?.cancel
          setConfirm(null)
          if (yes && then) then()
          if (!yes && cancel) cancel()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
