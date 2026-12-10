// No.32 予約状況一覧表（現行 Act.Zuizi.YoyakuJokyoIchiran の FormYoyakuJokyoIchiran。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。施設は「指定無し」、日付は「受付日」、期間は昨日～今日、段階は「全段階」
//   ・開始日を変えると終了日も同じ日に
//   ・「表示」で受付日（か使用日）が期間の中の行（施設・段階で絞る。見積のみは出さない）。0 件は「該当データがありません」
//   ・見出しのクリックで並べ替えない
//   ・出力のボタンは 印刷・Excel書出（PDF書出・CSV書出 は現行で見えない）。帳票の見出しは出力したときの画面の値。施設が変わると改ページ
// 2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview, excelMonthMessage, printYearMessage } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '予約状況一覧表'
const API = '/ichiran/no032'
const PROGRAM = 'Act.Zuizi.YoyakuJokyoIchiran'

type Code = { cd: string; name: string }

const pad = (n: number) => String(n).padStart(2, '0')
const iso = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const ymd = (s: string) => s.replace(/-/g, '')
const slash = (s: string) => s.replace(/-/g, '/')

export default function No032YoyakuJokyoIchiran({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [sisetuList, setSisetuList] = useState<Code[]>([])
  const [dankaiList, setDankaiList] = useState<Code[]>([])
  const [tpl, setTpl] = useState('')
  const [sisecd, setSisecd] = useState('')
  const [hiduke, setHiduke] = useState<'使用日' | '受付日'>('受付日')
  // 現行 setCombo：開始日は昨日、終了日は今日
  const [s, setS] = useState(() => iso(new Date(Date.now() - 86400000)))
  const [e, setE] = useState(() => iso(new Date()))
  const [dankai, setDankai] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）
  const [q, setQ] = useState<Record<string, string>>({})

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]>; sisetu: Code[]; dankai: Code[] }>(`${API}/init`)
      .then((r) => {
        setSisetuList(r.sisetu)
        setDankaiList(r.dankai)
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const load = async (t: string, x: Record<string, string>) => {
    const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl: t, ...x }).toString()}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    const x = { hiduke, s: ymd(s), e: ymd(e), sisecd, dankai }
    setQ(x)
    try {
      const r = await load(tpl, x)
      if (r.length === 0) say('該当データがありません', '予約状況一覧')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutButtons → OutPutShori（印刷・Excel）。見出しは今の画面の値（現行どおり） */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (mode !== 'print' && mode !== 'excel') return
    if (view.length === 0) return say('該当データがありません')
    const dankaiName = dankai === '' ? '全段階' : (dankaiList.find((d) => d.cd === dankai)?.name ?? '')
    const body = { tpl, rows: view, hiduke, s: slash(s), e: slash(e), dankaiName }
    const name = tpl.replace(/\.xlsx?$/, '')
    try {
      if (mode === 'excel') {
          // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで（サーバーでも同じに調べる）
        const ng = excelMonthMessage(s, e)
        if (ng) return say(ng, 'Excel出力')
        await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
      }
      else {
        // No.99（案で仮に。2026-12-10）：印刷・PDF は 1 年分まで（サーバーでも同じに調べる）
        const ngp = printYearMessage(s, e)
        if (ngp) return say(ngp, '印刷')
        await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
      }
    } catch (err) {
      fail(err)
    }
  }

  const date = (v: string, on: (v: string) => void, label: string) => (
    <WinDate style={{ width: 120, height: 22 }} value={v} label={label} onChange={(v) => on(v)} />
  )
  const select = (v: string, on: (v: string) => void, label: string, first: string, list: Code[], width: number) => (
    <select className="win-input" style={{ width, height: 22 }} value={v} aria-label={label} onChange={(ev) => on(ev.target.value)}>
      <option value="">{first}</option>
      {list.map((d) => (
        <option key={d.cd} value={d.cd}>
          {d.name}
        </option>
      ))}
    </select>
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
        onTemplate={(t) => {
          setTpl(t)
          // 現行 cmbExcel_SelectedIndexChanged：選んだテンプレートの SQL で読み直す
          load(t, q).catch(fail)
        }}
        columns={toColumns(cols[tpl])}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        hide={['pdf', 'csv']}
        noSort
        other={
          <>
            {select(sisecd, setSisecd, '施設', '指定無し', sisetuList, 110)}
            <select className="win-input" style={{ width: 70, height: 22 }} value={hiduke} aria-label="日付区分" onChange={(ev) => setHiduke(ev.target.value as '使用日' | '受付日')}>
              <option value="使用日">使用日</option>
              <option value="受付日">受付日</option>
            </select>
            {/* 現行 dtpDateStart_ValueChanged：終了日も同じ日に */}
            {date(s, (v) => (setS(v), setE(v)), '開始日')}
            <span>～</span>
            {date(e, setE, '終了日')}
            {select(dankai, setDankai, '予約段階', '全段階', dankaiList, 110)}
            <button type="button" className="btn btn-light btn-sm border" style={{ width: 42, height: 23, padding: 0 }} onClick={() => void show()}>
              表示
            </button>
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
