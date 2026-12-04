// No.79 施設マスタ メンテナンス（現行 マスターメンテナンス/sstMst の frmMain。システム管理メニュー「施設マスタ」）
//
// 現行の流れ：
//   一覧（施設コード順）の「選択」→ 施設基本情報と休館情報が出る（施設コードは変更不可）→ 更新／削除／休館情報更新
//   一覧の最後の行「*」→ 入力欄が空になり、登録年月日・最終更新日は今日 → 新規登録（休館情報はすべて 0）
//   新規登録・更新・削除・休館情報更新は「施設コード：「xx」　の…を…します。よろしいですか？」の確認のあと実行し、結果を出す
//   休館情報は「<休館指定1>」「<休館指定2>」をチェックすると入力できる（チェックを外すと入力できなくなるが値は残る）。
//   「クリア」で休館日 0・週指定なし・曜日なし・適用開始日なし（0）に戻す
//   施設コード・郵便番号・電話番号・休館日は数字（郵便番号・電話番号はハイフンも）だけ
//   画面の「クリア」で入力欄を空にする、「閉じる」で終わる
// Web版で変えたところ（No.78 と同じ）：一覧は共通の KanriList（「選択」は行の Enter／ダブルクリック、「*」は「新規」ボタン）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { Pos } from '../../components/Pos'
import layout from '../../layouts/no079.json'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

const TITLE = '施設マスタ メンテナンス'
const API = '/master/no079'
const YOUBI = ['', '日', '月', '火', '水', '木', '金', '土']

const COLUMNS: KanriColumn[] = [
  { key: 'sisecd', caption: '施設コード', width: 100 },
  { key: 'sisenm', caption: '施設名称', width: 300 },
  { key: 'post', caption: '郵便番号', width: 100 },
  { key: 'addr1', caption: '住所', width: 600 },
  { key: 'tel', caption: '電話番号', width: 150 },
]

