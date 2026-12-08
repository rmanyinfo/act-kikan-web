// No.48 入金日計表チェック（現行 Act.Kakutei.NyukinNikkeiCheck の FormNyukinNikleiCheck）
//
// 現行のまま再現したもの：
//   ・左（日計表情報）：No.29 が入金日計表のあとに出した CSV（入金確定日_nyukin_日時.csv）を、入金確定日と日計表Ver.（日時）で選んで
//     「表示する」でタブに出す（7 つまで。同じ Ver. は開けない）。「削除する」で選んでいるタブを消して後ろを詰める。「印刷」で入金日計表
//   ・右（確定済情報）：入金確定日の確定済（確定処理フラグ = 2）を読む。「印刷」で入金日計表（その他使用料日計表・集計詳細・財団分も）
//     預り金の行があれば「預り金のデータがあります」、現金・振込以外の入金方法の行ごとに「振込、現金以外の入金方法の設定がありました。」
//   ・件数と合計：左は選んでいるタブ、右は一覧。現金・振込・合計
//   ・異動情報：済でないもの（「処理済表示」で済のもの）。「済」を変えるとすぐ書く。「選択」でその行の対象入金確定日を左右の日にする
//     （左の日と違えば、左のタブ・右の一覧・合計を消す）
//   ・チェック：左の選んでいるタブと右の一覧を上から比べる。同じ行は白、左だけの行・右だけの行は灰色。
//     灰色の左の行は同じ請求書番号の右の行と項目ごとに比べ、違う欄を左右とも薄い黄色に（顧客名の「?」はどの文字とも同じとみなす）
//   ・入金確定：入金確定（No.29）を入金確定日で開く
// Web版で変えたところ（確認事項 65）：
//   ・CSV は現行の ini のフォルダから読む。Web版は「日計表CSVを選ぶ」でファイルを選んでブラウザで読む（サーバーには送らない）
// 2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
import { useEffect, useRef, useState, type CSSProperties } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { Pos } from '../../components/Pos'
import layoutJson from '../../layouts/no048.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import GridButton from '../../components/GridButton'

const TITLE = '入金日計表チェック'
const API = '/kingaku/no048'
const layout = layoutJson as DLayout

type Row = Record<string, string | number | boolean | null>

const pad = (n: number) => String(n).padStart(2, '0')
const isoOf = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const todayIso = () => isoOf(new Date())
const ymdOf = (iso: string) => iso.replace(/-/g, '')
const str = (v: unknown) => (v === null || v === undefined ? '' : String(v))
const comma = (n: number) => n.toLocaleString('ja-JP')
/** 現行 CInt（「1,234」も数に） */
const num = (v: unknown) => Number(str(v).replace(/,/g, '')) || 0

/** 日計表 CSV の列（現行 mdtCsv1〜7。CSV の 1 行目は見出しとして飛ばし、2 行目から並びの順に入れる） */
const CSV_COLS = ['状態', '顧客種別', '入金日', '入金処理日', '請求書番号', '入金方法', '口座', '利用終了日', '顧客名', '合計', '前受金', '未収金', 'サポート預り金', '預り金', '入金確定日']
const MONEY = ['合計', '前受金', '未収金', 'サポート預り金', '預り金']
/** 左右とも見えている列（現行 CreateDataTableColumns の幅・右寄せ） */
const COLS: { key: string; w: number }[] = [
  { key: '請求書番号', w: 100 }, { key: '入金方法', w: 50 }, { key: '口座', w: 50 }, { key: '利用終了日', w: 100 }, { key: '顧客名', w: 175 },
  { key: '合計', w: 90 }, { key: '前受金', w: 80 }, { key: '未収金', w: 80 }, { key: 'サポート預り金', w: 80 }, { key: '預り金', w: 80 },
]
/** 異動情報の列（現行 SetDataGridColumns の幅） */
const IDOU_COLS: { key: string; w: number; align: 'center' | 'left' }[] = [
  { key: '年月日', w: 100, align: 'center' }, { key: '時分秒', w: 80, align: 'center' }, { key: 'イベント', w: 295, align: 'left' },
  { key: '対象入金確定日', w: 125, align: 'center' }, { key: '対象請求書番号', w: 125, align: 'center' },
]
const MAX_TABS = 7

