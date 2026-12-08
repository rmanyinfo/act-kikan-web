// No.59 レイアウト指示書（現行 Act.Zuizi.LayoutShiji の FormLayoutShiji「会議室催物予定・指示書」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（列はテンプレートの SQL のもの）。対象年月日のコンボは予約のある日。起動時は今日（コンボに無ければ空）
//   ・担当者のコンボ（「コード : 名前」。先頭は空）。帳票の「担当者」に名前を書く
//   ・「表示」でテンプレートのリソースを読む（会議室は 1 日、コングレスは 7 日、研修交流は 2 日）。0 件は「該当データがありません」
//   ・見出しのクリックで並べ替えない。テンプレートを選び直すと 0 件に戻る
//   ・出力は 印刷・Excel書出・PDF書出・CSV書出
// 2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'

const TITLE = '会議室催物予定・指示書'
const API = '/ichiran/no059'
const PROGRAM = 'Act.Zuizi.LayoutShiji'

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}${String(d.getDate()).padStart(2, '0')}`
}

export default function No059LayoutShiji({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tplCols, setTplCols] = useState<Record<string, KanriCol[]>>({})
  const [days, setDays] = useState<string[]>([])
  const [tantoList, setTantoList] = useState<string[]>([])
  const [tanto, setTanto] = useState('')
  const [tpl, setTpl] = useState('')
  const [ymd, setYmd] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]>; days: string[]; tanto: string[] }>(`${API}/init`)
      .then((r) => {
        setDays(r.days)
        // 現行 setCombo：cmbSiyoub.Text = 今日（コンボに無ければ選ばれない）
        const d = today()
        setYmd(r.days.includes(d) ? d : '')
        setTantoList(r.tanto)
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTplCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    // 現行は対象年月日が空だとエラーになる。Web版は先にメッセージを出す
    if (ymd === '') return say('対象年月日を選んでください')
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl, ymd }).toString()}`)
      setRows(withIndex(r.rows))
      if (r.rows.length === 0) say('該当データがありません', '')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutButtons → OutPutShori_LAY・CO4・CO3・KEN・COKEN。見出しの対象日・担当者は今のコンボの値（現行どおり） */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません', '')
    if (ymd === '') return say('対象年月日を選んでください')
    const body = { tpl, rows: view, ymd, tanto }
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
        // 2026/12/07 現行アプリとの見比べ：現行は「表示」・担当者が PanelReportButtons（帳票テンプレートの選択のすぐ右）にある
        afterTemplate={
          <>
            <button type="button" className="btn btn-light btn-sm border" style={{ width: 52, height: 23, padding: 0 }} onClick={() => void show()}>
              表示
            </button>
            {/* 現行 cmbtanto（担当者。帳票の「担当者」に書く） */}
            <select className="win-input" style={{ width: 155, height: 22 }} value={tanto} aria-label="担当者" onChange={(ev) => setTanto(ev.target.value)}>
              <option value=""></option>
              {tantoList.map((t) => (
                <option key={t} value={t}>
                  {t}
                </option>
              ))}
            </select>
          </>
        }
        other={
          <>
            <span>対象年月日：</span>
            <select className="win-input" style={{ width: 100, height: 22 }} value={ymd} aria-label="対象年月日" onChange={(ev) => setYmd(ev.target.value)}>
              {ymd === '' && <option value=""></option>}
              {days.map((d) => (
                <option key={d} value={d}>
                  {d}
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
