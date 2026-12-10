// No.46 還付一覧表（現行 Act.Zuizi.KanpuIchiran の FormKanpuIchiran「還付・預り金返金一覧」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。還付発生日の期間で「表示」（日付で Enter でも表示）。開始日を変えると終了日も同じ日に
//   ・預り金返金一覧表は預り金の行だけ。0 件は「該当データがありません」
//   ・テンプレートを選び直すと、その日付で表示し直す（現行 cmbExcel_SelectionChangeCommitted）
//   ・印刷・Excel書出・PDF書出：一覧に出ている順。最後に件数と合計（還付一覧表は入金金額、預り金返金一覧表は返金金額）
//   ・CSV書出：見出しあり
// 2026-12-04 古屋さん依頼「お金：No.46 還付一覧表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview, excelMonthMessage, printYearMessage } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '還付・預り金返金一覧'
const API = '/kingaku/no046'
const PROGRAM = 'Act.Zuizi.KanpuIchiran'

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function No046KanpuIchiran({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [tpl, setTpl] = useState('')
  const [s, setS] = useState(todayIso())
  const [e, setE] = useState(todayIso())
  const [rows, setRows] = useState<KanriRow[]>([])

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]> }>(`${API}/init`)
      .then((r) => {
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 Shiborikomi：還付発生日の期間 */
  const show = async (t: string) => {
    try {
      const p = new URLSearchParams({ tpl: t, s: ymd(s), e: ymd(e) }).toString()
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${p}`)
      setRows(withIndex(r.rows))
      if (r.rows.length === 0) say('該当データがありません')
    } catch (err) {
      fail(err)
    }
  }

  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません')
    // 現行：見出しの開始日・終了日は出力したときの画面の日
    const body = { tpl, rows: view, s: Number(ymd(s)), e: Number(ymd(e)) }
    const name = tpl.replace(/\.xlsx?$/, '')
    try {
      if (mode === 'excel') {
          // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで（サーバーでも同じに調べる）
        const ng = excelMonthMessage(s, e)
        if (ng) return say(ng, 'Excel出力')
        await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
      }
      else if (mode === 'csv') await downloadFile(`${API}/output`, { ...body, format: 'csv' }, `${name}.csv`)
      else {
        // No.99（案で仮に。2026-12-10）：印刷・PDF は 1 年分まで（サーバーでも同じに調べる）
        const ngp = printYearMessage(s, e)
        if (ngp) return say(ngp, '印刷')
        await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
      }
    } catch (err) {
      fail(err)
    }
  }

  const date = (v: string, on: (v: string) => void, label: string) => (
    <WinDate style={{ width: 120, height: 22 }} value={v} label={label} onChange={(v) => on(v)} onKeyDown={(ev) => ev.key === 'Enter' && void show(tpl)} />
  )

  return (
    <>
      <KanriFrame
        title={TITLE}
        programId={PROGRAM}
        templates={templates}
        template={tpl}
        onTemplate={(t) => {
          const first = tpl === ''
          setTpl(t)
          // 開いたときは 0 件のまま。選び直したときは、その日付で表示し直す（現行 cmbExcel_SelectionChangeCommitted）
          if (!first) void show(t)
        }}
        columns={toColumns(cols[tpl])}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        // 2026/12/07 現行アプリとの見比べ：現行は「表示」が PanelReportButtons（帳票テンプレートの選択のすぐ右）にある
        afterTemplate={
          <>
            <button type="button" className="btn btn-light btn-sm border" style={{ height: 23 }} onClick={() => void show(tpl)}>
              表示
            </button>
          </>
        }
        other={
          <>
            <span>期間指定：</span>
            {date(s, (v) => (setS(v), setE(v)), '還付発生日の開始')}
            <span>～</span>
            {date(e, setE, '還付発生日の終了')}
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
