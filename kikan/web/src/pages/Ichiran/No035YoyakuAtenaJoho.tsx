// No.35 予約宛名情報（現行 Act.Zuizi.YoyakuAtenaJoho の FormYoyakuAtenaJoho。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。使用期間は今日～今日。開始日を変えると終了日も同じ日に
//   ・予約段階：先頭が「全段階」、ほかは段階のコード（8 を除く）。「表示」で使用開始日か使用終了日が使用期間の中の予約（見積のみは出さない）
//   ・0 件は「対象データがありません」。使用開始日・使用終了日・段階の列は出さない。見出しのクリックで並べ替えない
//   ・出力のボタンは CSV書出 だけ（印刷・Excel・PDF は現行でパネルの外にあり見えない）。見出しあり。出したあと「出力しました。」
// 2026-12-04 古屋さん依頼「一覧：No.35 予約宛名情報」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile } from '../Common/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'

const TITLE = '予約宛名情報'
const API = '/ichiran/no035'
const PROGRAM = 'Act.Zuizi.YoyakuAtenaJoho'

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function No035YoyakuAtenaJoho({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [dankaiList, setDankaiList] = useState<{ cd: string; name: string }[]>([])
  const [tpl, setTpl] = useState('')
  const [s, setS] = useState(todayIso())
  const [e, setE] = useState(todayIso())
  const [dankai, setDankai] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）
  const [q, setQ] = useState<{ s: string; e: string; dankai: string }>({ s: '', e: '', dankai: '' })

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]>; dankai: { cd: string; name: string }[] }>(`${API}/init`)
      .then((r) => {
        setDankaiList(r.dankai)
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const load = async (t: string, x: typeof q) => {
    const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl: t, ...x }).toString()}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    const x = { s: ymd(s), e: ymd(e), dankai }
    setQ(x)
    try {
      const r = await load(tpl, x)
      if (r.length === 0) say('対象データがありません')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutShori：CSV だけ */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (mode !== 'csv') return
    if (view.length === 0) return say('該当データがありません')
    try {
      await downloadFile(`${API}/output`, { tpl, rows: view }, `${tpl.replace(/\.xlsx?$/, '')}.csv`)
      say('出力しました。')
    } catch (err) {
      fail(err)
    }
  }

  const date = (v: string, on: (v: string) => void, label: string) => (
    <input type="date" className="win-input" style={{ width: 125, height: 22 }} value={v} aria-label={label} onChange={(ev) => ev.target.value && on(ev.target.value)} />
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
        columns={toColumns(cols[tpl])}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        hide={['print', 'excel', 'pdf']}
        noSort
        other={
          <>
            <span>使用期間：</span>
            {/* 現行 dtpSiyoubStart_ValueChanged：終了日も同じ日に */}
            {date(s, (v) => (setS(v), setE(v)), '使用期間開始')}
            <span>～</span>
            {date(e, setE, '使用期間終了')}
            <span className="ms-3">予約段階：</span>
            <select className="win-input" style={{ width: 120, height: 22 }} value={dankai} aria-label="予約段階" onChange={(ev) => setDankai(ev.target.value)}>
              <option value="">全段階</option>
              {dankaiList.map((d) => (
                <option key={d.cd} value={d.cd}>
                  {d.name}
                </option>
              ))}
            </select>
            <button type="button" className="btn btn-light btn-sm border" style={{ width: 75, height: 23 }} onClick={() => void show()}>
              表示
            </button>
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