/** 行の色（現行の DataGridView の BackColor）：白＝Window、灰色＝ControlLight、薄い黄色＝LightYellow */
const GRAY = '#E3E3E3'
const WHITE = '#FFFFFF'
const YELLOW = '#FFFFE0'
interface Colors {
  row: Record<number, string>
  cell: Record<string, string>
}
const noColors = (): Colors => ({ row: {}, cell: {} })

interface CsvFile {
  ymd: string
  ver: string
  text: string
}
interface LeftTab {
  ver: string
  ymd: string
  rows: Row[]
  colors: Colors
}
interface Dlg {
  message: string
  title: string
  resolve: (ok: boolean) => void
}

/** 現行 TextFieldParser（, 区切り・"" で囲む） */
function parseCsv(text: string): string[][] {
  const out: string[][] = []
  let row: string[] = []
  let f = ''
  let q = false
  for (let i = 0; i < text.length; i++) {
    const c = text[i]
    if (q) {
      if (c === '"' && text[i + 1] === '"') {
        f += '"'
        i++
      } else if (c === '"') q = false
      else f += c
    } else if (c === '"') q = true
    else if (c === ',') {
      row.push(f)
      f = ''
    } else if (c === '\n' || c === '\r') {
      if (c === '\r' && text[i + 1] === '\n') i++
      row.push(f)
      out.push(row)
      row = []
      f = ''
    } else f += c
  }
  if (f !== '' || row.length > 0) {
    row.push(f)
    out.push(row)
  }
  return out
}

/** 現行 DIFF_Data で比べる文字（請求書番号・入金方法・利用終了日・顧客名・金額。左は「,」を外す） */
const key = (r: Row) =>
  str(r.請求書番号) + str(r.入金方法) + str(r.利用終了日) + str(r.顧客名).trim() + MONEY.map((k) => str(r[k]).replace(/,/g, '')).join('')

