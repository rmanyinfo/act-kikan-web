// No.47 未還付一覧表（現行 Act.Zuizi.MiKanpuIchiran の FormMiKanpuIchiran「未還付・預り金一覧」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。「表示」（基準日で Enter でも表示）で条件なしに全部読む（基準日では絞らない）
//   ・0 件は「該当データがありません」
//   ・テンプレートは 2 つ（未還付一覧表・預り金残高一覧表）。金額の列は「#,0」で右寄せ
//   ・印刷・Excel書出・PDF書出：一覧に出ている順。最後に合計
//   ・CSV書出：見出しなし
// 2026-12-04 古屋さん依頼「お金：No.47 未還付一覧表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '未還付・預り金一覧'
const API = '/kingaku/no047'
const PROGRAM = 'Act.Zuizi.MiKanpuIchiran'

/** 現行 setFormat（「#,0」・右寄せ）の列 */
const COMMA: Record<string, string[]> = {
  '未還付一覧表.xlsx': ['請求金額', '還付済額', '未還付額'],
  '預り金残高一覧表.xlsx': ['入金額', '返金済額', '残高'],
}

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function No047MiKanpuIchiran({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [tpl, setTpl] = useState('')
  const [kijun, setKijun] = useState(todayIso())
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText：表示する前は WHERE 0 = 1、表示したあとは条件なし。strKijunDate
  const [shown, setShown] = useState(false)
  const [kijunShown, setKijunShown] = useState('')
  // 現行：「#,0」の書式は表示したときに付く
  const [comma, setComma] = useState<string[]>([])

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

  const load = async (t: string, all: boolean) => {
    const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl: t, show: all ? '1' : '0' }).toString()}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 Shiborikomi：ShiborikomiExecute("") */
  const show = async () => {
    setShown(true)
    setKijunShown(ymd(kijun))
    try {
      const r = await load(tpl, true)
      if (r.length === 0) say('該当データがありません')
      setComma(COMMA[tpl] ?? [])
    } catch (err) {
      fail(err)
    }
  }

  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません')
    const body = { tpl, rows: view, kijun: kijunShown === '' ? null : Number(kijunShown) }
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
          setComma([])
          // 現行 cmbExcel_SelectedIndexChanged：選んだテンプレートの SQL で読み直す（表示したあとなら全部）
          load(t, shown).catch(fail)
        }}
        columns={toColumns(cols[tpl], comma)}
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
            <span>基準日：</span>
            <WinDate style={{ width: 120, height: 22 }} value={kijun} label="基準日" onChange={(v) => setKijun(v)} onKeyDown={(e) => e.key === 'Enter' && void show()} />
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
