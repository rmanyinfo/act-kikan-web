// No.39 サポートサービス検索（現行 基幹システム/Act.SS.KensakuStart の FormSSKensaku「サポートサービス検索」）
//
// 現行のまま再現したもの：
//   ・予約情報（業種・顧客CD・顧客名・催事名・担当者・利用終了日・施設・部屋・見積のみ）、申込情報（団体名・担当者名・提供日／回収日・
//     提携企業・メニュー・種別・サービス・利用エリア・提供施設・提供場所・備考）、申込締切日・変更締切日、処理状況（発注書・確認書・
//     変更確認書・取消済・収入確定）で検索する。計算はサーバー（No039SsKensakuController）
//   ・「検索開始」「取消済除く」「予約番号単位」「発注書単位」。検索中は「検索中」を出し、終わると「検索が完了しました」
//   ・取消済の行はグレー。「発注書未発行」を選ぶと「発注書単位」は押せない
//   ・「施設予約／見積のみ登録」「発注」は選んだ行の予約を開く（見積のみの予約は見積のみ登録、発注は「見積のみの予約で発注できません」）
//   ・「検索結果出力」は出力の様式（プリンタ・Excel・CSV）を選ぶ小さい画面（現行 PrintDataForm）を開く
//   ・時刻は 0000〜2350 の 10 分単位（離れたときにチェック）。右の日付が左より前だと、右の日付から離れたときに注意
// 2026-12-04 古屋さん依頼「サポート：No.39 サポートサービス検索」
import { useEffect, useState, type CSSProperties } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layoutJson from '../../layouts/no039.json'
import printLayoutJson from '../../layouts/no039print.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

const API = '/ichiran/no039'
const layout = layoutJson as DLayout
const printLayout = printLayoutJson as DLayout

const C = 'center' as const
const R = 'right' as const
/** 現行 dgvInit（提供施設・取消フラグは隠す。幅・寄せは現行どおり。並べ替えはできない） */
const COLUMNS: KanriColumn[] = [
  { key: '予約番号', caption: '予約番号', width: 85, align: C },
  { key: '予約担当者', caption: '予約担当者', width: 100, align: C },
  { key: '顧客名', caption: '顧客名', width: 200 },
  { key: '催事名', caption: '催事名', width: 250 },
  { key: '団体名', caption: '団体名', width: 200 },
  { key: '担当者名', caption: '担当者名', width: 100, align: C },
  { key: '提供日', caption: '提供日', width: 95, align: C },
  { key: '時刻', caption: '時刻', width: 60, align: C },
  { key: 'サービス名', caption: 'サービス名', width: 110, align: C },
  { key: '数量', caption: '数量', width: 65, align: R },
  { key: '提携企業名', caption: '提携企業名', width: 120, align: C },
  { key: '提供場所', caption: '提供場所', width: 100 },
  { key: '備考', caption: '備考', width: 100 },
  { key: '発注No', caption: '発注No', width: 85, align: C },
  { key: '発注日', caption: '発注日', width: 95, align: C },
  { key: '確認日', caption: '確認日', width: 95, align: C },
]

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/** 検索の条件（現行の画面の部品） */
interface Cond {
  gyocd: string
  kokcd: string
  kokyaku: string
  moyoshi: string
  tanto: string
  siyoub: boolean
  staymd: string
  endymd: string
  yshisetu: string
  yheya: string
  ymitun: boolean
  kokkj: string
  renkj: string
  biko: string
  tkigyo: string
  menu: string
  syubetu: string
  service: string
  riyo: string
  shisetu: string
  heya: string
  teikyo: boolean
  tsymd1: string
  tsymd2: string
  tstime1: string
  tstime2: string
  kaisyu: boolean
  kstime1: string
  kstime2: string
  ketime1: string
  ketime2: string
  moshikomi: boolean
  moymd1: string
  moymd2: string
  henkoh: boolean
  heymd1: string
  heymd2: string
  hac: 'all' | 'zumi' | 'mihako'
  hacybi: boolean
  hacymd1: string
  hacymd2: string
  kak: 'all' | 'zumi' | 'mihako'
  kakbi: boolean
  kakymd1: string
  kakymd2: string
  hen: 'all' | 'ari' | 'nasi'
  henbi: boolean
  henymd1: string
  henymd2: string
  torizumi: boolean
  syunyu: 'all' | 'kak' | 'mikak'
}

