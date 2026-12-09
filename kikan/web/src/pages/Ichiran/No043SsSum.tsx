// No.43 サポートサービス実績集計（現行 基幹システム/Act.SS.SumStart の FormSSSum「サポートサービス実績集計」）
//
// 現行のまま再現したもの：
//   ・開くと「月計」。提供期限日・利用終了日の 4 つの日付は今日（月計は「yyyy年MM月」で選ぶ）
//   ・提供期限日の「集計」は提供期限日、利用終了日の「集計」は利用終了日で期間のサポートを一覧に出す（計算はサーバー）。
//     月計は月の 1 日〜31 日。終わると「集計が完了しました」。下の発注数・サービス料・手数料・合計は財団・一般・合計
//     （行が 1 つも無いときは前の数のまま。現行どおり）
//   ・右の日付が左より前だと、右の日付から離れたときに「…の設定にミスがあります」（集計はできる。現行どおり）
//   ・印刷・Excel・PDF は「利用エリア別実績集計」と「提携企業 メニュー別」の 2 つ。CSV は CsvRiyo・CsvTkigyo の 2 つ。
//     一覧が空のときは何もしない
// 2026-12-04 古屋さん依頼「サポート：No.43 サポートサービス実績集計」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no043.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

const API = '/ichiran/no043'
const layout = layoutJson as DLayout

const C = 'center' as const
const R = 'right' as const
/** 現行 dgvResultInit（取消フラグ・発注No・サービスCD・単価は隠す。並べ替えはできない） */
const COLUMNS: KanriColumn[] = [
  { key: '顧客業種', caption: '顧客業種', width: 100, align: C },
  { key: '大分類', caption: '大分類', width: 80, align: C },
  { key: '中分類', caption: '中分類', width: 120, align: C },
  { key: 'サービス名', caption: 'サービス名', width: 150, align: C },
  { key: '提携企業名', caption: '提携企業名', width: 120 },
  { key: '利用エリア', caption: '利用エリア', width: 200, align: C },
  { key: '担当者名', caption: '担当者名', width: 100, align: C },
  { key: '提供期限日', caption: '提供期限日', width: 120, align: C },
  { key: '時刻', caption: '時刻', width: 65, align: C },
  { key: '数量', caption: '数量', width: 65, align: R },
  { key: 'サービス料', caption: 'サービス料', width: 100, align: R },
  { key: '手数料', caption: '手数料', width: 100, align: R },
]

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/** 月を選び直したとき、日はそのまま（その月に無い日は月末） */
const withMonth = (ymd: string, ym: string) => {
  const [y, m] = ym.split('-').map(Number)
  const last = new Date(y, m, 0).getDate()
  return `${ym}-${String(Math.min(Number(ymd.slice(8, 10)), last)).padStart(2, '0')}`
}

interface ReadResult {
  rows: KanriRow[]
  labels: Record<string, string> | null
  ymd1: number
  ymd2: number
  mode: string
}

type DtpName = 'dtpTeikyo1' | 'dtpTeikyo2' | 'dtpRiyo1' | 'dtpRiyo2'

