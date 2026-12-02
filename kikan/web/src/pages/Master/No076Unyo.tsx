// No.76 運用条件マスタ メンテナンス（現行 マスターメンテナンス/unyoJknMst の frmMain。システム管理メニュー「運用条件マスタ」）
//
// 現行のまま再現したもの：
//   ・運用基本情報（市長名・管理者・代表者・連絡者・住所・TEL・FAX）、振込情報（口座1・2）、予約基本情報
//     （催事規模別受付開始時期 6つ、部屋形態別使用時間 3つ＝形態と午前・午後・夜間の開始/終了の時・分、複合利用料金率1・2）、
//     消費税情報（現行税率・消費税1〜4の税率と適用年月日）、備考・登録年月日・処理日・最終更新日
//   ・何か変えると「更新」が押せて文字がマゼンタになる。押すと確認なしで更新し「表示データを更新しました。」
//     （失敗は「表示データの更新失敗しました。」）。最終更新日は今日になり、「更新」は押せなくなる
//   ・コンボの値：口座種別・受付開始年/月は何番目か（未選択は -1）、催事規模・部屋形態は何番目＋1、時刻は 時×100＋分
//   ・日付が 0 のときは 2199/12/31 と出し、そのまま書く
// Web版で変えたところ：連絡者名カナ（renkn）は、現行は読み込んでいなかった（空のまま出て、更新すると空で上書き）。
//   Web版は読み込んで出す（確認事項 8）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { keyOf, type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no076.json'

const TITLE = '運用条件マスタ メンテナンス'
const API = '/master/no076'
const KOUZSY = ['0 普通', '1 当座']
const SAIJI = ['1 大規模', '2 中規模', '3 小規模', '4 極小規模', '5 その他']
const KEICD = ['1 ホール系', '2 会議室系', '3 その他']
const HOURS = Array.from({ length: 24 }, (_, i) => String(i))
const MINUTES = Array.from({ length: 60 }, (_, i) => String(i).padStart(2, '0'))
const NENS = Array.from({ length: 11 }, (_, i) => String(i))
const TUKIS = Array.from({ length: 13 }, (_, i) => String(i))

type Row = Record<string, unknown>
type Values = Record<string, string>
const str = (v: unknown) => (v === null || v === undefined ? '' : String(v))
const num = (v: unknown) => Math.trunc(Number(v ?? 0)) || 0
const toInput = (v: unknown) => {
  const n = num(v)
  if (n <= 0) return '2199-12-31'
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}

const TEXTS = ['sichkj', 'sichkn', 'zaikj', 'zaikn', 'rijikj', 'rijikn', 'renkj', 'renkn', 'zapost', 'zaaddr', 'zaitel', 'zaifax',
  'kinnm1', 'sitenm1', 'kouzno1', 'kouzkj1', 'kouzkn1', 'kinnm2', 'sitenm2', 'kouzno2', 'kouzkj2', 'kouzkn2', 'hukugo1', 'hukugo2', 'zei1', 'zei2', 'zei3', 'zei4', 'biko']
const DATES = ['tekib1', 'tekib2', 'tekib3', 'tekib4', 'entymd', 'syorib', 'rewymd']
const TIMES = ['asta', 'aend', 'psta', 'pend', 'nsta', 'nend']

/** 読んだ行 → 画面の値（コンボは「何番目」） */
const toValues = (r: Row): Values => {
  const v: Values = {}
  for (const k of TEXTS) v[k] = str(r[k])
  for (const k of DATES) v[k] = toInput(r[k])
  v.syhzei = (Number(r.syhzei ?? 0) || 0).toFixed(2) // 現行 ToString("0.00")
  v.kouzsy1 = String(num(r.kouzsy1))
  v.kouzsy2 = String(num(r.kouzsy2))
  for (const n of [1, 2, 3, 4, 5, 6]) {
    v[`saiji${n}`] = String(num(r[`saiji${n}`]) - 1)
    v[`stanen${n}`] = String(num(r[`stanen${n}`]))
    v[`statuk${n}`] = String(num(r[`statuk${n}`]))
  }
  for (const n of [1, 2, 3]) {
    v[`keicd${n}`] = String(num(r[`keicd${n}`]) - 1)
    for (const t of TIMES) {
      const x = String(num(r[`${t}${n}`])).padStart(4, '0') // 現行 OtoT
      v[`${t}${n}H`] = String(Number(x.substring(0, 2)))
      v[`${t}${n}M`] = String(Number(x.substring(2, 4)))
    }
  }
  return v
}