const initCond = (): Cond => {
  const t = today()
  return {
    gyocd: '', kokcd: '', kokyaku: '', moyoshi: '', tanto: '', siyoub: false, staymd: t, endymd: t, yshisetu: '', yheya: '', ymitun: false,
    kokkj: '', renkj: '', biko: '', tkigyo: '', menu: '', syubetu: '', service: '', riyo: '', shisetu: '', heya: '',
    teikyo: false, tsymd1: t, tsymd2: t, tstime1: '', tstime2: '', kaisyu: false, kstime1: t, kstime2: t, ketime1: '', ketime2: '',
    moshikomi: false, moymd1: t, moymd2: t, henkoh: false, heymd1: t, heymd2: t,
    hac: 'all', hacybi: false, hacymd1: t, hacymd2: t, kak: 'all', kakbi: false, kakymd1: t, kakymd2: t,
    hen: 'all', henbi: false, henymd1: t, henymd2: t, torizumi: false, syunyu: 'all',
  }
}

interface Combos {
  tkigyo: string[]
  tanto: string[]
  shisetu: string[]
  gyocd: string[]
  menu: string[]
}

interface SearchResult {
  rows: KanriRow[]
  /** null は下の欄をそのまま（現行は読んだ行が無いと出し直さない） */
  labels: Record<string, string> | null
  messages: Message[]
}

/** 現行 jikanCheck：0000〜2350 の 10 分単位か（メッセージを返す。正しいときは 4 桁にした文字も） */
function jikanCheck(text: string): { ok: boolean; text: string; msgs: Message[] } {
  const m = /^\s*[+-]?\d+/.exec(text.replace(/[ \t\r\n]/g, ''))
  const n = m ? parseInt(m[0], 10) : 0
  const s = n < 0 ? '-' + String(-n).padStart(4, '0') : String(n).padStart(4, '0')
  const msgs: Message[] = []
  const title = '時間入力エラー'
  let ng = false
  if (s < '0000' || '2359' < s) {
    ng = true
    msgs.push({ title, message: '0000～2350の範囲で時間を入力してください。' })
  }
  const fun = parseInt(s.substring(2, 4), 10)
  let amari = 0
  if (fun < 60) {
    amari = fun % 10
  } else {
    ng = true
    msgs.push({ title, message: '範囲内で時間を入力してください。\n〇：2350　×：2360' })
  }
  if (amari !== 0) {
    ng = true
    msgs.push({ title, message: '10分単位で入力してください。\n〇：2350　×：2351' })
  }
  return { ok: !ng, text: s, msgs }
}

type Mode = 1 | 2 | 3
type OutMode = 'print' | 'excel' | 'csv'

