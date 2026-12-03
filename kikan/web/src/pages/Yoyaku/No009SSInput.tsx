// No.9 サポートサービス入力（現行 Act.SS.Input の FormSSInput）
//
// 施設予約（No.8）・見積のみ登録（No.16）の「サポートサービス入力」から予約番号を受け取って開く（現行 ShowDialog）。
// 現行のまま再現したもの：
//   ・開いたとき：予約（顧客名・催事名・利用日）と、申込者情報（予約の顧客・連絡者）、サポートの一覧（取消も出す・取消は灰色）
//   ・提供日・回収日は利用開始日。メニューは 1 つ目（89）。申込締切日・変更締切日は空（サービスを選ぶと出る）
//   ・サービス：メニュー → 種別 → サービス名（コードを打っても選べる）。選ぶと単価（提供日の単価）・提携企業・締切日（提供日 − 日数）
//     提供不可の品のコードは入力欄を空に戻す。締切日を過ぎていれば「申込締切日を過ぎています。」など
//   ・数量：1 以上。単価 × 数量＝サービス料、手数料はサービス料 × 手数料率（1 円未満切り捨て。業種 12 の顧客は 0）
//     大口適用個数を超えると「大口」（締切日は大口用の日数で出し直す）
//   ・追加：入力の抜け（「入力されていない項目があります。…」）→ 回収日時の確認 → 一覧の最後に足す（まだ DB には書かない）
//   ・一覧の「選択」：その行を入力欄に出す（同じ提供日時・団体・担当者・企業の行は薄い黄色）→「更新」「取消」が押せる
//   ・更新：選んだ行を入力欄の値にする。取消：「選択された行の予約を取り消しますがよろしいですか？」→ 取消の印（灰色）
//   ・登録/更新：追加・更新・取消した行を書き、予約共通のサポート料（業種 12 は 0）と合計を書き直す →「登録しました。」
//   ・施設予約に戻る：書いていない変更があれば「新規追加、更新、取消を行ったデータがあります。…」
// Web版で変えたところ（docs/画面/No009_サポートサービス入力.md・確認事項 56）：
//   ・登録は 1 つのトランザクション（現行は 1 行ずつ。途中で失敗すると一部だけ書かれる）。値はバインドで渡す（「'」を含む文字も書ける）
//   ・追加した行の通番は、登録するときの DB の最大の次（現行は開いたときの最大の次）
//   ・文字の長さは DB の長さで止める（現行は DB のエラーで止まる）
// 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
import { useEffect, useMemo, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no009.json'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = 'サポートサービス入力'
const API = '/yoyaku/no009'
const layout = layoutJson as DLayout

interface Item {
  cd: string
  name: string
}
/** 一覧の 1 行（列は f_supports の名前。flag：0 そのまま・1 直した／取り消した・2 追加した） */
export interface SSRow {
  flag: number
  suppno: number
  kokcd: string
  kokkj: string
  kokkn: string
  kokpst: string
  addr1: string
  addr2: string
  addr3: string
  addr4: string
  renkj: string
  renkn: string
  rentel: string
  renfax: string
  renkei: string
  mail1: string
  rhsiscd: string
  tsymd: number
  tstime: number
  kstime: number
  ketime: number
  moymd: number
  heymd: number
  cdsvn: string
  svnm: string
  tanka: number
  suryo: number
  servgk: number
  tesugk: number
  tkigyo: string
  tkigyonm: string
  hsiscd: string
  sisenm: string
  hheycd: string
  heyanm: string
  biko: string
  kakbiko: string
  torflg: number
  mousim: number
  hensim: number
  mousimo: number
  hensimo: number
  oline: number
  tesuritu: number
}
interface Yoyaku {
  yoyano: string
  kokkj: string
  moyonm: string
  staymd: number
  endymd: number
  kokcd: string
  kokkn: string
  renkj: string
  renkn: string
  rentel: string
  renkei: string
  renfax: string
  mail1: string
  kokpst: string
  addr1: string
  addr2: string
  addr3: string
  addr4: string
  gyocd: number
  mitu: boolean
  ssryo: number
}
interface Combos {
  shisetu: Item[]
  menu: Item[]
  hbiko: string[]
  kbiko: string[]
  tkigyo: Item[]
  kaskbn: string[]
}
interface Init {
  found: boolean
  combos: Combos
  yoyaku?: Yoyaku
  rows?: SSRow[]
}
interface Bihin {
  found?: boolean
  kaskbn?: boolean
  cd: string
  kikanm: string
  tkigyo: string
  tanka: number
  mousim: number
  hensim: number
  mousimo: number
  hensimo: number
  oline: number
  tesuritu: number
}

/** 一覧の列（現行 SerGridInit：見出し・幅・寄せ） */
const COLS: [string, number, 'left' | 'center' | 'right'][] = [
  ['選択', 60, 'center'],
  ['団体名', 200, 'center'],
  ['担当者名', 100, 'center'],
  ['提供日', 120, 'center'],
  ['提供時刻', 135, 'center'],
  ['サービス名', 150, 'center'],
  ['単価', 65, 'right'],
  ['数量', 65, 'right'],
  ['金額', 100, 'right'],
  ['手数料', 100, 'right'],
  ['提供企業名', 120, 'center'],
  ['提供施設', 160, 'center'],
  ['提供場所', 180, 'center'],
  ['発注書備考', 200, 'left'],
  ['確認書備考', 200, 'left'],
]

const pad = (n: number) => String(n).padStart(2, '0')
/** yyyymmdd → yyyy-mm-dd（日付の入力欄） */
const ymdToIso = (n: number) => {
  const s = String(n)
  return s.length === 8 ? `${s.slice(0, 4)}-${s.slice(4, 6)}-${s.slice(6, 8)}` : ''
}
const isoToYmd = (s: string) => Number(s.replace(/-/g, '')) || 0
/** 日付から日数を引く（現行 AddDays(-n)） */
const addDays = (iso: string, n: number) => {
  if (iso === '') return ''
  const d = new Date(`${iso}T00:00:00`)
  d.setDate(d.getDate() - n)
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const todayYmd = () => {
  const d = new Date()
  return d.getFullYear() * 10000 + (d.getMonth() + 1) * 100 + d.getDate()
}
const comma = (n: number) => n.toLocaleString('ja-JP')
/** 現行 Val(…)：先頭の数字だけ（「1,200」は 1） */
const val = (s: string) => {
  const m = /^\s*-?\d+/.exec(s)
  return m ? Number(m[0]) : 0
}
/** 現行 CInt(…)：カンマは読む */
const cint = (s: string) => Number(String(s).replace(/,/g, '')) || 0

interface Props {
  /** 予約番号（7 桁） */
  yoyano: string
  /** 閉じる。changed：登録してサポート料が開いたときと変わった */
  onClose: (changed: boolean) => void
}

export default function No009SSInput({ yoyano, onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [y, setY] = useState<Yoyaku | null>(null)
  const [rows, setRows] = useState<SSRow[]>([])
  const [sel, setSel] = useState(-1)
  const [mark, setMark] = useState<SSRow | null>(null)
  // 取消済非表示（ボタンの文字）と一覧の絞り込み（現行は登録すると絞り込みだけ外れる）
  const [torihiFlag, setTorihiFlag] = useState(true)
  const [filter, setFilter] = useState(false)
  // 申込者情報
  const [ap, setAp] = useState<Record<string, string>>({})
  const [blTesu, setBlTesu] = useState(true)
  // サービス情報
  const [teikyoDate, setTeikyoDate] = useState('')
  const [teikyoTime, setTeikyoTime] = useState('')
  const [teikyoYellow, setTeikyoYellow] = useState(false)
  const [fuyo, setFuyo] = useState(false)
  const [kaisyuKbn, setKaisyuKbn] = useState(0)
  const [kaisyuDate, setKaisyuDate] = useState('')
  const [kaisyuTime, setKaisyuTime] = useState('')
  const [cmbKaisyuOn, setCmbKaisyuOn] = useState(true)
  const [kaisyuOn, setKaisyuOn] = useState(true)
  const [moDate, setMoDate] = useState('')
  const [heDate, setHeDate] = useState('')
  const [menu, setMenu] = useState('')
  const [syubetuList, setSyubetuList] = useState<Item[]>([])
  const [syubetu, setSyubetu] = useState('')
  const [serviceList, setServiceList] = useState<Item[]>([])
  const [service, setService] = useState('')
  const [svText, setSvText] = useState('')
  const [tanka, setTanka] = useState('')
  const [suryo, setSuryo] = useState('')
  const [servgk, setServgk] = useState('')
  const [tesugk, setTesugk] = useState('')
  const [tkigyonm, setTkigyonm] = useState('')
  const [ooguti, setOogutiState] = useState(false)
  const [oogutiOn, setOogutiOn] = useState(false)
  const [days, setDays] = useState({ mousim: 0, hensim: 0, mousimo: 0, hensimo: 0, oline: 0, tesuritu: 0 })
  const [shisetu, setShisetu] = useState('')
  const [heyaList, setHeyaList] = useState<Item[]>([])
  const [heya, setHeya] = useState('')
  const [riyo, setRiyo] = useState('')
  const [hbiko, setHbiko] = useState('')
  const [kbiko, setKbiko] = useState('')
  const [hbikoSel, setHbikoSel] = useState('')
  const [kbikoSel, setKbikoSel] = useState('')
  // ボタン
  const [torokuOn, setTorokuOn] = useState(false)
  const [torokuPink, setTorokuPink] = useState(true)
  const [kosinOn, setKosinOn] = useState(false)
  const [toriOn, setToriOn] = useState(false)
  const [kousin, setKousin] = useState(false)
  // 提供日を変えた（現行 _blKaisyuMesflg）・一覧から読んだ（_blDgvreadflg）
  const [kaisyuMes, setKaisyuMes] = useState(false)
  const [dgvRead, setDgvRead] = useState(false)
  const [nextNo, setNextNo] = useState(0)
  const [ssryo0, setSsryo0] = useState(0)
  const [ssryo1, setSsryo1] = useState<number | null>(null)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ title: string; message: string; next: () => void } | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])
  const ask = (title: string, message: string, next: () => void) => setConfirm({ title, message, next })

  const staymdIso = y ? ymdToIso(y.staymd) : ''

  const loadSyubetu = async (dai: string) => {
    if (dai === '') return setSyubetuList([])
    const r = await apiGet<{ list: Item[] }>(`${API}/syubetu?dai=${encodeURIComponent(dai)}`)
    setSyubetuList(r.list)
  }
  const loadService = async (dai: string, chu: string) => {
    if (dai === '' || chu === '') return setServiceList([])
    const r = await apiGet<{ list: Item[] }>(`${API}/service?dai=${encodeURIComponent(dai)}&chu=${encodeURIComponent(chu)}`)
    setServiceList(r.list)
  }
  const loadHeya = async (cd: string) => {
    if (cd === '') return setHeyaList([])
    const r = await apiGet<{ list: Item[] }>(`${API}/heya?sisecd=${encodeURIComponent(cd)}`)
    setHeyaList(r.list)
  }

  /** 開いたとき・登録のあと（現行 frmMain_Load・ReadYoyaku・Read_f_Suports） */
  const load = async (first: boolean) => {
    const r = await apiGet<Init>(`${API}/init?yoyano=${encodeURIComponent(yoyano)}`)
    setCombos(r.combos)
    const list = r.rows ?? []
    setRows(list)
    setNextNo(list.reduce((m, x) => Math.max(m, x.suppno), 0))
    setMark(null)
    if (!first) return
    if (r.found && r.yoyaku) {
      const k = r.yoyaku
      setY(k)
      setSsryo0(k.ssryo)
      setAp({
        kokcd: k.kokcd, kokkj: k.kokkj, kokkn: k.kokkn, renkj: k.renkj, renkn: k.renkn, rentel: k.rentel, renkei: k.renkei,
        renfax: k.renfax, mail1: k.mail1, kokpst: k.kokpst, addr1: k.addr1, addr2: k.addr2, addr3: k.addr3, addr4: k.addr4,
      })
      setBlTesu(k.gyocd !== 12)
      setTeikyoDate(ymdToIso(k.staymd))
      setKaisyuDate(ymdToIso(k.staymd))
    }
    const m0 = r.combos.menu[0]?.cd ?? ''
    setMenu(m0)
    await loadSyubetu(m0)
  }

  useEffect(() => {
    document.title = TITLE
    load(true).catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // ── 締切日
  /** 現行 chbOoguti_CheckedChanged：大口なら大口用の日数で締切日を出し直す（印が変わったときだけ） */
  const setOoguti = (v: boolean, d = days, base = teikyoDate) => {
    if (v === ooguti) return
    setOogutiState(v)
    setMoDate(addDays(base, v ? d.mousimo : d.mousim))
    setHeDate(addDays(base, v ? d.hensimo : d.hensim))
  }
  /** 現行 checkMoheymd：今日より前なら知らせる */
  const checkMoheymd = (mo: string, he: string) => {
    const now = todayYmd()
    const f = (now > isoToYmd(mo) ? 1 : 0) + (now > isoToYmd(he) ? 2 : 0)
    if (f === 1) say('申込締切日を過ぎています。', '申込締切日エラー')
    if (f === 2) say('変更締切日を過ぎています。', '変更締切日エラー')
    if (f === 3) say('申込締切日、変更締切日を過ぎています。', '申込締切日、変更締切日エラー')
  }

  // ── サービス
  /** 現行 cmbMenu_SelectedIndexChanged・cmbSyubetu_SelectedIndexChanged：選び直すと下の欄を空にする */
  const clearBelowSyubetu = () => {
    setService('')
    setSvText('')
    setTanka('')
    setServgk('')
    setTesugk('')
    setTkigyonm('')
    setSuryo('')
    setOogutiState(false)
  }
  const onMenu = (v: string) => {
    setMenu(v)
    setSyubetu('')
    clearBelowSyubetu()
    // 現行 cmbMenu_DropDownClosed：締切日の表示を空に
    setMoDate('')
    setHeDate('')
    setServiceList([])
    loadSyubetu(v).catch(fail)
  }
  const onSyubetu = (v: string) => {
    setSyubetu(v)
    clearBelowSyubetu()
    loadService(menu, v).catch(fail)
  }
  /** 現行 ServiceGroupInit（サービス情報の初期化） */
  const serviceGroupInit = () => {
    setTeikyoTime('')
    setKaisyuTime('')
    setTkigyonm('')
    setTanka('')
    setSuryo('')
    setServgk('')
    setTesugk('')
    setHbiko('')
    setOogutiState(false)
    setTeikyoDate(staymdIso)
    setKaisyuDate(staymdIso)
    setMoDate(staymdIso)
    setHeDate(staymdIso)
    setShisetu('')
    setHeya('')
    setHeyaList([])
    const m0 = combos?.menu[0]?.cd ?? ''
    setMenu(m0)
    setSyubetu('')
    setService('')
    setSvText('')
    setServiceList([])
    loadSyubetu(m0).catch(fail)
    setOogutiOn(false)
    setFuyo(false)
    setKaisyuOn(false)
    setKosinOn(false)
    setToriOn(false)
    setDgvRead(false)
  }
  /** 現行 cmbService_TextChanged：コードからサービスを読み、単価・手数料率・提携企業・締切日を出す */
  const pickService = async (cd: string) => {
    try {
      const b = await apiGet<Bihin>(`${API}/bihin?cd=${encodeURIComponent(cd)}&teikyo=${isoToYmd(teikyoDate)}`)
      if (b.kaskbn) return serviceGroupInit()
      if (!b.found) return
      const dai = b.cd.slice(0, 2)
      const chu = b.cd.slice(2, 4)
      const d = { mousim: b.mousim, hensim: b.hensim, mousimo: b.mousimo, hensimo: b.hensimo, oline: b.oline, tesuritu: b.tesuritu }
      setDays(d)
      setOogutiOn(b.mousimo > 0 || b.hensimo > 0)
      setMenu(dai)
      await loadSyubetu(dai)
      setSyubetu(chu)
      await loadService(dai, chu)
      setService(b.cd)
      setSvText('')
      setSuryo('')
      setServgk('')
      setTesugk('')
      setOogutiState(false)
      setTanka(comma(b.tanka))
      setTkigyonm(combos?.tkigyo.filter((t) => t.cd === b.tkigyo).pop()?.name ?? '')
      const mo = addDays(teikyoDate, b.mousim)
      const he = addDays(teikyoDate, b.hensim)
      setMoDate(mo)
      setHeDate(he)
      checkMoheymd(mo, he)
    } catch (e) {
      fail(e)
    }
  }
  const onServiceText = (v: string) => {
    setSvText(v)
    const hit = serviceList.find((s) => `${s.cd} : ${s.name}` === v)
    if (hit) return void pickService(hit.cd)
    // 現行：6 桁のコードを打つと読む（8 文字より短いとき）
    if (/^\d{6}$/.test(v)) void pickService(v)
  }

  /** 現行 txtSuryo_Validating・txtSuryo_Validated：数量 → サービス料・手数料・大口 */
  const onSuryoBlur = () => {
    const n = val(suryo)
    if (n < 1) return say('数量は1以上を入力してください。', '数量入力エラー')
    const big = n > days.oline
    setOoguti(big && days.oline > 0)
    if (tanka === '') return
    const t = cint(tanka)
    const g = t > 0 && n > 0 ? t * n : 0
    const f = g > 0 && blTesu ? Math.trunc((g * days.tesuritu) / 100) : 0
    if (big) setOoguti(true)
    setServgk(comma(g))
    setTesugk(comma(f))
  }

  // ── 時刻
  /** 現行 txtJikanChk：4 桁にそろえ、0000～2359・5 分単位を確かめる。0：よい・1：だめ */
  const jikanChk = (s: string, set: (v: string) => void): number => {
    const t = s.padStart(4, '0')
    set(t)
    let r = 0
    if (t < '0000' || t > '2359') {
      r = 1
      say('0000～2350の範囲で時間を入力してください。', '時間入力エラー')
    }
    const fun = Number(t.slice(2, 4))
    if (!(fun < 60)) {
      say('範囲内で時間を入力してください。\n〇：2350　×：2360', '時間入力エラー')
      return 1
    }
    if (fun % 5 !== 0) {
      say('5分単位で入力してください。\n〇：2350　×：2351', '時間入力エラー')
      return 1
    }
    return r
  }
  /** 現行 txtKaisyuChk：回収日時が提供日時より前なら知らせて、回収を提供日時に戻す */
  const kaisyuChk = (kt: string, kd: string) => {
    if (jikanChk(teikyoTime, setTeikyoTime) !== 0) return
    const tt = teikyoTime.padStart(4, '0')
    const t = `${teikyoDate}T${tt.slice(0, 2)}:${tt.slice(2, 4)}`
    const k2 = kt.padStart(4, '0')
    const k = `${kd}T${k2.slice(0, 2)}:${k2.slice(2, 4)}`
    if (t > k) {
      say('回収日時が提供日時より前になっています\n回収日時が提供日時より後になるよう修正してください', '警告')
      say('回収日時を提供日時と同じ日時設定に戻しますので、確認後修正してください', '要確認')
      setKaisyuDate(teikyoDate)
      setKaisyuTime(teikyoTime)
    }
  }
  const onTeikyoTimeBlur = () => {
    jikanChk(teikyoTime, setTeikyoTime)
    setTeikyoYellow(false)
    if (!fuyo) setKaisyuDate(teikyoDate)
  }
  const onKaisyuTimeBlur = () => {
    if (jikanChk(kaisyuTime, setKaisyuTime) === 0) kaisyuChk(kaisyuTime.padStart(4, '0'), kaisyuDate)
    setKaisyuMes(false)
  }
  /** 現行 dtpTeikyo_CloseUp・dtpTeikyo_Validating：回収日を提供日に、締切日を出し直す */
  const onTeikyoDate = (v: string) => {
    if (v === '') return
    if (v !== kaisyuDate && dgvRead) say('提供日時が変更されました。\n回収日を確認してください。', '回収日の確認')
    setKaisyuMes(true)
    setTeikyoDate(v)
    setKaisyuDate(v)
    setKaisyuTime('')
    if (days.mousim > 0 || days.hensim > 0 || days.mousimo > 0 || days.hensimo > 0) {
      if (val(suryo) > days.oline) setOoguti(true, days, v)
      else {
        setMoDate(addDays(v, days.mousim))
        setHeDate(addDays(v, days.hensim))
      }
    }
  }
  /** 現行 chbKaisyu_CheckedChanged */
  const onFuyo = (v: boolean) => {
    setFuyo(v)
    if (!v) {
      setCmbKaisyuOn(true)
      setKaisyuKbn(0)
      setKaisyuOn(true)
      setKaisyuDate(teikyoDate)
      setKaisyuTime('')
    } else {
      setKaisyuOn(false)
      setCmbKaisyuOn(false)
    }
  }
  /** 現行 cmbKaisyu_DropDownClosed */
  const onKaisyuKbn = (v: number) => {
    setKaisyuKbn(v)
    setKaisyuOn(v === 0)
  }

  // ── 入力の確かめ（現行 check_Nyuryoku。施設・場所の見出しは現行どおり入れ違い）
  const checkNyuryoku = (): string | null => {
    const e: string[] = []
    if ((ap.kokkj ?? '') === '') e.push('団体名')
    if ((ap.renkj ?? '') === '') e.push('担当者名')
    if (teikyoDate === '') e.push('提供日')
    if (teikyoTime === '') {
      e.push('提供時間')
      setTeikyoYellow(true)
    }
    if (!fuyo && kaisyuKbn === 0 && kaisyuTime === '') e.push('回収時刻')
    if (tkigyonm === '') e.push('提供企業')
    if (syubetu === '') e.push('種別')
    if (service === '') e.push('サービス名')
    if (suryo === '') e.push('数量')
    if (servgk === '') e.push('サービス料')
    if (tesugk === '') e.push('手数料')
    if (heya === '') e.push('提供施設')
    if (shisetu === '') e.push('提供場所')
    if (riyo === '') e.push('利用エリア')
    return e.length > 0 ? e.join(',') : null
  }
  const svName = () => serviceList.find((s) => s.cd === service)?.name ?? ''
  /** 現行 read_Tkigyocd：企業名からコード（同じ名前は後のもの） */
  const tkigyoCd = () => combos?.tkigyo.filter((t) => t.name === tkigyonm).pop()?.cd ?? ''
  const nameOf = (list: Item[], cd: string) => list.find((x) => x.cd === cd)?.name ?? ''

  /** 現行 btnSeTuika_Click */
  const tuika = () => {
    if (kaisyuMes && kaisyuOn) {
      setKaisyuMes(false)
      return say('提供日が変更されました回収日時を確認後、追加ボタンを押してください。', '回収日確認')
    }
    const err = checkNyuryoku()
    if (err) return say(`入力されていない項目があります。\n${err}が入力されているか確認してください。`, '追加')
    let kst = isoToYmd(kaisyuDate)
    let ket = kaisyuTime === '' ? '0' : kaisyuTime
    if (!fuyo) {
      if (kaisyuKbn === 1 || kaisyuKbn === 2) {
        kst = kaisyuKbn
        ket = '0'
      }
    } else {
      kst = 0
      ket = '0'
    }
    const tst = val(teikyoTime)
    if (!fuyo && kaisyuKbn === 0 && isoToYmd(teikyoDate) === kst && tst > val(ket)) {
      return say('回収日時が提供日時より早い時間になっています。\n提供日時と回収日時を見直してください。', '追加')
    }
    const no = nextNo + 1
    setNextNo(no)
    const r: SSRow = {
      flag: 2, suppno: no, kokcd: ap.kokcd || '000000', kokkj: ap.kokkj ?? '', kokkn: ap.kokkn ?? '', kokpst: ap.kokpst ?? '',
      addr1: ap.addr1 ?? '', addr2: ap.addr2 ?? '', addr3: ap.addr3 ?? '', addr4: ap.addr4 ?? '', renkj: ap.renkj ?? '', renkn: ap.renkn ?? '',
      rentel: ap.rentel ?? '', renfax: ap.renfax ?? '', renkei: ap.renkei ?? '', mail1: ap.mail1 ?? '', rhsiscd: riyo,
      tsymd: isoToYmd(teikyoDate), tstime: tst, kstime: kst, ketime: val(ket), moymd: isoToYmd(moDate), heymd: isoToYmd(heDate),
      cdsvn: service, svnm: svName(), tanka: cint(tanka), suryo: val(suryo), servgk: cint(servgk), tesugk: cint(tesugk),
      tkigyo: tkigyoCd(), tkigyonm, hsiscd: shisetu, sisenm: nameOf(combos?.shisetu ?? [], shisetu), hheycd: heya, heyanm: nameOf(heyaList, heya),
      biko: hbiko, kakbiko: kbiko, torflg: 0,
      // 現行：追加した行には大口用の日数は入れない
      mousim: days.mousim, hensim: days.hensim, mousimo: 0, hensimo: 0, oline: days.oline, tesuritu: days.tesuritu,
    }
    setRows((x) => [...x, r])
    setTorokuOn(true)
    setKousin(true)
    setDgvRead(false)
    setTorokuPink(true)
    say('入力内容をサービス内訳に追加しました。\n内容を確認して、最後に「登録／更新」ボタンを押してください。', '追加')
  }

  /** 現行 btnSeKosin_Click：選んだ行を入力欄の値にする（回収時刻は入力欄の値のまま） */
  const kosin = () => {
    const cur = rows[sel]
    if (!cur) return
    const err = checkNyuryoku()
    if (err) return say(`入力されていない項目があります。\n${err}が入力されているか確認してください。`, '更新')
    if (service === '' || shisetu === '' || heya === '') return
    const kst = fuyo ? 0 : kaisyuKbn === 0 ? isoToYmd(kaisyuDate) : kaisyuKbn
    const r: SSRow = {
      ...cur,
      kokcd: ap.kokcd ?? '', kokkj: ap.kokkj ?? '', kokkn: ap.kokkn ?? '', kokpst: ap.kokpst ?? '', addr1: ap.addr1 ?? '', addr2: ap.addr2 ?? '',
      addr3: ap.addr3 ?? '', addr4: ap.addr4 ?? '', renkj: ap.renkj ?? '', renkn: ap.renkn ?? '', rentel: ap.rentel ?? '', renfax: ap.renfax ?? '',
      renkei: ap.renkei ?? '', mail1: ap.mail1 ?? '', rhsiscd: riyo.slice(0, 2), tsymd: isoToYmd(teikyoDate), tstime: val(teikyoTime),
      kstime: kst, ketime: val(kaisyuTime), moymd: isoToYmd(moDate), heymd: isoToYmd(heDate), cdsvn: service, svnm: svName(),
      tanka: cint(tanka), suryo: val(suryo), servgk: cint(servgk), tesugk: cint(tesugk), tesuritu: days.tesuritu, tkigyo: tkigyoCd(), tkigyonm,
      sisenm: nameOf(combos?.shisetu ?? [], shisetu), heyanm: nameOf(heyaList, heya), hsiscd: shisetu, hheycd: heya, biko: hbiko, kakbiko: kbiko,
      flag: cur.flag <= 1 ? 1 : cur.flag,
    }
    setRows((x) => x.map((o, i) => (i === sel ? r : o)))
    setTorokuOn(true)
    setKousin(true)
  }

  /** 現行 btnSeTori_Click */
  const tori = () => {
    const cur = rows[sel]
    if (!cur || cur.torflg === 1) return
    ask('取消', '選択された行の予約を取り消しますがよろしいですか？', () => {
      setRows((x) => x.map((o, i) => (i === sel ? { ...o, torflg: 1, flag: 1 } : o)))
      setMark(null)
      setToriOn(false)
      setKosinOn(false)
      setTorokuOn(true)
      setTorokuPink(true)
      setKousin(true)
    })
  }

  /** 現行 dgvSevice_CellContentClick → Read_dgv：選んだ行を入力欄に出す */
  const readRow = async (i: number) => {
    const r = rows[i]
    if (!r) return
    setSel(i)
    setKosinOn(true)
    setToriOn(true)
    setDgvRead(true)
    setMark(r)
    const tsIso = ymdToIso(r.tsymd)
    // 回収日（0：不要・1：翌日可・2：催事終了後・8 桁：日時指定）
    if (r.kstime === 0) {
      setFuyo(true)
      setKaisyuDate(tsIso)
      setKaisyuTime('0000')
      setKaisyuOn(false)
      setCmbKaisyuOn(false)
    } else if (r.kstime === 1 || r.kstime === 2) {
      setFuyo(false)
      setCmbKaisyuOn(true)
      setKaisyuKbn(r.kstime)
      setKaisyuDate(tsIso)
      setKaisyuTime('0000')
      setKaisyuOn(false)
    } else if (String(r.kstime).length === 8) {
      if (fuyo) {
        setCmbKaisyuOn(true)
        setKaisyuOn(true)
      }
      setFuyo(false)
      setKaisyuKbn(0)
      setKaisyuDate(ymdToIso(r.kstime))
      setKaisyuTime(String(r.ketime).padStart(4, '0'))
    } else {
      setFuyo(true)
      setKaisyuDate(tsIso)
      setKaisyuTime('0000')
      setKaisyuOn(false)
      say('回収日の読込に失敗しました', '回収日')
    }
    setRiyo(r.rhsiscd.slice(0, 2))
    setShisetu(r.hsiscd)
    setHeya(r.hheycd)
    setDays({ mousim: r.mousim, hensim: r.hensim, mousimo: r.mousimo, hensimo: r.hensimo, oline: r.oline, tesuritu: r.tesuritu })
    if (r.mousimo > 0 || r.hensimo > 0) setOogutiOn(true)
    setAp({
      kokcd: r.kokcd, kokkj: r.kokkj, kokkn: r.kokkn, renkj: r.renkj, renkn: r.renkn, kokpst: r.kokpst, addr1: r.addr1, addr2: r.addr2,
      addr3: r.addr3, addr4: r.addr4, rentel: r.rentel, renfax: r.renfax, renkei: r.renkei, mail1: r.mail1,
    })
    setTeikyoDate(tsIso)
    setTeikyoTime(String(r.tstime).padStart(4, '0'))
    const mo = ymdToIso(r.moymd)
    const he = ymdToIso(r.heymd)
    setMoDate(mo)
    setHeDate(he)
    setTkigyonm(combos?.tkigyo.filter((t) => t.cd === r.tkigyo).pop()?.name ?? '')
    setTanka(comma(r.tanka))
    setSuryo(String(r.suryo))
    setServgk(comma(r.servgk))
    setTesugk(comma(r.tesugk))
    setHbiko(r.biko)
    setKbiko(r.kakbiko)
    const dai = r.cdsvn.slice(0, 2)
    const chu = r.cdsvn.slice(2, 4)
    setMenu(dai)
    setSyubetu(chu)
    setService(r.cdsvn)
    setSvText('')
    try {
      await Promise.all([loadHeya(r.hsiscd), loadSyubetu(dai), loadService(dai, chu)])
    } catch (e) {
      fail(e)
    }
    checkMoheymd(mo, he)
  }

  /** 現行 btnClear_Click */
  const clear = () => {
    serviceGroupInit()
    setMark(null)
    setMoDate('')
    setHeDate('')
    setKaisyuKbn(0)
    setCmbKaisyuOn(true)
    setKaisyuOn(true)
  }

  /** 現行 btnToroku_Click */
  const toroku = async () => {
    if (busy) return
    setFilter(false)
    setBusy(true)
    try {
      const r = await apiSend<{ message: string; ssryo: number }>('POST', `${API}/touroku`, { yoyano, rows: rows.filter((x) => x.flag !== 0) })
      setSsryo1(r.ssryo)
      await load(false)
      setKousin(false)
      setTorokuPink(false)
      setSel(-1)
      say(r.message, '登録・更新')
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnSisetu_Click */
  const close = () => {
    const done = () => onClose(ssryo1 !== null && ssryo1 !== ssryo0)
    if (kousin) ask('施設予約に戻る', '新規追加、更新、取消を行ったデータがあります。\n編集中のデータは破棄されますがよろしいでしょうか？', done)
    else done()
  }

  /** 現行 btnKokRead_Click → ReadKokyaku */
  const readKokyaku = async () => {
    try {
      const k = await apiGet<Record<string, string> & { found: boolean }>(`${API}/kokyaku?kokcd=${encodeURIComponent(ap.kokcd ?? '')}`)
      if (!k.found) return
      setAp((a) => ({
        ...a, kokkj: k.kokkj, kokkn: k.kokkn, renkj: k.renkj, renkn: k.renkn, kokpst: k.kokpst, addr1: k.addr1, addr2: k.addr2,
        addr3: k.addr3, addr4: k.addr4, rentel: k.rentel, renfax: k.renfax, renkei: k.renkei, mail1: k.mail1,
      }))
      setBlTesu(k.gyocd !== '12')
    } catch (e) {
      fail(e)
    }
  }
  /** 現行 txtZipNum_TextChanged：7 文字以上で郵便番号を引いて県・市区・町村番地を入れる */
  const onZip = (v: string) => {
    setAp((a) => ({ ...a, kokpst: v }))
    if (v.length < 7) return
    apiGet<{ found: boolean; addr1: string; addr2: string; addr3: string }>(`${API}/post?zip=${encodeURIComponent(v)}`)
      .then((p) => p.found && setAp((a) => ({ ...a, addr1: p.addr1, addr2: p.addr2, addr3: p.addr3 })))
      .catch(fail)
  }
  /** 現行 txtHbiko_Leave・txtKbiko_Leave：55 文字・5 行まで */
  const bikoLeave = (v: string, label: string) => {
    const s = v.replace(/\r\n/g, '\n')
    if (s.length > 55 || s.split('\n').length > 5) say(`${label}の行数または文字数が多すぎます。\n概ね５行または５５文字以内に修正してください。`, '警告')
  }

  const shown = useMemo(() => rows.map((r, i) => ({ r, i })).filter(({ r }) => !filter || r.torflg === 0), [rows, filter])
  const goukei = useMemo(() => rows.reduce((a, r) => (r.torflg === 0 ? [a[0] + r.servgk, a[1] + r.tesugk] : a), [0, 0]), [rows])

  const apField = (k: string, max: number, extra: Partial<FieldBind> = {}): FieldBind => ({
    value: ap[k] ?? '',
    onChange: (v) => setAp((a) => ({ ...a, [k]: v.replace(/[\r\n]/g, '') })),
    maxLength: max,
    ...extra,
  })
  const items = (list: Item[]) => list.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.name}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtKokyakucd':
        // 現行 txtKokyakucd_Validating：6 桁より短ければ前に 0 を足す
        return apField('kokcd', 6, { inputMode: 'numeric', onBlur: () => setAp((a) => ({ ...a, kokcd: (a.kokcd ?? '').padStart(6, '0') })) })
      case 'txtDantai':
        return apField('kokkj', 60)
      case 'txtDantaikn':
        return apField('kokkn', 60)
      case 'txtTanto':
        return apField('renkj', 20)
      case 'txtTantokn':
        return apField('renkn', 20)
      case 'txtZipNum':
        return { value: ap.kokpst ?? '', onChange: (v) => onZip(v.replace(/[\r\n]/g, '')), maxLength: 8 }
      case 'txtAddr1':
        return apField('addr1', 8)
      case 'txtAddr2':
        return apField('addr2', 10)
      case 'txtAddr3':
        return apField('addr3', 42)
      case 'txtAddr4':
        return apField('addr4', 40)
      case 'txtTelNum':
        return apField('rentel', 13)
      case 'txtFaxNum':
        return apField('renfax', 13)
      case 'txtKeiNum':
        return apField('renkei', 13)
      case 'txtMail':
        return apField('mail1', 42)
      case 'dtpTeikyo':
        return { value: teikyoDate, onChange: onTeikyoDate, type: 'date' }
      case 'txtTeikyo':
        return {
          value: teikyoTime, onChange: (v) => setTeikyoTime(v.replace(/\D/g, '')), maxLength: 4, inputMode: 'numeric', onBlur: onTeikyoTimeBlur,
          style: teikyoYellow ? { background: 'yellow' } : undefined,
        }
      case 'chbKaisyu':
        return { checked: fuyo, onCheck: onFuyo }
      case 'cmbKaisyu':
        return {
          value: String(kaisyuKbn), onChange: (v) => onKaisyuKbn(Number(v)), noBlank: true, disabled: !cmbKaisyuOn,
          items: [{ value: '0', label: '日時指定' }, { value: '1', label: '翌日　可' }, { value: '2', label: '催事終了後' }],
        }
      case 'dtpKaisyu':
        return {
          value: kaisyuDate, type: 'date', disabled: !kaisyuOn,
          onChange: (v) => {
            if (v === '') return
            setKaisyuDate(v)
            if (jikanChk(kaisyuTime, setKaisyuTime) === 0) kaisyuChk(kaisyuTime.padStart(4, '0'), v)
            setKaisyuMes(false)
          },
        }
      case 'txtKaisyu':
        return { value: kaisyuTime, onChange: (v) => setKaisyuTime(v.replace(/\D/g, '')), maxLength: 4, inputMode: 'numeric', disabled: !kaisyuOn, onBlur: onKaisyuTimeBlur }
      case 'dtpMoshikomi':
        return {
          value: moDate, type: 'date',
          onChange: (v) => {
            if (v === '') return
            setMoDate(v)
            // 現行 dtpMoshikomi_Validating
            if (teikyoDate < v) say('提供日を過ぎています', '申込締切日エラー')
          },
        }
      case 'dtpHenko':
        return {
          value: heDate, type: 'date',
          onChange: (v) => {
            if (v === '') return
            setHeDate(v)
            if (teikyoDate < v) say('提供日を過ぎています', '変更締切日エラー')
          },
        }
      case 'cmbMenu':
        return { value: menu, onChange: onMenu, items: items(combos?.menu ?? []), noBlank: true }
      case 'cmbSyubetu':
        return { value: syubetu, onChange: onSyubetu, items: items(syubetuList) }
      case 'chbOoguti':
        return { checked: ooguti, onCheck: (v) => setOoguti(v), disabled: !oogutiOn }
      case 'txtSuryo':
        return { value: suryo, onChange: (v) => setSuryo(v.replace(/[^\d]/g, '')), maxLength: 8, inputMode: 'numeric', align: 'right', onBlur: onSuryoBlur }
      case 'cmbShisetu':
        return {
          value: shisetu, items: items(combos?.shisetu ?? []),
          onChange: (v) => {
            setShisetu(v)
            setHeya('')
            loadHeya(v).catch(fail)
          },
        }
      case 'cmbHeya':
        return { value: heya, onChange: setHeya, items: items(heyaList) }
      case 'cmbRiyo':
        return { value: riyo, onChange: setRiyo, items: items(combos?.shisetu ?? []) }
      case 'txtHbiko':
        return { value: hbiko, onChange: setHbiko, onBlur: () => bikoLeave(hbiko, '発注書備考') }
      case 'txtKbiko':
        return { value: kbiko, onChange: setKbiko, onBlur: () => bikoLeave(kbiko, '確認書備考') }
      case 'cmbHbiko':
        return {
          value: hbikoSel, noBlank: false, items: (combos?.hbiko ?? []).map((s) => ({ value: s, label: s })),
          onChange: (v) => {
            setHbikoSel(v)
            setHbiko(v)
          },
        }
      case 'cmbKbiko':
        return {
          value: kbikoSel, items: (combos?.kbiko ?? []).map((s) => ({ value: s, label: s })),
          onChange: (v) => {
            setKbikoSel(v)
            setKbiko(v)
          },
        }
      case 'txtSegoukei':
        return { value: comma(goukei[0]), readOnly: true, align: 'right' }
      case 'txtTegoukei':
        return { value: comma(goukei[1]), readOnly: true, align: 'right' }
    }
    return undefined
  }

  const text = (c: DCtl): string | undefined => {
    switch (c.n) {
      case 'lbYoyaku':
        return y?.yoyano ?? ''
      case 'lbKokyakunm':
        return y?.kokkj ?? ''
      case 'lbSaijinm':
        return y?.moyonm ?? ''
      case 'lbStaymd':
        return y ? String(y.staymd) : ''
      case 'lbEndymd':
        return y ? String(y.endymd) : ''
      case 'lbTanka':
        return tanka
      case 'lbServiceryo':
        return servgk
      case 'lbTesuryo':
        return tesugk
      case 'lbTkigyo':
        return tkigyonm
      case 'btnTorihihyou':
        return torihiFlag ? '取消済非表示' : '取消済表示'
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnSisetu':
        return close()
      case 'btnToroku':
        return void toroku()
      case 'btnKokRead':
        return void readKokyaku()
      case 'btnMoshiClear':
        // 現行 gpMoshiClear：申込者情報と利用エリアを空に
        setAp({})
        return setRiyo('')
      case 'btnSeTuika':
        return tuika()
      case 'btnSeKosin':
        return kosin()
      case 'btnSeTori':
        return tori()
      case 'btnClear':
        return clear()
      case 'btnTorihihyou':
        // 現行 btnTorihihyou_Click：取消の行を隠す／出す
        setMark(null)
        setFilter(torihiFlag)
        return setTorihiFlag(!torihiFlag)
      case 'btnHCLR':
        setHbikoSel('')
        return setHbiko('')
      case 'btnKCLR':
        setKbikoSel('')
        return setKbiko('')
    }
  }

  const disabled = (n: string) => {
    if (n === 'btnToroku') return busy || !torokuOn
    if (n === 'btnSeKosin') return !kosinOn
    if (n === 'btnSeTori') return !toriOn
    return false
  }

  /** 現行 Read_dgv：同じ提供日時・団体名・担当者名・提携企業で取消でない行は薄い黄色 */
  const rowBg = (r: SSRow) => {
    if (r.torflg === 1) return 'lightgray'
    if (mark && r.tsymd === mark.tsymd && r.tstime === mark.tstime && r.kokkj === mark.kokkj && r.renkj === mark.renkj && r.tkigyo === mark.tkigyo) {
      return 'lightyellow'
    }
    return undefined
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        text={text}
        onButton={onButton}
        disabled={disabled}
        buttonClass={(n) => (n === 'btnToroku' ? (torokuPink ? 'win-fc-deeppink' : 'win-fc-black') : undefined)}
        render={{
          // 現行：サービス名は選ぶこともコードを打つこともできるコンボ
          cmbService: (
            <>
              <input
                aria-label="cmbService"
                className="win-input"
                list="no009-service"
                style={{ width: '100%', height: '100%' }}
                value={svText !== '' ? svText : service !== '' ? `${service} : ${svName()}` : ''}
                onChange={(e) => onServiceText(e.target.value)}
                onFocus={() => setSvText('')}
              />
              <datalist id="no009-service">
                {serviceList.map((s) => (
                  <option key={s.cd} value={`${s.cd} : ${s.name}`} />
                ))}
              </datalist>
            </>
          ),
          dgvSevice: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {COLS.map(([h, w]) => (
                      <th key={h} style={{ width: w, cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {shown.map(({ r, i }) => {
                    const cells = [
                      r.kokkj, r.renkj, String(r.tsymd), String(r.tstime).padStart(4, '0'), r.svnm, String(r.tanka), String(r.suryo),
                      comma(r.servgk), comma(r.tesugk), r.tkigyonm, r.sisenm, r.heyanm, r.biko, r.kakbiko,
                    ]
                    return (
                      <tr key={`${r.suppno}-${i}`} style={{ background: rowBg(r) }}>
                        <td style={{ padding: 1, textAlign: 'center' }}>
                          <button type="button" className="win-btn" style={{ fontSize: 12, padding: '0 6px' }} onClick={() => void readRow(i)}>
                            選択
                          </button>
                        </td>
                        {cells.map((x, j) => (
                          <td key={j} style={{ textAlign: COLS[j + 1][2], whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                            {x}
                          </td>
                        ))}
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          ),
          // 一覧の下の空の一覧（現行 DataGridView5：画面の外）
          DataGridView5: null,
          StatusStrip1: null,
        }}
      />
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        defaultCancel
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          if (ok) c?.next()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
