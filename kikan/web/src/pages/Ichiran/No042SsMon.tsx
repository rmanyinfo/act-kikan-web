// No.42 提携企業別月間集計（現行 基幹システム/Act.SS.Mon の FormSSMon「サポートサービス提携企業別月間集計」）
//
// 現行のまま再現したもの：
//   ・開くと対象月は今月、「利用終了日」、業種「すべて」、提携企業名「すべて」
//   ・「表示」で対象月（1〜31 日）のサポートを一覧に出す（利用終了日か提供日で選ぶ。計算はサーバー）。
//     0 件は「サポートサービスは登録されていません」のあと「検索が完了しました。」
//   ・「提携企業別明細出力」「提携企業別集計出力」は、出力の様式（プリンタ・Excel・PDF）を選ぶ小さい画面（現行 PrintDataForm）を開く。
//     明細は提携企業名が「すべて」なら企業ごとに改ページ、選んでいればその企業だけ。中身は一覧（並べ替える前の順）から作る。
//     見出しの業種・提携企業名は出力したときのコンボ、明細の指定年月は表示したときの月、集計の指定年月は出力したときの対象月（現行どおり）
//   ・「クリア」で最初の状態に戻す
// 2026-12-04 古屋さん依頼「サポート：No.42 提携企業別月間集計」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layoutJson from '../../layouts/no042.json'
import printLayoutJson from '../../layouts/no042print.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

const API = '/ichiran/no042'
const layout = layoutJson as DLayout
const printLayout = printLayoutJson as DLayout

/** 現行 cmbGyosyuInit */
const GYOSYU = ['すべて', '一般', '財団']

const C = 'center' as const
const R = 'right' as const
/** 現行 dgvResultInit（CD・手数料・提供施設は隠す。幅・寄せは現行どおり） */
const COLUMNS: KanriColumn[] = [
  { key: '提携企業', caption: '提携企業', width: 150, align: C },
  { key: '発注No', caption: '発注No', width: 100, align: C },
  { key: '発注日', caption: '発注日', width: 100, align: C },
  { key: '提供日', caption: '提供日', width: 100, align: C },
  { key: '時刻', caption: '時刻', width: 65, align: C },
  { key: '団体名', caption: '団体名', width: 200, align: C },
  { key: '担当者名', caption: '担当者名', width: 100, align: C },
  { key: 'サービス名', caption: 'サービス名', width: 150 },
  { key: '単価', caption: '単価', width: 100, align: R },
  { key: '数量', caption: '数量', width: 65, align: R },
  { key: '金額', caption: '金額', width: 120, align: R },
  { key: '提供場所', caption: '提供場所', width: 200, align: C },
  { key: '備考', caption: '備考', width: 300 },
  { key: '利用終了日', caption: '利用終了日', width: 110, align: C },
]

const thisMonth = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

interface ReadResult {
  rows: KanriRow[]
  none: boolean
  lbDetakensu: string
  lbHacysu: string
  lbServgk: string
}

type PrtName = '月別' | '集計'

