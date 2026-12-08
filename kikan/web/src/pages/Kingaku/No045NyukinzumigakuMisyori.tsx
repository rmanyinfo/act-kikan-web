// No.45 入金済額未処理一覧（現行 Act.Zuizi.NyukinzumigakuMisyoriIchiran の FormNyukinzumigakuMisyoriIchiran。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。基準日は 15 日前。「表示」（基準日で Enter でも表示）で使用終了日が基準日までを読む
//   ・0 件は「該当データがありません」
//   ・列はテンプレートの SQL の列すべて。入金済額・還付請求額は「#,0」で右寄せ
//   ・印刷・Excel書出・PDF書出：一覧に出ている順。最後に入金済額の合計。基準日は出力したときの画面の基準日
//   ・CSV書出：見出しあり
// 2026-12-04 古屋さん依頼「お金：No.45 入金済額未処理一覧」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '入金済額未処理一覧'
const API = '/kingaku/no045'
const PROGRAM = 'Act.Zuizi.NyukinzumigakuMisyoriIchiran'

const pad = (n: number) => String(n).padStart(2, '0')
const iso = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const ymd = (s: string) => s.replace(/-/g, '')

export default function No045NyukinzumigakuMisyori({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [tpl, setTpl] = useState('')
  // 現行：dtpKijyun.Value = Now.AddDays(-15)
  const [kijun, setKijun] = useState(() => iso(new Date(Date.now() - 15 * 86400000)))
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）
  const [q, setQ] = useState('')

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

  const load = async (t: string, k: string) => {
    const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl: t, kijun: k }).toString()}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 Shiborikomi：使用終了日 <= 基準日 */
  const show = async () => {
    const k = ymd(kijun)
    setQ(k)
    try {
      const r = await load(tpl, k)
      if (r.length === 0) say('該当データがありません')
    } catch (err) {
      fail(err)
    }
  }

  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません')
    const body = { tpl, rows: view, kijun: Number(ymd(kijun)) }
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

  return (
    <>
      <KanriFrame
        title={TITLE}
        programId={PROGRAM}
        templates={templates}
        template={tpl}
        onTemplate={(t) => {
          setTpl(t)
          // 現行 cmbExcel_SelectedIndexChanged：選んだテンプレートの SQL で読み直す
          load(t, q).catch(fail)
        }}
        columns={toColumns(cols[tpl], ['入金済額', '還付請求額'])}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        // 2026/12/07 現行アプリとの見比べ：現行は「表示」が PanelReportButtons（帳票テンプレートの選択のすぐ右）にある
        afterTemplate={
          <>
            <button type="button" className="btn btn-light btn-sm border" style={{ height: 23 }} onClick={() => void show()}>
              表示
            </button>
          </>
        }
        other={
          <>
            {/* 2026/12/07 現行アプリとの見比べ：現行の文字は「使用終了日：」［日付］「以前」（FormNyukinzumigakuMisyoriIchiran の Label1・Label2） */}
            <span>使用終了日：</span>
            <WinDate style={{ width: 120, height: 22 }} value={kijun} label="使用終了日" onChange={(v) => setKijun(v)} onKeyDown={(e) => e.key === 'Enter' && void show()} />
            <span>以前</span>
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
