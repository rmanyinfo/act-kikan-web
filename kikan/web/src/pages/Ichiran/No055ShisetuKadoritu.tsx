// No.55 部屋別稼働率集計情報（現行 Act.Zuizi.ShisetuKadoritu の FormShisetuKadoritu「部屋別施設稼働率」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件。年度のコンボは m_calendar の年度。起動時の年度は「月の略称 <= "3"」なら去年（1〜3月と10〜12月は去年。No.54 と同じ。確認事項 72）
//   ・「本予約、イベント済み」／「全て」、「通常(平日、土日祝)」／「平日」／「土日祝」／「土」／「日」／「祝」を選んで「表示」
//   ・集計の間は「集計処理中...」。0 件は「該当データがありません」。区分の 2 列（利用可能数・利用実数）は「#,0」。見出しのクリックで並べ替えない
//   ・帳票テンプレートの選択は見えない（現行 cmbExcel.Visible = False）。出力は 印刷・Excel書出・PDF書出・CSV書出
//   ・帳票はいつも「部屋別施設稼働率.xlsx」（現行 OutPutButtons）。部屋ごとに 12 か月を横に並べる（日→区分の順に 4 ページ）
// 2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'

const TITLE = '部屋別施設稼働率'
const API = '/ichiran/no055'
const PROGRAM = 'Act.Zuizi.ShisetuKadoritu'
const COMMA = ['利用可能数（区分）', '利用実数（区分）']

type Taisyo = 'honyoyaku' | 'all'
type Youbi = 'tujo' | 'heijitu' | 'donichi' | 'do' | 'nichi' | 'syuku'
const YOUBI: { v: Youbi; label: string }[] = [
  { v: 'tujo', label: '通常(平日、土日祝)' },
  { v: 'heijitu', label: '平日' },
  { v: 'donichi', label: '土日祝' },
  { v: 'do', label: '土' },
  { v: 'nichi', label: '日' },
  { v: 'syuku', label: '祝' },
]

/** 現行 setCombo：Now.ToString("MMM") <= "3" なら去年。月の略称は "1"〜"12" の文字なので、1〜3 月と 10〜12 月が去年になる（現行どおり） */
const defaultYear = () => {
  const d = new Date()
  const mmm = String(d.getMonth() + 1)
  return String(mmm <= '3' ? d.getFullYear() - 1 : d.getFullYear())
}

export default function No055ShisetuKadoritu({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<KanriCol[]>([])
  const [years, setYears] = useState<string[]>([])
  const [tpl, setTpl] = useState('')
  const [year, setYear] = useState('')
  const [taisyo, setTaisyo] = useState<Taisyo>('honyoyaku')
  const [youbi, setYoubi] = useState<Youbi>('tujo')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: KanriCol[]; years: string[] }>(`${API}/init`)
      .then((r) => {
        setYears(r.years)
        setCols(r.cols)
        // 現行 cmbYear.Text = 年度（コンボに無ければ選ばれない）
        const y = defaultYear()
        setYear(r.years.includes(y) ? y : '')
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    // 現行は年度が空だと数にできずエラーになる。Web版は先にメッセージを出す
    if (year === '') return say('年度を選んでください')
    if (busy) return
    setBusy(true)
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ year, taisyo, youbi }).toString()}`)
      setRows(withIndex(r.rows))
      if (r.rows.length === 0) say('該当データがありません')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 OutPutButtons → OutPutShori。見出しの年度・タイトルは今の画面の値（現行どおり） */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません')
    // 現行はテンプレートの選択を見ず、いつも「部屋別施設稼働率.xlsx」
    const body = { rows: view, year, youbi }
    const name = '部屋別施設稼働率'
    try {
      if (mode === 'excel') await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
      else if (mode === 'csv') await downloadFile(`${API}/output`, { ...body, format: 'csv' }, `${name}.csv`)
      else {
        await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
      }
    } catch (err) {
      fail(err)
    }
  }

  const radio = <T extends string>(name: string, v: T, cur: T, on: (v: T) => void, label: string) => (
    <label key={v} className="d-inline-flex align-items-center gap-1 mb-0">
      <input type="radio" name={name} checked={cur === v} onChange={() => on(v)} />
      {label}
    </label>
  )

  return (
    <>
      <KanriFrame
        // 2026/12/07 太田さん回答 No.94「おすすめでよい」（B）：全表示・絞込・並替を出す。読んだ行の中で絞る・並べる（全期間から読み直さない）
        hanyo
        title={TITLE}
        programId={PROGRAM}
        templates={templates}
        template={tpl}
        onTemplate={setTpl}
        hideTemplate
        columns={toColumns(cols, COMMA)}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        noSort
        other={
          <>
            <span>年度：</span>
            <select className="win-input" style={{ width: 74, height: 22 }} value={year} aria-label="年度" onChange={(ev) => setYear(ev.target.value)}>
              {year === '' && <option value=""></option>}
              {years.map((v) => (
                <option key={v} value={v}>
                  {v}
                </option>
              ))}
            </select>
            <button type="button" className="btn btn-light btn-sm border" style={{ width: 75, height: 23 }} disabled={busy} onClick={() => void show()}>
              表示
            </button>
            {busy && <span style={{ color: 'red', fontSize: 14, fontWeight: 'bold' }}>集計処理中...</span>}
            <span className="ms-3" />
            {radio<Taisyo>('taisyo', 'honyoyaku', taisyo, setTaisyo, '本予約、イベント済み')}
            {radio<Taisyo>('taisyo', 'all', taisyo, setTaisyo, '全て')}
            <span className="ms-3" />
            {YOUBI.map((y) => radio<Youbi>('youbi', y.v, youbi, setYoubi, y.label))}
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
