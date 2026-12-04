// No.18 見積照会（現行 Act.Yoyaku.MitumoriSyokai の FormMitumoriSyokai）
//
// 現行のまま再現したもの：
//   ・検索条件：見積番号・予約番号・顧客コード（数字だけ）・使用日（「指定する」のとき。開始日で探す）・サポートサービス／見積のみ・見積メモ（含む）
//   ・検索：一覧は見積番号の順。見積番号を入れたときは明細も出す。0 件なら「条件に合うデータが見つかりませんでした」
//   ・一覧の「明細」：その見積の明細と見積情報（予約段階・金額）を出す。見積書・見積明細書・備考の更新が押せる
//   ・「ご利用日＊」：予約段階が「見積のみ」のときだけ押せる。変わると見積の dayvis と更新日を書いて読み直す
//     （現行は、明細を読んだときに見積の値に合わせてチェックが変わったときも書いていた＝更新日が今日になる。確認事項 52）
//   ・備考①（明細の行ごと）・備考②（見積書に印字。210 文字・3 行まで）・見積メモ（印字されない）を「備考①② メモ更新」で書く
//   ・見積書印刷・見積明細書印刷：画面の今の備考①②と「ご利用日＊」で出す
//   ・施設予約／見積のみ登録：メニューから開いたときだけ押せる。予約段階が「見積のみ」なら見積のみ登録（No.16）、ほかは施設予約（No.8）
//   ・予約番号・見積番号を受け取って開いたときはすぐ読む（No.12 予約照会・No.8 施設予約から）
//   ・クリアしても金額の欄・予約段階は前のまま（現行どおり。サポートサービス見積額・その他見積額は最初「123,456,789」と出る）
// Web版で変えたところ（docs/画面/No018_見積照会.md）：
//   ・明細の備考①の列に備考①の値を出して、そこで直せるようにした（現行は空の「備考①」の列と、右の端の「備考1」の列があった）
//   ・値はすべてバインドで渡す（「'」を入れても壊れない）
// 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no018.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = '見積照会'
const API = '/yoyaku/no018'

const n0 = (v: unknown) => (typeof v === 'number' ? v.toLocaleString('ja-JP') : String(v))
/** 現行 "#,##0;▲#,##0;0" */
const kin = (v: unknown) => (typeof v === 'number' ? (v < 0 ? `▲${(-v).toLocaleString('ja-JP')}` : v.toLocaleString('ja-JP')) : String(v))

/** 現行 SetDataGridColumns（一覧） */
const ICHIRAN: KanriColumn[] = [
  { key: '選択', caption: '選択', width: 60, button: '明細' },
  { key: '見積番号', caption: '見積番号', width: 80, align: 'center' },
  { key: '見積金額', caption: '見積金額', width: 110, align: 'right', format: n0 },
  { key: '種類', caption: '種類', width: 90, align: 'center' },
  { key: '＊', caption: '＊', width: 40, align: 'center' },
]
const GRAY = '#D3D3D3' // LightGray（入れられない列）
/** 現行 SetDataGridColumns（明細。見えない列は出さない） */
const MEISAI: KanriColumn[] = [
  { key: 'No', caption: 'No', width: 50, bg: GRAY },
  { key: '利用日', caption: '利用日', width: 120, bg: GRAY },
  { key: 'ご利用施設・ご利用備品等', caption: 'ご利用施設・ご利用備品等', width: 300, bg: GRAY },
  { key: '数量', caption: '数量', width: 50, align: 'right', format: n0, bg: GRAY },
  { key: '午前', caption: '午前', width: 50, align: 'right', bg: GRAY },
  { key: '午後', caption: '午後', width: 50, align: 'right', bg: GRAY },
  { key: '夜間', caption: '夜間', width: 50, align: 'right', bg: GRAY },
  { key: '延長', caption: '延長', width: 50, align: 'right', bg: GRAY },
  { key: '単価', caption: '単価', width: 100, align: 'right', format: n0, bg: GRAY },
  { key: '金額', caption: '金額', width: 100, align: 'right', format: kin, bg: GRAY },
  { key: '備考1', caption: '備考①', width: 500, edit: true },
]

