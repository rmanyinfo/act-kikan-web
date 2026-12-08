// No.61 催物予定表（技術用）（現行 Act.Zuizi.MoyoshiYotei の FormMoyoshiYotei「ホール催物予定表」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（列はテンプレートの SQL のもの）。対象年月のコンボは予約のある年月。起動時は今月（コンボに無ければ空）
//   ・「表示」でテンプレートのリソースを読む（大ホール・中ホール・展示・屋外）。0 件は「該当データがありません」
//   ・見出しのクリックで並べ替えない。テンプレートを選び直すと 0 件に戻る
//   ・出力は 印刷・Excel書出・PDF書出・CSV書出。帳票はひと月 1 ページで、日の欄に書く
// 2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'

const TITLE = 'ホール催物予定表'
const API = '/ichiran/no061'
const PROGRAM = 'Act.Zuizi.MoyoshiYotei'

const thisMonth = () => {
  const d = new Date()
  return `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}`
}

export default function No061MoyoshiYotei({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tplCols, setTplCols] = useState<Record<string, KanriCol[]>>({})
  const [months, setMonths] = useState<string[]>([])
  const [tpl, setTpl] = useState('')
  const [ym, setYm] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]>; months: string[] }>(`${API}/init`)
      .then((r) => {
        setMonths(r.months)
        // 現行 setCombo：cmbSiyoub.Text = 今月（コンボに無ければ選ばれない）
        const m = thisMonth()
        setYm(r.months.includes(m) ? m : '')
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTplCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    // 現行は対象年月が空だと SQL のエラーになる。Web版は先にメッセージを出す
    if (ym === '') return say('対象年月を選んでください')
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl, ym }).toString()}`)
      setRows(withIndex(r.rows))
      if (r.rows.length === 0) say('該当データがありません', '')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutButtons → OutPutShori_DAI・CYU・TEN・OKU。見出しの年・月は今の対象年月（現行どおり） */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません', '')
    if (ym === '') return say('対象年月を選んでください')
    const body = { tpl, rows: view, ym }
    const name = tpl.replace(/\.xlsx?$/, '')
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

  // 一覧の列：表示したあとは読んだ列（現行は SQL の列。テンプレートの SQL と少し違う）、それまではテンプレートの SQL の列
  const cols: KanriCol[] =
    rows.length > 0
      ? Object.keys(rows[0])
          .filter((c) => c !== '__i')
          .map((c) => ({ name: c, num: typeof rows[0][c] === 'number' }))
      : (tplCols[tpl] ?? [])

  return (
    <>
      <KanriFrame
        // 2026/12/07 太田さん回答 No.94「おすすめでよい」（B）：全表示・絞込・並替を出す。読んだ行の中で絞る・並べる（全期間から読み直さない）
        hanyo
        title={TITLE}
        programId={PROGRAM}
        templates={templates}
        template={tpl}
        onTemplate={(t) => {
          setTpl(t)
          // 現行 FormKanri：テンプレートの SQL を WHERE 0 = 1 で読み直す（0 件になる）
          setRows([])
        }}
        columns={toColumns(cols)}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        noSort
        // 2026/12/07 現行アプリとの見比べ：現行は「表示」が PanelReportButtons（帳票テンプレートの選択のすぐ右）にある
        afterTemplate={
          <>
            <button type="button" className="btn btn-light btn-sm border" style={{ width: 75, height: 23, padding: 0 }} onClick={() => void show()}>
              表示
            </button>
          </>
        }
        other={
          <>
            <span>対象年月：</span>
            <select className="win-input" style={{ width: 121, height: 22 }} value={ym} aria-label="対象年月" onChange={(ev) => setYm(ev.target.value)}>
              {ym === '' && <option value=""></option>}
              {months.map((m) => (
                <option key={m} value={m}>
                  {m}
                </option>
              ))}
            </select>
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
