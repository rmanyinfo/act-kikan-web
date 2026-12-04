// No.29 入金確定（現行 Act.Kakutei.NyukinKakutei の FormNyukinKakutei）
//
// 現行のまま再現したもの：
//   ・処理状況（右上）：最新入金確定済日・確定未処理（その日までの未確定の入金日）・確定取消中の日
//   ・対象を表示：状態（処理前・処理中・確定取消・確定済）と入金日（確定済・確定取消は入金確定日）で読む。前日未確定含む（[No837]）
//     読むたびに、処理中の入金と同じ請求の入金も処理中にする（現行 ReadData の UpdateShoriDisp）
//     預り金の行があれば「預り金のデータがあります」、現金・振込以外の入金方法の行ごとに「振込、現金以外の入金方法の設定がありました。」
//   ・内訳情報：現金・振込・合計の件数と金額
//   ・選択（一覧の左のチェック）・全選択・全解除：選ぶと行が青。選んでいる間は チェック表・確定・取消・日計表 は押せない
//   ・選択除外：選んだ行を処理前に戻して一覧から外す（確定済は戻さない）
//   ・入金チェック表：表示中の行を出し、処理中にする（出力様式でキャンセルしても処理中にする＝現行どおり）
//   ・入金確定する：表示中の行すべて。「別紙のとおり」は利用終了日が入金確定日と違うと確定しない。確定済で日が違う行は1行ずつ聞く
//   ・確定取消する：表示中の確定済の行を確定取消に
//   ・入金日計表：表示中の行がすべて確定済のときだけ押せる。帳票のあと CSV（現行は ini のフォルダに保存。Web版はダウンロード）
//   ・CSV出力：表示中の行の見えている列（現行は保存先を選ぶ。Web版はダウンロード）
// 2026-12-04 古屋さん依頼「お金：No.29 入金確定」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no029.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = '入金確定'
const API = '/kingaku/no029'
const layout = layoutJson as DLayout

type Row = Record<string, string | number | boolean | null> & { 入金番号: string; 状態: string }
interface Status {
  nkymd: number
  mikakutei: number[]
  torikesi: number[]
}

const pad = (n: number) => String(n).padStart(2, '0')
const isoOf = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const todayIso = () => isoOf(new Date())
const yesterdayIso = () => {
  const d = new Date()
  d.setDate(d.getDate() - 1)
  return isoOf(d)
}
const isoToYmd = (s: string) => Number(s.replace(/-/g, '')) || 0
const slashIso = (s: string) => s.replace(/-/g, '/')
/** yyyymmdd → yyyy年MM月dd日（現行 Insert(8,"日").Insert(6,"月").Insert(4,"年")） */
const nenGappi = (n: number) => {
  const s = String(n).padStart(8, '0')
  return `${s.slice(0, 4)}年${s.slice(4, 6)}月${s.slice(6, 8)}日`
}
const comma = (v: unknown) => (v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString('ja-JP'))
const num = (v: unknown) => Number(v) || 0

/** 一覧の見えている列（現行 CreateDataTableColumns の幅・右寄せ・#,##0） */
const COLS: { key: string; w: number; money?: boolean }[] = [
  { key: '状態', w: 100 }, { key: '顧客種別', w: 100 }, { key: '入金日', w: 100 }, { key: '入金処理日', w: 100 }, { key: '請求書番号', w: 100 },
  { key: '入金方法', w: 100 }, { key: '口座', w: 120 }, { key: '利用終了日', w: 100 }, { key: '顧客コード', w: 100 }, { key: '顧客名', w: 250 },
  { key: '合計', w: 100, money: true }, { key: '前受金', w: 100, money: true }, { key: '未収金', w: 100, money: true },
  { key: 'サポート預り金', w: 100, money: true }, { key: '預り金', w: 100, money: true }, { key: '入金確定日', w: 100 },
]

/** 現行 CheckKanpu の警告（行の順に出す） */
const kanpuMessages = (rows: Row[]): Message[] => {
  const out: Message[] = []
  let k = false
  for (const r of rows) {
    if (String(r['預り金']) !== '0' && !k) {
      out.push({ title: TITLE, message: '預り金のデータがあります' })
      k = true
    }
    const h = String(r['入金方法CD'])
    if (h !== '0' && h !== '1') out.push({ title: TITLE, message: '振込、現金以外の入金方法の設定がありました。' })
  }
  return out
}

