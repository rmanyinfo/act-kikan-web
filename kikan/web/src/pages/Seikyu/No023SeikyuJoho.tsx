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
// まだ作っていないもの（押すと「準備中」）：請求書作成・修正・削除・発行・分割（区切り2・5）、入金（区切り3）、預り金（区切り4）
// 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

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
/** 20261201 → 2026-12-01（日付の入力欄） */
const ymdInput = (v: number) => {
  if (!v || v <= 0) return ''
  const t = String(v).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const inputYmd = (v: string) => Number(v.replace(/-/g, '') || 0)

const n0 = (v: number | undefined | null) => (v === undefined || v === null ? '' : v.toLocaleString('ja-JP'))
/** 20261201 → 2026/12/01（0 は空。現行 FuncIntToYmd） */
const ymd = (v: number | undefined | null) => {
  if (!v || v <= 0) return ''
  const t = String(v).padStart(8, '0')
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}

const COLS: KanriColumn[] = [
  { key: '請求種類', caption: '請求種類', width: 70 },
  { key: '区分', caption: '区分', width: 50 },
  { key: '分割', caption: '分割', width: 45 },
  { key: '請求番号', caption: '請求番号', width: 95 },
  { key: '請求者名', caption: '請求者名', width: 200 },
  { key: '請求金額', caption: '請求金額', width: 95, align: 'right' },
  { key: '請求日', caption: '請求日', width: 90 },
  { key: '納期日', caption: '納期日', width: 90 },
  { key: '入金済額', caption: '入金済額', width: 95, align: 'right' },
  { key: '最新入金日', caption: '最新入金日', width: 90 },
  { key: '入金方法', caption: '入金方法', width: 65 },
  { key: '状態', caption: '状態', width: 50 },
  { key: '入金処理日', caption: '入金処理日', width: 90 },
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
  const [confirm, setConfirm] = useState<{ title: string; message: string; then: () => void } | null>(null)
  const [busy, setBusy] = useState(false)

  // 検索
  const [kyoyano, setKyoyano] = useState('')
  const [kkokcd, setKkokcd] = useState('')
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
          then: () => notYet('入金履歴'),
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
    // 閉じたら自分の印を消す（現行 Closing・Disposed の FuncBeforeDispchkDelete）
    return () => {
      void apiSend('DELETE', `${API}/lock`, {}).catch(() => undefined)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const notYet = (title: string) => setMessages([{ title: TITLE, message: `「${title}」は準備中です。` }])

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
      setConfirm({
        title: '入金入力',
        message: `${(-zan).toLocaleString('ja-JP')}円 を預り金として登録しますか？`,
        // 預り金は区切り4で作る。それまでは、どちらを押しても入金金額を請求残高に戻す
        then: () => {
          setNf((x) => ({ ...x, gokkin: String(s.seizan), nyuzan: 0, nyusyu: '完納' }))
          notYet('預り金として登録（区切り4）')
        },
      })
      setNf((x) => ({ ...x, gokkin: String(s.seizan), nyuzan: 0, nyusyu: '完納' }))
      return
    }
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
      seino: s.seino, kind: nyuMode, gokkin: Number(nf.gokkin.replace(/,/g, '')) || 0, nyuymd: inputYmd(nf.nyuymd),
      nyuho: nf.nyuho === '' ? null : Number(nf.nyuho), nyukoz: nf.nyukoz === '' ? null : Number(nf.nyukoz),
      biko: nf.biko, kakutei: nf.kakutei, kakymd: inputYmd(nf.kakymd), torkbn: Number(nf.torkbn || 0), jyoyano: nf.jyoyano,
      kyotuHash: detail?.kyotuHash ?? '',
    }
    try {
      const ck = await apiSend<{ shifutanConfirm: boolean; confirm: { title: string; message: string } }>('POST', `${API}/nyukin`, { ...body, checkOnly: true })
      const doSave = async () => {
        try {
          const r = await apiSend<{ nno: string; messages: Message[] }>('POST', `${API}/nyukin`, body)
          setNyuMode(null)
          await reload(s.seino)
          if (r.messages.length) setMessages(r.messages)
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

  const doSearch = () => void search({ yoyano: kyoyano, kokcd: kokcdLocked ? '' : kkokcd, seikj: kseikj, moyonm: kmoyonm, gokeis: kgokeis, kannogai })

  const clear = () => {
    clearResult()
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
  const inputting = editMode || createMode || nyuMode !== null
  /** 作成中は計算した金額、それ以外は選んだ請求の金額 */
  const dv = (c: string, s: number | undefined) => (createMode ? n0(cDisp?.[c]) : n0(s))
  const seisyuSel = (
    <div className="d-flex align-items-center mb-1">
      <span className="text-end pe-1 nowrap" style={{ width: 100 }}>
        請求種類 ：
      </span>
      <select
        className="win-input"
        style={{ width: 110, height: 22 }}
        value={cSeisyu}
        aria-label="請求種類"
        onChange={(e) => {
          setCSeisyu(e.target.value)
          void calcCreate(e.target.value, cSeikbn)
        }}
      >
        {/* 現行の作成で選べる種類（3割・7割・市負担・精算・全額） */}
        {(combos?.seisyu ?? []).filter((c) => ['3', '7', 'C', 'S', 'Z'].includes(c.cd.trim())).map((c) => (
          <option key={c.cd} value={c.cd.trim()}>
            {c.nihong}
          </option>
        ))}
      </select>
    </div>
  )
  const seikbnSel = (
    <div className="d-flex align-items-center mb-1">
      <span className="text-end pe-1 nowrap" style={{ width: 100 }}>
        請求区分 ：
      </span>
      <select
        className="win-input"
        style={{ width: 110, height: 22 }}
        value={cSeikbn}
        aria-label="請求区分"
        onChange={(e) => {
          const v = Number(e.target.value)
          setCSeikbn(v)
          void calcCreate(cSeisyu, v, true)
        }}
      >
        {SEIKBN.map((n, i) => (
          <option key={i} value={i}>
            {n}
          </option>
        ))}
      </select>
    </div>
  )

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

  const nyukozName = (cd: number) => combos?.nyukoz.find((c) => Number(c.cd) === cd)?.nihong ?? ''

  /** 表示だけの欄 */
  const V = ({ label, value, w = 110, right = false, lw = 100 }: { label: string; value: string; w?: number; right?: boolean; lw?: number }) => (
    <div className="d-flex align-items-center mb-1">
      <span className="text-end pe-1 nowrap" style={{ width: lw }}>
        {label}
      </span>
      <span className="win-input d-inline-block nowrap overflow-hidden" style={{ width: w, height: 22, textAlign: right ? 'right' : 'left', lineHeight: '20px' }}>
        {value}
      </span>
    </div>
  )

  /** 修正のときの入力欄（現行 ClipDEL：貼り付けた改行は取る。電話番号は数字とハイフンだけ） */
  const inp = (label: string, k: keyof EditForm, w: number, type: 'text' | 'date' = 'text') => (
    <div className="d-flex align-items-center mb-1">
      <span className="text-end pe-1 nowrap" style={{ width: 100 }}>
        {label}
      </span>
      <input
        type={type}
        className="win-input"
        style={{ width: w, height: 22 }}
        value={ef[k]}
        aria-label={label || k}
        onChange={(e) => {
          let v = e.target.value.replace(/[\r\n]/g, '')
          if (k === 'seitel') v = v.replace(/[^0-9-]/g, '')
          setEf((x) => ({ ...x, [k]: v }))
        }}
      />
    </div>
  )

  const US = seikyu?.uchi
  const UY = yoyaku?.uchi
  const UCHI: { label: string; s: string; y: string; minus?: boolean }[] = [
    { label: '施設基準使用料', s: 'kijuns', y: 'skijyr' },
    { label: '施設延長使用料', s: 'chokas', y: 'schokr' },
    { label: '諸室基準使用料', s: 'syosis', y: 'syosir' },
    { label: '諸室延長使用料', s: 'syoencho', y: 'syoencho' },
    { label: '冷暖房使用料', s: 'reis', y: 'reir' },
    { label: '備品使用料', s: 'bihins', y: 'bihinr' },
    { label: '駐車場使用料', s: 'cyusyar', y: 'cyusyar' },
    { label: '雑収入', s: 'zatusyu', y: 'zatur' },
    { label: 'ｻﾎﾟｰﾄｻｰﾋﾞｽ使用料', s: 'ssryo', y: 'ssryo' },
    { label: '直前割引 ▲', s: 'warikin', y: 'warikin' },
    { label: '調整減算 ▲', s: 'mchosgk', y: 'mchosgk' },
    { label: '調整加算', s: 'kchosgk', y: 'kchosgk' },
    { label: 'ペナルティ額', s: 'penar', y: 'penar' },
    { label: '請求済額 ▲', s: 'seigaku', y: '' },
    { label: '分割額 ▲', s: 'bunsei', y: '' },
    { label: '合     計', s: 'gokeis', y: 'gokeir' },
    { label: '(顧客負担額)', s: 'kftng', y: 'kftng' },
    { label: '(市負担額)', s: 'sftng', y: 'sftng' },
  ]

  return (
    <div className="p-2" style={{ maxWidth: 1900 }}>
      <div className="d-flex align-items-center gap-2 mb-2">
        <h4 className="mb-0 me-3">{TITLE}</h4>
        {editing && <span className="px-2 border border-danger text-danger fw-bold">編集中：{editName}</span>}
        <span className="flex-grow-1" />
        <Button variant="light" className="border" onClick={() => notYet('請求データ検索（No.25）')}>
          請求データ検索
        </Button>
        <Button variant="light" className="border" onClick={() => notYet('請求対象（No.26）')}>
          請求対象
        </Button>
        <Button variant="light" className="border" onClick={() => notYet('施設予約（No.8）')} disabled={!(Number(kyoyano) > 0)}>
          施設予約
        </Button>
        <Button variant="light" className="border" onClick={clear}>
          クリア
        </Button>
        <Button variant="light" className="border" onClick={onClose}>
          閉じる
        </Button>
      </div>

      {/* 検索 */}
      <div className="d-flex align-items-center flex-wrap gap-2 mb-2">
        <span>予約番号 ：</span>
        <input
          ref={yoyanoRef}
          className="win-input"
          style={{ width: 90, height: 24 }}
          value={kyoyano}
          maxLength={9}
          inputMode="numeric"
          onChange={(e) => setKyoyano(e.target.value.replace(/[^0-9]/g, ''))}
          onBlur={() => void lock(kyoyano)}
          onKeyDown={(e) => e.key === 'Enter' && doSearch()}
          aria-label="予約番号"
        />
        <span>顧客CD ：</span>
        <input
          className="win-input"
          style={{ width: 80, height: 24 }}
          value={kkokcd}
          readOnly={kokcdLocked}
          maxLength={6}
          inputMode="numeric"
          onChange={(e) => setKkokcd(e.target.value.replace(/[^0-9]/g, ''))}
          onKeyDown={(e) => e.key === 'Enter' && doSearch()}
          aria-label="顧客CD"
        />
        <Button size="sm" variant="light" className="border" onClick={doSearch} disabled={busy || inputting}>
          検索
        </Button>
        <fieldset className="border rounded px-2 py-1 d-flex align-items-center gap-2 ms-3">
          <span>請求者名 ：</span>
          <input className="win-input" style={{ width: 180, height: 24 }} value={kseikj} onChange={(e) => setKseikj(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && doSearch()} aria-label="請求者名" />
          <span>催物名 ：</span>
          <input className="win-input" style={{ width: 180, height: 24 }} value={kmoyonm} onChange={(e) => setKmoyonm(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && doSearch()} aria-label="催物名" />
          <span>請求金額 ：</span>
          <input
            className="win-input text-end"
            style={{ width: 100, height: 24 }}
            value={kgokeis}
            inputMode="numeric"
            onChange={(e) => setKgokeis(e.target.value.replace(/[^0-9,]/g, ''))}
            onKeyDown={(e) => e.key === 'Enter' && doSearch()}
            aria-label="請求金額"
          />
          <label className="win-radio">
            <input type="checkbox" checked={kannogai} onChange={(e) => setKannogai(e.target.checked)} />
            完納除く
          </label>
        </fieldset>
        {busy && <span className="text-danger ms-2">料金情報検索中</span>}
      </div>

      <div className="d-flex gap-2 align-items-start">
        {/* 左：料金情報検索結果・請求情報・入金情報 */}
        <div style={{ width: 1180 }}>
          <fieldset className="win-group mb-2">
            <legend>料金情報検索結果{rireki ? '（削除情報）' : ''}</legend>
            <KanriList
              columns={COLS}
              rows={gridRows}
              rowKey={(r) => String(r['請求番号'])}
              storageKey="no023.result"
              hideToolbar
              startEmpty={false}
              height={190}
              selectedKey={rireki ? (rireki[rirekiSel]?.seino ?? null) : (rows[sel]?.seino ?? null)}
              rowStyle={() => (rireki ? { background: 'lightgray', color: 'red' } : undefined)}
              onSelect={(r) => {
                if (!r || inputting) return // 修正中・作成中は一覧を選べない（現行 SubRyoukinResultDispSet(no_used)）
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
            <div className="d-flex align-items-center gap-2 mt-1">
              <Button size="sm" variant="light" className="border" disabled={!rirekiAri} onClick={() => void toggleRireki()}>
                削除情報表示
              </Button>
              <Button size="sm" variant="light" className="border" disabled={!rireki || rirekiSel < 0} onClick={() => void openRireki()}>
                削除情報照会
              </Button>
              <Button size="sm" variant="light" className="border" disabled={!res?.azukinAri} onClick={() => notYet('預り金あり')}>
                預り金 あり
              </Button>
              {res?.mino && <span className="text-danger fw-bold ms-2">未納</span>}
              <span className="flex-grow-1" />
              <V label="請求済額 ：" value={n0(res?.gokei?.seizai)} right />
              <V label="納入済額 ：" value={n0(res?.gokei?.nouzai)} right />
              <V label="未入金 ：" value={n0(res?.gokei?.minyu)} right />
            </div>
          </fieldset>

          <fieldset className="win-group mb-2">
            <legend>請求情報</legend>
            <div className="d-flex gap-3">
              <div>
                <V label="請求種類 ：" value={seikyu?.seisyunm ?? ''} />
                <V label="請求金額 ：" value={n0(seikyu?.gokeis)} right />
                <V label="入金済額 ：" value={n0(seikyu?.gokein)} right />
                <V label="還付済額 ：" value={n0(seikyu?.kanpu)} right />
                <V label="請求残高 ：" value={n0(seikyu?.seizan)} right />
              </div>
              {inputting ? (
                <>
                  <div>
                    {inp('請求者名 ：', 'seikj', 300)}
                    {inp('請求者名カナ ：', 'seikn', 300)}
                    {inp('電話番号 ：', 'seitel', 140)}
                    <V label="発行済回数 ：" value={seikyu ? String(seikyu.hakosu) : ''} w={50} />
                    <Button size="sm" variant="light" className="border ms-5" onClick={() => void openSeikyuj()}>
                      請求先選択
                    </Button>
                  </div>
                  <div>
                    <div className="d-flex align-items-center">
                      {inp('郵便番号 ：', 'seipst', 90)}
                      <Button size="sm" variant="light" className="border ms-1 mb-1" onClick={() => void autoAddr()}>
                        住所自動入力
                      </Button>
                    </div>
                    {inp('請求者住所 ：', 'addr1', 300)}
                    {inp('', 'addr2', 300)}
                    {inp('', 'addr3', 300)}
                    {inp('', 'addr4', 300)}
                  </div>
                </>
              ) : (
                <>
                  <div>
                    <V label="請求者名 ：" value={seikyu?.seikj ?? ''} w={300} />
                    <V label="請求者名カナ ：" value={seikyu?.seikn ?? ''} w={300} />
                    <V label="電話番号 ：" value={seikyu?.seitel ?? ''} w={140} />
                    <V label="発行済回数 ：" value={seikyu ? String(seikyu.hakosu) : ''} w={50} />
                  </div>
                  <div>
                    <V label="郵便番号 ：" value={seikyu?.seipst ?? ''} w={90} />
                    <V label="請求者住所 ：" value={seikyu?.addr1 ?? ''} w={300} />
                    <V label="" value={seikyu?.addr2 ?? ''} w={300} />
                    <V label="" value={seikyu?.addr3 ?? ''} w={300} />
                    <V label="" value={seikyu?.addr4 ?? ''} w={300} />
                  </div>
                </>
              )}
            </div>
            <fieldset className="win-group mt-1">
              <legend>請求金額情報</legend>
              <div className="d-flex gap-3">
                <div>
                  <V label="請求番号 ：" value={createMode ? '' : (seikyu?.seino ?? '')} />
                  {createMode ? (
                    <>
                      {seisyuSel}
                      {seikbnSel}
                    </>
                  ) : (
                    <>
                      <V label="請求種類 ：" value={seikyu?.seisyunm ?? ''} />
                      <V label="請求区分 ：" value={seikyu ? (SEIKBN[seikyu.seikbn] ?? '') : ''} />
                    </>
                  )}
                  {inputting ? (
                    <>
                      {inp('請求日 ：', 'seikyb', 130, 'date')}
                      {inp('納期 ：', 'nouki', 130, 'date')}
                    </>
                  ) : (
                    <>
                      <V label="請求日 ：" value={ymd(seikyu?.seikyb)} />
                      <V label="納期 ：" value={ymd(seikyu?.nouki)} />
                    </>
                  )}
                </div>
                <div>
                  <V label="使用料金 ：" value={dv('gokeir', seikyu?.gokeir)} right />
                  <V label="請求済額 ：" value={dv('seigaku', seikyu?.seigaku)} right />
                  <V label="過不足額 ：" value={dv('kabusk', seikyu?.kabusk)} right />
                  <V label="今後請求額 ：" value={dv('kongos', seikyu?.kongos)} right />
                  <V label="預り残高 ：" value={dv('azuzan', seikyu?.azuzan)} right />
                </div>
                <div>
                  <V label="請求済市負担額 ：" value={dv('sftng', seikyu?.sftngSei)} right lw={120} />
                  <V label="今回請求額 ：" value={dv('konkas', seikyu?.konkas)} right lw={120} />
                  <V label="今回還付額 ：" value={dv('konkak', seikyu?.konkak)} right lw={120} />
                </div>
                <div className="d-flex flex-column gap-1 ms-auto">
                  <Button
                    size="sm"
                    variant={createMode ? 'warning' : 'light'}
                    className="border"
                    disabled={editMode || nyuMode !== null || (!btn.screate && !createMode)}
                    onClick={() => void toggleCreate()}
                  >
                    請求書作成
                  </Button>
                  <Button
                    size="sm"
                    variant={editMode ? 'warning' : 'light'}
                    className="border"
                    disabled={createMode || nyuMode !== null || (!btn.sedit && !editMode)}
                    onClick={toggleEdit}
                  >
                    請求情報修正
                  </Button>
                  <Button size="sm" variant="light" className="border" disabled={!btn.sdelete || inputting} onClick={() => void deleteSeikyu()}>
                    請求書削除
                  </Button>
                  <Button size="sm" variant="light" className="border" disabled={!inputting} onClick={() => (createMode ? void saveCreate() : saveEdit())}>
                    登録/更新
                  </Button>
                  <Button size="sm" variant="light" className="border" disabled={!btn.sseihak} onClick={() => notYet('請求書発行')}>
                    請求書発行
                  </Button>
                  <Button size="sm" variant="light" className="border" disabled={!btn.skbunkatu} onClick={() => notYet('請求分割')}>
                    請求分割
                  </Button>
                </div>
              </div>
            </fieldset>
          </fieldset>

          <div className="d-flex gap-2">
            <fieldset className="win-group mb-2" style={{ flex: 1 }}>
              <legend>入金情報</legend>
              <div className="d-flex gap-3">
                {nyuMode ? (
                  <>
                    {/* 入金・取消入金の入力中（現行 SubNyukinInfoDispSet(create_used)） */}
                    <div>
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>入金日 ：</span>
                        <input type="date" className="win-input" style={{ width: 130, height: 22 }} value={nf.nyuymd} disabled={nyuMode === 'cancel'} onChange={(e) => setNf((x) => ({ ...x, nyuymd: e.target.value }))} aria-label="入金日" />
                      </div>
                      <V label="入金種別 ：" value={nf.nyusyu} />
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>入金金額 ：</span>
                        <input
                          className="win-input text-end"
                          style={{ width: 110, height: 22 }}
                          value={nf.gokkin}
                          readOnly={nyuMode === 'cancel'}
                          inputMode="numeric"
                          onChange={(e) => setNf((x) => ({ ...x, gokkin: e.target.value.replace(/[^0-9,-]/g, '') }))}
                          onBlur={leaveGokkin}
                          aria-label="入金金額"
                        />
                      </div>
                      <V label="入金後残高 ：" value={n0(nf.nyuzan)} right />
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>入金方法 ：</span>
                        <select
                          className="win-input"
                          style={{ width: 110, height: 22 }}
                          value={nf.nyuho}
                          disabled={nyuMode === 'cancel'}
                          onChange={(e) => setNf((x) => ({ ...x, nyuho: e.target.value, nyukoz: e.target.value === '0' ? '' : x.nyukoz }))}
                          aria-label="入金方法"
                        >
                          <option value=""></option>
                          {NYUHO.map((n, i) => (
                            <option key={n} value={String(i)}>{n}</option>
                          ))}
                        </select>
                      </div>
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>口座 ：</span>
                        <select
                          className="win-input"
                          style={{ width: 110, height: 22 }}
                          value={nf.nyukoz}
                          disabled={nyuMode === 'cancel' || nf.nyuho !== '1'}
                          onChange={(e) => setNf((x) => ({ ...x, nyukoz: e.target.value }))}
                          aria-label="口座"
                        >
                          <option value=""></option>
                          {(combos?.nyukoz ?? []).map((c) => (
                            <option key={c.cd} value={c.cd}>{c.nihong}</option>
                          ))}
                        </select>
                      </div>
                    </div>
                    <div>
                      <V label="入金番号 ：" value="" />
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>備考 ：</span>
                        <input className="win-input" style={{ width: 260, height: 22 }} value={nf.biko} onChange={(e) => setNf((x) => ({ ...x, biko: e.target.value }))} aria-label="備考" />
                      </div>
                      <div className="d-flex align-items-center mb-1">
                        <label className="win-radio text-end pe-1" style={{ width: 130 }}>
                          <input type="checkbox" checked={nf.kakutei} onChange={(e) => setNf((x) => ({ ...x, kakutei: e.target.checked }))} />
                          確定処理日を指定
                        </label>
                        <input type="date" className="win-input" style={{ width: 130, height: 22 }} value={nf.kakymd} onChange={(e) => setNf((x) => ({ ...x, kakymd: e.target.value }))} aria-label="確定処理日" />
                      </div>
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>取消理由 ：</span>
                        <select className="win-input" style={{ width: 160, height: 22 }} value={nf.torkbn} disabled={nyuMode !== 'cancel'} onChange={(e) => setNf((x) => ({ ...x, torkbn: e.target.value }))} aria-label="取消理由">
                          <option value=""></option>
                          {(combos?.toriyu ?? []).map((c) => (
                            <option key={c.cd} value={c.cd}>{c.nihong}</option>
                          ))}
                        </select>
                      </div>
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 110 }}>充当先予約番号：</span>
                        <input className="win-input" style={{ width: 90, height: 22 }} value={nf.jyoyano} disabled={nyuMode !== 'cancel'} maxLength={9} onChange={(e) => setNf((x) => ({ ...x, jyoyano: e.target.value.replace(/[^0-9]/g, '') }))} aria-label="充当先予約番号" />
                      </div>
                    </div>
                  </>
                ) : (
                  <>
                    <div>
                      <V label="入金日 ：" value={ymd(nyukinSel?.nyuymd)} />
                      <V label="入金種別 ：" value={detail?.nyukin?.nyusyunm ?? ''} />
                      <V label="入金金額 ：" value={n0(nyukinSel?.gokkin)} right />
                      <V label="入金後残高 ：" value={n0(nyukinSel?.zandak)} right />
                      <V label="入金方法 ：" value={nyukinSel ? (NYUHO[nyukinSel.nyuho] ?? '') : ''} />
                      <V label="口座 ：" value={nyukinSel && nyukinSel.nyuho !== 0 ? nyukozName(nyukinSel.nyukoz) : ''} />
                    </div>
                    <div>
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1" style={{ width: 100 }}>
                          入金番号 ：
                        </span>
                        <select
                          className="win-input"
                          style={{ width: 110, height: 22 }}
                          value={nyukinSel?.no ?? ''}
                          disabled={(detail?.nyukin?.count ?? 0) <= 1}
                          onChange={(e) => void changeNyukin(e.target.value)}
                          aria-label="入金番号"
                        >
                          {(detail?.nyukin?.nos ?? []).map((no) => (
                            <option key={no} value={no}>
                              {no}
                            </option>
                          ))}
                        </select>
                      </div>
                      <V label="入金数 ：" value={detail?.nyukin ? String(detail.nyukin.count) : ''} w={50} />
                      <V label="備考 ：" value={nyukinSel?.biko ?? ''} w={260} />
                      <V label="確定処理日 ：" value={nyukinSel && nyukinSel.kakflg !== 0 ? ymd(nyukinSel.kakymd) : ''} />
                      <V label="発行済回数 ：" value={nyukinSel ? String(nyukinSel.ryoeda) : ''} w={50} />
                      {/* 取消理由がある入金は、取消理由・充当先を直して「更新」できる（現行 FuncNyukinInfoDisp・btnNyukinUPD） */}
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 100 }}>取消理由 ：</span>
                        <select className="win-input" style={{ width: 160, height: 22 }} value={tk.torkbn} disabled={!nyukinSel || nyukinSel.torkbn === 0} onChange={(e) => setTk((x) => ({ ...x, torkbn: e.target.value }))} aria-label="取消理由">
                          <option value=""></option>
                          {(combos?.toriyu ?? []).map((c) => (
                            <option key={c.cd} value={c.cd}>{c.nihong}</option>
                          ))}
                        </select>
                        <Button size="sm" variant="light" className="ms-1" disabled={!nyukinSel || nyukinSel.torkbn === 0} onClick={updateTkriyu}>
                          更新
                        </Button>
                      </div>
                      <div className="d-flex align-items-center mb-1">
                        <span className="text-end pe-1 nowrap" style={{ width: 110 }}>充当先予約番号：</span>
                        <input className="win-input" style={{ width: 90, height: 22 }} value={tk.jyoyano} disabled={!nyukinSel || nyukinSel.torkbn === 0} maxLength={9} onChange={(e) => setTk((x) => ({ ...x, jyoyano: e.target.value.replace(/[^0-9]/g, '') }))} aria-label="充当先予約番号" />
                      </div>
                    </div>
                  </>
                )}
                <div className="d-flex flex-column gap-1 ms-auto">
                  <Button size="sm" variant={nyuMode === 'add' ? 'warning' : 'light'} disabled={nyuMode === 'cancel' || (nyuMode !== 'add' && (!btn.nnyusyo || editMode || createMode))} onClick={toggleNyukin}>
                    入金処理する
                  </Button>
                  <Button size="sm" variant="light" disabled={nyuMode !== 'add'} onClick={() => void saveNyukin()}>
                    入金登録
                  </Button>
                  <Button size="sm" variant={nyuMode === 'cancel' ? 'warning' : 'light'} disabled={nyuMode === 'add' || (nyuMode !== 'cancel' && (!btn.ncancel || !nyukinSel))} onClick={toggleCancel}>
                    取消入金する
                  </Button>
                  <Button size="sm" variant="light" disabled={nyuMode !== 'cancel'} onClick={() => void saveNyukin()}>
                    取消入金登録
                  </Button>
                  <Button size="sm" variant="light" disabled={!btn.nryohak || nyuMode !== null} onClick={() => notYet('領収書発行')}>
                    領収書発行
                  </Button>
                </div>
              </div>
            </fieldset>            <fieldset className="win-group mb-2" style={{ width: 300 }}>
              <legend>預り金情報</legend>
              <div className="text-muted small mb-2">預り金の処理は区切り4で作ります。</div>
              <Button size="sm" variant="light" className="border" disabled={!res || editing} onClick={() => notYet('預り金処理する')}>
                預り金処理する
              </Button>
            </fieldset>
          </div>
        </div>

        {/* 右：予約情報・請求備考・請求内訳 */}
        <div style={{ width: 560 }}>
          <fieldset className="win-group mb-2">
            <legend>予約情報</legend>
            <V label="顧客名 ：" value={yoyaku?.kokkj ?? ''} w={400} />
            <V label="催物名 ：" value={yoyaku?.moyonm ?? ''} w={400} />
            <div className="d-flex">
              <V label="使用開始日 ：" value={ymd(yoyaku?.staymd)} />
              <V label="使用終了日 ：" value={ymd(yoyaku?.endymd)} />
              <span className="win-input d-inline-block ms-2 text-center" style={{ width: 50, height: 22 }}>
                {yoyaku?.kounou ?? ''}
              </span>
            </div>
            <div className="d-flex">
              <V label="減免理由 ：" value={yoyaku?.genm ?? ''} w={200} />
              <V label="" value={yoyaku?.genmri ?? ''} w={40} right lw={10} />
              <span className="ms-1">％</span>
            </div>
            <V label="予約段階 ：" value={yoyaku?.dankainm ?? ''} w={150} />
            <V label="次回請求種類 ：" value={yoyaku?.jikainm ?? ''} w={150} />
          </fieldset>
          <fieldset className="win-group mb-2">
            <legend>請求備考</legend>
            <div className="win-input" style={{ minHeight: 44, whiteSpace: 'pre-wrap' }}>
              {yoyaku?.seikyubiko ?? ''}
            </div>
          </fieldset>
          <fieldset className="win-group">
            <legend>請求内訳情報</legend>
            <table className="small">
              <thead>
                <tr>
                  <th />
                  <th className="text-center">請求金額 {seikyu ? seikyu.seino : ''}</th>
                  <th className="text-center">予約使用料 {yoyaku ? `予約№${yoyaku.yoyano}` : ''}</th>
                </tr>
              </thead>
              <tbody>
                {UCHI.map((u) => (
                  <tr key={u.label}>
                    <td className="text-end pe-1 nowrap">{u.label} ：</td>
                    <td>
                      <span className="win-input d-inline-block text-end" style={{ width: 120, height: 20 }}>
                        {US ? n0(US[u.s]) : ''}
                      </span>
                    </td>
                    <td>
                      {u.y !== '' && (
                        <span className="win-input d-inline-block text-end" style={{ width: 120, height: 20 }}>
                          {UY ? n0(UY[u.y]) : ''}
                        </span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </fieldset>
        </div>
      </div>

      <div className="win-status mt-2 border">
        <span className="win-status-item">No.23</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      {/* 削除情報照会（現行 FormSeikyuSakujyo） */}
      <Modal show={rirekiDlg !== null} onHide={() => setRirekiDlg(null)} centered size="lg">
        <Modal.Header closeButton className="py-2">
          <Modal.Title as="h6" className="mb-0">
            削除済請求情報
          </Modal.Title>
        </Modal.Header>
        <Modal.Body>
          {rirekiDlg && (
            <div className="d-flex gap-3 flex-wrap">
              <div>
                <V label="請求番号：" value={String(rirekiDlg.seino)} />
                <V label="請求書発行数 ：" value={String(rirekiDlg.hakosu)} w={50} />
                <V label="削除日時：" value={ymd(Number(rirekiDlg.rewymd))} />
                <V label="削除者：" value={String(rirekiDlg.deltannm)} w={150} />
                <V label="請求者名 ：" value={String(rirekiDlg.seikj)} w={250} />
                <V label="請求者名カナ ：" value={String(rirekiDlg.seikn)} w={250} />
                <V label="郵便番号 ：" value={String(rirekiDlg.seipst)} w={90} />
                <V label="請求者住所 ：" value={String(rirekiDlg.addr1)} w={250} />
                <V label="" value={String(rirekiDlg.addr2)} w={250} />
                <V label="" value={String(rirekiDlg.addr3)} w={250} />
                <V label="" value={String(rirekiDlg.addr4)} w={250} />
              </div>
              <div>
                <V label="請求種類 ：" value={String(rirekiDlg.seisyunm)} />
                <V label="請求区分 ：" value={String(rirekiDlg.seikbnnm)} />
                <V label="請求日 ：" value={ymd(Number(rirekiDlg.seikyb))} />
                <V label="納期 ：" value={ymd(Number(rirekiDlg.nouki))} />
                <V label="使用料金 ：" value={n0(Number(rirekiDlg.gokeir))} right />
                <V label="請求済額 ：" value={n0(Number(rirekiDlg.seigaku))} right />
                <V label="過不足額 ：" value={n0(Number(rirekiDlg.kabusk))} right />
                <V label="今後請求額 ：" value={n0(Number(rirekiDlg.kongos))} right />
                <V label="預り残高 ：" value={n0(Number(rirekiDlg.azuzan))} right />
                <V label="請求済市負担額 ：" value={n0(Number(rirekiDlg.sftng))} right lw={120} />
                <V label="今回請求額 ：" value={n0(Number(rirekiDlg.konkas))} right />
                <V label="今回還付額 ：" value={n0(Number(rirekiDlg.konkak))} right />
              </div>
              <div>
                {/* 現行：DB にない欄（延長・駐車場・雑収入・割引・加算・ペナルティ・請求済額）は空 */}
                <V label="施設基準使用料 ：" value={n0(Number(rirekiDlg.sisetr))} right lw={130} />
                <V label="施設延長使用料 ：" value="" lw={130} />
                <V label="諸室基準使用料 ：" value={n0(Number(rirekiDlg.syosir))} right lw={130} />
                <V label="諸室延長使用料 ：" value="" lw={130} />
                <V label="冷暖房使用料 ：" value={n0(Number(rirekiDlg.reir))} right lw={130} />
                <V label="備品使用料 ：" value={n0(Number(rirekiDlg.bihinr))} right lw={130} />
                <V label="駐車場使用料 ：" value="" lw={130} />
                <V label="雑収入 ：" value="" lw={130} />
                <V label="ｻﾎﾟｰﾄｻｰﾋﾞｽ使用料 ：" value={n0(Number(rirekiDlg.ssryor))} right lw={130} />
                <V label="直前割引：" value="" lw={130} />
                <V label="特別割引 ：" value="" lw={130} />
                <V label="特別加算 ：" value="" lw={130} />
                <V label="ペナルティ額 ：" value="" lw={130} />
                <V label="請求済額 ：" value="" lw={130} />
                <V label="分割額 ：" value={n0(Number(rirekiDlg.bunsei))} right lw={130} />
              </div>
            </div>
          )}
        </Modal.Body>
        <Modal.Footer className="py-1">
          <Button size="sm" variant="light" className="border px-4" onClick={() => setRirekiDlg(null)}>
            閉じる
          </Button>
        </Modal.Footer>
      </Modal>

      {/* 請求先選択（現行 FormSeikyuJyusyoTourokuSub の「選択して戻る」「選択せず戻る」。登録・更新は顧客登録の画面で行う） */}
      <Modal show={seikyujDlg !== null} onHide={() => setSeikyujDlg(null)} centered size="lg">
        <Modal.Header className="py-2">
          <Modal.Title as="h6" className="mb-0">
            請求先住所選択
          </Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <table className="table table-sm table-bordered small mb-0">
            <thead>
              <tr>
                <th>住所No</th>
                <th>郵便番号</th>
                <th>住所</th>
                <th>請求先名</th>
                <th>電話番号</th>
              </tr>
            </thead>
            <tbody>
              {(seikyujDlg ?? []).map((r, i) => (
                <tr key={r.seikyujno} onClick={() => setSeikyujSel(i)} style={i === seikyujSel ? { background: '#cfe2ff' } : { cursor: 'pointer' }}>
                  <td>{r.seikyujno}</td>
                  <td>{r.kokpst}</td>
                  <td>{`${r.addr1 ?? ''}${r.addr2 ?? ''}${r.addr3 ?? ''}${r.addr4 ?? ''}`}</td>
                  <td>{r.seikj}</td>
                  <td>{r.seitel}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </Modal.Body>
        <Modal.Footer className="py-1">
          <Button
            size="sm"
            variant="light"
            className="border"
            onClick={() => {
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
          >
            選択して戻る
          </Button>
          <Button size="sm" variant="light" className="border" onClick={() => setSeikyujDlg(null)}>
            選択せず戻る
          </Button>
        </Modal.Footer>
      </Modal>

      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const then = confirm?.then
          setConfirm(null)
          if (yes && then) then()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
