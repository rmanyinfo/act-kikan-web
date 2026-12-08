// No.33 施設予約情報（現行 Act.Zuizi.ShisetuYoyakuJoho の FormShisetuYoyakuJoho「施設予約情報CSV出力」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（現行 WHERE 0 = 1）。出力期間は今日から、終わりは 20 か月目の 1 日の前の日（開始日を変えると終わりも変わる）
//   ・「表示」で対象日付が出力期間の中の行（予約のある日・部屋）。0 件は「該当データがありません」。見出しのクリックで並べ替えない
//   ・出力のボタンは CSV書出 だけ（印刷・Excel・PDF は現行で見えない）。見出しあり。ファイル名は「開始日-終了日.csv」
// 2026-12-04 古屋さん依頼「一覧：No.33 施設予約情報」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '施設予約情報CSV出力'
const API = '/ichiran/no033'
const PROGRAM = 'Act.Zuizi.ShisetuYoyakuJoho'

const pad = (n: number) => String(n).padStart(2, '0')
const iso = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const ymd = (s: string) => s.replace(/-/g, '')

/** 現行 DateSerial(年, 月 + 20, 1).AddDays(-1) */
function endOf(start: string): string {
  const [y, m] = start.split('-').map(Number)
  return iso(new Date(y, m - 1 + 20, 0))
}

export default function No033ShisetuYoyakuJoho({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [cols, setCols] = useState<Record<string, KanriCol[]>>({})
  const [tpl, setTpl] = useState('')
  const [s, setS] = useState(() => iso(new Date()))
  const [e, setE] = useState(() => endOf(iso(new Date())))
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 ShiborikomiText（テンプレートを選び直したときも同じ条件で読む）
  const [q, setQ] = useState<{ s: string; e: string }>({ s: '', e: '' })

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

  const load = async (t: string, x: typeof q) => {
    const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ tpl: t, s: x.s, e: x.e }).toString()}`)
    setRows(withIndex(r.rows))
    return r.rows
  }

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    const x = { s: ymd(s), e: ymd(e) }
    setQ(x)
    try {
      const r = await load(tpl, x)
      if (r.length === 0) say('該当データがありません')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutShori：CSV だけ。現行は保存先を選ぶ（初めの名前は「開始日-終了日.csv」）。Web版はその名前でダウンロード */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (mode !== 'csv') return
    if (view.length === 0) return say('該当データがありません')
    const name = `${ymd(s)}-${ymd(e)}`
    try {
      await downloadFile(`${API}/output`, { tpl, rows: view, name }, `${name}.csv`)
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
        hide={['print', 'excel', 'pdf']}
        noSort
        other={
          <>
            <span>出力期間：</span>
            {/* 現行 dtpTaiymdStart_ValueChanged：終わりも変える */}
            {date(s, (v) => (setS(v), setE(endOf(v))), '出力期間開始')}
            <span>～</span>
            {date(e, setE, '出力期間終了')}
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