export default function No043SsSum({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: layout.form.text, message: String(e) }])])
  const say = (message: string, title: string) => setMessages((m) => [...m, { title, message }])

  const [day, setDay] = useState(false)
  const [dates, setDates] = useState<Record<DtpName, string>>(() => ({ dtpTeikyo1: today(), dtpTeikyo2: today(), dtpRiyo1: today(), dtpRiyo2: today() }))
  const [rows, setRows] = useState<KanriRow[]>([])
  const [labels, setLabels] = useState<Record<string, string>>({})
  // 現行 _intYmd1・_intYmd2・_strMode（集計したときの期間と「提供日」「利用終了日」）
  const [cond, setCond] = useState({ ymd1: 0, ymd2: 0, mode: '' })
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = layout.form.text
  }, [])

  /** 現行 btnTeikyo_Click・btnRiyo_Click → read_Supports */
  const syukei = async (kind: 'teikyo' | 'riyo') => {
    if (busy) return
    setBusy(true)
    setRows([])
    const [a, b] = kind === 'teikyo' ? [dates.dtpTeikyo1, dates.dtpTeikyo2] : [dates.dtpRiyo1, dates.dtpRiyo2]
    const cut = (s: string) => (day ? s : s.slice(0, 7))
    try {
      const r = await apiGet<ReadResult>(`${API}/read?${new URLSearchParams({ kind, unit: day ? 'day' : 'month', from: cut(a), to: cut(b) }).toString()}`)
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      if (r.labels) setLabels(r.labels)
      setCond({ ymd1: r.ymd1, ymd2: r.ymd2, mode: r.mode })
      say('集計が完了しました', '集計')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 dtpTeikyo2_Leave・dtpRiyo2_Leave */
  const leaveCheck = (n: DtpName) => {
    const [a, b] = n === 'dtpTeikyo2' ? [dates.dtpTeikyo1, dates.dtpTeikyo2] : [dates.dtpRiyo1, dates.dtpRiyo2]
    if (a.replace(/-/g, '') <= b.replace(/-/g, '')) return
    if (n === 'dtpTeikyo2') say('提供期限日の設定にミスがあります\n右の期限日が左の期限日より後になるようにしてください。', '提供期限日エラー')
    else say('利用終了日の設定にミスがあります\n右の利用終了日が左の利用終了日より後になるようにしてください。', '利用終了日エラー')
  }

  const body = () => ({ rows, ymd1: cond.ymd1, ymd2: cond.ymd2, mode: cond.mode })
  const period = () => {
    const f = (n: number) => {
      const s = String(n)
      return s.length === 6 ? `${s.slice(0, 4)}年${s.slice(4, 6)}月` : s.length === 8 ? `${s.slice(0, 4)}年${s.slice(4, 6)}月${s.slice(6, 8)}日` : ''
    }
    const [st, ed] = [f(cond.ymd1), f(cond.ymd2)]
    return st === ed ? st : `${st}_${ed}`
  }

  /** 現行 btnPrint・btnExcel・btnPdf_Click（OutputRiyosyukei → OutputTkigyosyukei） */
  const output = async (mode: 'print' | 'excel' | 'pdf') => {
    if (busy || rows.length < 1) return
    setBusy(true)
    try {
      if (mode === 'excel') {
        await downloadFile(`${API}/output`, { ...body(), which: 'riyo', format: 'xlsx' }, `利用エリア別実績集計${period()}.xlsx`)
        await downloadFile(`${API}/output`, { ...body(), which: 'tkigyo', format: 'xlsx' }, `提携企業 メニュー別${period()}.xlsx`)
        // 現行のメッセージのまま（「Execle」）
        say('Execle出力が完了しました', 'Excel出力')
      } else {
        // 2 つの帳票を 1 つの印刷の画面にまとめる
        await openPrintPreview(`${API}/output`, { ...body(), which: 'both', format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
        else say('印刷が完了しました', '印刷')
      }
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnCsv_Click → create_CSVRiyoAll・create_CSVTkigyoAll */
  const csv = async () => {
    if (busy || rows.length < 1) return
    setBusy(true)
    try {
      await downloadFile(`${API}/csv`, { ...body(), which: 'riyo' }, 'CsvRiyo.csv')
      await downloadFile(`${API}/csv`, { ...body(), which: 'tkigyo' }, 'CsvTkigyo.csv')
      say('CSV出力が完了しました', '出力')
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
      case 'btnTeikyo':
        return void syukei('teikyo')
      case 'btnRiyo':
        return void syukei('riyo')
      case 'btnPrint':
        return void output('print')
      case 'btnExcel':
        return void output('excel')
      case 'btnPdf':
        return void output('pdf')
      case 'btnCsv':
        return void csv()
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'rbMonth':
        return { checked: !day, onCheck: (v) => v && setDay(false) }
      case 'rbDay':
        return { checked: day, onCheck: (v) => v && setDay(true) }
    }
    return undefined
  }

  const dtp = (n: DtpName) =>
    day ? (
      <input type="date" max="9999-12-31" className="win-input" style={{ width: '100%', height: '100%' }} value={dates[n]} aria-label={n}
        onChange={(e) => e.target.value && setDates((d) => ({ ...d, [n]: e.target.value }))}
        onBlur={n.endsWith('2') ? () => leaveCheck(n) : undefined} />
    ) : (
      <input type="month" className="win-input" style={{ width: '100%', height: '100%' }} value={dates[n].slice(0, 7)} aria-label={n}
        onChange={(e) => e.target.value && setDates((d) => ({ ...d, [n]: withMonth(d[n], e.target.value) }))}
        onBlur={n.endsWith('2') ? () => leaveCheck(n) : undefined} />
    )

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => busy && ['btnTeikyo', 'btnRiyo', 'btnPrint', 'btnExcel', 'btnPdf', 'btnCsv'].includes(n)}
        text={(c) => labels[c.n]}
        render={{
          dtpTeikyo1: dtp('dtpTeikyo1'),
          dtpTeikyo2: dtp('dtpTeikyo2'),
          dtpRiyo1: dtp('dtpRiyo1'),
          dtpRiyo2: dtp('dtpRiyo2'),
          dgvResult: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No043SsSum"
              startEmpty={false}
              hideToolbar
              noSort
              onMessage={(title, message) => say(message, title || layout.form.text)}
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
