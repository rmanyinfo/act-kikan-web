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
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'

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

export default function No076Unyo({ user, onClose }: Props) {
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

  const txt = (label: string, k: string, max: number, width: number, suffix?: string) => (
    <div className="d-flex align-items-center gap-2 mb-1">
      <span style={{ width: 110 }}>{label}</span>
      <input className="win-input" style={{ width, height: 24 }} maxLength={max} value={v[k]} onChange={(e) => set(k, e.target.value)} />
      {suffix && <span>{suffix}</span>}
    </div>
  )
  const sel = (k: string, items: string[], width = 80) => (
    <select className="win-input" style={{ width, height: 24 }} value={v[k]} onChange={(e) => set(k, e.target.value)}>
      <option value="-1" />
      {items.map((t, i) => (
        <option key={i} value={i}>
          {t}
        </option>
      ))}
    </select>
  )
  const date = (k: string, width = 150) => (
    <input type="date" className="win-input" style={{ width, height: 24 }} value={v[k]} onChange={(e) => e.target.value && set(k, e.target.value)} />
  )
  const time = (n: number, t: string) => (
    <span className="d-inline-flex align-items-center gap-1">
      {sel(`${t}${n}H`, HOURS, 52)}:{sel(`${t}${n}M`, MINUTES, 52)}
    </span>
  )

  return (
    <div className="p-3" style={{ maxWidth: 1584, background: 'tan', minHeight: 861 }}>
      <div className="d-flex align-items-start mb-3">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button variant="light" className="border me-2" style={{ width: 88, height: 47, fontSize: 12, color: dirty ? 'magenta' : undefined }} disabled={!dirty} onClick={() => void update()}>
          更新
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex flex-wrap gap-3">
        <fieldset className="border rounded px-3 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">運用基本情報</legend>
          {txt('市長名', 'sichkj', 20, 240)}
          {txt('市長名カナ', 'sichkn', 80, 400)}
          {txt('管理者 漢字', 'zaikj', 40, 400)}
          {txt('管理者 カナ', 'zaikn', 60, 400)}
          {txt('代表者漢字', 'rijikj', 20, 240)}
          {txt('代表者カナ', 'rijikn', 40, 320)}
          {txt('連絡者名漢字', 'renkj', 20, 240)}
          {txt('連絡者名カナ', 'renkn', 40, 320)}
          {txt('〒', 'zapost', 10, 110)}
          {txt('住所', 'zaaddr', 60, 400)}
          {txt('TEL', 'zaitel', 12, 140)}
          {txt('FAX', 'zaifax', 12, 140)}
        </fieldset>

        <fieldset className="border rounded px-3 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">振込情報</legend>
          {[1, 2].map((n) => (
            <div key={n} className="mb-2">
              <div className="fw-bold">口座{n}</div>
              {txt('金融機関', `kinnm${n}`, 20, 240)}
              {txt('支店名', `sitenm${n}`, 30, 300)}
              <div className="d-flex align-items-center gap-2 mb-1">
                <span style={{ width: 110 }}>口座種別</span>
                {sel(`kouzsy${n}`, KOUZSY, 100)}
              </div>
              {txt('口座番号', `kouzno${n}`, 10, 120)}
              {txt('口座名義漢字', `kouzkj${n}`, 40, 320)}
              {txt('口座名義カナ', `kouzkn${n}`, 60, 360)}
            </div>
          ))}
        </fieldset>

        <fieldset className="border rounded px-3 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">予約基本情報</legend>
          <div className="fw-bold">催事規模別受付開始時期</div>
          {[1, 2, 3, 4, 5, 6].map((n) => (
            <div key={n} className="d-flex align-items-center gap-2 mb-1">
              {sel(`saiji${n}`, SAIJI, 120)}
              {sel(`stanen${n}`, NENS, 56)}
              <span>年</span>
              {sel(`statuk${n}`, TUKIS, 56)}
              <span>月(前)</span>
            </div>
          ))}
          <div className="fw-bold mt-2">部屋形態別使用時間</div>
          {[1, 2, 3].map((n) => (
            <div key={n} className="d-flex align-items-center gap-2 mb-1 flex-wrap">
              {sel(`keicd${n}`, KEICD, 110)}
              <span>(午前)</span>
              {time(n, 'asta')}～{time(n, 'aend')}
              <span>(午後)</span>
              {time(n, 'psta')}～{time(n, 'pend')}
              <span>(夜間)</span>
              {time(n, 'nsta')}～{time(n, 'nend')}
            </div>
          ))}
          <div className="mt-2">
            {txt('複合利用料金率1', 'hukugo1', 3, 60, '%')}
            {txt('複合利用料金率2', 'hukugo2', 3, 60, '%')}
          </div>
        </fieldset>

        <fieldset className="border rounded px-3 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">消費税情報</legend>
          {txt('現行税率', 'syhzei', 10, 100)}
          {[1, 2, 3, 4].map((n) => (
            <div key={n} className="d-flex align-items-center gap-2 mb-1">
              <span style={{ width: 110 }}>消費税{n}</span>
              <span>税率</span>
              <input className="win-input" style={{ width: 50, height: 24 }} maxLength={3} value={v[`zei${n}`]} onChange={(e) => set(`zei${n}`, e.target.value)} />
              <span>%</span>
              <span className="ms-2">適用年月日</span>
              {date(`tekib${n}`)}
            </div>
          ))}
        </fieldset>

        <div>
          {txt('備　　考', 'biko', 40, 400)}
          <div className="d-flex align-items-center gap-2 mb-1">
            <span style={{ width: 110 }}>登録年月日</span>
            {date('entymd')}
          </div>
          <div className="d-flex align-items-center gap-2 mb-1">
            <span style={{ width: 110 }}>処理日</span>
            {date('syorib')}
          </div>
          <div className="d-flex align-items-center gap-2 mb-1">
            <span style={{ width: 110 }}>最終更新日</span>
            {date('rewymd')}
          </div>
          <div className="text-muted small">レコード№ {recno}　日次処理日 {dayymd}</div>
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.76</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