interface Meisai {
  rows: KanriRow[]
  moyonm: string
  koknm: string
  kokcd: string
  sta: string
  end: string
  status: string
  yoybn: string
  prtymd: string
  updymd: string
  biko2: string
  memo: string
  ast: boolean
  dankai: string | null
  astEnabled: boolean | null
  kin: Record<'sise' | 'heya' | 'air' | 'park' | 'bihin' | 'zatu' | 'ss' | 'sono' | 'genmen' | 'total', string>
}
type Kin = Meisai['kin']

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const digits = (v: string, n: number) => v.replace(/\D/g, '').slice(0, n)

const CRLF = '\r\n'
const countChar = (s: string) => s.length - s.split(CRLF).join('').length
/** 現行 txtBiko2_TextChanged：ClipCHG（改行を CRLF に）→ ClipCUT（改行を除いて 210 文字まで）→ ClipDELLF（3 行まで） */
export function clipBiko2(v: string): string {
  let s = v
  if (s !== '') s = s.split(CRLF).join('\n').split('\n').join(CRLF)
  if (s.length > 0 && s.split(CRLF).join('').length > 210) s = s.substring(0, 210 + countChar(s))
  if (s !== '' && Math.round(countChar(s) / 2) >= 3) {
    let wk = s
    let cv = ''
    for (let i = 0; i < 3; i++) {
      const p = wk.indexOf(CRLF)
      cv += p < 0 ? wk : wk.substring(0, p)
      if (i !== 2) cv += CRLF
      wk = p < 0 ? '' : wk.substring(p + 2)
    }
    s = cv
  }
  return s
}

interface Props {
  user?: LoginUser
  /** 現行 New(vstrYoybn, vstrMitubn)：受け取ったらすぐ読む。どちらかがあれば「施設予約／見積のみ登録」は押せない */
  yoybn?: string
  mitubn?: string
  /**
   * No.38 サポートサービス見積照会（現行 Act.SS.Yoyaku.MitumoriSyokai）として開く。現行との違い：
   *   ・「サポートサービス」は最初からチェック。押しても外れない（chkSS_Click）。クリアでも外れない
   *   ・備考②の 210 文字・3 行の切り詰めは無い（2022 年にソースを作り直したときの版のため）
   *   ・見積書はサポートサービスの行も明細に出す・見積明細書はサポートサービスの見出しの前の小計を出さない（API の variant=ss）
   *   ・見出しは「サポートサービス見積照会（見積作成）」
   * 2026-12-04 古屋さん依頼「サポート：No.38 サポートサービス見積照会」
   */
  ss?: boolean
  onClose: () => void
}

