// No.16 見積のみ登録（現行 Act.Yoyaku.MitumoriSakusei の FormMitumoriSakusei）
//
// 現行は No.8 施設予約の写しを直した画面。Web版も No.8 の画面の作りを写し、違うところを現行のとおりにした。
//   ・予約段階・請求・応対・特記・預り金・打合・帳票（事業計画書など）・編集中の印は無い
//   ・「読込」は見積のみ（段階 M）の予約だけ。ほかは「入力された予約番号は見積のみ登録ではありません。施設予約画面で処理してください。」
//     見積のみの予約を読んだときは「登録/更新」は押せない（直すと押せて赤紫）
//   ・予約コピー（btnYoyCopy）：コピー元の予約番号を入れて「読込」。コピー元を読み、新しい予約番号を採番して予約詳細・備品・諸室・サポートを写し、
//     予約共通を「見積のみ」で追加する（サーバー）。そのあとは登録/更新が赤紫。コピーしたあとは一覧の「詳細」は「いったん登録を行ってください。」
//   ・登録/更新（btnMitumoriTouroku）：確認・止めるメッセージはサーバーが現行の順で返す（No.8 と同じ形）。予約状況（f_yoyakujyokyo）は作らない
//   ・見積作成（btnPrtMitumori）：作業用の詳細の確認・詳細の件数・市負担/減免率の確認・略称の長さを画面で見てから、サーバーが見積を作る。
//     作った見積番号で No.18 見積照会を開き、閉じたら見積履歴を読み直す
//   ・見積履歴（dgvRireki）：行を選んで「見積照会」で No.18 を見積番号で開く
//   ・一覧の「選択」は No.17 見積詳細（No.11 予約詳細の画面を見積詳細として開く。2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」）
// 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no016.json'
import No015KokyakuSyokai from './No015KokyakuSyokai'
import WinDialog from '../../components/WinDialog'
import no015Layout from '../../layouts/no015.json'
import No012YoyakuSyokai from './No012YoyakuSyokai'
import no012Layout from '../../layouts/no012.json'
import No018MitumoriSyokai from './No018MitumoriSyokai'
import No011ShisetuYoyakuSyosai from './No011ShisetuYoyakuSyosai'
import No009SSInput from './No009SSInput'
import no018Layout from '../../layouts/no018.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'

const TITLE = '見積作成'
const API = '/yoyaku/no016'

interface Code {
  cd: string
  nm: string
  suuji?: number
}
interface Combos {
  genmen: Code[]
  saiji: Code[]
  tanto: Code[]
  mokuteki: Code[]
  yusen: Code[]
  naiyo: Code[]
  ryuui: Code[]
  shisetu: Code[]
}
interface Syosai {
  eda: string
  yoyeda: number
  work: boolean
  sisenm: string
  heyanm: string
  siyou: string
  youbi: string
  h1: string
  h2: string
  sta: string
  end: string
  torflg: number
  uchi: string
  syo: string
  bih: string
  zatu: string
  ryo: string
  memo: string
  can: string
}
interface Rireki {
  mituno: string
  kin: string
  ast: string
}
type K = Record<string, string | number>
interface Form {
  tx: Record<string, string>
  sel: Record<string, string>
  chk: Record<string, boolean>
}
interface Confirm {
  id: string
  title: string
  message: string
  yesNo: boolean
  okText?: string | null
  cancelText?: string | null
  defaultCancel: boolean
  proceedOnCancel: boolean
}
type PostResult =
  | { ok: true; message: string; warnings: Message[]; form: Form }
  | { ok: false; messages: Message[]; confirm: Confirm | null; form: Form | null; warnings: Message[] }
const EMPTY: Form = { tx: {}, sel: {}, chk: {} }
interface Yoyaku {
  yoyano: string
  isNew: boolean
  hasWork: boolean
  k: K
  alert: string
  syosai: Syosai[]
  rireki: Rireki[]
  supports: { n: number; mihac: number }
  btn: Record<string, boolean>
  messages: Message[]
}
interface Tanto {
  no: number
  renkj: string
  renkn: string
  rensyo: string
  rentel: string
  renfax: string
  renkei: string
  mail1: string
}
interface Kokyaku extends Record<string, unknown> {
  tanto: Tanto[]
  alert: string
}