/** 画面の値 → 現行が SQL に入れていた値 */
const toBody = (v: Values): Values => {
  const out: Values = {}
  for (const k of TEXTS) out[k] = v[k]
  for (const k of DATES) out[k] = String(Number(v[k].replace(/-/g, '')) || 0)
  out.syhzei = v.syhzei
  out.kouzsy1 = v.kouzsy1
  out.kouzsy2 = v.kouzsy2
  for (const n of [1, 2, 3, 4, 5, 6]) {
    out[`saiji${n}`] = String(Number(v[`saiji${n}`]) + 1)
    out[`stanen${n}`] = v[`stanen${n}`]
    out[`statuk${n}`] = v[`statuk${n}`]
  }
  for (const n of [1, 2, 3]) {
    out[`keicd${n}`] = String(Number(v[`keicd${n}`]) + 1)
    for (const t of TIMES) out[`${t}${n}`] = String(Number(v[`${t}${n}H`]) * 100 + Number(v[`${t}${n}M`]))
  }
  return out
}

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No076Unyo({ onClose }: Props) {
  const [recno, setRecno] = useState('')
  const [dayymd, setDayymd] = useState('')
  const [v, setV] = useState<Values | null>(null)
  const [dirty, setDirty] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])

  useEffect(() => {
    document.title = TITLE
    apiGet<{ row: Row | null }>(API)
      .then((r) => {
        if (!r.row) return
        setRecno(str(r.row.recno))
        setDayymd(str(r.row.dayymd))
        setV(toValues(r.row))
      })
      .catch((e) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }]))
  }, [])

  const set = (k: string, val: string) => {
    if (!v) return
    setV({ ...v, [k]: val })
    setDirty(true)
  }

  const update = async () => {
    if (!v) return
    try {
      const r = await apiSend<{ messages: Message[]; rewymd: number }>('PUT', API, { recno: Number(recno), values: toBody(v) })
      setV({ ...v, rewymd: toInput(r.rewymd) })
      setDirty(false)
      setMessages(r.messages)
    } catch (e) {
      setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
    }
  }

  if (!v) {
    return (
      <div className="p-3">
        <MessageDialog messages={messages} onClose={setMessages} />
      </div>
    )
  }

  // 配置・文字・色は現行 frmMain.Designer.vb どおり（layouts/no076.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const items = (k: string): FieldBind['items'] | undefined => {
    const list = (a: string[]) => [{ value: '-1', label: '' }, ...a.map((label, i) => ({ value: String(i), label }))]
    if (/^kouzsy/.test(k)) return list(KOUZSY)
    if (/^saiji/.test(k)) return list(SAIJI)
    if (/^keicd/.test(k)) return list(KEICD)
    if (/^stanen/.test(k)) return list(NENS)
    if (/^statuk/.test(k)) return list(TUKIS)
    if (/H$/.test(k)) return list(HOURS)
    if (/M$/.test(k)) return list(MINUTES)
    return undefined
  }
  const field = (c: DCtl): FieldBind | undefined => {
    // 現行も見えない欄（レコード№・日次処理日）
    if (c.n === 'txtRecno') return { value: recno }
    if (c.n === 'txtDayymd') return { value: dayymd }
    const k = keyOf(c.n, v)
    if (!k) return undefined
    if (c.t === 'ComboBox') return { value: v[k], onChange: (x) => set(k, x), items: items(k), noBlank: true }
    if (c.t === 'DateTimePicker') return { value: v[k], onChange: (x) => x && set(k, x) }
    return { value: v[k], onChange: (x) => set(k, x) }
  }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={(n) => (n === 'btnUpdate' ? void update() : n === 'btnClose' ? onClose() : undefined)}
        disabled={(n) => (n === 'btnUpdate' ? !dirty : false)}
        buttonClass={(n) => (n === 'btnUpdate' && dirty ? 'win-magenta' : undefined)}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