export default function No018MitumoriSyokai({ yoybn: argYoybn = '', mitubn: argMitubn = '', ss: variantSs = false, onClose }: Props) {
  // 検索条件
  const [mitubn, setMitubn] = useState(argMitubn)
  const [yoybn, setYoybn] = useState(argYoybn)
  const [kokcd, setKokcd] = useState('')
  const [siyoub, setSiyoub] = useState(false)
  const [sta, setSta] = useState(today())
  const [end, setEnd] = useState(today())
  const [ss, setSs] = useState(variantSs)
  const [mitu, setMitu] = useState(false)
  const [memoK, setMemoK] = useState('')
  // 一覧・明細
  const [ichiran, setIchiran] = useState<KanriRow[]>([])
  const [sel, setSel] = useState<string | null>(null)
  const [meisai, setMeisai] = useState<KanriRow[]>([])
  // 見積情報（現行のラベル）
  const [info, setInfo] = useState({ moyonm: '', koknm: '', kokcd: '', sta: '', end: '', status: '', yoybn: '', prtymd: '', updymd: '', dankai: '' })
  const [biko2, setBiko2] = useState('')
  const [memo, setMemo] = useState('')
  const [kinV, setKinV] = useState<Kin>({ sise: '', heya: '', air: '', park: '', bihin: '', zatu: '', ss: '123,456,789', sono: '123,456,789', genmen: '', total: '' })
  const [ast, setAst] = useState(false)
  const [astOn, setAstOn] = useState(false)
  const [prtOn, setPrtOn] = useState(false)
  // 現行 lblMitubn（見積情報の隠しデータ）と、明細を読んだときの条件（印刷で読み直す）
  const lblMitubn = useRef(argMitubn)
  const lastRead = useRef({ yoybn: '', mitubn: '' })
  const astRef = useRef(false)
  const [out, setOut] = useState<'mitumori' | 'meisai' | null>(null)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const addMsgs = (m: Message[]) => m.length > 0 && setMessages((x) => [...x, ...m])

  /** 現行 SetFormValue（明細があるとき） */
  const apply = (m: Meisai) => {
    setMeisai(m.rows.map((r, i) => ({ ...r, __i: String(i) })))
    setInfo((x) => ({
      ...x,
      moyonm: m.moyonm,
      koknm: m.koknm,
      kokcd: m.kokcd,
      sta: m.sta,
      end: m.end,
      status: m.status,
      yoybn: m.yoybn,
      prtymd: m.prtymd,
      updymd: m.updymd,
      // 予約共通が無いときは前のまま（現行どおり）
      dankai: m.dankai ?? x.dankai,
    }))
    setBiko2(m.biko2)
    setMemo(m.memo)
    setAst(m.ast)
    astRef.current = m.ast
    if (m.astEnabled !== null) setAstOn(m.astEnabled)
    setKinV(m.kin)
    setPrtOn(true)
  }

  /** 現行 SetFormValue（明細が無いとき：金額を 0 に。予約番号・予約段階・発行日・更新日・備考・メモ・サポート／その他見積額は前のまま） */
  const applyNone = () => {
    setMeisai([])
    setInfo((x) => ({ ...x, moyonm: '', koknm: '', kokcd: '', sta: '', end: '', status: '' }))
    setKinV((k) => ({ ...k, sise: '0', heya: '0', air: '0', park: '0', bihin: '0', zatu: '0', genmen: '0', total: '0' }))
    setPrtOn(false)
    setAstOn(false)
  }

  /**
   * 明細を受け取って出す。見積の「日付」で「ご利用日＊」のチェックが変わるなら、現行 chkAST_CheckedChanged と同じく
   * 見積を書いて読み直す（selKey：一覧で選んでいる行。＊の欄を直す）
   */
  const show = async (m: Meisai | null, selKey: string | null) => {
    if (!m) return applyNone()
    if (m.ast !== astRef.current) {
      astRef.current = m.ast
      await changeAst(m.ast, selKey)
      return
    }
    apply(m)
  }

  /** 現行 chkAST_CheckedChanged（ASTchkF でないとき） */
  const changeAst = async (v: boolean, selKey: string | null) => {
    setAst(v)
    astRef.current = v
    try {
      const r = await apiSend<{ meisai: Meisai | null; messages: Message[] }>('POST', `${API}/ast`, { mitubn: lblMitubn.current, ast: v })
      addMsgs(r.messages)
      if (selKey !== null) setIchiran((rows) => rows.map((x) => (String(x['見積番号']) === selKey ? { ...x, '＊': v ? '*' : '' } : x)))
      lastRead.current = { yoybn: '', mitubn: lblMitubn.current }
      if (r.meisai) apply(r.meisai)
      else applyNone()
    } catch (e) {
      fail(e)
    }
  }

  // 現行 ReadShori
  const read = async (msg: boolean, c?: { yoybn: string; mitubn: string }) => {
    if (busy) return
    setBusy(true)
    const y = c?.yoybn ?? yoybn
    const mb = c?.mitubn ?? mitubn
    setIchiran([])
    setMeisai([])
    try {
      const r = await apiSend<{ rows: KanriRow[]; meisai: Meisai | null; messages: Message[] }>('POST', `${API}/search`, {
        yoybn: y,
        mitubn: mb,
        kokcd,
        siyoub: siyoub ? [sta, end] : null,
        ss,
        mitu,
        memo: memoK,
        msg,
      })
      setIchiran(r.rows)
      // DataGridView は 1 行目が選ばれた状態になる
      const first = r.rows.length > 0 ? String(r.rows[0]['見積番号']) : null
      setSel(first)
      if (mb !== '') {
        lblMitubn.current = mb
        lastRead.current = { yoybn: y, mitubn: mb }
      }
      addMsgs(r.messages)
      await show(r.meisai, first)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    document.title = TITLE
    // 現行 FormMitumoriSyokai_Shown：予約番号か見積番号を受け取っていれば読む（0 件のメッセージは出さない）
    if (argYoybn !== '' || argMitubn !== '') void read(false, { yoybn: argYoybn, mitubn: argMitubn })
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 現行 dgvIchiran_CellContentClick（「明細」）
  const openMeisai = async (r: KanriRow) => {
    const no = String(r['見積番号'])
    setSel(no)
    lblMitubn.current = no
    lastRead.current = { yoybn: '', mitubn: no }
    try {
      const x = await apiSend<{ meisai: Meisai | null; messages: Message[] }>('POST', `${API}/meisai`, { mitubn: no })
      addMsgs(x.messages)
      await show(x.meisai, no)
    } catch (e) {
      fail(e)
    }
  }

  // 現行 btnClear_Click → SetFormData
  const clear = () => {
    setSiyoub(false)
    setSs(variantSs)
    setMitu(false)
    setMemoK('')
    setIchiran([])
    setSel(null)
    setMeisai([])
    setInfo((x) => ({ ...x, moyonm: '', koknm: '', kokcd: '', sta: '', end: '', status: '', yoybn: '', prtymd: '', updymd: '' }))
    setBiko2('')
    setMemo('')
    // 現行：ASTchkF の間にチェックを外す（チェックが変わったときだけ、押せない・灰色にする）
    if (astRef.current) {
      setAst(false)
      astRef.current = false
      setAstOn(false)
    }
    setMitubn('')
    setYoybn('')
    setKokcd('')
    setPrtOn(false)
  }

  // 現行 btnBikoTouroku_Click
  const touroku = async () => {
    if (busy) return
    setBusy(true)
    try {
      const r = await apiSend<{ ok: boolean; messages: Message[] }>('POST', `${API}/touroku`, {
        mitubn: lblMitubn.current,
        rows: meisai.map((x) => ({ mituno: x['見積番号'], no: x['No'], biko: x['備考1'] ?? '' })),
        biko2,
        memo,
        ast,
      })
      addMsgs(r.messages)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  // 現行 btnPrtMitumori_Click・btnPrtMeisai_Click → 出力様式選択 → OutPutShori
  const output = async (kind: 'mitumori' | 'meisai', mode: OutputMode) => {
    const biko1: Record<string, string> = {}
    for (const x of meisai) biko1[String(x['No'] ?? '')] = String(x['備考1'] ?? '')
    const body = { kind, ...lastRead.current, biko1, biko2, ast, ...(variantSs ? { variant: 'ss' } : {}) }
    const name = kind === 'meisai' ? 'アクトシティ浜松お見積明細書' : 'アクトシティ浜松お見積書'
    try {
      if (mode === 'excel') await downloadFile(`${API}/print`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
      else await openPrintPreview(`${API}/print`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
    }
  }

  // 現行 btnYoyakuMitumori_Click
  const yoyakuMitumori = () => {
    if (info.yoybn === '') return setMessages([{ title: '', message: '見積情報を選択してください' }])
    // 2026-12-03 No.16 見積のみ登録ができたので開く
    if (info.dankai === '見積のみ') return void (window.location.hash = `#/yoyaku/no016?yoyano=${encodeURIComponent(info.yoybn)}`)
    window.location.hash = `#/yoyaku/no008?yoyano=${encodeURIComponent(info.yoybn)}`
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnSearch':
        return void read(true)
      case 'btnClear':
        return clear()
      case 'btnBikoTouroku':
        return void touroku()
      case 'btnPrtMitumori':
        if (meisai.length < 1) return setMessages([{ title: '', message: '該当データがありません' }])
        return setOut('mitumori')
      case 'btnPrtMeisai':
        if (meisai.length < 1) return setMessages([{ title: '', message: '該当データがありません' }])
        return setOut('meisai')
      case 'btnYoyakuMitumori':
        return yoyakuMitumori()
    }
  }

  const ro = (v: string): FieldBind => ({ value: v, readOnly: true })
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtMitubn':
        return { value: mitubn, onChange: (v) => setMitubn(digits(v, 8)), inputMode: 'numeric' }
      case 'txtYoybn':
        return { value: yoybn, onChange: (v) => setYoybn(digits(v, 7)), inputMode: 'numeric' }
      case 'txtkokcd':
        return { value: kokcd, onChange: (v) => setKokcd(digits(v, 7)), inputMode: 'numeric' }
      case 'chkSiyoub':
        return { checked: siyoub, onCheck: setSiyoub }
      case 'dtpStaymd':
        // 現行 dtpStaymd_ValueChanged：終了日が開始日より前なら開始日にそろえる
        return {
          value: sta,
          onChange: (v) => {
            if (v === '') return
            setSta(v)
            if (end < v) setEnd(v)
          },
          type: 'date',
        }
      case 'dtpEndymd':
        return { value: end, onChange: (v) => v !== '' && setEnd(v), type: 'date' }
      case 'chkSS':
        return { checked: ss, onCheck: variantSs ? () => setSs(true) : setSs }
      case 'chkMitu':
        return { checked: mitu, onCheck: setMitu }
      case 'txtMituMemoK':
        return { value: memoK, onChange: setMemoK }
      case 'lblMoyoNm':
        return ro(info.moyonm)
      case 'lblKokNm':
        return ro(info.koknm)
      case 'lblKokcd':
        return ro(info.kokcd)
      case 'lblStaDate':
        return ro(info.sta)
      case 'lblEndDate':
        return ro(info.end)
      case 'lblStatus':
        return ro(info.status)
      case 'lblYoybn':
        return ro(info.yoybn)
      case 'lbldankai':
        return ro(info.dankai)
      case 'lblprtymd':
        return ro(info.prtymd)
      case 'lblupdymd':
        return ro(info.updymd)
      case 'txtBiko2':
        // No.38 は切り詰めない（改行は現行の TextBox と同じ CRLF にそろえる）
        return { value: biko2, onChange: (v) => setBiko2(variantSs ? v.split(CRLF).join('\n').split('\n').join(CRLF) : clipBiko2(v)) }
      case 'txtMituMemo':
        return { value: memo, onChange: setMemo }
      case 'lblSiseMitu':
        return ro(kinV.sise)
      case 'lblHeyaMitu':
        return ro(kinV.heya)
      case 'lblAirMitu':
        return ro(kinV.air)
      case 'lblParkMitu':
        return ro(kinV.park)
      case 'lblBihinMitu':
        return ro(kinV.bihin)
      case 'lblZatuMitu':
        return ro(kinV.zatu)
      case 'lblSSMitu':
        return ro(kinV.ss)
      case 'lblSonoMitu':
        return ro(kinV.sono)
      case 'lblGenmen':
        return ro(kinV.genmen)
      case 'lblTotalMitu':
        return ro(kinV.total)
    }
    return undefined
  }

  const disabled = (n: string) => {
    if (n === 'btnSearch' || n === 'btnBikoTouroku') return busy || (n === 'btnBikoTouroku' && !prtOn)
    if (n === 'btnPrtMitumori' || n === 'btnPrtMeisai') return !prtOn
    // 現行 New：予約番号・見積番号を受け取ったときは押せない
    if (n === 'btnYoyakuMitumori') return argYoybn !== '' || argMitubn !== ''
    return false
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        // No.38：見出しの文字（現行 Act.SS.Yoyaku.MitumoriSyokai の Label2）
        text={(c) => (variantSs && c.n === 'Label2' ? 'サポートサービス見積照会（見積作成）' : undefined)}
        onButton={onButton}
        disabled={disabled}
        // 現行：「使用日」の「指定する」のときだけ日付を出す
        show={{ dtpStaymd: siyoub, lblhai: siyoub, dtpEndymd: siyoub }}
        render={{
          // 現行 chkAST（Appearance=Button）：押すと DodgerBlue・白い文字
          chkAST: (
            <button
              type="button"
              className="btn"
              aria-pressed={ast}
              disabled={!astOn}
              onClick={() => void changeAst(!ast, sel)}
              style={{ width: '100%', height: '100%', padding: 0, fontSize: 'inherit', border: '1px solid #adadad', borderRadius: 0, background: ast ? '#1E90FF' : '#D3D3D3', color: ast ? '#fff' : '#000' }}
            >
              ご利用日＊
            </button>
          ),
          dgvIchiran: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={ICHIRAN}
              rows={ichiran}
              rowKey={(r) => String(r['見積番号'])}
              storageKey="No018MitumoriSyokai_ichiran"
              startEmpty={false}
              hideToolbar
              selectedKey={sel}
              onSelect={(r) => r && setSel(String(r['見積番号']))}
              onCellButton={(r) => void openMeisai(r)}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
          dgvMeisai: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={MEISAI}
              rows={meisai}
              rowKey={(r) => String(r.__i)}
              storageKey="No018MitumoriSyokai_meisai"
              startEmpty={false}
              hideToolbar
              alternateBg="#ADFF2F"
              onCellEdit={(r, key, v) => setMeisai((rows) => rows.map((x) => (x.__i === r.__i ? { ...x, [key]: v } : x)))}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      <OutputSelectDialog
        show={out !== null}
        onClose={(m) => {
          const k = out
          setOut(null)
          if (m && k) void output(k, m)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