export default function No048NyukinNikkeiCheck({ onClose }: { onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const [dlg, setDlg] = useState<Dlg | null>(null)
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])
  const sayP = (message: string, title = TITLE) => new Promise<boolean>((resolve) => setDlg({ message, title, resolve }))

  // 左
  const [files, setFiles] = useState<Record<string, CsvFile>>({})
  const [leftDate, setLeftDate] = useState(todayIso())
  const [ver, setVer] = useState('')
  const [tabs, setTabs] = useState<LeftTab[]>([])
  const [tab, setTab] = useState(0)
  const fileRef = useRef<HTMLInputElement>(null)
  // 右
  const [shori, setShori] = useState(todayIso())
  const [rows, setRows] = useState<Row[]>([])
  /** 右のタブの文字（表示した入金確定日。表示していなければ空＝現行 tabRight.TabPages(0).Text） */
  const [rightLabel, setRightLabel] = useState('')
  const [rightColors, setRightColors] = useState<Colors>(noColors())
  // 異動情報
  const [idou, setIdou] = useState<Row[]>([])
  const [idouSumi, setIdouSumi] = useState(false)
  const [hdispOn, setHdispOn] = useState(false)
  const [cur, setCur] = useState<number | null>(null)
  const [outFor, setOutFor] = useState<'left' | 'right' | null>(null)

  const loadIdou = async (sumi: boolean) => {
    const r = await apiGet<{ rows: Row[] }>(`${API}/idou?sumi=${sumi ? 1 : 0}`)
    setIdou(r.rows)
    setCur(null)
  }

  useEffect(() => {
    document.title = TITLE
    // 現行 Load → SetDataGridColumns：済でない異動情報
    loadIdou(false).catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 dtpLeft_Set：その日の CSV の日計表Ver.（ファイル名の「_nyukin_」のあと） */
  const versOf = (iso: string) =>
    Object.values(files)
      .filter((f) => f.ymd === ymdOf(iso))
      .map((f) => f.ver)
      .sort()

  /** Web版：日計表 CSV を選ぶ（現行は ini のフォルダにあるファイルを読む） */
  const pickFiles = async (list: FileList | null) => {
    if (!list || list.length === 0) return
    const add: Record<string, CsvFile> = {}
    for (const f of Array.from(list)) {
      const m = /^(\d{8})_nyukin_(.+)\.csv$/i.exec(f.name)
      if (!m) continue
      const text = new TextDecoder('shift_jis').decode(await f.arrayBuffer())
      add[`${m[1]}_${m[2]}`] = { ymd: m[1], ver: m[2], text }
    }
    if (Object.keys(add).length === 0) return say('日計表のCSV（入金確定日_nyukin_日時.csv）を選んでください')
    setFiles((x) => ({ ...x, ...add }))
    // 選んだ日の CSV が無ければ、選んだ CSV の新しい日にする
    const days = Object.values(add).map((f) => f.ymd)
    if (!days.includes(ymdOf(leftDate))) {
      const d = days.sort().reverse()[0]
      setLeftDate(`${d.slice(0, 4)}-${d.slice(4, 6)}-${d.slice(6, 8)}`)
    }
    setVer('')
  }

  /** 現行 btnTabADD_Click → Left*_set */
  const tabAdd = () => {
    if (tabs.length >= MAX_TABS) return say('CSV表示は最大7件までです')
    if (ver === '') return say('日計表Verを選択してください')
    if (tabs.some((t) => t.ver === ver)) return say('同名のタブは既に開いております')
    const f = files[`${ymdOf(leftDate)}_${ver}`]
    if (!f) return say('日計表Verを選択してください')
    const lines = parseCsv(f.text).slice(1)
    if (lines.some((l) => l.length > CSV_COLS.length)) return say('日計表のCSVの列の数が違います')
    const rs: Row[] = lines.map((l) => {
      const r: Row = {}
      CSV_COLS.forEach((c, i) => {
        r[c] = l[i] ?? null
      })
      // 現行：金額は「#,0」の文字にして出す
      for (const k of MONEY) r[k] = comma(num(r[k]))
      return r
    })
    setTabs((t) => [...t, { ver, ymd: f.ymd, rows: rs, colors: noColors() }])
    setTab(tabs.length)
  }

  /** 現行 btnTabDEL_Click：選んでいるタブを消し、後ろのタブを前に詰める */
  const tabDel = () => {
    if (tabs.length === 0 || tab >= tabs.length) return
    const next = tabs.filter((_, i) => i !== tab)
    setTabs(next)
    // 現行：最後のタブを消したときは 1 つ前を選ぶ
    if (tab >= next.length && tab > 0) setTab(tab - 1)
  }

  /** 現行 tabLeft_Selecting：データの無いタブは選べない */
  const selectTab = (i: number) => {
    if (i >= tabs.length) {
      say('データの設定されているタブを選択してください')
      setTab(0)
      return
    }
    setTab(i)
  }

  /** 現行 DefDisp（合計・右のタブの文字・日計表Ver.・左のタブを消す） */
  const defDisp = () => {
    setRightLabel('')
    setVer('')
    setTabs([])
    setTab(0)
  }

  /** 現行 btnShoriStart_Click → ReadData・CheckKanpu */
  const shoriStart = async () => {
    setRows([])
    setRightColors(noColors())
    try {
      const r = await apiGet<{ rows: Row[] }>(`${API}/list?d=${ymdOf(shori)}`)
      setRows(r.rows)
      if (r.rows.length === 0) {
        setRightLabel('')
        return say('対象データが存在しません')
      }
      setRightLabel(ymdOf(shori))
      if (r.rows.some((x) => str(x.預り金) !== '0')) await sayP('預り金のデータがあります')
      for (const x of r.rows) {
        if (str(x.入金方法CD) !== '0' && str(x.入金方法CD) !== '1') await sayP('振込、現金以外の入金方法の設定がありました。')
      }
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnCLR_Click */
  const clear = () => {
    setRows([])
    setRightColors(noColors())
    setShori(todayIso())
    setLeftDate(todayIso())
    defDisp()
  }

  /** 異動情報の「選択」（現行 dgvIdou_CellContentClick） */
  const idouSelect = (r: Row) => {
    const d = str(r.対象入金確定日)
    if (d.replace(/\//g, '') !== ymdOf(leftDate)) {
      defDisp()
      setRows([])
      setRightColors(noColors())
    }
    const iso = d === '0000/00/00' || !/^\d{4}\/\d{2}\/\d{2}$/.test(d) ? todayIso() : d.replace(/\//g, '-')
    setLeftDate(iso)
    setShori(iso)
    setVer('')
  }

  /** 異動情報の「済」（現行 dgvIdou_CellValueChanged：すぐ書く。一覧は読み直さない） */
  const idouSumiChange = async (i: number, v: boolean) => {
    const r = idou[i]
    setHdispOn(true)
    try {
      await apiSend('POST', `${API}/idou/sumi`, {
        entymd: Number(str(r.年月日).replace(/\//g, '')), enttim: Number(str(r.時分秒).replace(/:/g, '')), sumi: v,
      })
      setIdou((x) => x.map((y, j) => (j === i ? { ...y, 済: v } : y)))
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnCheck_Click → DIFF_Data・DIFF_CHK */
  const check = async () => {
    const t = tabs[tab]
    if (!t) return say('比較データCSVが選択されておりません')
    if (rightLabel === '') return say('比較データが表示されておりません')
    const L = t.rows
    const lc: Colors = { row: {}, cell: {} }
    const rc: Colors = { row: { ...rightColors.row }, cell: { ...rightColors.cell } }
    // 左はいったん全部灰色
    L.forEach((_, i) => (lc.row[i] = GRAY))
    let r = 0
    let l = 0
    for (let x = 1; x <= rows.length; x++) {
      const sr = rows.length > r ? key(rows[r]) : ''
      const sl = L.length > l ? key(L[l]) : ''
      if (sr === '' && sl === '') break
      if (sr === sl) {
        lc.row[l] = WHITE
        r++
        l++
      } else {
        let ok = false
        for (let i = l + 1; i < L.length; i++) {
          if (sr === key(L[i])) {
            lc.row[i] = WHITE
            r++
            l = i + 1
            ok = true
            break
          }
        }
        if (!ok) {
          rc.row[r] = GRAY
          r++
        }
      }
    }
    // 現行 DIFF_CHK：灰色の左の行を、同じ請求書番号の右の行と項目ごとに比べる
    L.forEach((lr, i) => {
      if (lc.row[i] !== GRAY) return
      const x = rows.findIndex((rr) => str(rr.請求書番号) === str(lr.請求書番号))
      if (x < 0) return
      const rr = rows[x]
      let ok = true
      const diff = (col: string, a: string, b: string) => {
        if (a !== b) {
          lc.cell[`${i}:${col}`] = YELLOW
          rc.cell[`${x}:${col}`] = YELLOW
          ok = false
        }
      }
      diff('入金方法', str(lr.入金方法), str(rr.入金方法))
      diff('口座', str(lr.口座), str(rr.口座))
      diff('利用終了日', str(lr.利用終了日), str(rr.利用終了日))
      for (const k of MONEY) diff(k, str(lr[k]).replace(/,/g, ''), str(rr[k]))
      // 顧客名：左（CSV）の「?」はどの文字とも同じとみなす（Shift_JIS に無い文字）
      const a = str(lr.顧客名).trim()
      const b = str(rr.顧客名).trim()
      const sameName = a.length === b.length && [...a].every((ch, z) => ch === b[z] || ch === '?')
      if (!sameName) diff('顧客名', 'x', 'y')
      if (ok) {
        lc.row[i] = WHITE
        rc.row[x] = WHITE
        for (const c of COLS) {
          delete lc.cell[`${i}:${c.key}`]
          delete rc.cell[`${x}:${c.key}`]
        }
      }
    })
    setTabs((ts) => ts.map((y, j) => (j === tab ? { ...y, colors: lc } : y)))
    setRightColors(rc)
    say('チェックが完了しました')
  }

  /** 入金日計表（右：btnNyukinNikkeiReport_Click、左：btnLeftNikkeiPrint_Click） */
  const outNikkei = async (side: 'left' | 'right', mode: OutputMode) => {
    const body = { rows: side === 'right' ? rows : (tabs[tab]?.rows ?? []), d: Number(ymdOf(shori)) }
    try {
      const chk = await apiSend<{ messages: Message[] }>('POST', `${API}/nikkei-check`, body)
      for (const m of chk.messages) await sayP(m.message, m.title)
      if (mode === 'excel') await downloadFile(`${API}/nikkei`, { ...body, format: 'xlsx' }, '入金日計表.xlsx')
      else await openPrintPreview(`${API}/nikkei`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
    }
  }

  // ---------- 件数と合計（現行 Left_Sum・CheckKanpu） ----------
  const sumOf = (rs: Row[], isCash: (r: Row) => boolean, isFuri: (r: Row) => boolean) => {
    const one = (f: (r: Row) => boolean) => {
      const xs = rs.filter(f)
      const s = (k: string) => xs.reduce((a, r) => a + num(r[k]), 0)
      return { kensu: xs.length, gokei: s('合計'), mae: s('前受金'), misyu: s('未収金'), Sazu: s('サポート預り金'), azu: s('預り金') }
    }
    const G = one(isCash)
    const F = one(isFuri)
    const GK = { kensu: G.kensu + F.kensu, gokei: G.gokei + F.gokei, mae: G.mae + F.mae, misyu: G.misyu + F.misyu, Sazu: G.Sazu + F.Sazu, azu: G.azu + F.azu }
    return { G, F, GK }
  }
  const leftTab = tabs[tab]
  const sumL = leftTab ? sumOf(leftTab.rows, (r) => str(r.入金方法) === '現金', (r) => str(r.入金方法) === '振込') : null
  const sumR = rows.length > 0 ? sumOf(rows, (r) => str(r.入金方法CD) === '0', (r) => str(r.入金方法CD) === '1') : null

  const ro = (v: string): FieldBind => ({ value: v, readOnly: true, align: 'right' })
  const field = (c: DCtl): FieldBind | undefined => {
    const m = /^txt(GK|G|F)(kensu|gokei|mae|misyu|Sazu|azu)(L|R)$/.exec(c.n)
    if (m) {
      const s = m[3] === 'L' ? sumL : sumR
      return ro(s ? comma(s[m[1] as 'G' | 'F' | 'GK'][m[2] as 'kensu']) : '')
    }
    switch (c.n) {
      case 'dtpLeftymd':
        // 現行 dtpLeftymd_ValueChanged：日計表Ver. を読み直して空を選ぶ
        return { value: leftDate, type: 'date', onChange: (v) => v && (setLeftDate(v), setVer('')) }
      case 'cmbCSVFiles':
        return { value: ver, items: versOf(leftDate).map((v) => ({ value: v, label: v })), onChange: setVer }
      case 'dtpShoriDate':
        return { value: shori, type: 'date', onChange: (v) => v && setShori(v) }
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnCLR':
        return clear()
      case 'btnNyukinkakutei':
        // 現行：入金確定（Act.Kakutei.NyukinKakuteiStart.exe）を入金日指定・入金確定日＝右の入金確定日で開く
        return void window.open(`${window.location.pathname}#/kingaku/no029?nyuymd=${ymdOf(shori)}&nyukak=${ymdOf(shori)}`, '_blank')
      case 'btnTabADD':
        return tabAdd()
      case 'btnTabDEL':
        return tabDel()
      case 'btnLeftNikkeiPrint':
        if (!leftTab || leftTab.rows.length === 0) return say('確定済のデータが存在しません')
        return setOutFor('left')
      case 'btnShoriStart':
        return void shoriStart()
      case 'btnNyukinNikkeiReport':
        if (rows.length === 0) return say('確定済のデータが存在しません')
        return setOutFor('right')
      case 'btnCheck':
        return void check()
      case 'btnDisp':
        setIdouSumi(true)
        setHdispOn(true)
        return void loadIdou(true).catch(fail)
      case 'btnHdisp':
        setIdouSumi(false)
        setHdispOn(false)
        return void loadIdou(false).catch(fail)
    }
  }

  const disabled = (n: string) => {
    if (n === 'btnDisp') return idouSumi
    if (n === 'btnHdisp') return !hdispOn
    return false
  }

  const td = (align: 'left' | 'center' | 'right', extra: CSSProperties = {}): CSSProperties => ({
    textAlign: align, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', ...extra,
  })

  const grid = (rs: Row[], colors: Colors, label: string) => (
    <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto' }} aria-label={label}>
      <table style={{ tableLayout: 'fixed', width: COLS.reduce((a, c) => a + c.w, 0) }}>
        <thead>
          <tr>
            {COLS.map((c) => (
              <th key={c.key} style={{ width: c.w, cursor: 'default' }}>
                {c.key}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rs.map((r, i) => (
            <tr key={i} style={colors.row[i] ? { background: colors.row[i] } : undefined}>
              {COLS.map((c) => (
                <td key={c.key} style={td(MONEY.includes(c.key) ? 'right' : 'left', colors.cell[`${i}:${c.key}`] ? { background: colors.cell[`${i}:${c.key}`] } : {})}>
                  {MONEY.includes(c.key) && typeof r[c.key] === 'number' ? comma(r[c.key] as number) : str(r[c.key])}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  // 左のタブ（現行 tabLeft：7 枚。データの無いタブは文字が空）
  const leftTabs = (
    <div className="win-tabs" style={{ position: 'absolute', inset: 0 }}>
      <div className="win-tab-headers">
        {Array.from({ length: MAX_TABS }, (_, i) => (
          <button key={i} type="button" className={`win-tab-header ${i === tab ? 'active' : ''}`} style={{ minWidth: 24 }} onClick={() => selectTab(i)}>
            {tabs[i]?.ver ?? ''}
          </button>
        ))}
      </div>
      <div className="win-tab-page abs" style={{ left: 0, top: 20, right: 0, bottom: 0, background: '#fff', padding: 3 }}>
        {grid(leftTab?.rows ?? [], leftTab?.colors ?? noColors(), '日計表CSV')}
      </div>
    </div>
  )

  const idouGrid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto' }} aria-label="異動情報">
      <table style={{ tableLayout: 'fixed', width: 50 + IDOU_COLS.reduce((a, c) => a + c.w, 0) + 50 }}>
        <thead>
          <tr>
            {/* 2026/12/07 現行アプリとの見比べ：見出しは「選択」（現行 column.Name = "選択"。HeaderText が空なので Name が出る） */}
            <th style={{ width: 50, cursor: 'default' }}>選択</th>
            {IDOU_COLS.map((c) => (
              <th key={c.key} style={{ width: c.w, cursor: 'default', textAlign: c.align }}>
                {c.key}
              </th>
            ))}
            <th style={{ width: 50, cursor: 'default', textAlign: 'center' }}>済</th>
          </tr>
        </thead>
        <tbody>
          {idou.map((r, i) => (
            <tr key={`${str(r.年月日)}${str(r.時分秒)}${i}`} className={cur === i ? 'selected' : undefined} onClick={() => setCur(i)} style={{ height: 25 }}>
              <td style={td('center', { padding: 1 })}>
                <GridButton onClick={() => idouSelect(r)}>
                  選択
                </GridButton>
              </td>
              {IDOU_COLS.map((c) => (
                <td key={c.key} style={td(c.align)}>
                  {str(r[c.key])}
                </td>
              ))}
              <td style={td('center')}>
                <input type="checkbox" className="win-grid-chk" checked={r.済 === true} onChange={(e) => void idouSumiChange(i, e.target.checked)} aria-label={`済 ${str(r.年月日)} ${str(r.時分秒)}`} />
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        text={(c) => (c.n === 'tabRight1' ? rightLabel : undefined)}
        render={{
          tabLeft: leftTabs,
          dgvRight: grid(rows, rightColors, '確定済情報'),
          dgvIdou: idouGrid,
        }}
      >
        {/* Web版で足した部品：日計表 CSV を選ぶ（現行は ini のフォルダから読む） */}
        <Pos x={17} y={216} w={200} h={36}>
          <button type="button" className="btn btn-light border" style={{ width: '100%', height: '100%' }} onClick={() => fileRef.current?.click()}>
            日計表CSVを選ぶ
          </button>
        </Pos>
        <Pos x={225} y={216} w={330} h={36} noFill style={{ display: 'flex', alignItems: 'center', fontSize: 13 }}>
          <span>{Object.keys(files).length > 0 ? `選んだCSV：${Object.keys(files).length} 件` : '入金確定日_nyukin_日時.csv を選びます'}</span>
        </Pos>
        <input
          ref={fileRef}
          type="file"
          accept=".csv"
          multiple
          style={{ display: 'none' }}
          aria-label="日計表CSV"
          onChange={(e) => {
            void pickFiles(e.target.files)
            e.target.value = ''
          }}
        />
      </DesignerForm>
      <OutputSelectDialog
        show={outFor !== null}
        onClose={(mode) => {
          const f = outFor
          setOutFor(null)
          if (f && mode) void outNikkei(f, mode)
        }}
      />
      {dlg && (
        <MessageDialog
          messages={[{ title: dlg.title, message: dlg.message }]}
          onClose={() => {
            const d = dlg
            setDlg(null)
            d.resolve(true)
          }}
        />
      )}
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
