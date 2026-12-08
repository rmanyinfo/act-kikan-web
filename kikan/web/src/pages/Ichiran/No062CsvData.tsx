// No.62 データ抽出（CSV出力）（現行 Act.CsvData の ActCsvData「項目指定データ抽出」。汎用フォーム FormHanyo）
//
// 現行のまま再現したもの：
//   ・画面の並び・大きさは現行の Designer.vb のまま（layouts/no062.json）
//   ・チェック（約 440 個）の連動・使える／使えないは、現行のコードを機械的に写した No062CsvDataForm.ts で動かす
//     （チェックを変えたときだけ CheckedChanged が動き、そこで別のチェックが変わると、またその CheckedChanged が動く。現行の WinForms と同じ）
//   ・「CSV」：現行 btnCSV_Click と同じ順で出力を選ぶ（メモ → その他 → 利用終了日（顧客／詳細／サポ見積／請求入金）→ 使用日 → 顧客のみ）。
//     CSV の中身はサーバーで現行のコードを写したもので作る。ファイル名も現行の SaveFileDialog の最初の名前
//   ・0 件は「出力できるデータが0件です。」「ファイル出力できませんでした」を続けて出す（現行どおり）
//   ・「初期化」：日付を今日に、コンボ（業種・使用施設）を空に、ラジオを最初に戻して全部のチェックを外す（予約段階は現行どおり空にならない）
// 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
import { useEffect, useState } from 'react'
import { ApiError, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no062.json'
import { downloadFile } from '../../lib/download'
import { Form062, initialState, type FormState } from './No062CsvDataForm'

const TITLE = '項目指定データ抽出'
const API = '/ichiran/no062'
const layout = layoutJson as DLayout

const pad = (n: number) => String(n).padStart(2, '0')
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

/** 現行 SettingComboBox */
const COMBO: Record<string, string[]> = {
  cmbGyosyu: ['すべて', '一般', '財団のみ'],
  cmbShisetu: [
    'すべて',
    '大ホール',
    '中ホール',
    '音楽工房ホール',
    'コングレスセンター',
    '展示イベントホール',
    '研修交流センター',
    '大中ホール',
    'ホール系',
    '会議室（コン研）',
    '会議室（研修のみ）',
    '音楽セミナー室',
    '大中コン展研',
    '屋外施設',
    '市民ロビー',
  ],
  cmbDankai: ['すべて', '引合い', '計画書到着待', '申込書到着待', '本予約', 'イベント済', '取消済', 'キャンセル待ち', '点検', 'その他', '弾込', '見積のみ', '本予約/イベ済', '引合～イベ済'],
}

const DATES = ['dtpKikansiteiStrt', 'dtpKikansiteiEnd', 'dtpSiyoubStart', 'dtpSiyoubEnd', 'dtpTaisyobiStart', 'dtpTaisyobiEnd']

/** 現行 btnCSV_Click の分かれ方（どの ○○CSV_OutPut か。何もしないときは null） */
function modeOf(f: Form062): string | null {
  if (f.chk('chkMemo01対象日付')) return 'Memo'
  if (f.chk('chkSono01使用日')) return 'Sono'
  if (f.chk('chkCyu01利用終了日')) {
    if (f.en('chkSyoKihon') && f.en('chkSup') && f.en('chkSei')) return 'K'
    if (f.en('chkSyoKihon')) return 'SK'
    if (f.en('chkSup')) return 'SMK'
    if (f.en('chkSei')) return 'SNK'
    return null
  }
  if (f.chk('chkCyu01使用日')) return 'Siyo'
  return 'Kok'
}

/** 動かしたあとの状態と、DefSet で今日にした日付 */
function run(s: FormState, fn: (f: Form062) => void): FormState {
  const f = new Form062(s)
  fn(f)
  return f.s
}

/** 現行 ActCsvData_Shown・btnCLR_Click：DefSet → AllChkOFF → AllClear */
function reset(s: FormState): FormState {
  return run(s, (f) => {
    f.DefSet()
    f.AllChkOFF()
    f.AllClear()
  })
}

export default function No062CsvData({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])

  // 現行 ActCsvData_Load：lblAlert を隠す。Shown：DefSet・AllChkOFF・AllClear
  const [st, setSt] = useState<FormState>(() => reset(initialState()))
  const [dates, setDates] = useState<Record<string, string>>(() => Object.fromEntries(DATES.map((n) => [n, today()])))
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = TITLE
  }, [])

  /** 連動を動かして、DefSet で今日にした日付も直す */
  const apply = (fn: (f: Form062) => void) => {
    const next = run(st, fn)
    if (next.today.length > 0) setDates((d) => ({ ...d, ...Object.fromEntries(next.today.map((n) => [n, today()])) }))
    setSt({ ...next, today: [] })
  }

  /** 現行 btnCSV_Click */
  const csv = async () => {
    if (busy) return
    const mode = modeOf(new Form062(st))
    if (mode === null) return
    setBusy(true)
    try {
      const name = await downloadFile(`${API}/csv`, { mode, c: st.c, t: st.t, d: dates }, `${TITLE}.csv`)
      setMessages((m) => [...m, { title: TITLE, message: `CSVファイルを出力しました\r\nファイルパス:${name}` }])
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnCSV':
        return void csv()
      case 'btnCLR':
        setDates(Object.fromEntries(DATES.map((d) => [d, today()])))
        return setSt({ ...reset(st), today: [] })
      case 'btnClose':
        return onClose()
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    const disabled = busy || st.e[c.n] === false
    if (c.t === 'CheckBox' || c.t === 'RadioButton')
      return { checked: st.c[c.n] === true, disabled, onCheck: (v) => apply((f) => f.setChecked(c.n, c.t === 'RadioButton' ? true : v)) }
    if (c.t === 'ComboBox')
      return { value: st.t[c.n] ?? '', disabled, items: (COMBO[c.n] ?? []).map((v) => ({ value: v, label: v })), onChange: (v) => apply((f) => f.setText(c.n, v)) }
    if (c.t === 'DateTimePicker') return { value: dates[c.n] ?? '', type: 'date', disabled, onChange: (v) => v && setDates((d) => ({ ...d, [c.n]: v })) }
    if (c.t === 'ProgressBar') return { value: '0' }
    return undefined
  }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => busy && (n === 'btnCSV' || n === 'btnCLR')}
        // 現行：CSV を作っている間だけ「データ抽出中・・・」
        show={{ lblAlert: busy }}
      />
      {/* 現行 FormHanyo のステータスバー */}
      <div className="win-status" style={{ width: layout.form.w, height: 22 }}>
        <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user?.loginName ?? ''}</span>
      </div>
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
