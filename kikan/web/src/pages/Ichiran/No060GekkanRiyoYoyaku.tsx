// No.60 月間利用予定表（現行 Act.Zuizi.GekkanRiyoYoyaku の FormGekkanRiyoYoyaku。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・対象年月のコンボは予約のある年月（リソース cmbSiyoub_select.sql）。起動時は今月（無ければ空）
//   ・開いたときは 0 件（列はテンプレートの SQL のもの）。「表示」でリソース get_data.sql を読む（時間帯の列は出さない）
//   ・テンプレートを選び直すと、テンプレートの SQL で WHERE 0 = 1 になり 0 件に戻る（現行 FormKanri のまま）
//   ・0 件は「該当データがありません」。見出しのクリックで並べ替えない
//   ・出力のボタンは 印刷・Excel書出・PDF書出・CSV書出。催事名か主催者名が無い行があると出さない
// 2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriFrame, { toColumns, withIndex, type KanriCol, type KanriOut } from '../Common/KanriFrame'
import type { KanriRow } from '../Common/KanriList'

const TITLE = '月間利用予定表'
const API = '/ichiran/no060'
const PROGRAM = 'Act.Zuizi.GekkanRiyoYoyaku'

const thisMonth = () => {
  const d = new Date()
  return `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}`
}

export default function No060GekkanRiyoYoyaku({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [templates, setTemplates] = useState<string[]>([])
  const [tplCols, setTplCols] = useState<Record<string, KanriCol[]>>({})
  const [dataCols, setDataCols] = useState<KanriCol[]>([])
  const [ymList, setYmList] = useState<string[]>([])
  const [tpl, setTpl] = useState('')
  const [ym, setYm] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  // 表示したあとは get_data.sql の列、それまでとテンプレートを選び直したあとはテンプレートの SQL の列
  const [shown, setShown] = useState(false)

  useEffect(() => {
    document.title = TITLE
    apiGet<{ templates: string[]; cols: Record<string, KanriCol[]>; dataCols: KanriCol[]; ym: string[] }>(`${API}/init`)
      .then((r) => {
        setYmList(r.ym)
        // 現行 cmbSiyoub.Text = 今月（コンボに無ければ選ばれない）
        setYm(r.ym.includes(thisMonth()) ? thisMonth() : '')
        setDataCols(r.dataCols.filter((c) => c.name !== '時間帯'))
        if (r.templates.length === 0) return say('テンプレートのExcelファイルが見つかりません。', '警告')
        setTplCols(r.cols)
        setTemplates(r.templates)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click → Shiborikomi */
  const show = async () => {
    // 現行は年月が空だと SQL のエラーになる。Web版は先にメッセージを出す
    if (ym === '') return say('対象年月を選んでください')
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?${new URLSearchParams({ ym }).toString()}`)
      setRows(withIndex(r.rows))
      setShown(true)
      if (r.rows.length === 0) say('該当データがありません')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 OutPutButtons → OutPutShori */
  const output = async (mode: KanriOut, view: KanriRow[]) => {
    if (view.length === 0) return say('該当データがありません')
    const body = { tpl, rows: view, ym }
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
        columns={toColumns(shown ? dataCols : tplCols[tpl])}
        rows={rows}
        loginName={user?.loginName}
        onOutput={(m, v) => void output(m, v)}
        onClose={onClose}
        onMessage={(t, m) => say(m, t)}
        noSort
        other={
          <>
            <span>対象年月：</span>
            <select className="win-input" style={{ width: 121, height: 22 }} value={ym} aria-label="対象年月" onChange={(ev) => setYm(ev.target.value)}>
              {ym === '' && <option value=""></option>}
              {ymList.map((v) => (
                <option key={v} value={v}>
                  {v}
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