interface Dlg {
  message: string
  okOnly: boolean
  defaultCancel: boolean
  title: string
  resolve: (ok: boolean) => void
}

/** yyyymmdd → yyyy-mm-dd（正しくなければ空） */
const isoOfYmd = (v?: string) => (v && /^\d{8}$/.test(v) ? `${v.slice(0, 4)}-${v.slice(4, 6)}-${v.slice(6, 8)}` : '')

/**
 * nyuymd・nyukak：現行の起動の引数（入金日指定・入金確定日。No.48 入金日計表チェックの「入金確定」から開くとき）
 * 2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」で足した
 */
export default function No029NyukinKakutei({ onClose, nyuymd, nyukak }: { onClose: () => void; nyuymd?: string; nyukak?: string }) {
  const [messages, setMessages] = useState<Message[]>([])
  const [dlg, setDlg] = useState<Dlg | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])
  /** 現行 MessageBox.Show（続きの処理を止めて待つ） */
  const sayP = (message: string) => new Promise<boolean>((resolve) => setDlg({ message, okOnly: true, defaultCancel: false, title: TITLE, resolve }))
  const askP = (message: string, defaultCancel = false, title = TITLE) =>
    new Promise<boolean>((resolve) => setDlg({ message, okOnly: false, defaultCancel, title, resolve }))

  const [status, setStatus] = useState<Status | null>(null)
  const [chkNyuymd, setChkNyuymd] = useState(true)
  const [kak, setKak] = useState({ kak0: true, kak1: true, kak2: false, kak3: true })
  const [zenD, setZenD] = useState(true)
  // 現行 Load：入金日指定があれば開始日・終了日をその日に、入金確定日があれば入金確定日をその日に
  const [sta, setSta] = useState(isoOfYmd(nyuymd) || yesterdayIso())
  const [end, setEnd] = useState(isoOfYmd(nyuymd) || todayIso())
  const [shori, setShori] = useState(isoOfYmd(nyukak) || todayIso())
  const [rows, setRows] = useState<Row[]>([])
  const [sel, setSel] = useState<Set<string>>(new Set())
  const [cur, setCur] = useState<string | null>(null)
  const [allOn, setAllOn] = useState(false)
  const [lastQ, setLastQ] = useState<string | null>(null)
  const [outFor, setOutFor] = useState<'check' | 'nikkei' | null>(null)

  const loadStatus = () =>
    apiGet<Status>(`${API}/init`)
      .then(setStatus)
      .catch(fail)

  useEffect(() => {
    document.title = TITLE
    void loadStatus()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 ReadData：同じ条件で読み直す（読む前に処理中の請求をそろえる。入金確定日は今の値） */
  const readData = async (q: string, kanpu: boolean) => {
    const r = await apiGet<{ rows: Row[] }>(`${API}/list?${q}&shori=${isoToYmd(shori)}`)
    setRows(r.rows)
    setSel(new Set())
    setCur(null)
    setAllOn(true)
    if (r.rows.length === 0) say('対象データが存在しません')
    else if (kanpu) setMessages((m) => [...m, ...kanpuMessages(r.rows)])
    return r.rows
  }

  /** 現行 btnShoriStart_Click */
  const shoriStart = async () => {
    if (!kak.kak0 && !kak.kak1 && !kak.kak2 && !kak.kak3) return say('状態チェックボックスは必ず1箇所はチェックしてください')
    if (!chkNyuymd && kak.kak2) return say('確定済データを表示対象とする場合は入金日を指定してください')
    setRows([])
    const q = new URLSearchParams({
      kak0: kak.kak0 ? '1' : '0', kak1: kak.kak1 ? '1' : '0', kak2: kak.kak2 ? '1' : '0', kak3: kak.kak3 ? '1' : '0',
      nyuymd: chkNyuymd ? '1' : '0', zend: zenD ? '1' : '0', sta: String(isoToYmd(sta)), end: String(isoToYmd(end)),
    }).toString()
    setLastQ(q)
    try {
      await readData(q, true)
    } catch (e) {
      fail(e)
    }
  }

  const reread = async () => {
    if (lastQ === null) {
      // 現行：一度も表示していないときは「0 = 1」で読むので 0 件
      setRows([])
      say('対象データが存在しません')
      return
    }
    await readData(lastQ, true)
  }

  /** 現行 btnNyukinCheckReport_Click → PrintCheckReport → 処理中にする → ReadData */
  const outCheck = async (mode: OutputMode | null) => {
    const body = { rows, shori: isoToYmd(shori) }
    try {
      if (mode === null) await apiSend('POST', `${API}/check`, { ...body, format: 'none' })
      else if (mode === 'excel') await downloadFile(`${API}/check`, { ...body, format: 'xlsx' }, '使用料入金チェック表.xlsx')
      else await openPrintPreview(`${API}/check`, { ...body, format: 'html' }, true)
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnKakutei_Click */
  const kakutei = async () => {
    if (rows.length === 0) return say('対象データがありません')
    const d = slashIso(shori)
    if (!(await askP(`${nenGappi(isoToYmd(shori))}分　確定処理を実行します`))) return
    const nos: string[] = []
    for (const r of rows) {
      // 20211206：「別紙のとおり」は入金確定日と利用終了日が同じ日でないと確定しない
      if (r['顧客名'] === '別紙のとおり' && String(r['利用終了日'] ?? '') !== d) {
        await sayP('その他使用料に関しては、入金確定日と利用終了日が同日でないと確定出来ません。')
        continue
      }
      if (String(r['確定処理フラグ']) === '2' && String(r['入金確定日'] ?? '') !== d) {
        if (!(await askP(`入金確定日が前回と異なりますが、再確定しますか( 入金番号[${r.入金番号}] )`, true))) continue
      }
      nos.push(r.入金番号)
    }
    try {
      const st = await apiSend<Status>('POST', `${API}/kakutei`, { nos, shori: isoToYmd(shori) })
      await reread()
      setStatus(st)
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnCancel_Click */
  const torikesi = async () => {
    if (rows.length === 0) return say('呼出されている確定済データがありません')
    if (!(await askP('表示中の確定済データの確定取消を実行します'))) return
    try {
      const st = await apiSend<Status>('POST', `${API}/torikesi`, { nos: rows.map((r) => r.入金番号) })
      await reread()
      setStatus(st)
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnJyogai_Click */
  const jogai = async () => {
    if (sel.size === 0) return say('除外するデータを選択してください')
    try {
      await apiSend('POST', `${API}/jogai`, { nos: rows.filter((r) => sel.has(r.入金番号)).map((r) => r.入金番号) })
      const rest = rows.filter((r) => !sel.has(r.入金番号))
      setRows(rest)
      setSel(new Set())
      if (rest.length === 0) setAllOn(false)
      setMessages((m) => [...m, ...kanpuMessages(rest)])
    } catch (e) {
      fail(e)
    }
  }

  const csvBody = (kind: 'nyukin' | 'csvout') => ({ rows, shori: isoToYmd(shori), kind })

  /** 現行 btnNyukinNikkeiReport_Click（出したあと CSV_out("btnNyukin")） */
  const outNikkei = async (mode: OutputMode) => {
    const body = { shori: isoToYmd(shori), zend: zenD, sta: isoToYmd(sta) }
    try {
      const chk = await apiSend<{ messages: Message[] }>('POST', `${API}/nikkei-check`, body)
      for (const m of chk.messages) await new Promise<boolean>((resolve) => setDlg({ message: m.message, okOnly: true, defaultCancel: false, title: m.title, resolve }))
      if (mode === 'excel') await downloadFile(`${API}/nikkei`, { ...body, format: 'xlsx' }, '入金日計表.xlsx')
      else await openPrintPreview(`${API}/nikkei`, { ...body, format: 'html' }, true)
      if (rows.length === 0) return say('該当データがありません')
      await downloadFile(`${API}/csv`, csvBody('nyukin'), 'nyukin.csv')
      say('出力しました。')
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 CSVout_Click → CSV_out("btnCSVout") */
  const csvOut = async () => {
    if (rows.length === 0) return say('該当データがありません')
    if (!(await askP('CSV出力をしてよろしいですか', false, 'CSV出力'))) return
    try {
      await downloadFile(`${API}/csv`, csvBody('csvout'), 'nyukin.csv')
      say('出力しました。')
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnCLR_Click → DefDisp */
  const clear = () => {
    setRows([])
    setSel(new Set())
    setCur(null)
    setLastQ(null)
    setChkNyuymd(true)
    setKak({ kak0: true, kak1: true, kak2: false, kak3: true })
    setZenD(true)
    setSta(yesterdayIso())
    setEnd(todayIso())
    setShori(todayIso())
    void loadStatus()
  }

  // ---------- 内訳情報（現行 CheckKanpu） ----------
  const sum = (cd: string | null) => {
    const rs = cd === null ? rows : rows.filter((r) => String(r['入金方法CD']) === cd)
    const s = (k: string) => rs.reduce((a, r) => a + num(r[k]), 0)
    return { kensu: rs.length, gokei: s('合計'), mae: s('前受金'), misyu: s('未収金'), sazu: s('サポート預り金'), azu: s('預り金') }
  }
  const sums = { G: sum('0'), F: sum('1'), GK: sum(null) }
  // 合計は現金＋振込（現行も現金・振込だけ足す）
  sums.GK = {
    kensu: sums.G.kensu + sums.F.kensu, gokei: sums.G.gokei + sums.F.gokei, mae: sums.G.mae + sums.F.mae,
    misyu: sums.G.misyu + sums.F.misyu, sazu: sums.G.sazu + sums.F.sazu, azu: sums.G.azu + sums.F.azu,
  }
  const SUMF: Record<string, keyof typeof sums.G> = { kensu: 'kensu', gokei: 'gokei', mae: 'mae', misyu: 'misyu', Sazu: 'sazu', azu: 'azu' }

  // ---------- ボタンの押せる・押せない（現行 dgvkakutei_CellValueChanged・kakuteiChk） ----------
  const anySel = sel.size > 0
  const kaktei = rows.some((r) => r.状態 === '確定済')
  const notKaktei = rows.some((r) => r.状態 !== '確定済')
  const disabled = (n: string) => {
    switch (n) {
      case 'btnAll':
      case 'btnNAll':
        return !allOn
      case 'btnNyukinCheckReport':
      case 'btnKakutei':
        return anySel
      case 'btnCancel':
        return anySel || (rows.length > 0 && !kaktei)
      case 'btnNyukinNikkeiReport':
        return anySel || notKaktei
      case 'dtpStaymd':
      case 'dtpEndymd':
      case 'lblHAI':
        return !chkNyuymd
    }
    return false
  }

  const ro = (v: string, align: 'left' | 'right' = 'right'): FieldBind => ({ value: v, readOnly: true, align })
  const field = (c: DCtl): FieldBind | undefined => {
    const m = /^txt(G|F|GK)(kensu|gokei|mae|misyu|Sazu|azu)$/.exec(c.n)
    if (m) return ro(rows.length === 0 ? '' : comma(sums[m[1] as 'G' | 'F' | 'GK'][SUMF[m[2]]]))
    if (/^chkKAK[0-3]$/.test(c.n)) {
      const k = `kak${c.n.slice(-1)}` as keyof typeof kak
      return { checked: kak[k], onCheck: (v) => setKak((x) => ({ ...x, [k]: v })) }
    }
    switch (c.n) {
      case 'txtNKymd':
        return ro(status && status.nkymd ? nenGappi(status.nkymd) : '')
      case 'txtKMymd':
        return ro((status?.mikakutei ?? []).map(nenGappi).join('\n'), 'left')
      case 'txtKTymd':
        return ro((status?.torikesi ?? []).map(nenGappi).join('\n'), 'left')
      case 'chkNyuymd':
        return { checked: chkNyuymd, onCheck: setChkNyuymd }
      case 'chkZenD':
        return { checked: zenD, onCheck: setZenD }
      case 'dtpStaymd':
        // 現行：開始日を変えると終了日（と入金確定日）も同じ日に
        return {
          value: sta, type: 'date',
          onChange: (v) => {
            if (!v) return
            setSta(v)
            setEnd(v)
            setShori(v)
          },
        }
      case 'dtpEndymd':
        // 現行：終了日を変えると入金確定日も同じ日に
        return {
          value: end, type: 'date',
          onChange: (v) => {
            if (!v) return
            setEnd(v)
            setShori(v)
          },
        }
      case 'dtpShoriDate':
        return { value: shori, type: 'date', onChange: (v) => v && setShori(v) }
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnShoriStart':
        return void shoriStart()
      case 'btnAll':
        return setSel(new Set(rows.map((r) => r.入金番号)))
      case 'btnNAll':
        return setSel(new Set())
      case 'btnJyogai':
        return void jogai()
      case 'btnNyukinCheckReport':
        if (rows.length === 0) {
          // 現行：「処理中のデータが存在しません」のあと、読み直す
          say('処理中のデータが存在しません')
          return void reread().catch(fail)
        }
        return setOutFor('check')
      case 'btnKakutei':
        return void kakutei()
      case 'btnCancel':
        return void torikesi()
      case 'btnNyukinNikkeiReport':
        if (rows.length === 0) return say('確定済のデータが存在しません')
        return setOutFor('nikkei')
      case 'btnCSVout':
        return void csvOut()
      case 'btnCLR':
        return clear()
    }
  }

  const toggle = (no: string, v: boolean) =>
    setSel((s) => {
      const x = new Set(s)
      if (v) x.add(no)
      else x.delete(no)
      return x
    })

  const td = (align: 'left' | 'center' | 'right', extra: object = {}) => ({
    textAlign: align, whiteSpace: 'nowrap' as const, overflow: 'hidden', textOverflow: 'ellipsis', height: 30, ...extra,
  })

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        render={{
          dgvkakutei: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    <th style={{ width: 70, cursor: 'default' }}>選択</th>
                    {COLS.map((c) => (
                      <th key={c.key} style={{ width: c.w, cursor: 'default' }}>
                        {c.key}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => {
                    const on = sel.has(r.入金番号)
                    // 現行：選んだ行は青地に白い文字。選んでいなければ状態の欄だけ 確定済＝黄緑・確定取消＝黄色
                    const blue = on && cur !== r.入金番号 ? { background: 'dodgerblue', color: 'white' } : {}
                    // 現行：今の行（選んだ行）は Style.BackColor より選んだ色（青）が勝つ
                    const stBack = cur === r.入金番号 ? undefined : r.状態 === '確定済' ? 'greenyellow' : r.状態 === '確定取消' ? 'yellow' : undefined
                    return (
                      <tr key={r.入金番号} className={cur === r.入金番号 ? 'selected' : undefined} onClick={() => setCur(r.入金番号)}>
                        <td style={td('center')}>
                          <input type="checkbox" className="win-grid-chk" checked={on} onChange={(e) => toggle(r.入金番号, e.target.checked)} aria-label={`選択 ${r.入金番号}`} />
                        </td>
                        {COLS.map((c) => (
                          <td key={c.key} style={td(c.money ? 'right' : 'left', on ? blue : c.key === '状態' && stBack ? { background: stBack } : {})}>
                            {c.money ? comma(r[c.key]) : String(r[c.key] ?? '')}
                          </td>
                        ))}
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          ),
        }}
      />
      <OutputSelectDialog
        show={outFor !== null}
        onClose={(mode) => {
          const f = outFor
          setOutFor(null)
          if (f === 'check') void outCheck(mode)
          else if (f === 'nikkei' && mode) void outNikkei(mode)
        }}
      />
      {dlg && !dlg.okOnly && (
        <ConfirmDialog
          title={dlg.title}
          message={dlg.message}
          defaultCancel={dlg.defaultCancel}
          onClose={(ok) => {
            setDlg(null)
            dlg.resolve(ok)
          }}
        />
      )}
      {dlg && dlg.okOnly && (
        <MessageDialog
          messages={[{ title: dlg.title, message: dlg.message }]}
          onClose={() => {
            setDlg(null)
            dlg.resolve(true)
          }}
        />
      )}
      <MessageDialog messages={dlg ? [] : messages} onClose={setMessages} />
    </div>
  )
}