export default function No042SsMon({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: layout.form.text, message: String(e) }])])
  const say = (message: string, title: string) => setMessages((m) => [...m, { title, message }])

  const [tkigyoItems, setTkigyoItems] = useState<string[]>(['すべて'])
  const [tkigyo, setTkigyo] = useState('すべて')
  const [gyosyu, setGyosyu] = useState('すべて')
  const [ym, setYm] = useState(thisMonth)
  const [tekikyo, setTekikyo] = useState(false)
  const [rows, setRows] = useState<KanriRow[]>([])
  const [labels, setLabels] = useState<Record<string, string>>({})
  // 現行 _intSiteym（表示したときの対象月。明細の見出し）
  const [siteym, setSiteym] = useState(0)
  const [busy, setBusy] = useState(false)
  // 現行 PrintDataForm（null は閉じている）
  const [prt, setPrt] = useState<PrtName | null>(null)
  const [mode, setMode] = useState<'print' | 'excel' | 'pdf'>('print')
  // 表の作り直し（クリア・表示で並べ替えを戻す）
  const [listKey, setListKey] = useState(0)

  useEffect(() => {
    document.title = layout.form.text
    // 現行 FormSSMon_Load：cmbTkigyoInit
    apiGet<{ tkigyo: string[] }>(`${API}/init`)
      .then((r) => setTkigyoItems(r.tkigyo))
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 btnHyouji_Click → read_support */
  const hyouji = async () => {
    if (busy) return
    setBusy(true)
    const target = ym.replace('-', '')
    try {
      const r = await apiGet<ReadResult>(`${API}/read?${new URLSearchParams({ ym: target, tekikyo: tekikyo ? '1' : '0', gyosyu: String(GYOSYU.indexOf(gyosyu)) }).toString()}`)
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      setListKey((k) => k + 1)
      setLabels({ lbDetakensu: r.lbDetakensu, lbHacysu: r.lbHacysu, lbServgk: r.lbServgk })
      setSiteym(Number(target))
      if (r.none) say('サポートサービスは登録されていません', '検索結果')
      say('検索が完了しました。', '検索結果')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnClear_Click */
  const clear = () => {
    setTekikyo(false)
    setYm(thisMonth())
    setTkigyo('すべて')
    setGyosyu('すべて')
    setRows([])
    setListKey((k) => k + 1)
    setLabels({})
  }

  /** 現行 PrintDataForm の「印刷」→ OutputTukiAll・OutputTukiBet・OutputTkigyoBet */
  const print = async () => {
    if (busy || prt === null) return
    setBusy(true)
    const kind = prt === '月別' ? 'meisai' : 'syukei'
    const name = prt === '月別' ? '提携企業別明細集計' : '提携企業別月間実績集計'
    const body = { kind, rows, tkigyo, gyosyu, siteym, dtp: ym }
    const done = prt === '月別' ? '提携企業別明細出力が完了しました' : '提携企業別集計出力が完了しました'
    try {
      if (mode === 'excel') await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${name}.xlsx`)
      else await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
      setPrt(null)
      // PDF はブラウザの印刷で「PDFに保存」（2026-12-01 古屋さん決定）
      if (mode === 'pdf') say('印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。', 'PDF書出')
      else say(done, '出力')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  const openPrint = (p: PrtName) => {
    setMode('print')
    setPrt(p)
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnHyouji':
        return void hyouji()
      case 'btnClear':
        return clear()
      case 'btnMeisai':
        return openPrint('月別')
      case 'btnSyukei':
        return openPrint('集計')
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'rbRiyo':
        return { checked: !tekikyo, onCheck: (v) => v && setTekikyo(false) }
      case 'rbTekikyo':
        return { checked: tekikyo, onCheck: (v) => v && setTekikyo(true) }
      case 'cmbGyosyu':
        return { value: gyosyu, items: GYOSYU.map((g) => ({ value: g, label: g })), onChange: (v) => v && setGyosyu(v), noBlank: true }
      case 'cmbTkigyo':
        return { value: tkigyo, items: tkigyoItems.map((g) => ({ value: g, label: g })), onChange: (v) => v && setTkigyo(v), noBlank: true }
    }
    return undefined
  }

  const PRINT_RB: Record<string, 'print' | 'excel' | 'pdf'> = { rdbPrinta: 'print', rdbExcel: 'excel', rdbPdf: 'pdf' }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => busy && ['btnHyouji', 'btnMeisai', 'btnSyukei', 'btnClear'].includes(n)}
        text={(c) => labels[c.n]}
        render={{
          // 現行 dtpKensaku（「yyyy年MM月」の形の日付）
          dtpKensaku: <input type="month" className="win-input" style={{ width: '100%', height: '100%' }} value={ym} aria-label="dtpKensaku" onChange={(e) => e.target.value && setYm(e.target.value)} />,
          dgvResult: (
            <KanriList
              key={listKey}
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No042SsMon"
              startEmpty={false}
              hideToolbar
              // 現行 RowHeadersVisible = False
              noRowNum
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
      {/* 現行 PrintDataForm（題名は「月別印刷」「集計印刷」） */}
      <WinDialog show={prt !== null} layout={printLayout} title={`${prt ?? ''}印刷`} onHide={() => setPrt(null)}>
        <DesignerForm
          layout={printLayout}
          field={(c) => (PRINT_RB[c.n] ? { checked: mode === PRINT_RB[c.n], onCheck: () => setMode(PRINT_RB[c.n]) } : undefined)}
          text={(c) => (c.n === 'lbHyodai' ? (prt ?? '') : undefined)}
          disabled={(n) => busy && n === 'btnPrint'}
          onButton={(n) => (n === 'btnPrint' ? void print() : n === 'btnClose' ? setPrt(null) : undefined)}
        />
      </WinDialog>
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
