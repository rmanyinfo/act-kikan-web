// No.28 未入金一覧表（現行 Act.Zuizi.MiNyukinIchiran の FormMiNyukinIchiran。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。基準日を選んで「表示」（基準日で Enter でも表示）。納期が基準日までの未入金
//   ・0 件は「該当データがありません」
//   ・テンプレートは 2 つ（20200907まで未入金一覧表・未入金一覧表）。列はテンプレートの SQL の列すべて（数は右寄せ）
//   ・印刷・Excel書出・PDF書出：一覧に出ている順。最後に合計（請求金額・入金済額・未入金額）
//   ・CSV書出：見出しなし（現行 CSV_NoHeader）
// 2026-12-04 古屋さん依頼「お金：No.28 未入金一覧表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriFrame, { withIndex, type KanriOut } from '../Common/KanriFrame'
import type { KanriColumn, KanriRow } from '../Common/KanriList'

const TITLE = '未入金一覧'
const API = '/kingaku/no028'
const PROGRAM = 'Act.Zuizi.MiNyukinIchiran'

const R = ['請求金額', 'サポートサービス料', '入金済額', '未入金額']
const cols = (keys: string[]): KanriColumn[] => keys.map((k) => ({ key: k, caption: k, width: 100, align: R.includes(k) ? 'right' : 'left' }))
/** テンプレートごとの列（テンプレートの SQL の列の順） */
const COLUMNS: Record<string, KanriColumn[]> = {
  '20200907まで未入金一覧表.xlsx': cols([
    '請求番号', '顧客コード', '請求者名', '連絡者電話番号', '連絡者氏名', '連絡者所属', '使用施設', '使用開始日', '使用終了日',
    '請求種類名称', '請求日', '納期', '請求金額', '入金済額', '未入金額', '担当者',
  ]),
  '未入金一覧表.xlsx': cols([
    '請求番号', '顧客コード', '請求者名', '使用開始日', '使用終了日', '請求種類名称', '請求日', '納期', '請求金額',
    'サポートサービス料', '入金済額', '未入金額', '担当者',
  ]),
}

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function No028MiNyukinIchiran({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tpl, setTpl] = useState('')
  const [kijun, setKijun] = useState(todayIso())
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）・strKijunDate
  const [q, setQ] = useState('')

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[] }>(`${API}/init`)
      .then((r) => {
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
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

  /** 現行 Shiborikomi：納期 <= 基準日 */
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
    const body = { tpl, rows: view, kijun: q === '' ? null : Number(q) }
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
        columns={COLUMNS[tpl] ?? []}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        other={
          <>
            <span>基準日：</span>
            <input
              type="date"
              className="win-input"
              style={{ width: 120, height: 22 }}
              value={kijun}
              aria-label="基準日"
              onChange={(e) => e.target.value && setKijun(e.target.value)}
              onKeyDown={(e) => e.key === 'Enter' && void show()}
            />
            <button type="button" className="btn btn-light btn-sm border" style={{ height: 23 }} onClick={() => void show()}>
              表示
            </button>
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