type Mode = 'none' | 'new' | 'edit'
interface Base {
  sisecd: string
  sisenm: string
  post: string
  addr1: string
  tel: string
  entymd: string // yyyy-MM-dd（date の入力欄）
  rewymd: string
}
/** 休館指定1つ分（n = 1 / 2） */
interface Kyukan {
  sitei: boolean // <休館指定n> のチェック
  kyubs1: string
  kyube1: string
  kyubs2: string
  kyube2: string
  kyubw: boolean[] // 第1〜5週
  kyubd1: number // 曜日（0 は空、1 日〜7 土）
  kyubd2: number
  tekib: string // yyyy-MM-dd、空は 0（現行の最大日付 2199/12/31 の表示）
}

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const toInput = (v: unknown) => {
  const n = Number(v ?? 0)
  if (!n) return ''
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const toNum = (v: string) => Number(v.replace(/-/g, '')) || 0
const str = (v: unknown) => (v === null || v === undefined ? '' : String(v))

const EMPTY_BASE: Base = { sisecd: '', sisenm: '', post: '', addr1: '', tel: '', entymd: today(), rewymd: today() }
const EMPTY_KYUKAN: Kyukan = { sitei: false, kyubs1: '0', kyube1: '0', kyubs2: '0', kyube2: '0', kyubw: [false, false, false, false, false], kyubd1: 0, kyubd2: 0, tekib: '' }

const kyukanOf = (r: KanriRow, n: 1 | 2): Kyukan => ({
  sitei: false,
  kyubs1: String(Number(r[`kyubs1${n}`] ?? 0)),
  kyube1: String(Number(r[`kyube1${n}`] ?? 0)),
  kyubs2: String(Number(r[`kyubs2${n}`] ?? 0)),
  kyube2: String(Number(r[`kyube2${n}`] ?? 0)),
  kyubw: [1, 2, 3, 4, 5].map((w) => Number(r[`kyubw${w}${n}`] ?? 0) !== 0),
  kyubd1: Number(r[`kyubd1${n}`] ?? 0),
  kyubd2: Number(r[`kyubd2${n}`] ?? 0),
  tekib: toInput(r[`tekib${n}`]),
})

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No079Shisetu({ onClose }: Props) {
  const [rows, setRows] = useState<KanriRow[]>([])
  const [mode, setMode] = useState<Mode>('none')
  const [base, setBase] = useState<Base>(EMPTY_BASE)
  const [k1, setK1] = useState<Kyukan>(EMPTY_KYUKAN)
  const [k2, setK2] = useState<Kyukan>(EMPTY_KYUKAN)
  const [confirm, setConfirm] = useState<{ message: string; run: () => Promise<void> } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  /** 現行 inputAreaClear：入力欄を空にして、ボタンを押せなくする */
  const clearInput = () => {
    setMode('none')
    setBase({ ...EMPTY_BASE, entymd: today(), rewymd: today() })
    setK1(EMPTY_KYUKAN)
    setK2(EMPTY_KYUKAN)
  }

  const load = useCallback(async () => {
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list`)
      setRows(r.rows)
    } catch (e) {
      setRows([])
      fail(e)
    }
    clearInput()
  }, [])

  useEffect(() => {
    document.title = TITLE
    void load()
  }, [load])

  const select = async (row: KanriRow) => {
    try {
      const r = await apiGet<{ row: KanriRow }>(`${API}/shisetu?sisecd=${encodeURIComponent(str(row.sisecd))}`)
      const x = r.row
      setBase({
        sisecd: str(x.sisecd), sisenm: str(x.sisenm), post: str(x.post), addr1: str(x.addr1), tel: str(x.tel),
        entymd: toInput(x.entymd), rewymd: toInput(x.rewymd),
      })
      setK1(kyukanOf(x, 1))
      setK2(kyukanOf(x, 2))
      setMode('edit')
    } catch {
      // 現行：読めなかったときは何も起きない
    }
  }

  const newRow = () => {
    clearInput()
    setMode('new')
  }

  const send = async (method: 'POST' | 'PUT' | 'DELETE', path: string, body: unknown, reload: boolean) => {
    try {
      const r = await apiSend<{ messages: Message[]; rewymd?: number }>(method, path, body)
      setMessages(r.messages)
      if (r.rewymd) setBase((b) => ({ ...b, rewymd: toInput(r.rewymd) }))
      if (reload) await load()
    } catch (e) {
      fail(e)
    }
  }

  const baseBody = () => ({ ...base, entymd: toNum(base.entymd), rewymd: toNum(base.rewymd) })
  const kyukanBody = () => {
    const b: Record<string, string | number> = { sisecd: base.sisecd }
    ;([
      [k1, 1],
      [k2, 2],
    ] as const).forEach(([k, n]) => {
      b[`kyubs1${n}`] = k.kyubs1
      b[`kyube1${n}`] = k.kyube1
      b[`kyubs2${n}`] = k.kyubs2
      b[`kyube2${n}`] = k.kyube2
      k.kyubw.forEach((w, i) => (b[`kyubw${i + 1}${n}`] = w ? 1 : 0))
      b[`kyubd1${n}`] = k.kyubd1
      b[`kyubd2${n}`] = k.kyubd2
      b[`tekib${n}`] = toNum(k.tekib)
    })
    return b
  }

  const ask = (what: string, run: () => Promise<void>) =>
    setConfirm({ message: `施設コード：「${base.sisecd}」　の${what}\n\nよろしいですか？`, run })

  // 数字だけ（minus＝ハイフンも）。現行 clsKey.KeyNum
  const num = (v: string, minus = false) => v.replace(minus ? /[^0-9-]/g : /[^0-9]/g, '')
  const setB = (k: keyof Base, v: string) => setBase({ ...base, [k]: v })

  const ro = mode === 'none'

  // 配置・文字・色は現行 frmMain.Designer.vb どおり（layouts/no079.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  // 休館情報の部品名：txtKkyubs{1|2}{n}・chkKkyubw{週}{n}・cmbKkyubd{1|2}{n}・dtpKtekib{n}・chkKsitei{n}（n は休館指定1・2）
  const kyukan = (name: string): [Kyukan, (k: Kyukan) => void, string] | null => {
    const m = /^(?:txt|chk|cmb|dtp)K(\w+?)(\d)$/.exec(name)
    if (!m) return null
    const n = m[2]
    return n === '1' ? [k1, setK1, m[1]] : n === '2' ? [k2, setK2, m[1]] : null
  }
  const BASE: Record<string, keyof Base> = { txtBsisecd: 'sisecd', txtBsisenm: 'sisenm', txtBpost: 'post', txtBaddr1: 'addr1', txtBtel: 'tel', dtpEntymd: 'entymd', dtpRewymd: 'rewymd' }
  const field = (c: DCtl): FieldBind | undefined => {
    const b = BASE[c.n]
    if (b) {
      if (c.t === 'DateTimePicker') return { value: base[b], onChange: (v) => setB(b, v), disabled: ro }
      const onChange = (v: string) => setB(b, b === 'post' || b === 'tel' ? num(v, true) : b === 'sisecd' ? num(v) : v)
      return { value: base[b], onChange, readOnly: b === 'sisecd' ? mode !== 'new' : ro, maxLength: { sisecd: 2, sisenm: 30, post: 10, addr1: 60, tel: 12 }[b as string] }
    }
    const kk = kyukan(c.n)
    if (!kk) return undefined
    const [k, set, key] = kk
    const can = mode === 'edit' && k.sitei
    if (key === 'sitei') return { checked: k.sitei, onCheck: (v) => set({ ...k, sitei: v }), disabled: mode !== 'edit' }
    const w = /^kyubw(\d)$/.exec(key)
    if (w) {
      const i = Number(w[1]) - 1
      return { checked: k.kyubw[i], onCheck: (v) => set({ ...k, kyubw: k.kyubw.map((x, j) => (j === i ? v : x)) }), disabled: !can }
    }
    if (key === 'kyubd1' || key === 'kyubd2') {
      return { value: String(k[key]), onChange: (v) => set({ ...k, [key]: Number(v) }), items: YOUBI.map((y, i) => ({ value: String(i), label: y })), noBlank: true, disabled: !can }
    }
    if (key === 'tekib') return { value: k.tekib, onChange: (v) => set({ ...k, tekib: v }), disabled: !can }
    if (key === 'kyubs1' || key === 'kyube1' || key === 'kyubs2' || key === 'kyube2') {
      return { value: k[key], onChange: (v) => set({ ...k, [key]: num(v) }), readOnly: !can, maxLength: 10, align: 'right' }
    }
    return undefined
  }
  const onButton = (n: string) => {
    if (n === 'btnClose') onClose()
    else if (n === 'btnClear') clearInput()
    else if (n === 'btnBaddnew') ask('施設基本情報を新規登録します。', () => send('POST', `${API}/shisetu`, baseBody(), true))
    else if (n === 'btnBupdate') ask('施設基本情報を更新します。', () => send('PUT', `${API}/shisetu`, baseBody(), true))
    else if (n === 'btnBdelete') ask('施設基本情報を削除します。', () => send('DELETE', `${API}/shisetu`, { sisecd: base.sisecd }, true))
    else if (n === 'btnKupdate') ask('休館情報を更新します。', () => send('PUT', `${API}/kyukan`, kyukanBody(), false))
    else if (n === 'btnKclear1') setK1({ ...EMPTY_KYUKAN, sitei: k1.sitei })
    else if (n === 'btnKclear2') setK2({ ...EMPTY_KYUKAN, sitei: k2.sitei })
  }
  const disabled = (n: string) => {
    if (n === 'btnBaddnew') return mode !== 'new'
    if (n === 'btnBupdate' || n === 'btnBdelete' || n === 'btnKupdate') return mode !== 'edit'
    if (n === 'btnKclear1') return !(mode === 'edit' && k1.sitei)
    if (n === 'btnKclear2') return !(mode === 'edit' && k2.sitei)
    return false
  }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        render={{
          dgvList: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => str(r.sisecd)}
              storageKey="No079Shisetu"
              startEmpty={false}
              hideToolbar
              onOpen={(r) => void select(r)}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      >
        {/* 現行は一覧の最後の行「*」。Web 版はボタン（一覧の左上の空き） */}
        <Pos x={15} y={56} w={80} h={24}>
          <Button size="sm" variant="light" onClick={newRow} title="現行の一覧の最後の行「*」">
            ＊ 新規
          </Button>
        </Pos>
      </DesignerForm>
      <ConfirmDialog
        title={TITLE}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (yes && run) void run()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
