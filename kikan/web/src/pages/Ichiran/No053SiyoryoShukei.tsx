// No.53 施設使用料集計表（現行 Act.Zuizi.SiyoryoShukei の FormSiyoryoShukei「施設使用料集計」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（列はテンプレートの SQL のもの）。期間は今日～今日。開始を変えると終了も同じに
//   ・「月計」（年月で選ぶ）／「日計」（日で選ぶ）。業種は 全体／一般のみ／財団のみ
//   ・使用年月日の「表示」と、使用終了日の「表示」（帳票のタイトルに「（収入確定済）」が付く）
//   ・テンプレートで読むリソースが変わる（施設利用料金集計表・大ホール・中ホール・展示イベントホール…）
//   ・年月日のほかの列は「#,##0」・右寄せ。見出しのクリックで並べ替えない。0 件は「該当データがありません」
//   ・施設利用料金集計表のときだけ、右の欄に 大ホール～屋外・施設使用料金・駐車場使用料・雑収入 の合計。テンプレートを選び直すと空に
//   ・出力の 0 件のメッセージの題は「予約宛名情報」（現行のまま）。Excel・CSV のあとに「出力しました。」
// 2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, excelMonthMessage, printYearMessage, openPrintPreview } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '施設使用料集計'
const API = '/ichiran/no053'
const PROGRAM = 'Act.Zuizi.SiyoryoShukei'
const ALL = '施設利用料金集計表.xlsx'
const GYOSYU = ['全体', '一般のみ', '財団のみ']

