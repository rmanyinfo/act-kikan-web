// No.58 補償金請求明細（現行 基幹システム/Act.RyokinHosyo の FromRyokinHosyo「利用料金補償金請求明細」）
//
// 現行のまま再現したもの：
//   ・開くと前の四半期（1〜3月に開くと前年の10〜12月）を対象期間（利用終了日）にして検索する
//   ・開始日から離れると、終了日を開始日の月から 3 か月目の月末にする
//   ・「検索」で浜松市請求（seisyu = C）の予約を区分ごとの行にする（計算はサーバー）。明細数・請求数・利用料金・浜松市請求額の合計を出す
//   ・見出しのクリックで並べ替えられる。「No順」で並べ替えを解除する。印刷などは並べ替えに関係なく No の順
//   ・印刷・Excel・PDF・CSV。見出しの期間は検索したときの期間。終わると「〜が完了しました」
// 2026-12-04 古屋さん依頼「一覧：No.58 補償金請求明細」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no058.json'
import { downloadFile, excelMonthMessage, printYearMessage, openPrintPreview } from '../../lib/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const TITLE = '利用料金補償金請求明細'
const API = '/ichiran/no058'
const layout = layoutJson as DLayout

const comma = (v: unknown) => (v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString('ja-JP'))

/** 現行 dgvInit（使用終了日・区分No・使用No は隠す） */
const COLUMNS: KanriColumn[] = [
  { key: 'No', caption: 'No', width: 30, align: 'center' },
  { key: '日付', caption: '日付', width: 100, align: 'center' },
  { key: '曜日', caption: '曜日', width: 75, align: 'center' },
  { key: '団体名等', caption: '団体名等', width: 450 },
  { key: '使用場所', caption: '使用場所', width: 150 },
  { key: '区分', caption: '区分', width: 75, align: 'center' },
  { key: '特例', caption: '特例', width: 150 },
  { key: '利用料金（円）', caption: '利用料金（円）', width: 125, align: 'right', format: comma },
  { key: '減免率', caption: '減免率', width: 80, align: 'right' },
  { key: '浜松市請求額（円）', caption: '浜松市請求額（円）', width: 155, align: 'right', format: comma },
  { key: '請求番号', caption: '請求番号', width: 120, align: 'center' },
]

const pad = (n: number) => String(n).padStart(2, '0')
const iso = (y: number, m: number, d: number) => `${y}-${pad(m)}-${pad(d)}`
const ymd = (s: string) => s.replace(/-/g, '')

/** 現行 daySet：今日の月日で前の四半期（1〜3月は前年10〜12月、4〜6月は1〜3月、7〜9月は4〜6月、10〜12月は7〜9月） */
const daySet = (): [string, string] => {
  const now = new Date()
  const y = now.getFullYear()
  const md = (now.getMonth() + 1) * 100 + now.getDate()
  if (md <= 331) return [iso(y - 1, 10, 1), iso(y - 1, 12, 31)]
  if (md <= 630) return [iso(y, 1, 1), iso(y, 3, 31)]
  if (md <= 930) return [iso(y, 4, 1), iso(y, 6, 30)]
  return [iso(y, 7, 1), iso(y, 9, 30)]
}

/** 現行 edymdConvert：開始日の月から 3 か月後の 1 日の前の日 */
const edymdConvert = (s: string) => {
  const [y, m] = s.split('-').map(Number)
  const d = new Date(y, m - 1 + 3, 0)
  return iso(d.getFullYear(), d.getMonth() + 1, d.getDate())
}

interface ListResult {
  rows: KanriRow[]
  meisai: number
  seikyu: number
  riyo: number
  hama: number
  kikan: { from: string; to: string }
}

export default function No058RyokinHosyo({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title: string) => setMessages((m) => [...m, { title, message }])

  const [first] = useState(daySet)
  const [s, setS] = useState(first[0])
  const [e, setE] = useState(first[1])
  const [data, setData] = useState<ListResult | null>(null)
  const [busy, setBusy] = useState(false)
  // 「No順」で並べ替えを解除する（一覧を作り直す）
  const [sortKey, setSortKey] = useState(0)

  /** 現行 read_Riyo */
  const search = async (from = s, to = e) => {
    setSortKey((k) => k + 1)
    try {
      const r = await apiGet<ListResult>(`${API}/list?${new URLSearchParams({ s: ymd(from), e: ymd(to) }).toString()}`)
      setData({ ...r, rows: r.rows.map((x) => ({ ...x, __i: String(x.No) })) })
    } catch (err) {
      setData(null)
      fail(err)
    }
  }

  useEffect(() => {
    document.title = TITLE
    // 現行 FromRyokinHosyo_Load：前の四半期で検索する
    void search(first[0], first[1])
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 OutputRyokinhosyo（0 印刷・1 Excel・2 PDF）・CreateCSV */
  const output = async (mode: 'print' | 'excel' | 'pdf' | 'csv') => {
    if (busy || data === null) return
    setBusy(true)
    const body = { rows: data.rows, kikan: data.kikan, riyo: data.riyo, hama: data.hama }
    const name = `利用料金補償金請求明細${data.kikan.from}_${data.kikan.to}`
    try {
      if (mode === 'excel') {
        // 2026/12/07 太田さん回答 No.103：Excel は 1 か月分まで（サーバーでも同じに調べる）
        const ng = excelMonthMessage(s, e)
        if (ng) return say(ng, 'Excel出力')
        await downloadFile(`${API}/output`, { ...body, kikan_s: s, kikan_e: e, format: 'xlsx' }, `${name}.xlsx`)
        say('Excel出力が完了しました', 'Excel出力')
      } else if (mode === 'csv') {
        await downloadFile(`${API}/output`, { ...body, format: 'csv' }, `利用料金補償金請求明細_${data.kikan.from}_${data.kikan.to}.csv`)
        say('CSV出力が完了しました', 'CSV出力')
      } else {
        // No.99（案で仮に。2026-12-10）：印刷・PDF は 1 年分まで（サーバーでも同じに調べる）
        const ngp = printYearMessage(s, e)
        if (ngp) return say(ngp, '印刷')
        await openPrintPreview(`${API}/output`, { ...body, kikan_s: s, kikan_e: e, format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF出力')
      }
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnColse':
        return onClose()
      case 'btnDisp':
        return void search()
      case 'btnStClear':
        return setSortKey((k) => k + 1)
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
    if (c.n === 'dtpEdymd') return { value: e, onChange: (v) => v && setE(v) }
    return undefined
  }

  const labels: Record<string, string> = data
    ? { lbMesai: String(data.meisai), lbSeikyu: String(data.seikyu), lbRiyoryo: comma(data.riyo), lbHaSeikyu: comma(data.hama) }
    : {}

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => busy && ['btnPrint', 'btnExcel', 'btnPdf', 'btnCsv'].includes(n)}
        text={(c) => labels[c.n]}
        render={{
          // 現行 dtpStymd_Leave：開始日から離れると終了日を 3 か月目の月末に
          dtpStymd: (
            <WinDate style={{ width: '100%', height: '100%' }} value={s} label="dtpStymd" onChange={(v) => setS(v)} onBlur={() => setE(edymdConvert(s))} />
          ),
          dgvResult: (
            <KanriList
              key={sortKey}
              columns={COLUMNS}
              rows={data?.rows ?? []}
              rowKey={(r) => String(r.__i)}
              storageKey="No058RyokinHosyo"
              startEmpty={false}
              hideToolbar
              // 現行 RowHeadersVisible = False
              noRowNum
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
          lblCreateday: null,
          lblOperater: null,
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
