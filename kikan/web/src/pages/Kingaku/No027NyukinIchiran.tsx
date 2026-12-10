// No.27 入金一覧表（現行 Act.Zuizi.NyukinIchiran の FormNyukinIchiran。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。入金処理日か利用終了日の期間で「表示」。取消理由（指定無し・全て・コード）で絞る
//   ・開始日を変えると終了日も同じ日に。0 件は「対象データがありません」
//   ・一覧の列は SQL の列すべて（数は右寄せ）。見出しのクリックで並べ替え
//   ・印刷・Excel書出・PDF書出・CSV書出：一覧に出ている順。入金方法ごとの小計と、施設日計・その他日計・日計
// 2026-12-04 古屋さん依頼「お金：No.27 入金一覧表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview, excelMonthMessage, printYearMessage } from '../../lib/download'
import KanriFrame, { withIndex, type KanriOut } from '../Common/KanriFrame'
import type { KanriColumn, KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '入金一覧'
const API = '/kingaku/no027'
const PROGRAM = 'Act.Zuizi.NyukinIchiran'

const R = ['合計請求額', '入金金額', '金額残高', '施設入金額', 'その他入金額']
const COLUMNS: KanriColumn[] = [
  '入金処理日', '請求番号', '利用終了日', '催物名', '主催者住所', '主催者氏名', '代表者氏名', '請求日', '納期', '合計請求額',
  '入金番号', '領収番号', '入金方法名称', '入金日', '入金金額', '金額残高', '施設入金額', 'その他入金額', '取消理由',
].map((k) => ({ key: k, caption: k, width: 100, align: R.includes(k) ? 'right' : 'left' }))

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')
/** yy/MM/dd（現行 ToString("yy/MM/dd")） */
const yy = (s: string) => s.slice(2).replace(/-/g, '/')

interface Q {
  kind: 0 | 1 | 2
  s: string
  e: string
  triyu: string
}

export default function No027NyukinIchiran({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tpl, setTpl] = useState('')
  const [triyuList, setTriyuList] = useState<string[]>([])
  const [triyu, setTriyu] = useState('指定無し')
  const [nyuS, setNyuS] = useState(todayIso())
  const [nyuE, setNyuE] = useState(todayIso())
  const [riyS, setRiyS] = useState(todayIso())
  const [riyE, setRiyE] = useState(todayIso())
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）・ChuMidasi
  const [q, setQ] = useState<Q>({ kind: 0, s: '', e: '', triyu: '' })
  const [midasi, setMidasi] = useState('')

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; triyu: string[] }>(`${API}/init`)
      .then((r) => {
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTriyuList(r.triyu)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const load = async (t: string, x: Q) => {
    const p = new URLSearchParams({ tpl: t, kind: String(x.kind), s: x.s, e: x.e, triyu: x.triyu }).toString()
    const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${p}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 Shiborikomi（1：入金処理日、2：利用終了日） */
  const show = async (kind: 1 | 2) => {
    const [s, e] = kind === 1 ? [nyuS, nyuE] : [riyS, riyE]
    const x: Q = { kind, s: ymd(s), e: ymd(e), triyu }
    setQ(x)
    setMidasi(`${kind === 1 ? '入金処理日' : '利用終了日'}：　${yy(s)}　～　${yy(e)}`)
    try {
      const r = await load(tpl, x)
      if (r.length === 0) say('対象データがありません')
    } catch (err) {
      fail(err)
    }
  }

  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません', '')
    const body = { tpl, rows: view, midasi }
    const name = tpl.replace(/\.xlsx?$/, '')
    try {
      if (mode === 'excel') {
          // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで（サーバーでも同じに調べる）
        const ng = excelMonthMessage(q?.s, q?.e)
        if (ng) return say(ng, 'Excel出力')
        await downloadFile(`${API}/output`, { ...body, kikan_s: String(q?.s ?? ''), kikan_e: String(q?.e ?? ''), format: 'xlsx' }, `${name}.xlsx`)
      }
      else if (mode === 'csv') await downloadFile(`${API}/output`, { ...body, format: 'csv' }, `${name}.csv`)
      else {
        // No.99（案で仮に。2026-12-10）：印刷・PDF は 1 年分まで（サーバーでも同じに調べる）
        const ngp = printYearMessage(q?.s, q?.e)
        if (ngp) return say(ngp, '印刷')
        await openPrintPreview(`${API}/output`, { ...body, kikan_s: String(q?.s ?? ''), kikan_e: String(q?.e ?? ''), format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
      }
    } catch (err) {
      fail(err)
    }
  }

  const date = (v: string, on: (v: string) => void, label: string) => (
    <WinDate style={{ width: 120, height: 22 }} value={v} label={label} onChange={(v) => on(v)} />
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
          // 現行 cmbExcel_SelectedIndexChanged：選んだテンプレートの SQL で読み直す
          load(t, q).catch(fail)
        }}
        columns={COLUMNS}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        other={
          <>
            <span>入金処理日：</span>
            {date(nyuS, (v) => (setNyuS(v), setNyuE(v)), '入金処理日の開始')}
            <span>～</span>
            {date(nyuE, setNyuE, '入金処理日の終了')}
            <button type="button" className="btn btn-light btn-sm border" style={{ height: 23 }} onClick={() => void show(1)}>
              表示
            </button>
            <span className="ms-3">利用終了日：</span>
            {date(riyS, (v) => (setRiyS(v), setRiyE(v)), '利用終了日の開始')}
            <span>～</span>
            {date(riyE, setRiyE, '利用終了日の終了')}
            <button type="button" className="btn btn-light btn-sm border" style={{ height: 23 }} onClick={() => void show(2)}>
              表示
            </button>
            <span className="ms-3">取消理由：</span>
            <select className="win-input" style={{ width: 174, height: 22 }} value={triyu} onChange={(e) => setTriyu(e.target.value)} aria-label="取消理由">
              {['指定無し', '全て', ...triyuList].map((t, i) => (
                <option key={i} value={t}>
                  {t}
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
