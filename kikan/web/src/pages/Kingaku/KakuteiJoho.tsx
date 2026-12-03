// No.51 入金確定情報・No.52 収入確定情報の画面（現行 FormNyukinKakuteiJoho・FormSyunyuKakuteiJoho。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。期間が 2 つあり、それぞれ「表示」。開始日を変えると終了日も同じ日に
//   ・0 件は「該当データがありません」。見出しのクリックで並べ替えない（NotSortable）
//   ・出力のボタンは CSV書出 だけ（印刷・Excel・PDF は現行で見えない）。見出しあり。出したあと「出力しました。」
//   ・チェック出力：期間の日ごとに 1 ファイル（現行は選んだフォルダに保存。Web版は 2 日以上なら zip にまとめてダウンロード）
// 2026-12-04 古屋さん依頼「お金：No.51 入金確定情報・No.52 収入確定情報」
import { useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile } from '../Common/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'

export interface KakuteiJohoProps {
  user?: LoginUser
  onClose: () => void
  title: string
  /** CSV書出のメッセージのタイトル（現行：No.52 は「収入情報」） */
  outTitle: string
  api: string
  program: string
  /** 上の期間・下の期間の見出し */
  label1: string
  label2: string
  /** チェック出力に使う期間（1：上、2：下） */
  checkKind: 1 | 2
}

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function KakuteiJoho(p: KakuteiJohoProps) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: p.title, message: String(e) }])])
  const say = (message: string, title = p.title) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [tpl, setTpl] = useState('')
  const [s1, setS1] = useState(todayIso())
  const [e1, setE1] = useState(todayIso())
  const [s2, setS2] = useState(todayIso())
  const [e2, setE2] = useState(todayIso())
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）
  const [q, setQ] = useState<{ kind: 0 | 1 | 2; s: string; e: string }>({ kind: 0, s: '', e: '' })

  useEffect(() => {
    document.title = p.title
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]> }>(`${p.api}/init`)
      .then((r) => {
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const load = async (t: string, x: typeof q) => {
    const r = await apiGet<{ rows: KanriRow[] }>(`${p.api}/list?${new URLSearchParams({ tpl: t, kind: String(x.kind), s: x.s, e: x.e }).toString()}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 Shiborikomi(0)・Shiborikomi(1) */
  const show = async (kind: 1 | 2) => {
    const x = { kind, s: ymd(kind === 1 ? s1 : s2), e: ymd(kind === 1 ? e1 : e2) }
    setQ(x)
    try {
      const r = await load(tpl, x)
      if (r.length === 0) say('該当データがありません')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutShori：CSV だけ */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (mode !== 'csv') return
    if (view.length === 0) return say('該当データがありません', p.outTitle)
    try {
      await downloadFile(`${p.api}/output`, { tpl, rows: view }, `${tpl.replace(/\.xlsx?$/, '')}.csv`)
      say('出力しました。', p.outTitle)
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 CSVout_Click */
  const check = async () => {
    const [s, e] = p.checkKind === 1 ? [s1, e1] : [s2, e2]
    try {
      await downloadFile(`${p.api}/check`, { s: Number(ymd(s)), e: Number(ymd(e)) }, 'check.csv')
      say('出力しました。')
    } catch (err) {
      fail(err)
    }
  }

  const date = (v: string, on: (v: string) => void, label: string) => (
    <input type="date" className="win-input" style={{ width: 120, height: 22 }} value={v} aria-label={label} onChange={(ev) => ev.target.value && on(ev.target.value)} />
  )
  const btn = (label: string, on: () => void) => (
    <button type="button" className="btn btn-light btn-sm border" style={{ height: 23 }} onClick={on}>
      {label}
    </button>
  )

  return (
    <>
      <KanriFrame
        title={p.title}
        programId={p.program}
        templates={templates}
        template={tpl}
        onTemplate={(t) => {
          setTpl(t)
          // 現行 cmbExcel_SelectedIndexChanged：選んだテンプレートの SQL で読み直す
          load(t, q).catch(fail)
        }}
        columns={toColumns(cols[tpl])}
        rows={rows}
        loginName={p.user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={p.onClose}
        onMessage={(t, m) => say(m, t)}
        hide={['print', 'excel', 'pdf']}
        noSort
        extra={
          <Button size="sm" variant="light" className="border" style={{ width: 90, height: 22, padding: 0 }} onClick={() => void check()}>
            チェック出力
          </Button>
        }
        other={
          <>
            <span>{p.label1}</span>
            {date(s1, (v) => (setS1(v), setE1(v)), `${p.label1}開始`)}
            <span>～</span>
            {date(e1, setE1, `${p.label1}終了`)}
            {btn('表示', () => void show(1))}
            <span className="ms-3">{p.label2}</span>
            {date(s2, (v) => (setS2(v), setE2(v)), `${p.label2}開始`)}
            <span>～</span>
            {date(e2, setE2, `${p.label2}終了`)}
            {btn('表示', () => void show(2))}
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
