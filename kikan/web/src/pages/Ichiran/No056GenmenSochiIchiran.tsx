// No.56 減免措置一覧表（現行 Act.Zuizi.GenmenSochiIchiran の FormGenmenSochiIchiran。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件（列はテンプレートの SQL のもの）。期間は今日～今日。開始日を変えると終了日も同じ日に
//   ・「表示」でリソース get_data.sql を読む（使用日が期間の中の減免のある予約と備品）。0 件のメッセージは出さない（現行どおり）
//   ・正規料金・減免額・納付額は「#,0」・右寄せ。見出しのクリックで並べ替えない
//   ・テンプレートを選び直すと 0 件に戻る（現行 FormKanri のまま）
//   ・出力のボタンは 印刷・Excel書出・PDF書出（CSV書出 は現行で見えない）。帳票は施設名ごとに改ページ、最後に総合計
// 2026-12-04 古屋さん依頼「集計：No.56 減免措置一覧表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview, excelMonthMessage, printYearMessage } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '減免措置一覧表'
const API = '/ichiran/no056'
const PROGRAM = 'Act.Zuizi.GenmenSochiIchiran'
const COMMA = ['正規料金', '減免額', '納付額']

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const ymd = (s: string) => s.replace(/-/g, '')

export default function No056GenmenSochiIchiran({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tplCols, setTplCols] = useState<Record<string, KanriCol[]>>({})
  const [dataCols, setDataCols] = useState<KanriCol[]>([])
  const [tpl, setTpl] = useState('')
  const [s, setS] = useState(todayIso())
  const [e, setE] = useState(todayIso())
  const [rows, setRows] = useState<KanriRow[]>([])
  // 表示したあとは get_data.sql の列、それまでとテンプレートを選び直したあとはテンプレートの SQL の列
  const [shown, setShown] = useState(false)

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]>; dataCols: KanriCol[] }>(`${API}/init`)
      .then((r) => {
        setDataCols(r.dataCols)
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTplCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ s: ymd(s), e: ymd(e) }).toString()}`)
      setRows(withIndex(r.rows))
      setShown(true)
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutButtons → OutPutShori（印刷・Excel・PDF）。見出しの期間は今の画面の値（現行どおり） */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (mode === 'csv') return
    if (view.length === 0) return say('該当データがありません')
    const body = { tpl, rows: view, s: ymd(s), e: ymd(e) }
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
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
      }
    } catch (err) {
      fail(err)
    }
  }

  const date = (v: string, on: (v: string) => void, label: string) => (
    <WinDate style={{ width: 130, height: 22 }} value={v} label={label} onChange={(v) => on(v)} />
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
          // 現行 cmbExcel_SelectedIndexChanged：テンプレートの SQL を WHERE 0 = 1 で読み直す（0 件になる）
          setRows([])
          setShown(false)
        }}
        // 現行 setFormat：正規料金・減免額・納付額は「#,0」・右寄せ
        columns={toColumns(shown ? dataCols : tplCols[tpl], COMMA)}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        hide={['csv']}
        noSort
        other={
          <>
            {/* 現行 dtpStartDay_ValueChanged：終了日も同じ日に */}
            {date(s, (v) => (setS(v), setE(v)), '使用日開始')}
            <span>～</span>
            {date(e, setE, '使用日終了')}
            <button type="button" className="btn btn-light btn-sm border" style={{ width: 41, height: 23, padding: 0 }} onClick={() => void show()}>
              表示
            </button>
          </>
        }
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