export default function No039SsKensaku({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: layout.form.text, message: String(e) }])])
  const say = (message: string, title: string) => setMessages((m) => [...m, { title, message }])

  const [combos, setCombos] = useState<Combos>({ tkigyo: [], tanto: [], shisetu: [], gyocd: [], menu: [] })
  const [syuItems, setSyuItems] = useState<string[]>([])
  const [servItems, setServItems] = useState<string[]>([])
  const [yheyaItems, setYheyaItems] = useState<string[]>([])
  const [heyaItems, setHeyaItems] = useState<string[]>([])
  const [cond, setCond] = useState<Cond>(initCond)
  const set = <K extends keyof Cond>(k: K, v: Cond[K]) => setCond((c) => ({ ...c, [k]: v }))
  const [rows, setRows] = useState<KanriRow[]>([])
  const [labels, setLabels] = useState<Record<string, string>>({})
  const [selected, setSelected] = useState<KanriRow | null>(null)
  // 検索中の印（現行 lbKensaku・lbKensaku2・lbYoyatani・lbHacytani）
  const [searching, setSearching] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  // 現行 PrintDataForm
  const [prtOpen, setPrtOpen] = useState(false)
  const [outMode, setOutMode] = useState<OutMode>('print')
  const [listKey, setListKey] = useState(0)

  useEffect(() => {
    document.title = layout.form.text
    // 現行 Form1_Load
    apiGet<Combos>(`${API}/init`)
      .then(setCombos)
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 cmbMenu_Validating → cmbSyuInit2（種別を読み直して選んでいないことにする。サービスはそのまま＝現行どおり） */
  const changeMenu = (v: string) => {
    set('menu', v)
    set('syubetu', '')
    setSyuItems([])
    if (v === '') return
    apiGet<{ items: string[] }>(`${API}/syubetu?${new URLSearchParams({ menu: v }).toString()}`)
      .then((r) => setSyuItems(r.items))
      .catch(fail)
  }

  /** 現行 cmbSyubetu_Validating → SetService2 */
  const changeSyubetu = (v: string) => {
    set('syubetu', v)
    set('service', '')
    setServItems([])
    if (v === '' || cond.menu === '') return
    apiGet<{ items: string[] }>(`${API}/service?${new URLSearchParams({ menu: cond.menu, syubetu: v }).toString()}`)
      .then((r) => setServItems(r.items))
      .catch(fail)
  }

  /** 現行 SetShisetu（1：予約の部屋、2：提供場所） */
  const changeShisetu = (v: string, kind: 'yoyaku' | 'teikyo') => {
    if (kind === 'yoyaku') {
      set('yshisetu', v)
      set('yheya', '')
      setYheyaItems([])
    } else {
      set('shisetu', v)
      set('heya', '')
      setHeyaItems([])
    }
    if (v === '') return
    apiGet<{ items: string[] }>(`${API}/heya?${new URLSearchParams({ sisecd: v.slice(0, 2), kind }).toString()}`)
      .then((r) => (kind === 'yoyaku' ? setYheyaItems(r.items) : setHeyaItems(r.items)))
      .catch(fail)
  }

  /** 現行 btnSearch_Click・btnTorikesi_Click・btnYoyaTnai_Click・btnHacyTani_Click → Kensaku */
  const search = async (mode: Mode, torikesi: boolean, mark: string) => {
    if (busy) return
    setBusy(true)
    setSearching(mark)
    // 現行 Kensaku の最初：一覧を空にして下の欄を 0 にする（発注数はそのまま）
    setRows([])
    setSelected(null)
    setListKey((k) => k + 1)
    setLabels((l) => ({ ...l, lbDatakensu: '0', lbYoyakusu: '0', lbServgk: '0', lbTesugk: '0' }))
    try {
      const r = await apiSend<SearchResult>('POST', `${API}/search`, { ...cond, mode, torikesi })
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      setListKey((k) => k + 1)
      if (r.labels) setLabels((l) => ({ ...l, ...r.labels }))
      setMessages((m) => [...m, ...r.messages, { title: '検索結果', message: '検索が完了しました' }])
    } catch (err) {
      fail(err)
    } finally {
      setSearching(null)
      setBusy(false)
    }
  }

  /** 現行 btnClear_Click */
  const clear = () => {
    const t = today()
    setCond((c) => ({
      ...c,
      kokcd: '', kokyaku: '', moyoshi: '', gyocd: '', tanto: '', yshisetu: '', yheya: '', ymitun: false, siyoub: false, staymd: t, endymd: t,
      kokkj: '', renkj: '', biko: '', tstime1: '', tstime2: '', ketime1: '', ketime2: '', tkigyo: '', shisetu: '', heya: '', menu: '', syubetu: '', service: '', riyo: '',
      teikyo: false, kaisyu: false, moshikomi: false, henkoh: false, hac: 'all', hacybi: false, kak: 'all', kakbi: false, hen: 'all', henbi: false, torizumi: false, syunyu: 'all',
    }))
    setRows([])
    setSelected(null)
    setListKey((k) => k + 1)
    setLabels({ lbDatakensu: '', lbYoyakusu: '', lbHacygk: '', lbServgk: '', lbTesugk: '' })
  }

  /** 現行 moveForm（0：施設予約／見積のみ登録、1：発注）。行を選んでいないときは何もしない（現行どおり） */
  const moveForm = async (mode: 0 | 1) => {
    if (selected === null) return
    const yoyakuno = String(selected['予約番号'] ?? '')
    if (!/^\d{7}$/.test(yoyakuno)) return
    try {
      const r = await apiGet<{ mitumori: boolean }>(`${API}/dankai?${new URLSearchParams({ yoyakuno }).toString()}`)
      const base = window.location.pathname
      if (r.mitumori) {
        if (mode === 0) window.open(`${base}#/yoyaku/no016?yoyano=${encodeURIComponent(yoyakuno)}`, '_blank')
        else say('見積のみの予約で発注できません', 'エラー')
      } else if (mode === 0) {
        window.open(`${base}#/yoyaku/no008?yoyano=${encodeURIComponent(yoyakuno)}`, '_blank')
      } else {
        // 現行は CInt(予約番号)（頭の 0 を外す）を渡して Act.SS.HacchuStart.exe（No.37 サポートサービス発注）を開く
        window.open(`${base}#/yoyaku/no037?yoyano=${encodeURIComponent(String(Number(yoyakuno)))}`, '_blank')
      }
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 PrintDataForm の「印刷」→ OutpuKensaku・create_CsvMake */
  const print = async () => {
    if (busy) return
    setBusy(true)
    const body = { rows }
    try {
      if (outMode === 'csv') await downloadFile(`${API}/csv`, body, 'kensaku.csv')
      else if (outMode === 'excel') await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, 'サポートサービス一覧.xlsx')
      else await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
      setPrtOpen(false)
      say('検索結果の出力が完了しました。', '出力')
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  /** 時刻の欄から離れたとき（現行 txtTstime1_Validating など） */
  const blurTime = (k: 'tstime1' | 'tstime2' | 'ketime1' | 'ketime2') => {
    const r = jikanCheck(cond[k])
    if (r.msgs.length > 0) setMessages((m) => [...m, ...r.msgs])
    if (r.ok) set(k, r.text)
  }

  /** 右の日付から離れたとき（現行 dtpTsymd2_Leave など） */
  const blurRange = (a: keyof Cond, b: keyof Cond, name: string) => {
    if (String(cond[a]).replace(/-/g, '') > String(cond[b]).replace(/-/g, '')) {
      say(`${name}の範囲指定が間違っています。\n右側の${name}が左側の${name}より後になるようにしてください。`, 'エラー')
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnColse':
        return onClose()
      case 'btnSearch':
        return void search(1, false, 'lbKensaku')
      case 'btnTorikesi':
        return void search(1, true, 'lbKensaku2')
      case 'btnYoyaTnai':
        return void search(2, false, 'lbYoyatani')
      case 'btnHacyTani':
        return void search(3, false, 'lbHacytani')
      case 'btnClear':
        return clear()
      case 'btnMoveShisetsuYoyaku':
        return void moveForm(0)
      case 'btnHacy':
        return void moveForm(1)
      case 'btnCsv':
        setOutMode('print')
        return setPrtOpen(true)
    }
  }

  const opts = (items: string[]) => items.map((x) => ({ value: x, label: x }))
  const txt = (k: keyof Cond, extra?: Partial<FieldBind>): FieldBind => ({ value: String(cond[k]), onChange: (v) => set(k, v as never), ...extra })
  const chk = (k: keyof Cond, onCheck?: (v: boolean) => void): FieldBind => ({ checked: Boolean(cond[k]), onCheck: onCheck ?? ((v) => set(k, v as never)) })
  /** 日付（左の日付を変えると右も同じ日付にする：現行 ValueChanged） */
  const date = (k: keyof Cond, enabled: boolean, pair?: keyof Cond, blur?: () => void): FieldBind => ({
    value: String(cond[k]),
    disabled: !enabled,
    onChange: (v) => v && setCond((c) => ({ ...c, [k]: v, ...(pair ? { [pair]: v } : {}) })),
    onBlur: blur,
  })
  const radio = <K extends 'hac' | 'kak' | 'hen' | 'syunyu'>(k: K, v: Cond[K]): FieldBind => ({
    checked: cond[k] === v,
    onCheck: (on) => {
      if (!on) return
      setCond((c) => {
        const n = { ...c, [k]: v }
        // 現行 rbHacmihako・rbKakmihako・rbHennasi_CheckedChanged：日付のチェックを外す
        if (k === 'hac' && v === 'mihako') n.hacybi = false
        if (k === 'kak' && v === 'mihako') n.kakbi = false
        if (k === 'hen' && v === 'nasi') n.henbi = false
        return n
      })
    },
  })

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      // 予約情報
      case 'cmbGyosyucd':
        return { value: cond.gyocd, items: opts(combos.gyocd), onChange: (v) => set('gyocd', v) }
      case 'txtKokcd':
        return txt('kokcd')
      case 'txtKokyaku':
        return txt('kokyaku')
      case 'txtMoyoshi':
        return txt('moyoshi')
      case 'cmbTanto':
        return { value: cond.tanto, items: opts(combos.tanto), onChange: (v) => set('tanto', v) }
      case 'chbSiyoub':
        return chk('siyoub')
      case 'dtpStaymd':
        return date('staymd', cond.siyoub, 'endymd')
      case 'dtpEndymd':
        return date('endymd', cond.siyoub)
      case 'cmbYshisetu':
        return { value: cond.yshisetu, items: opts(combos.shisetu), onChange: (v) => changeShisetu(v, 'yoyaku') }
      case 'cmbYHeya':
        return { value: cond.yheya, items: opts(yheyaItems), onChange: (v) => set('yheya', v) }
      case 'chbYMitun':
        return chk('ymitun')
      // 申込情報
      case 'txtKokkj':
        return txt('kokkj')
      case 'txtRenkj':
        return txt('renkj')
      case 'chbTeikyo':
        // 現行 chbTeikyo_CheckedChanged：チェックすると時刻を 0000・2350 にする
        return chk('teikyo', (v) => setCond((c) => ({ ...c, teikyo: v, ...(v ? { tstime1: '0000', tstime2: '2350' } : {}) })))
      case 'dtpTsymd1':
        return date('tsymd1', cond.teikyo, 'tsymd2')
      case 'dtpTsymd2':
        return date('tsymd2', cond.teikyo, undefined, () => blurRange('tsymd1', 'tsymd2', '提供日'))
      case 'txtTstime1':
        return txt('tstime1', { disabled: !cond.teikyo, onBlur: () => blurTime('tstime1') })
      case 'txtTstime2':
        return txt('tstime2', { disabled: !cond.teikyo, onBlur: () => blurTime('tstime2') })
      case 'chbKaisyu':
        return chk('kaisyu', (v) => setCond((c) => ({ ...c, kaisyu: v, ...(v ? { ketime1: '0000', ketime2: '2350' } : {}) })))
      case 'dtpKstime1':
        return date('kstime1', cond.kaisyu, 'kstime2')
      case 'dtpKstime2':
        return date('kstime2', cond.kaisyu, undefined, () => blurRange('kstime1', 'kstime2', '回収日'))
      case 'txtKetime1':
        return txt('ketime1', { disabled: !cond.kaisyu, onBlur: () => blurTime('ketime1') })
      case 'txtKetime2':
        return txt('ketime2', { disabled: !cond.kaisyu, onBlur: () => blurTime('ketime2') })
      case 'cmbTkigyo':
        return { value: cond.tkigyo, items: opts(combos.tkigyo), onChange: (v) => set('tkigyo', v) }
      case 'cmbMenu':
        return { value: cond.menu, items: opts(combos.menu), onChange: changeMenu }
      case 'cmbSyubetu':
        return { value: cond.syubetu, items: opts(syuItems), onChange: changeSyubetu }
      case 'cmbService':
        return { value: cond.service, items: opts(servItems), onChange: (v) => set('service', v) }
      case 'cmbRiyo':
        return { value: cond.riyo, items: opts(combos.shisetu), onChange: (v) => set('riyo', v) }
      case 'cmbShisetu':
        return { value: cond.shisetu, items: opts(combos.shisetu), onChange: (v) => changeShisetu(v, 'teikyo') }
      case 'cmbHeya':
        return { value: cond.heya, items: opts(heyaItems), onChange: (v) => set('heya', v) }
      case 'txtBiko':
        return txt('biko')
      // 申込締切日・変更締切日
      case 'chbMoshikomi':
        return chk('moshikomi')
      case 'dtpMoymd1':
        return date('moymd1', cond.moshikomi)
      case 'dtpMoymd2':
        return date('moymd2', cond.moshikomi, undefined, () => blurRange('moymd1', 'moymd2', '申込締切日'))
      case 'chbHenkoh':
        return chk('henkoh')
      case 'dtpHeymd1':
        return date('heymd1', cond.henkoh)
      case 'dtpHeymd2':
        return date('heymd2', cond.henkoh, undefined, () => blurRange('heymd1', 'heymd2', '変更締切日'))
      // 処理状況
      case 'rbHacall':
        return radio('hac', 'all')
      case 'rbHaczumi':
        return radio('hac', 'zumi')
      case 'rbHacmihako':
        return radio('hac', 'mihako')
      case 'chbHacybi':
        return { ...chk('hacybi'), disabled: cond.hac === 'mihako' }
      case 'dtpHacymd1':
        return date('hacymd1', cond.hacybi, 'hacymd2')
      case 'dtpHacymd2':
        return date('hacymd2', cond.hacybi)
      case 'rbKakall':
        return radio('kak', 'all')
      case 'rbKakzumi':
        return radio('kak', 'zumi')
      case 'rbKakmihako':
        return radio('kak', 'mihako')
      case 'chbKakbi':
        return { ...chk('kakbi'), disabled: cond.kak === 'mihako' }
      case 'dtpKakymd1':
        return date('kakymd1', cond.kakbi, 'kakymd2')
      case 'dtpKakymd2':
        return date('kakymd2', cond.kakbi)
      case 'rbHenall':
        return radio('hen', 'all')
      case 'rbHenari':
        return radio('hen', 'ari')
      case 'rbHennasi':
        return radio('hen', 'nasi')
      case 'chbHenbi':
        return { ...chk('henbi'), disabled: cond.hen === 'nasi' }
      case 'dtpHenymd1':
        return date('henymd1', cond.henbi, 'henymd2')
      case 'dtpHenymd2':
        return date('henymd2', cond.henbi)
      case 'chbTorizumi':
        return chk('torizumi')
      case 'rbSyunyuall':
        return radio('syunyu', 'all')
      case 'rbSyunyukak':
        return radio('syunyu', 'kak')
      case 'rbSyunyumikak':
        return radio('syunyu', 'mikak')
    }
    return undefined
  }

  const SEARCH_BTN = ['btnSearch', 'btnTorikesi', 'btnYoyaTnai', 'btnHacyTani', 'btnClear', 'btnCsv']
  const PRINT_RB: Record<string, OutMode> = { rdbPrinta: 'print', rdbExcel: 'excel', rdbPdf: 'csv' }
  const gray: CSSProperties = { background: '#D3D3D3' }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        // 現行：「発注書未発行」のときは「発注書単位」を押せない
        disabled={(n) => (busy && SEARCH_BTN.includes(n)) || (n === 'btnHacyTani' && cond.hac === 'mihako')}
        text={(c) => labels[c.n]}
        show={{ lbKensaku: searching === 'lbKensaku', lbKensaku2: searching === 'lbKensaku2', lbYoyatani: searching === 'lbYoyatani', lbHacytani: searching === 'lbHacytani' }}
        render={{
          // 現行の画面の外に置かれた使っていない一覧
          DataGridView5: null,
          dgvResult: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              key={listKey}
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No039SsKensaku"
              startEmpty={false}
              hideToolbar
              noSort
              onSelect={setSelected}
              // 現行 rowColorGray：取消済の行はグレー
              rowStyle={(r) => (String(r['取消フラグ']) === '1' ? gray : undefined)}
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
      {/* 現行 PrintDataForm（題名は「検索結果出力印刷」。CSV の丸は現行の名前 rdbPdf） */}
      <WinDialog show={prtOpen} layout={printLayout} title="検索結果出力印刷" onHide={() => setPrtOpen(false)}>
        <DesignerForm
          layout={printLayout}
          field={(c) => (PRINT_RB[c.n] ? { checked: outMode === PRINT_RB[c.n], onCheck: () => setOutMode(PRINT_RB[c.n]) } : undefined)}
          text={(c) => (c.n === 'lbHyodai' ? '検索結果出力' : undefined)}
          disabled={(n) => busy && n === 'btnPrint'}
          onButton={(n) => (n === 'btnPrint' ? void print() : n === 'btnClose' ? setPrtOpen(false) : undefined)}
        />
      </WinDialog>
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