const REN_TX = ['cmbRenkj', 'txtRenkn', 'txtRensyo', 'txtTelNum', 'txtFaxNum', 'txtKeiNum', 'txtMail1']
const KOK_TX = ['txtKokkj', 'txtKokkn', 'txtKokRya', 'txtZipNum', 'txtAddr1', 'txtAddr2', 'txtAddr3', 'txtAddr4', 'txtDaikj', 'txtDaikn', 'txtDaiyak', 'txtBiko2', ...REN_TX]
const n0 = (v: unknown) => Number(v ?? 0).toLocaleString('ja-JP')
const opt = (cs: Code[] | undefined) => (cs ?? []).map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
const pick = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => Number(c.cd) === Number(v) && String(v) !== '')?.cd ?? ''
const pickS = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => c.cd === String(v ?? ''))?.cd ?? ''
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}/${String(d.getDate()).padStart(2, '0')}`
}
const isoToday = () => today().replace(/\//g, '-')
const makeSdhms = () => {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return `${p(d.getFullYear() % 100)}${p(d.getMonth() + 1)}${p(d.getDate())}${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`
}
/**
 * 画面を開いたときの見積備考②。2026/12/07 現行アプリとの見比べで直した：Designer には文字が入っているが、現行は Load の ClearAll で
 * txtMituBiko2.Text = "" にするので、開いた直後・新規作成は空。予約を読むと予約の値になる
 */
const MITU_BIKO2 = ''

/**
 * 読み込んだ予約（と読み込んだ顧客）から、画面の値（直す前の値）を作る。
 * 予約コピーではコピー元を読んだ結果からこの値を作ってサーバーへ送る（現行：コピー元を画面に出してから KyotuTouroku）。
 */
function baseOf(y: Yoyaku | null, kok: Kokyaku | null, renIdx: number, combos: Combos | null, kokcd: string) {
  const k: K = y?.k ?? {}
  const kk = (kok ?? {}) as Record<string, unknown>
  const ren = kok && renIdx >= 0 ? kok.tanto[renIdx] : undefined
  const v = (name: string) => String((kok ? kk[name] : k[name]) ?? '')
  const T: Record<string, string> = {
    txtYoyakuDankai: String(k.dankaiNm ?? ''),
    txtJyoutai: String(k.jyoutai ?? ''),
    txtStartDate: String(k.startDate ?? ''),
    txtEndDate: String(k.endDate ?? ''),
    txtEventCnt: y ? String(k.evesu) : '',
    txtNinzu: y ? String(k.ninzu) : '',
    txtSaijiName: String(k.moyonm ?? ''),
    txtSaijiRya: String(k.moyorya ?? ''),
    txtKokkj: v('kokkj'),
    txtKokkn: v('kokkn'),
    txtKokRya: v('kokrya'),
    txtZipNum: v('kokpst'),
    txtAddr1: v('addr1'),
    txtAddr2: v('addr2'),
    txtAddr3: v('addr3'),
    txtAddr4: v('addr4'),
    txtDaikj: v('daikj'),
    txtDaikn: v('daikn'),
    txtDaiyak: v('daiyak'),
    txtRenkn: ren ? ren.renkn : String(k.renkn ?? ''),
    txtRensyo: ren ? ren.rensyo : String(k.rensyo ?? ''),
    txtTelNum: ren ? ren.rentel : String(k.rentel ?? ''),
    txtFaxNum: ren ? ren.renfax : String(k.renfax ?? ''),
    txtKeiNum: ren ? ren.renkei : String(k.renkei ?? ''),
    txtMail1: ren ? ren.mail1 : String(k.mail1 ?? ''),
    txtWebNum: String(k.webNum ?? ''),
    txtTourokuDate: String(k.yoyakb ?? ''),
    txtBiko1: String(k.biko1 ?? ''),
    txtBiko2: kok ? String(kk.biko2 ?? '') : String(k.biko2 ?? ''),
    txtMituBiko2: y && !y.isNew ? String(k.biko3 ?? '') : MITU_BIKO2,
    txtMituMemo: String(k.memo ?? ''),
  }
  const tx: Record<string, string> = { ...T, txtYoybn: y?.yoyano ?? '', txtKokcd: kokcd, cmbRenkj: ren ? ren.renkj : String(k.renkj ?? '') }
  const sel: Record<string, string> = {
    cmbSaiji: pick(combos?.saiji, k.saiji),
    cmbTanto1: kok ? pick(combos?.tanto, kk.tantcd) : pick(combos?.tanto, k.tantcd1),
    cmbTanto2: pick(combos?.tanto, k.tantcd2),
    cmbGenmencd: kok ? pick(combos?.genmen, kk.genmcd) : pick(combos?.genmen, k.genmcd),
    numGenmenRate: String((kok ? kk.genmri : k.genmri) ?? 0),
    cmbMokutekicd: pick(combos?.mokuteki, k.mokucd),
    cmbYusen: pickS(combos?.yusen, k.usenkbn),
    cmbNaiyo: pickS(combos?.naiyo, k.jankbn),
    cmbRyuui: kok ? pickS(combos?.ryuui, kk.ryucd) : pickS(combos?.ryuui, k.ryukbn),
  }
  const chk: Record<string, boolean> = {
    chkRieki: kok ? Number(kk.syuflg) === 1 : Number(k.rieflg) === 1,
    chkOto: kok ? Number(kk.otoflg) === 1 : Number(k.otoflg) === 1,
    chkWebReg: String(k.webNum ?? '') !== '',
    ChkUsen: Number(k.usenflg) === 1,
    TekiF: Number(k.tekiflg) === 1,
    SftnF: Number(kok ? kk.sftnflg : k.sftnflg) === 1,
  }
  return { T, tx, sel, chk }
}

interface Props {
  user: LoginUser
  yoyano?: string
  kokcd?: string
  onClose: () => void
}

export default function No016MitumoriSakusei({ yoyano: initYoyano = '', kokcd: initKokcd = '', onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [yoyano, setYoyano] = useState(initYoyano)
  const [yoybnCP, setYoybnCP] = useState('')
  const [kokcd, setKokcd] = useState(initKokcd)
  const [y, setY] = useState<Yoyaku | null>(null)
  const [kok, setKok] = useState<Kokyaku | null>(null)
  const [renIdx, setRenIdx] = useState(0)
  const [tDisp, setTDisp] = useState(false)
  const [busy, setBusy] = useState(false)
  // 見積詳細枝番情報一覧の出力様式選択（2026-12-04 古屋さん依頼「取りこぼし一覧」）
  const [prtIchiran, setPrtIchiran] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [sub, setSub] = useState<'kokyaku' | 'yoyaku' | 'mitumori' | null>(null)
  // No.18 見積照会で開く見積番号（見積作成で作った番号・見積履歴で選んだ番号）
  const [mituOpen, setMituOpen] = useState('')
  const [rirekiSel, setRirekiSel] = useState(-1)
  // 予約をコピーした（現行 CopyFLG。登録/更新するまで一覧の「詳細」は開かない）
  /** 現行 Update_Chk（起動した直後は False、初期化・顧客読込で True） */
  const [updChk, setUpdChk] = useState(false)
  const [copied, setCopied] = useState(false)
  // 開いている見積詳細（No.17）の枝番。2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
  const [detail, setDetail] = useState<number | null>(null)
  // 見積詳細から戻った（現行は No.17 を閉じると DialogResult が Cancel になり、登録/更新が赤紫になる）
  const [afterDetail, setAfterDetail] = useState(false)
  // サポートサービス入力（No.9）を開いている・サポート料が変わって戻った（現行：登録/更新が赤紫、見積作成は押せない）2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
  const [ss, setSs] = useState(false)
  const [ssChanged, setSsChanged] = useState(false)
  const [ed, setEd] = useState<Form>(EMPTY)
  const [kokDirty, setKokDirty] = useState(false)
  const [confirm, setConfirm] = useState<Confirm | null>(null)
  const pending = useRef<{ form: Form; answers: Record<string, boolean>; back: Form | null } | { after: () => void } | null>(null)
  const sdhms = useRef(makeSdhms())
  const [sise, setSise] = useState('')
  const [heyaList, setHeyaList] = useState<Code[]>([])
  const [heyaTxt, setHeyaTxt] = useState('')
  const [siyoub, setSiyoub] = useState(isoToday())
  const [amPmNt, setAmPmNt] = useState({ chkAM: false, chkPM: false, chkNT: false })

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const notYet = (t: string) => setMessages([{ title: TITLE, message: `「${t}」は準備中です。` }])

  useEffect(() => {
    document.title = '見積のみ登録'
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
    if (initYoyano) void readYoyaku(initYoyano)
    else if (initKokcd) void readKokyaku(initKokcd)
    return () => {
      // 現行 FormClosed → DeleteWorkData
      void apiSend('DELETE', `${API}/work`, { sdhms: sdhms.current }).catch(() => undefined)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 予約読込（現行 btnYoyRead_Click → ReadYoyaku(0)・ReadMitumori）。keep：採番のあと（入れた値・読んだ顧客はそのまま） */
  const readYoyaku = async (no: string, before: Message[] = [], keep = false) => {
    const v = no.trim()
    if (v === '') return setMessages([{ title: TITLE, message: '予約番号を入力してください。' }])
    if (v.length < 7) return setMessages([{ title: TITLE, message: '予約番号を正しく入力してください。' }])
    setBusy(true)
    try {
      const r = await apiGet<Yoyaku>(`${API}/yoyaku?yoyano=${encodeURIComponent(v)}&sdhms=${sdhms.current}`)
      setY(r)
      if (before.length > 0 || r.messages.length > 0) setMessages([...before, ...r.messages])
      setYoyano(r.yoyano)
      setRirekiSel(-1)
      if (!keep) {
        setEd(EMPTY)
        setKokDirty(false)
        setKokcd(String(r.k.kokcd))
        setKok(null)
        setRenIdx(-1)
        setCopied(false)
        setAfterDetail(false)
        setSsChanged(false)
      }
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /** 顧客読込（現行 btnKokRead_Click → ReadKokyaku） */
  const readKokyaku = async (cd: string) => {
    if (cd.trim() === '') return setMessages([{ title: TITLE, message: '顧客コードを入力してください。' }])
    try {
      const r = await apiGet<Kokyaku>(`${API}/kokyaku?kokcd=${encodeURIComponent(cd.trim())}`)
      setKok(r)
      setRenIdx(r.tanto.length > 0 ? 0 : -1)
      if (y) setKokDirty(true)
      setUpdChk(true)
      setEd((x) => ({ tx: Object.fromEntries(Object.entries(x.tx).filter(([n]) => !KOK_TX.includes(n))), sel: x.sel, chk: x.chk }))
    } catch (e) {
      fail(e)
    }
  }

  /** 見積履歴を読み直す（現行 ReadMitumori） */
  const readRireki = async (no: string) => {
    try {
      const r = await apiGet<{ rireki: Rireki[] }>(`${API}/rireki?yoyano=${no}`)
      setY((x) => (x ? { ...x, rireki: r.rireki } : x))
      setRirekiSel(-1)
    } catch (e) {
      fail(e)
    }
  }

  const ask = (message: string, after: () => void, yesNo = false) => {
    pending.current = { after }
    setConfirm({ id: '', title: TITLE, message, yesNo, defaultCancel: true, proceedOnCancel: false })
  }
  /** 直したまま離れるときの確認（現行「見積データが変更されております。破棄してもよろしいですか。」） */
  const discardCheck = (after: () => void) => (dirty ? ask('見積データが変更されております。破棄してもよろしいですか。', after) : after())
  /** 作業用の詳細があるまま離れるときの確認 */
  const workCheck = (after: () => void) => (y?.hasWork ? ask('未登録の見積詳細データがあります。破棄してもよろしいですか。', after) : after())
  const deleteWork = () => apiSend('DELETE', `${API}/work`, { sdhms: sdhms.current }).catch(() => undefined)

  /** 採番（現行 btnSaiban_Click） */
  const saiban = async () => {
    setBusy(true)
    try {
      const r = await apiSend<{ yoyano: string }>('POST', `${API}/saiban`, {})
      await readYoyaku(r.yoyano, [], true)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /**
   * 予約コピー（現行 btnYoyCopy_Click → ReadYoyaku(1)・KyotuTouroku("見積")）
   *   コピー元を読み（段階は見ない）、その値で画面の値を作ってサーバーへ送る。サーバーが採番・写し・予約共通の追加をする。
   *   終わったら新しい予約番号を読む（登録/更新は赤紫。現行 btnMitumoriTouroku_Color_CHG）
   */
  const copy = async () => {
    const src = yoybnCP.trim()
    if (src === '') return setMessages([{ title: TITLE, message: '予約番号を入力してください。' }])
    if (src.length < 7) return setMessages([{ title: TITLE, message: '予約番号を正しく入力してください。' }])
    setBusy(true)
    try {
      const s = await apiGet<Yoyaku>(`${API}/yoyaku?yoyano=${encodeURIComponent(src)}&copy=1`)
      const base = baseOf(s, null, -1, combos, String(s.k.kokcd))
      const r = await apiSend<{ ok: boolean; yoyano: string; messages?: Message[]; warnings: Message[] }>('POST', `${API}/copy`, {
        src: s.yoyano,
        tx: base.tx,
        sel: base.sel,
        chk: base.chk,
      })
      if (!r.ok) return setMessages([...(r.warnings ?? []), ...(r.messages ?? [])])
      await readYoyaku(r.yoyano, [...s.messages, ...r.warnings])
      setCopied(true)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  const reloadGrid = async (no: string) => {
    const r = await apiGet<{ syosai: Syosai[]; hasWork: boolean; startDate: string; endDate: string }>(`${API}/grid?yoyano=${no}&sdhms=${sdhms.current}`)
    setY((x) => (x ? { ...x, syosai: r.syosai, hasWork: r.hasWork, k: { ...x.k, startDate: r.startDate, endDate: r.endDate } } : x))
  }
  const loadHeya = async (cd: string, ymd: string) => {
    if (cd === '') return setHeyaList([])
    try {
      const r = await apiGet<{ list: Code[] }>(`${API}/heya?sisecd=${cd}&siyoub=${ymd.replace(/-/g, '')}`)
      setHeyaList(r.list)
    } catch (e) {
      fail(e)
    }
  }
  const checkHeya = async () => {
    let t = heyaTxt.trim()
    if (t === '') return
    if (/^\d+$/.test(t)) t = t.padStart(4, '0')
    const hit = heyaList.find((h) => t.startsWith(h.cd))
    if (hit) return setHeyaTxt(`${hit.cd} : ${hit.nm}`)
    try {
      const r = await apiGet<{ heya: Code | null }>(`${API}/heya?sisecd=${sise}&siyoub=${siyoub.replace(/-/g, '')}&heyacd=${encodeURIComponent(t.slice(0, 4))}`)
      if (r.heya) {
        setHeyaList((x) => [...x, r.heya as Code])
        return setHeyaTxt(`${r.heya.cd} : ${r.heya.nm}`)
      }
    } catch {
      // 見つからなければ下のメッセージ
    }
    setHeyaTxt('')
    setMessages([{ title: '警告', message: '部屋コードが正しくありません。' }])
  }
  /** 新規作成（現行 btnNew_Click） */
  const shinki = async () => {
    const hcd = heyaTxt.slice(0, 4)
    setBusy(true)
    try {
      const r = await apiSend<{ warnings: Message[] }>('POST', `${API}/shinki`, {
        yoyano: y?.yoyano ?? '',
        sdhms: sdhms.current,
        sisecd: sise,
        heyacd: heyaList.some((h) => h.cd === hcd) ? hcd : '',
        siyoub: Number(siyoub.replace(/-/g, '')),
        am: amPmNt.chkAM,
        pm: amPmNt.chkPM,
        nt: amPmNt.chkNT,
        genmcd: sv('cmbGenmencd'),
        genmri: Number(sv('numGenmenRate') || 0),
      })
      if (r.warnings.length > 0) setMessages(r.warnings)
      if (y) await reloadGrid(y.yoyano)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /** 初期化（現行 btnClearAll_Click） */
  const clearAll = () => {
    void deleteWork()
    setEd(EMPTY)
    setKokDirty(false)
    setCopied(false)
    setY(null)
    setKok(null)
    setYoyano('')
    setYoybnCP('')
    setKokcd('')
    setRirekiSel(-1)
    sdhms.current = makeSdhms()
    setUpdChk(true)
  }

  // ── 表示する値
  const k = y?.k ?? {}
  const kk = (kok ?? {}) as Record<string, unknown>
  const base = baseOf(y, kok, renIdx, combos, kokcd)
  const T = base.T
  const yusen = combos?.yusen.find((c) => c.cd === String(k.usenkbn ?? ''))
  const M: Record<string, number | undefined> = y
    ? {
        txtShisetuR: Number(k.shisetuR), txtSyoshituR: Number(k.syoshituR), txtReidanR: Number(k.reidanR), txtEnchoR: Number(k.enchoR),
        txtSyoEnchoR: Number(k.syoEnchoR), txtZatuR: Number(k.zatuR), txtSupsR: Number(k.supsR), txtChosei1R: Number(k.chosei1R),
        txtChosei2R: Number(k.chosei2R), txtBihinR: Number(k.bihinR), txtSonotaR: Number(k.sonotaR), txtPenaltyR: Number(k.penaltyR),
        txtWarikinR: Number(k.warikinR), txtTotalR: Number(k.totalR), txtKoFTG: Number(k.koFTG), txtShFTG: Number(k.shFTG),
      }
    : {}
  // 現行 ReadYoyaku：調整額の見出し（いつも同じ文字）
  const FIXED: Record<string, string> = { txtChotitle1: '調整額割引', txtChotitle2: '調整額加算', txtChoFgo1: '▲', txtChoFgo2: '' }
  const tx = (n: string) => (n in ed.tx ? ed.tx[n] : (base.tx[n] ?? ''))
  const sv = (n: string) => (n in ed.sel ? ed.sel[n] : (base.sel[n] ?? ''))
  const ck = (n: string) => (n in ed.chk ? ed.chk[n] : !!base.chk[n])
  const form = (): Form => ({ tx: { ...base.tx, ...ed.tx }, sel: { ...base.sel, ...ed.sel }, chk: { ...base.chk, ...ed.chk } })
  // 直した（採番・新規作成・コピーも同じ。現行 btnMitumoriTouroku_Color_CHG → 登録/更新が赤紫）
  const dirty =
    !!y?.isNew ||
    !!y?.hasWork ||
    copied ||
    afterDetail ||
    ssChanged ||
    kokDirty ||
    kokcd !== String(k.kokcd ?? '') ||
    Object.keys(ed.tx).length + Object.keys(ed.sel).length + Object.keys(ed.chk).length > 0
  // 予約を読む前（現行：初期化・顧客読込のあと Update_Chk が True になり、欄を直すと btnMitumoriTouroku_Color_CHG で登録/更新が赤紫で押せる。
  // 押すと詳細が 0 件なので「見積詳細データを1件以上…」。起動した直後は Update_Chk が False なので変わらない）2026-12-04
  const dirtyNoY = !y && updChk && Object.keys(ed.tx).length + Object.keys(ed.sel).length + Object.keys(ed.chk).length > 0
  const setTx = (n: string, v: string) => setEd((x) => ({ ...x, tx: { ...x.tx, [n]: v } }))
  const setSel = (n: string, v: string) =>
    setEd((x) => {
      const sel = { ...x.sel, [n]: v }
      if (n === 'cmbGenmencd' && v === '') sel.numGenmenRate = '0'
      return { ...x, sel }
    })
  const setChk = (n: string, v: boolean) => setEd((x) => ({ ...x, chk: { ...x.chk, [n]: v } }))
  const checkOto = async (v: boolean) => {
    const cd = kokcd.trim()
    if (!v && cd !== '') {
      try {
        const r = await apiGet<Kokyaku>(`${API}/kokyaku?kokcd=${encodeURIComponent(cd)}`)
        if (Number(r.otoflg) === 1) return setMessages([{ title: TITLE, message: '音注意顧客のため解除できません。' }])
      } catch {
        // 顧客が無ければ音注意顧客ではない
      }
    }
    setChk('chkOto', v)
  }
  const ryaku = (from: string, to: string) => () => {
    const s = tx(from)
    if (s.length === 0 || tx(to).length !== 0) return
    setTx(to, s.slice(0, 15))
  }
  const RO_T = ['txtYoyakuDankai', 'txtJyoutai', 'txtStartDate', 'txtEndDate', 'txtTourokuDate']

  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n in FIXED) return { value: y ? FIXED[c.n] : '', readOnly: true }
    if (c.n in T) {
      const ro = !!c.ro || RO_T.includes(c.n)
      const bind: FieldBind = { value: tx(c.n), readOnly: ro }
      if (ro) return bind
      bind.onChange = (s) => setTx(c.n, s)
      if (c.n === 'txtSaijiName') bind.onBlur = ryaku('txtSaijiName', 'txtSaijiRya')
      if (c.n === 'txtKokkj') bind.onBlur = ryaku('txtKokkj', 'txtKokRya')
      if (c.n === 'txtEventCnt' || c.n === 'txtWebNum') bind.align = 'right'
      return bind
    }
    if (c.n in M) return { value: y ? n0(M[c.n]) : '0', readOnly: true, align: 'right', style: c.n === 'txtPenaltyR' && Number(M[c.n] ?? 0) !== 0 ? { color: 'red' } : undefined }
    const sel = (items: { value: string; label: string }[]): FieldBind => ({ value: sv(c.n), items, onChange: (s) => setSel(c.n, s) })
    const chk = (): FieldBind => ({ checked: ck(c.n), onCheck: (v) => setChk(c.n, v) })
    switch (c.n) {
      case 'txtYoybn':
        return { value: yoyano, readOnly: !!y, inputMode: 'numeric', maxLength: 7, onChange: (s) => setYoyano(s.replace(/[^0-9]/g, '')), onKeyDown: (e) => e.key === 'Enter' && void readYoyaku(yoyano) }
      case 'txtYoybnCP':
        return { value: yoybnCP, readOnly: !!y, inputMode: 'numeric', maxLength: 7, onChange: (s) => setYoybnCP(s.replace(/[^0-9]/g, '')) }
      case 'txtKokcd':
        return { value: kokcd, inputMode: 'numeric', maxLength: 6, onChange: (s) => setKokcd(s.replace(/[^0-9]/g, '')), onKeyDown: (e) => e.key === 'Enter' && void readKokyaku(kokcd) }
      case 'cmbSaiji':
        return sel(opt(combos?.saiji))
      case 'cmbTanto1':
      case 'cmbTanto2':
        return sel(opt(combos?.tanto))
      case 'cmbGenmencd':
        return sel(opt(combos?.genmen))
      case 'numGenmenRate':
        return {
          value: sv('numGenmenRate'),
          // 現行 SetGenmen：減免理由が空なら Enabled = False（押せない見た目）2026-12-04
          disabled: sv('cmbGenmencd') === '',
          align: 'right',
          inputMode: 'numeric',
          maxLength: 3,
          onChange: (s) => setSel('numGenmenRate', s.replace(/[^0-9]/g, '')),
        }
      case 'cmbMokutekicd':
        return sel(opt(combos?.mokuteki))
      case 'cmbYusen':
        return sel(opt(combos?.yusen))
      case 'cmbNaiyo':
        return sel(opt(combos?.naiyo))
      case 'cmbRyuui':
        return sel(opt(combos?.ryuui))
      case 'cmbRenkj': {
        const items = (kok?.tanto ?? []).map((t, i) => ({ value: String(i), label: t.renkj }))
        if (kok)
          return {
            value: renIdx >= 0 ? String(renIdx) : '',
            items,
            onChange: (s) => {
              setRenIdx(s === '' ? -1 : Number(s))
              setEd((x) => ({ ...x, tx: Object.fromEntries(Object.entries(x.tx).filter(([n]) => !REN_TX.includes(n))) }))
            },
          }
        return undefined
      }
      case 'cmbShisetu':
        return { value: sise, items: opt(combos?.shisetu), onChange: (s) => { setSise(s); void loadHeya(s, siyoub) } }
      case 'dtpShiyoubi':
        return {
          value: siyoub,
          onChange: (s) => {
            if (s === '') return
            setSiyoub(s)
            if (sise === '') return setMessages([{ title: '警告', message: '施設コードをセットしてください。' }])
            void loadHeya(sise, s)
          },
        }
      case 'chkRieki':
        return { ...chk(), disabled: !!y && !b.chkRieki }
      case 'chkWebReg':
      case 'ChkUsen':
        return chk()
      case 'chkOto':
        return { checked: ck('chkOto'), onCheck: (v) => void checkOto(v) }
      case 'ChkUsenM':
        return { checked: Number(k.usenflg) === 1, disabled: true }
      case 'chkAM':
      case 'chkPM':
      case 'chkNT':
        return { checked: amPmNt[c.n], onCheck: (v) => setAmPmNt((x) => ({ ...x, [c.n]: v })) }
      case 'chkTDisp':
        // 現行は「取消除く」をいつでも押せる 2026-12-04
        return { checked: tDisp, onCheck: setTDisp }
    }
    return undefined
  }

  // ── ボタン
  const b = y?.btn ?? {}
  const disabled = (n: string) => {
    if (n === 'btnClose' || n === 'btnClearAll' || n === 'btnYoyakuSyokai') return false
    if (n === 'btnYoyRead' || n === 'btnSaiban') return !!y || busy
    // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せないとか違いがあるのはなぜ」：現行は予約コピー・変更履歴・一覧出力・サポートサービス入力・見積照会を
    // いつでも押せる（Enabled を変えていない。押すとメッセージや空の画面になる）
    if (n === 'btnYoyCopy' || n === 'btnHenkoRireki' || n === 'btnIchiranP' || n === 'btnSSinp' || n === 'btnMitusyo') return busy
    if (n === 'btnNew') return busy || (!!y && !b.btnNew)
    if (n === 'btnKokRead') return y ? !b.btnKokRead : false
    if (n === 'btnKokyakuSyokai') return y ? !b.btnKokyakuSyokai : false
    if (!y) return n === 'btnMitumoriTouroku' ? busy || !dirtyNoY : true
    if (n === 'btnMitumoriTouroku') return busy || !(dirty || b.btnMitumoriTouroku)
    if (n === 'btnPrtMitumori' && ssChanged) return true
    if (n in b) return !b[n] || busy
    return false
  }
  const buttonClass = (n: string): string | undefined => {
    if (!y) return n === 'btnMitumoriTouroku' && dirtyNoY ? 'win-fc-fuchsia' : undefined
    if (n === 'btnMitumoriTouroku' && dirty) return 'win-fc-fuchsia'
    if (n === 'btnSSinp') return `${y.supports.n > 0 ? 'win-bc-inactive ' : ''}win-fc-hot`
    return undefined
  }
  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        // 現行 btnClose_Click：作業用の詳細の確認（OK ですぐ消す）→ 直した確認
        return workCheck(() => {
          if (y?.hasWork) void deleteWork()
          discardCheck(onClose)
        })
      case 'btnClearAll':
        return workCheck(() => discardCheck(clearAll))
      case 'btnSaiban':
        return void saiban()
      case 'btnYoyCopy':
        return void copy()
      case 'btnNew':
        return void shinki()
      case 'btnMitumoriTouroku':
        if (!y) return setMessages([{ title: TITLE, message: '見積詳細データを1件以上持っていない場合は登録できません。' }])
        return post(form(), {})
      case 'btnYoyRead':
        return void readYoyaku(yoyano)
      case 'btnKokRead':
        return void readKokyaku(kokcd)
      case 'btnKokyakuSyokai':
        return setSub('kokyaku')
      case 'btnYoyakuSyokai':
        // 予約照会（現行：作業用の詳細があれば確認して消し、顧客コードを渡して No.12 を開く）
        return workCheck(() => {
          if (y?.hasWork) void deleteWork()
          setSub('yoyaku')
        })
      case 'btnPrtMitumori':
        return startMitumori()
      case 'btnMitusyo': {
        // 見積照会（現行 btnMitusyo_Click：見積履歴で選んだ行の見積番号で No.18 を開く）
        const r = y?.rireki[rirekiSel]
        if (!r) return setMessages([{ title: '', message: '行を選択してください' }])
        setMituOpen(r.mituno)
        return setSub('mitumori')
      }
      case 'btnSSinp':
        // サポートサービス入力（現行 btnSSinp_Click：予約番号を渡して No.9 を開く。No.16 は直したあとでも開ける）
        if (!y) return setMessages([{ title: '見積作成', message: '予約番号が未入力の場合はサポートサービスの入力はできません。' }])
        return setSs(true)
      case 'btnHenkoRireki':
        // 予約変更履歴（現行：別のプログラムとして開く）。Web版は新しいタブで No.13
        return void window.open(`${window.location.pathname}#/yoyaku/no013?yoyano=${encodeURIComponent(y?.yoyano ?? yoyano)}`, '_blank')
      case 'btnIchiranP':
        // 見積詳細枝番情報一覧（現行 btnIchiranP_Click：出力様式選択 → プリンタ・EXCEL・PDF）2026-12-04 古屋さん依頼「取りこぼし一覧」
        return setPrtIchiran(true)
      default: {
        const c = (layout as DLayout).ctls.find((x) => x.n === n)
        return notYet(String(c?.text ?? n).replace(/\s+/g, ''))
      }
    }
  }
  /**
   * 見積詳細枝番情報一覧の出力（現行 btnIchiranP_Click。No.8 の予約詳細枝番情報一覧と同じ形）
   *   一覧の行はサーバーが作り直す（画面の一覧と同じ）。見出しの担当者・利用開始日・終了日・顧客名・催事名は画面の値。
   *   「取消除く」（tDisp）なら取消の行を出さない（現行 chkTDisp）
   */
  const outputIchiran = async (mode: OutputMode) => {
    // 2026-12-04：現行は予約を読む前も出せる（行の無い一覧）
    const body = {
      yoyano: y?.yoyano ?? '',
      sdhms: sdhms.current,
      tanto: (combos?.tanto ?? []).find((c) => c.cd === sv('cmbTanto1'))?.nm ?? '',
      startDate: tx('txtStartDate'),
      endDate: tx('txtEndDate'),
      kokkj: tx('txtKokkj'),
      saiji: tx('txtSaijiName'),
      tDisp,
    }
    try {
      if (mode === 'excel') await downloadFile(`${API}/print/ichiran`, { ...body, format: 'xlsx' }, '見積詳細枝番情報一覧.xlsx')
      else await openPrintPreview(`${API}/print/ichiran`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
    }
  }
  /**
   * 見積作成（現行 btnPrtMitumori_Click）
   *   ① 作業用の詳細があれば「未登録の見積詳細データは、書類に反映されません。」 ② 詳細が無ければ止める
   *   ③ 市負担適用有で減免率（はい・いいえ） ④ 減免率が読んだときと違う（OK・キャンセル） ⑤ 略称の長さ
   *   ⑥ サーバーが見積を作る → 見積番号で No.18 を開き、閉じたら見積履歴を読み直す
   */
  const startMitumori = () => {
    if (!y) return
    const genmri = Number(sv('numGenmenRate') || 0)
    const go = () => {
      setBusy(true)
      apiSend<{ ok: boolean; mitubn: number; messages: Message[] }>('POST', `${API}/mitumori`, { yoyano: y.yoyano })
        .then((r) => {
          if (r.messages.length > 0) setMessages(r.messages)
          if (!r.ok) return
          setMituOpen(String(r.mitubn))
          setSub('mitumori')
        })
        .catch(fail)
        .finally(() => setBusy(false))
    }
    const step5 = () => {
      if (tx('txtSaijiRya').length > 15) return setMessages([{ title: TITLE, message: '催事略称は15文字以内で設定してください。' }])
      if (tx('txtKokRya').length > 15) return setMessages([{ title: TITLE, message: '顧客略称は15文字以内で設定してください。' }])
      go()
    }
    const step4 = () =>
      Number(k.genmri ?? 0) !== genmri
        ? ask('減免率が設定または変更されています。\n登録/更新すると入力された減免率により施設使用料が計算されます。\n諸室使用料は諸室入力画面で修正して下さい。', step5)
        : step5()
    const step3 = () => (genmri !== 0 && ck('TekiF') ? ask('市負担適用有で減免率が設定されますが、よろしいですか？', step4, true) : step4())
    const step2 = () => (y.syosai.length <= 0 ? setMessages([{ title: TITLE, message: '見積詳細データを1件以上持っていない場合は登録できません。' }]) : step3())
    if (y.hasWork) return ask('未登録の見積詳細データは、書類に反映されません。', step2)
    step2()
  }
  /** 登録/更新を送る（確認が返ってきたら答えを待つ。No.8 と同じ） */
  const post = (f: Form, answers: Record<string, boolean>) => {
    if (!y) return
    setBusy(true)
    apiSend<PostResult>('POST', `${API}/touroku`, { yoyano: y.yoyano, sdhms: sdhms.current, ...f, answers })
      .then((r) => {
        if (r.ok) {
          pending.current = null
          return readYoyaku(y.yoyano, [...r.warnings, { title: TITLE, message: r.message }])
        }
        if (r.confirm) {
          pending.current = { form: f, answers, back: r.form }
          if (r.warnings.length > 0) setMessages(r.warnings)
          setConfirm(r.confirm)
          return
        }
        pending.current = null
        applyForm(r.form)
        const ms = [...r.warnings, ...r.messages]
        if (ms.length > 0) setMessages(ms)
      })
      .catch(fail)
      .finally(() => setBusy(false))
  }
  const applyForm = (f: Form | null) => {
    if (!f) return
    const cur = form()
    const diff = <V,>(a: Record<string, V>, b2: Record<string, V>) => Object.fromEntries(Object.entries(a).filter(([n, v]) => b2[n] !== v))
    setEd((x) => ({ tx: { ...x.tx, ...diff(f.tx, cur.tx) }, sel: { ...x.sel, ...diff(f.sel, cur.sel) }, chk: { ...x.chk, ...diff(f.chk, cur.chk) } }))
  }
  const onConfirm = (ok: boolean) => {
    const c = confirm
    const p = pending.current
    setConfirm(null)
    pending.current = null
    if (!c || !p) return
    if ('after' in p) return ok ? p.after() : undefined
    if (ok || c.proceedOnCancel) return post(p.form, { ...p.answers, [c.id]: ok })
    applyForm(p.back)
  }

  const text = (c: DCtl): string | undefined => {
    switch (c.n) {
      case 'lblAlert':
        return kok ? kok.alert : (y?.alert ?? '')
      case 'TekiF':
        return ck('TekiF') ? '適用有' : '適用無'
      case 'chkTDisp':
        return tDisp ? '取消表示' : '取消除く'
    }
    return undefined
  }

  const rows = (y?.syosai ?? []).filter((r) => !tDisp || r.torflg !== 2)
  /** 一覧の「選択」（現行 dgvSyosai_CellContentClick → No.17 見積詳細） */
  const openDetail = (r: Syosai) => {
    if (!y) return
    if (copied) return setMessages([{ title: TITLE, message: '予約をコピーした場合、いったん登録を行ってください。' }])
    discardCheck(() => {
      if (r.work) return setMessages([{ title: TITLE, message: '予約の登録を行ってから、見積詳細の編集を行ってください。' }])
      // 現行：予約番号・枝番・収入確定済（kakflg = 2）・担当者の表示を渡して No.17 を開く（No.17 は収入確定済を見ない）
      setDetail(r.yoyeda)
    })
  }
  const SY_COLS: [string, number, 'left' | 'center' | 'right'][] = [
    ['選択', 45, 'center'], ['枝番', 40, 'left'], ['施設名称', 150, 'left'], ['部屋名称', 210, 'left'], ['日付', 90, 'center'], ['曜日', 30, 'center'],
    ['時間帯1', 30, 'center'], ['時間帯2', 30, 'center'], ['開始時刻', 45, 'right'], ['終了時刻', 45, 'right'], ['打合', 30, 'center'], ['諸室', 30, 'center'],
    ['備品', 30, 'center'], ['雑収', 30, 'center'], ['使用料', 100, 'right'], ['メモ', 30, 'center'], ['キャン中', 30, 'center'],
  ]

  // サポートサービス入力（No.9）：現行は見積のみ登録の上に開く画面（ShowDialog）。閉じたらサポート料・合計を読み直す（入れた値はそのまま）。
  // サポート料が変わったら登録/更新が赤紫、見積作成は押せない（現行 btnMitumoriTouroku_Color_CHG(33)・btnPrtMitumori.Enabled = False）
  if (y && ss) {
    return (
      <No009SSInput
        yoyano={y.yoyano}
        onClose={(changed) => {
          setSs(false)
          document.title = TITLE
          void readYoyaku(y.yoyano, [], true).then(() => changed && setSsChanged(true))
        }}
      />
    )
  }

  // 見積詳細（No.17）：現行は見積のみ登録の上に開く画面（ShowDialog）。Web版は同じ場所に出し、閉じたら予約を読み直す
  if (y && detail !== null) {
    const tantoText = (n: string) => opt(combos?.tanto).find((o) => o.value === sv(n))?.label ?? ''
    return (
      <No011ShisetuYoyakuSyosai
        mitu
        yoyano={y.yoyano}
        eda={detail}
        kakutei={false}
        disp={false}
        tanto1={tantoText('cmbTanto1')}
        tanto2={tantoText('cmbTanto2')}
        onClose={() => {
          setDetail(null)
          document.title = TITLE
          // 現行：一覧を取消も表示にしてから読み直す（ReadYoyaku(0)）。閉じると登録/更新が赤紫になる
          setTDisp(false)
          void readYoyaku(y.yoyano).then(() => setAfterDetail(true))
        }}
      />
    )
  }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        buttonClass={buttonClass}
        text={text}
        show={{
          lblCanDisp: (yusen?.suuji ?? 0) === 1,
          cmbYusen: ck('ChkUsen'),
          SftnF: false,
          TekiF: Number(kok ? kk.sftnflg : k.sftnflg) === 1,
        }}
        render={{
          cmbHeya: (
            <>
              <input
                className="win-input"
                style={{ width: '100%', height: '100%' }}
                aria-label="cmbHeya"
                list="no016-heya"
                value={heyaTxt}
                maxLength={40}
                onChange={(e) => setHeyaTxt(e.target.value)}
                onBlur={() => void checkHeya()}
              />
              <datalist id="no016-heya">
                {heyaList.map((h) => (
                  <option key={h.cd} value={`${h.cd} : ${h.nm}`} />
                ))}
              </datalist>
            </>
          ),
          cmbRenkj: kok ? undefined : (
            // 2026/12/07 現行アプリとの見比べ：顧客を読む前も現行はコンボ（DropDown）なので右に ▼（候補は無い）
            <input
              className="win-input win-combo"
              style={{ width: '100%', height: '100%' }}
              aria-label="cmbRenkj"
              value={tx('cmbRenkj')}
              maxLength={20}
              onChange={(e) => setTx('cmbRenkj', e.target.value)}
            />
          ),
          dgvSyosai: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {SY_COLS.map(([h, w]) => (
                      <th key={h} style={{ width: w, cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => {
                    const bg = r.torflg === 2 ? 'rgb(175,175,175)' : undefined
                    const cells = [r.eda, r.sisenm, r.heyanm, r.siyou, r.youbi, r.h1, r.h2, r.sta, r.end, r.uchi, r.syo, r.bih, r.zatu, r.ryo, r.memo, r.can]
                    return (
                      <tr key={r.yoyeda} style={{ background: bg, height: 30 }}>
                        <td style={{ padding: 1, textAlign: 'center' }}>
                          <button type="button" className="win-btn" style={{ fontSize: 12, padding: '0 6px' }} onClick={() => openDetail(r)}>
                            選択
                          </button>
                        </td>
                        {cells.map((x, i) => (
                          <td key={i} style={{ textAlign: SY_COLS[i + 1][2] }}>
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
          dgvRireki: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {([['見積番号', 90], ['見積金額', 120], ['＊', 30]] as const).map(([h, w]) => (
                      <th key={h} style={{ width: w, cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {(y?.rireki ?? []).map((r, i) => (
                    <tr
                      key={r.mituno}
                      style={{ height: 30, cursor: 'pointer' }}
                      className={i === rirekiSel ? 'selected' : undefined}
                      onClick={() => setRirekiSel(i)}
                      onDoubleClick={() => {
                        setRirekiSel(i)
                        setMituOpen(r.mituno)
                        setSub('mitumori')
                      }}
                    >
                      <td style={{ textAlign: 'right' }}>{r.mituno}</td>
                      <td style={{ textAlign: 'right' }}>{n0(r.kin)}</td>
                      <td style={{ textAlign: 'center' }}>{r.ast}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
        }}
      />
      <ConfirmDialog
        title={confirm?.title ?? TITLE}
        message={confirm?.message ?? null}
        okText={confirm?.okText ?? (confirm?.yesNo ? 'はい' : 'OK')}
        cancelText={confirm?.cancelText ?? (confirm?.yesNo ? 'いいえ' : 'キャンセル')}
        defaultCancel={confirm?.defaultCancel ?? true}
        onClose={onConfirm}
      />
      {sub === 'kokyaku' && (
        <WinDialog show layout={no015Layout as DLayout} onHide={() => setSub(null)}>
          <No015KokyakuSyokai
            onClose={() => setSub(null)}
            pick={{
              layout: no015Layout as DLayout,
              // 現行 gfrmMitumoriSakusei：顧客照会の「見積のみ登録」で選んだ顧客を読む
              button: 'btnMoveMitumoriTouroku',
              onPick: (cd) => {
                setSub(null)
                setKokcd(cd)
                void readKokyaku(cd)
              },
              openTouroku: (cd) => void window.open(`${window.location.pathname}#/yoyaku/no014?kokcd=${encodeURIComponent(cd)}`, '_blank'),
            }}
          />
        </WinDialog>
      )}
      {sub === 'yoyaku' && (
        // 予約照会（現行は見積のみ登録を隠して開く）。Web版：照会で選んだ予約の画面へ移る。照会を閉じるとこの画面も閉じる
        <WinDialog show layout={no012Layout as DLayout} onHide={() => { setSub(null); onClose() }}>
          <No012YoyakuSyokai
            kokcd={kokcd.trim()}
            onClose={() => {
              setSub(null)
              onClose()
            }}
          />
        </WinDialog>
      )}
      {sub === 'mitumori' && y && (
        <WinDialog
          show
          layout={no018Layout as DLayout}
          onHide={() => {
            setSub(null)
            void readRireki(y.yoyano)
          }}
        >
          <No018MitumoriSyokai
            yoybn=""
            mitubn={mituOpen}
            onClose={() => {
              setSub(null)
              void readRireki(y.yoyano)
            }}
          />
        </WinDialog>
      )}
      {/* 出力様式選択（現行 FormOutputSelect：プリンタ・EXCEL・PDF）2026-12-04 */}
      <OutputSelectDialog
        show={prtIchiran}
        onClose={(mode) => {
          setPrtIchiran(false)
          if (mode) void outputIchiran(mode)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
