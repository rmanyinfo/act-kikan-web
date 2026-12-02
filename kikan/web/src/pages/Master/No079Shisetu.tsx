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
import MessageDialog from '../../components/MessageDialog'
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

export default function No079Shisetu({ user, onClose }: Props) {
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

  const kyukanBox = (n: 1 | 2, k: Kyukan, set: (k: Kyukan) => void) => {
    const can = mode === 'edit' && k.sitei
    const t = (key: 'kyubs1' | 'kyube1' | 'kyubs2' | 'kyube2') => (
      <input className="win-input text-end" style={{ width: 80, height: 24 }} maxLength={10} value={k[key]} readOnly={!can} onChange={(e) => set({ ...k, [key]: num(e.target.value) })} />
    )
    const youbi = (key: 'kyubd1' | 'kyubd2') => (
      <select className="win-input" style={{ width: 70, height: 24 }} value={k[key]} disabled={!can} onChange={(e) => set({ ...k, [key]: Number(e.target.value) })}>
        {YOUBI.map((y, i) => (
          <option key={i} value={i}>
            {y}
          </option>
        ))}
      </select>
    )
    return (
      <fieldset className="border rounded px-3 pb-2" style={{ width: 560 }}>
        <legend className="float-none w-auto px-1 fs-6 mb-0">
          <label className="win-radio">
            <input type="checkbox" checked={k.sitei} disabled={mode !== 'edit'} onChange={(e) => set({ ...k, sitei: e.target.checked })} />
            {`<休館指定${n}>`}
          </label>
        </legend>
        <div className="d-flex align-items-center gap-2 mb-1">
          <span style={{ width: 120 }}>休館日{n}</span>
          {t('kyubs1')} ～ {t('kyube1')}
          <span className="ms-3" />
          {t('kyubs2')} ～ {t('kyube2')}
        </div>
        <div className="d-flex align-items-center gap-3 mb-1">
          <span style={{ width: 112 }}>休館週指定{n}</span>
          {k.kyubw.map((w, i) => (
            <label key={i} className="win-radio">
              <input
                type="checkbox"
                checked={w}
                disabled={!can}
                onChange={(e) => set({ ...k, kyubw: k.kyubw.map((x, j) => (j === i ? e.target.checked : x)) })}
              />
              第{i + 1}週
            </label>
          ))}
        </div>
        <div className="d-flex align-items-center gap-2 mb-1">
          <span style={{ width: 120 }}>休館曜日指定{n}</span>
          {youbi('kyubd1')}
          {youbi('kyubd2')}
        </div>
        <div className="d-flex align-items-center gap-2">
          <span style={{ width: 120 }}>休館日{n}適用開始日</span>
          <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={k.tekib} disabled={!can} onChange={(e) => set({ ...k, tekib: e.target.value })} />
          <Button size="sm" className="ms-auto" style={{ background: '#646464', color: '#fff', border: 'none' }} disabled={!can} onClick={() => set({ ...EMPTY_KYUKAN, sitei: k.sitei })}>
            クリア
          </Button>
        </div>
      </fieldset>
    )
  }

  const ro = mode === 'none'

  return (
    <div className="p-3" style={{ maxWidth: 1600, background: 'tan', minHeight: 861 }}>
      <div className="d-flex align-items-start mb-3">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button className="me-2" style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={clearInput}>
          クリア
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex mb-1">
        <Button size="sm" variant="light" className="border" onClick={newRow} title="現行の一覧の最後の行「*」">
          ＊ 新規
        </Button>
      </div>
      <KanriList
        columns={COLUMNS}
        rows={rows}
        rowKey={(r) => str(r.sisecd)}
        storageKey="No079Shisetu"
        startEmpty={false}
        onOpen={(r) => void select(r)}
        onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
        height={360}
      />

      <fieldset className="border rounded px-3 pb-2 mt-3" style={{ background: 'tan' }}>
        <legend className="float-none w-auto px-1 fs-6 mb-0">施設基本情報</legend>
        <div className="d-flex align-items-center gap-2 mb-2 flex-wrap">
          <span>施設コード</span>
          <input className="win-input" style={{ width: 60, height: 24 }} maxLength={2} value={base.sisecd} readOnly={mode !== 'new'} onChange={(e) => setB('sisecd', num(e.target.value))} />
          <span className="ms-4">施設名称</span>
          <input className="win-input" style={{ width: 420, height: 24 }} maxLength={30} value={base.sisenm} readOnly={ro} onChange={(e) => setB('sisenm', e.target.value)} />
          <span className="ms-auto" />
          <Button size="sm" variant="light" className="border" disabled={mode !== 'new'} onClick={() => ask('施設基本情報を新規登録します。', () => send('POST', `${API}/shisetu`, baseBody(), true))}>
            新規登録
          </Button>
          <Button size="sm" variant="light" className="border" disabled={mode !== 'edit'} onClick={() => ask('施設基本情報を更新します。', () => send('PUT', `${API}/shisetu`, baseBody(), true))}>
            更新
          </Button>
          <Button
            size="sm"
            style={{ background: '#646464', color: '#fff', border: 'none' }}
            disabled={mode !== 'edit'}
            onClick={() => ask('施設基本情報を削除します。', () => send('DELETE', `${API}/shisetu`, { sisecd: base.sisecd }, true))}
          >
            削除
          </Button>
        </div>
        <div className="d-flex align-items-center gap-2 flex-wrap">
          <span>郵便番号</span>
          <input className="win-input" style={{ width: 100, height: 24 }} maxLength={10} value={base.post} readOnly={ro} onChange={(e) => setB('post', num(e.target.value, true))} />
          <span className="ms-4">住　　所</span>
          <input className="win-input" style={{ width: 640, height: 24 }} maxLength={60} value={base.addr1} readOnly={ro} onChange={(e) => setB('addr1', e.target.value)} />
          <span className="ms-4">電話番号</span>
          <input className="win-input" style={{ width: 140, height: 24 }} maxLength={12} value={base.tel} readOnly={ro} onChange={(e) => setB('tel', num(e.target.value, true))} />
        </div>
      </fieldset>

      <div className="d-flex gap-3 mt-3 align-items-start">
        <fieldset className="border rounded px-3 pb-2 flex-grow-1">
          <legend className="float-none w-auto px-1 fs-6 mb-0">休館情報</legend>
          <div className="d-flex gap-3 flex-wrap align-items-end">
            {kyukanBox(1, k1, setK1)}
            {kyukanBox(2, k2, setK2)}
            <Button
              size="sm"
              variant="light"
              className="border"
              disabled={mode !== 'edit'}
              onClick={() => ask('休館情報を更新します。', () => send('PUT', `${API}/kyukan`, kyukanBody(), false))}
            >
              休館情報更新
            </Button>
          </div>
        </fieldset>
        <div>
          <div className="d-flex align-items-center gap-2 mb-2">
            <span style={{ width: 80 }}>登録年月日</span>
            <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={base.entymd} disabled={ro} onChange={(e) => setB('entymd', e.target.value)} />
          </div>
          <div className="d-flex align-items-center gap-2">
            <span style={{ width: 80 }}>最終更新日</span>
            <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={base.rewymd} disabled={ro} onChange={(e) => setB('rewymd', e.target.value)} />
          </div>
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.79</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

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
