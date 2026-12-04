// No.41 日別サービス提供一覧（現行 基幹システム/Act.SS.Day の FormStart「日別サービス提供一覧」）
//
// 現行のまま再現したもの：
//   ・開くと提供および回収日は今日、提供施設「すべて」、出力様式は空。印刷・Excel・PDF・CSV は押せない
//     （出力様式のコンボを一度選ぶと押せるようになる。現行 cmbSyuturyoku_DropDownClosed）
//   ・「表示」でその日が提供日か回収日のサポートを一覧に出す（計算はサーバー）。
//     0 件は「サポートサービスは登録されていません」のあと「検索が完了しました」
//   ・出力様式が空で印刷・Excel・PDF・CSV を押すと「出力様式を選択してください。」
//   ・警備用：テンプレート SS日別警備用。財団用：A3 横の表を作る。CSV は警備用・財団用で列が違う
//   ・帳票・CSV は一覧（表示したときの日付・施設名）から作る
// 2026-12-04 古屋さん依頼「サポート：No.41 日別サービス提供一覧」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no041.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import WinDate from '../../components/WinDate'

const API = '/ichiran/no041'
const layout = layoutJson as DLayout

/** 現行 cmbInit（出力様式） */
const SYUTURYOKU = ['警備用', '財団用']

const C = 'center' as const
const R = 'right' as const
/** 現行 dgvInit（提供日・回収日・回収時刻・種類・提供施設は隠す。幅・寄せは現行どおり。並べ替えはできない） */
const COLUMNS: KanriColumn[] = [
  { key: '時刻', caption: '時刻', width: 65, align: C },
  { key: '催事', caption: '催事', width: 300, align: C },
  { key: '申込団体名', caption: '申込団体名', width: 200 },
  { key: '担当者名', caption: '担当者名', width: 100, align: C },
  { key: '提携企業名', caption: '提携企業名', width: 150, align: C },
  { key: 'サービス名', caption: 'サービス名', width: 150 },
  { key: '種別', caption: '種別', width: 100 },
  { key: '単価', caption: '単価', width: 75, align: R },
  { key: '数量', caption: '数量', width: 65, align: R },
  { key: '提供場所', caption: '提供場所', width: 180 },
  { key: '発注No', caption: '発注No', width: 100, align: C },
  { key: '発注日', caption: '発注日', width: 75, align: C },
  { key: '備考', caption: '備考', width: 180 },
  { key: '財団担当者名', caption: '財団担当者名', width: 120, align: C },
]

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

interface ReadResult {
  rows: KanriRow[]
  none: boolean
  shisenm: string
}

type Mode = 'print' | 'excel' | 'pdf'

export default function No041SsDay({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: layout.form.text, message: String(e) }])])
  const say = (message: string, title: string) => setMessages((m) => [...m, { title, message }])

  const [shisetuItems, setShisetuItems] = useState<string[]>(['すべて'])
  const [shisetu, setShisetu] = useState('すべて')
  const [ymd, setYmd] = useState(today)
  const [syuturyoku, setSyuturyoku] = useState('')
  // 現行：出力様式のコンボを閉じるまで出力のボタンは押せない
  const [canOut, setCanOut] = useState(false)
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 _Kensakuymd・_strShisenm（表示したときの日付・施設名。表示する前は 0001/01/01）
  const [kensaku, setKensaku] = useState({ ymd: 10101, shisenm: '' })
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = layout.form.text
    // 現行 FormStart_Load：cmbInit
    apiGet<{ shisetu: string[] }>(`${API}/init`)
      .then((r) => setShisetuItems(r.shisetu))
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnHyouji_Click → read_supports */
  const hyouji = async () => {
    if (busy) return
    setBusy(true)
    try {
      const r = await apiGet<ReadResult>(`${API}/read?${new URLSearchParams({ ymd, shisetu }).toString()}`)
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      setKensaku({ ymd: Number(ymd.replace(/-/g, '')), shisenm: r.shisenm })
      if (r.none) say('サポートサービスは登録されていません', '検索結果')
      say('検索が完了しました', '検索結果')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnPrint・btnExcel・btnPdf_Click → outpt_Print（OutputKeibi2・output_Zaidan_Report） */
  const output = async (mode: Mode) => {
    if (busy) return
    if (syuturyoku === '') return say('出力様式を選択してください。', '出力エラー')
    setBusy(true)
    const kind = syuturyoku === '警備用' ? 'keibi' : 'zaidan'
    const body = { kind, rows, ymd: kensaku.ymd, shisenm: kensaku.shisenm, print: mode === 'print' }
    try {
      if (mode === 'excel') {
        await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, kind === 'keibi' ? 'SS日別警備用.xlsx' : `サポートサービス提供一覧${kensaku.ymd}.xlsx`)
        say('Excel出力が完了しました。', 'Excel出力')
      } else {
        await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
        // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
        if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
        else say('印刷が完了しました。', '印刷')
      }
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnCsv_Click → create_CSVkeibi・create_CSVzaidan */
  const csv = async () => {
    if (busy) return
    if (syuturyoku === '') return say('出力様式を選択してください。', '出力エラー')
    setBusy(true)
    const kind = syuturyoku === '警備用' ? 'keibi' : 'zaidan'
    try {
      await downloadFile(`${API}/csv`, { kind, rows, ymd: kensaku.ymd }, kind === 'keibi' ? 'CsvKeibi.csv' : 'CsvZaidan.csv')
      say(kind === 'keibi' ? '警備用CSV出力が完了しました' : '財団用CSV出力が完了しました', '出力')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnColose':
        return onClose()
      case 'btnHyouji':
        return void hyouji()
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
      case 'cmbShisetu':
        return { value: shisetu, items: shisetuItems.map((g) => ({ value: g, label: g })), onChange: (v) => v && setShisetu(v), noBlank: true }
      case 'cmbSyuturyoku':
        return {
          value: syuturyoku,
          items: SYUTURYOKU.map((g) => ({ value: g, label: g })),
          onChange: (v) => {
            setSyuturyoku(v)
            setCanOut(true)
          },
          onBlur: () => setCanOut(true),
        }
    }
    return undefined
  }

  const OUT = ['btnPrint', 'btnExcel', 'btnPdf', 'btnCsv']

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => (OUT.includes(n) && !canOut) || (busy && (n === 'btnHyouji' || OUT.includes(n)))}
        render={{
          // 現行 dtpTeKsday（提供および回収日）
          dtpTeKsday: <WinDate style={{ width: '100%', height: '100%' }} value={ymd} label="dtpTeKsday" onChange={(v) => setYmd(v)} />,
          dgvResult: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No041SsDay"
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
