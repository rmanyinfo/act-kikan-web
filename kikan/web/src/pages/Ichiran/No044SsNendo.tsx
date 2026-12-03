// No.44 年度別実績一覧（現行 基幹システム/Act.SS.Nendosyukei の frmSSnendosyukei「サポートサービス月別集計」）
//
// 現行のまま再現したもの：
//   ・開くと年度のコンボ（サポートがある年。「2024 年」の形）を作り、今年を選ぶ。合計は空（財団の手数料だけ「-」）
//   ・「表示」で年度の 4 月から 12 か月、利用エリアごとの一般・財団の件数・サービス料・手数料を出す（計算はサーバー）。
//     件数が 0 の行は出さない。合計は出した行だけを足す
//   ・印刷・Excel・PDF・CSV は、一覧に 1 行以上あるときだけ使える。中身は一覧から作る（CSV は見出しで並べ替えた順）。
//     見出しの年度・「収入確定済／すべて」は、出力したときのコンボ・ラジオ（表示したときのものではない。現行どおり）
//   ・終わると「正常に出力完了しました。」
// 2026-12-04 古屋さん依頼「サポート：No.44 年度別実績一覧」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no044.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

const TITLE = 'サポートサービス月別集計'
const API = '/ichiran/no044'
const layout = layoutJson as DLayout

/** 現行 dgvList の列（利用エリアコードは隠し列。値はサーバーで「N0」にした文字） */
const COLUMNS: KanriColumn[] = [
  { key: '月', caption: '月', width: 100, align: 'right' },
  { key: '利用エリア', caption: '利用エリア', width: 180 },
  { key: '一般件数', caption: '一般件数', width: 100, align: 'right' },
  { key: '財団件数', caption: '財団件数', width: 100, align: 'right' },
  { key: '一般サポートサービス料', caption: '一般サポートサービス料', width: 180, align: 'right' },
  { key: '財団サポートサービス料', caption: '財団サポートサービス料', width: 180, align: 'right' },
  { key: '手数料', caption: '手数料', width: 100, align: 'right' },
]

/** 現行 goukeiClear(False)：空。財団の手数料だけ「-」 */
const EMPTY_TOTALS: Record<string, string> = { txtTesuuZ: '-' }

interface ReadResult {
  rows: KanriRow[]
  totals: Record<string, string>
}

export default function No044SsNendo({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [years, setYears] = useState<string[]>([])
  const [year, setYear] = useState('')
  const [kakutei, setKakutei] = useState(true)
  const [rows, setRows] = useState<KanriRow[]>([])
  // 見出しのクリックで並べ替えた順（現行の一覧も並べ替えられ、CSV はその順）
  const [view, setView] = useState<KanriRow[]>([])
  const [totals, setTotals] = useState<Record<string, string>>(EMPTY_TOTALS)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = TITLE
    // 現行 SSnendosyukei_Load：cmbTsymdSet → 今年を選ぶ（コンボに無ければ何も選ばれない）
    apiGet<{ years: string[] }>(`${API}/init`)
      .then((r) => {
        setYears(r.years)
        const now = String(new Date().getFullYear())
        setYear(r.years.includes(now) ? now : '')
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnDisp_Click */
  const disp = async () => {
    if (busy || year === '') return
    setBusy(true)
    try {
      const r = await apiGet<ReadResult>(`${API}/read?${new URLSearchParams({ year, kakutei: kakutei ? '1' : '0' }).toString()}`)
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      setTotals(r.totals)
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 output（0 印刷・1 Excel・2 PDF・3 CSV） */
  const output = async (mode: 'print' | 'excel' | 'pdf' | 'csv') => {
    if (busy || rows.length === 0) return
    setBusy(true)
    // 印刷・PDF は上半分と下半分を別のシートにする（現行どおり）
    const body = { rows: view, year: Number(year || 0), kakutei, page2: mode === 'print' || mode === 'pdf' }
    const name = `サポートサービス集計表${String(Number(year || 0)).padStart(4, '0')}`
    try {
      if (mode === 'excel') {
        await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
        say('正常に出力完了しました。')
      } else if (mode === 'csv') {
        await downloadFile(`${API}/output`, { ...body, format: 'csv' }, `${name}.csv`)
        say('正常に出力完了しました。')
      } else {
        await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
        else say('正常に出力完了しました。')
      }
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnDisp':
        return void disp()
      case 'btnPrint':
        return void output('print')
      case 'btnExcel':
        return void output('excel')
      case 'btnPdf':
        return void output('pdf')
      case 'btnCsv':
        return void output('csv')
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n === 'cmbTsymd') return { value: year, items: years.map((y) => ({ value: y, label: `${y} 年` })), onChange: setYear, noBlank: year !== '' }
    if (c.n === 'rbtKakutei') return { checked: kakutei, onCheck: (v) => v && setKakutei(true) }
    if (c.n === 'rbtAll') return { checked: !kakutei, onCheck: (v) => v && setKakutei(false) }
    if (c.t === 'TextBox') return { value: totals[c.n] ?? '', align: 'right' }
    return undefined
  }

  // 現行：印刷・Excel・PDF・CSV は一覧に行があるときだけ。閉じるは開いたあと使える
  const outs = ['btnPrint', 'btnExcel', 'btnPdf', 'btnCsv']

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => (outs.includes(n) && (rows.length === 0 || busy)) || (n === 'btnDisp' && busy)}
        render={{
          dgvList: (
            <KanriList
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No044SsNendo"
              startEmpty={false}
              hideToolbar
              // 現行 RowHeadersVisible = False
              noRowNum
              onViewChange={setView}
              onMessage={(title, message) => say(message, title || TITLE)}
            />
          ),
          StatusStrip1: (
            <div className="win-status" style={{ width: '100%', height: '100%' }}>
              <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
              <span className="win-status-spring" />
              <span className="win-status-item">オペレーター名：{user?.loginName ?? ''}</span>
            </div>
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