/** 現行 Gokei：画面右の合計の欄（列の名前・見出し・位置） */
const GOKEI: { col: string; label: string; x: number; lx: number }[] = [
  { col: '大ホール合計', label: '大ホール', x: 9, lx: 23 },
  { col: '中ホール合計', label: '中ホール', x: 92, lx: 108 },
  { col: '展示合計', label: '展示', x: 175, lx: 200 },
  { col: 'コングレス合計', label: 'コングレス', x: 258, lx: 271 },
  { col: '研修交流合計', label: '研修', x: 341, lx: 361 },
  { col: '屋外設備合計', label: '屋外', x: 424, lx: 444 },
  { col: '小計', label: '施設使用料金', x: 507, lx: 507 },
]

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function No053SiyoryoShukei({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tplCols, setTplCols] = useState<Record<string, KanriCol[]>>({})
  const [tpl, setTpl] = useState('')
  const [month, setMonth] = useState(true)
  const [gyosyu, setGyosyu] = useState(0)
  const [k1, setK1] = useState(todayIso())
  const [k2, setK2] = useState(todayIso())
  const [e1, setE1] = useState(todayIso())
  const [e2, setE2] = useState(todayIso())
  // 現行 IDayFlg：最後に押した「表示」（0：使用年月日、1：使用終了日）
  const [kind, setKind] = useState<0 | 1>(0)
  const [rows, setRows] = useState<KanriRow[]>([])
  const [gokei, setGokei] = useState<Record<string, string>>({})

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]> }>(`${API}/init`)
      .then((r) => {
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTplCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click・btnDisp2_Click → Shiborikomi → Gokei */
  const show = async (k: 0 | 1) => {
    setKind(k)
    const [s, e] = k === 0 ? [k1, k2] : [e1, e2]
    try {
      const q = new URLSearchParams({ tpl, unit: month ? 'month' : 'day', kind: String(k), s: ymd(s), e: ymd(e), gyosyu: String(gyosyu) })
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${q.toString()}`)
      setRows(withIndex(r.rows))
      if (r.rows.length === 0) say('該当データがありません', '')
      // 現行 Gokei：施設利用料金集計表のときだけ
      if (tpl === ALL) {
        const sum = (c: string) => r.rows.reduce((a, x) => a + (Number(x[c]) || 0), 0).toLocaleString('ja-JP')
        setGokei(Object.fromEntries([...GOKEI.map((g) => g.col), '駐車場', '雑収入'].map((c) => [c, sum(c)])))
      }
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutButtons → AllOutPutShori・HallOutPutShori・NotHallOutPutShori。見出しは今の画面の値 */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません', '予約宛名情報')
    const [s, e] = kind === 0 ? [k1, k2] : [e1, e2]
    const body = { tpl, rows: view, unit: month ? 'month' : 'day', kind: String(kind), s: ymd(s), e: ymd(e), gyosyu: String(gyosyu) }
    const name = tpl.replace(/\.xlsx?$/, '')
    try {
      if (mode === 'excel') {
        // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで（サーバーでも同じに調べる）
        // 月計は月だけを見る（同じ月だけ出せる）。日計は日付で見る
        const ng = month ? excelMonthMessage(`${ymd(s).slice(0, 6)}01`, `${ymd(e).slice(0, 6)}01`) : excelMonthMessage(s, e)
        if (ng) return say(ng, 'Excel出力')
        await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
        say('出力しました。')
      } else if (mode === 'csv') {
        await downloadFile(`${API}/output`, { ...body, format: 'csv' }, `${name}.csv`)
        say('出力しました。')
      } else {
        // No.99（案で仮に。2026-12-10）：印刷・PDF は 1 年分まで（サーバーでも同じに調べる）
        const ngp = month ? printYearMessage(`${ymd(s).slice(0, 6)}01`, `${ymd(e).slice(0, 6)}01`) : printYearMessage(s, e)
        if (ngp) return say(ngp, '印刷')
        await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
      }
    } catch (err) {
      fail(err)
    }
  }

  // 一覧の列：表示したあとは読んだ列（現行は SQL の列。テンプレートの SQL と少し違うものがある）、それまではテンプレートの SQL の列
  const cols: KanriCol[] =
    rows.length > 0
      ? Object.keys(rows[0])
          .filter((c) => c !== '__i')
          .map((c) => ({ name: c, num: c !== '年月日' }))
      : (tplCols[tpl] ?? [])
  // 現行：年月日のほかの列は「#,##0」・右寄せ
  const comma = cols.map((c) => c.name).filter((c) => c !== '年月日')

  /** 月計は年月、日計は日で選ぶ（現行 CustomFormat "yyyy/MM"・"yyyy/MM/dd"） */
  const date = (v: string, on: (v: string) => void, label: string, x: number, w: number) =>
    month ? (
      <input type="month" className="win-input" style={{ position: 'absolute', left: x, top: 7, width: w + 30, height: 21 }} value={v.slice(0, 7)} aria-label={label} onChange={(ev) => ev.target.value && on(`${ev.target.value}-${v.slice(8, 10)}`)} />
    ) : (
      <WinDate style={{ position: 'absolute', left: x, top: 7, width: w + 30, height: 21 }} df="yyyy/MM" value={v} label={label} onChange={(v) => on(v)} />
    )
  const label = (text: string, x: number, y: number) => (
    <span style={{ position: 'absolute', left: x, top: y, fontSize: 12, whiteSpace: 'nowrap' }}>{text}</span>
  )
  const box = (v: string | undefined, x: number, y: number, label: string) => (
    <input className="win-input text-end" style={{ position: 'absolute', left: x, top: y, width: 77, height: 19 }} value={v ?? ''} readOnly aria-label={label} />
  )
  const btn = (x: number, y: number, k: 0 | 1, label: string) => (
    <button type="button" className="btn btn-light btn-sm border" style={{ position: 'absolute', left: x, top: y, width: 50, height: 23, padding: 0 }} aria-label={label} onClick={() => void show(k)}>
      表示
    </button>
  )

  return (
    <>
      <KanriFrame
        title={TITLE}
        programId={PROGRAM}
        templates={templates}
        template={tpl}
        onTemplate={(t) => {
          setTpl(t)
          // 現行：テンプレートの SQL を WHERE 0 = 1 で読み直す（0 件）。cmbExcel_SelectedIndexChanged で合計の欄を空に
          setRows([])
          setGokei({})
        }}
        columns={toColumns(cols, comma)}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        noSort
        other={
          <>
            <label className="d-inline-flex align-items-center gap-1 mb-0">
              <input type="radio" name="no053unit" checked={month} onChange={() => setMonth(true)} />
              月計
            </label>
            <label className="d-inline-flex align-items-center gap-1 mb-0">
              <input type="radio" name="no053unit" checked={!month} onChange={() => setMonth(false)} />
              日計
            </label>
          </>
        }
        belowHeight={70}
        below={
          <div style={{ position: 'absolute', inset: 0, minWidth: 1902 }}>
            {label('業種：', 23, 11)}
            <select className="win-input" style={{ position: 'absolute', left: 60, top: 7, width: 75, height: 20 }} value={gyosyu} aria-label="業種" onChange={(ev) => setGyosyu(Number(ev.target.value))}>
              {GYOSYU.map((g, i) => (
                <option key={g} value={i}>
                  {g}
                </option>
              ))}
            </select>
            {label('使用年月日：', 144, 10)}
            {/* 現行 dtpKijyun1_ValueChanged：終了も同じに */}
            {date(k1, (v) => (setK1(v), setK2(v)), '使用年月日開始', 221, 89)}
            {label('～', 345, 11)}
            {date(k2, setK2, '使用年月日終了', 365, 91)}
            {btn(490, 3, 0, '使用年月日で表示')}
            {label('使用終了日：', 556, 11)}
            {date(e1, (v) => (setE1(v), setE2(v)), '使用終了日開始', 633, 89)}
            {label('～', 757, 11)}
            {date(e2, setE2, '使用終了日終了', 777, 91)}
            {btn(902, 4, 1, '使用終了日で表示')}
            <fieldset className="border" style={{ position: 'absolute', left: 1112, top: 1, width: 590, height: 61, margin: 0 }}>
              {GOKEI.map((g) => (
                <span key={g.col}>
                  {label(g.label, g.lx, 17)}
                  {box(gokei[g.col], g.x, 34, g.label)}
                </span>
              ))}
            </fieldset>
            {label('駐車場使用料', 1729, 18)}
            {box(gokei['駐車場'], 1729, 35, '駐車場使用料')}
            {label('雑収入', 1830, 18)}
            {box(gokei['雑収入'], 1812, 35, '雑収入')}
          </div>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
