// No.8 施設予約（現行 Act.Yoyaku.ShisetuYoyaku の FormShisetuYoyaku）
//
// 区切り1（表示）で現行のまま再現したもの：
//   ・予約番号を入れて「読込」（ReadYoyaku）：予約共通・予約詳細の一覧（取消は灰色、メモは台帳メモの有無）・請求の一覧（未納は入金日を出さない）、
//     予約段階（コードマスタの名前を段階・日付・決裁で読み替え）、金額、アラート、入金状態（未納・一部・過納）、請求の種類の並びのチェック（エラー）、
//     キャンセル待ちあり／なし、キャン中（なし・一部・全部）、サポートサービス、ネット/工事、預り金、特記事項、応対履歴
//   ・ボタンの押せる・押せないは、現行 ReadYoyaku と同じ順（段階ごと → 取消 → 収入確定）。メッセージ（取消済・収入確定済）も同じ
//   ・顧客コードを入れて「読込」（ReadKokyaku）：顧客・連絡者・アラート・預り金
//   ・応対履歴の区分の切り替え・昇順/降順（biko1Set）、「取消除く」（取消の行を隠す）
//   ・編集中の印（f_dispchk。No.23 と同じ。ほかの人が開いていれば「編集中：名前」で、登録などは押せない）
// 区切り2：予約詳細の一覧の「詳細」で予約詳細（No.11）を開く（表示だけ。閉じたら予約を読み直す。現行も閉じたあと一覧を作り直していた）
// 区切り4a：読み込んだ予約の「登録/更新」「点検」「弾込」（btnTouroku_Click・btnTenkenTouroku_Click・btnHikikomi_Click）
//   ・入力欄を直せるようにした。直すと、段階に合う登録ボタン（弾込・点検・登録/更新）の文字が赤紫になり（現行 btnTouroku_Color_CHG）、
//     サポートサービス入力・料金情報・帳票のボタンは押せなくなる。直したまま「初期化」「閉じる」は「破棄してもよろしいですか。」を聞く
//   ・打合の「済み」「不要」は押すと打合日に今日（外すと 0000/00/00）を入れ、もう片方を押せなくする。決裁中・決裁済（事業計画）はどちらか1つ
//   ・減免理由が空なら減免率は 0 で直せない。催物名・顧客名から離れたとき略称が空なら先頭15文字を入れる。音注意顧客は音注意を外せない
//   ・登録の確認・止めるメッセージはサーバーが現行の順で返す（No.11 と同じ形）。終わったら予約を読み直す
// 区切り4b：採番（btnSaiban_Click）・新規作成（btnNew_Click）
//   ・「採番」で新しい予約番号を取り、施設・部屋・使用日・午前/午後/夜間を選んで「新規作成」で詳細を足す（作業用テーブル w_yoyakusyosai。
//     一覧に足した行は「登録/更新」「点検」「弾込」で予約詳細に書く）。部屋のコンボは施設と使用日で読み直す（SetShisetu）。
//     部屋は一覧に無いコードも入れられる（cmbHeya_Validating）。採番・新規作成のあとは登録ボタンが赤紫（btnTouroku_Color_CHG）
//   ・作業用の詳細があるまま「初期化」「閉じる」は「未登録の予約詳細データがあります。破棄してもよろしいですか。」を聞いて消す（DeleteWorkData）
//   ・登録のとき作業用の詳細の時間帯がほかの予約と重なったら、サーバーがその詳細から後を消すので一覧を読み直す
//   ・一覧の「詳細」：台帳から来た予約（催事規模がコンボに無い）は「催事規模を入力し登録/更新してから…」、直したあとは「破棄してもよろしいですか。」を聞く。
//     作業用の詳細（まだ予約詳細に無い）は開かない（現行も何もしない）
//   ・現行どおり、予約を読む前・採番の前から入力欄に入れられる
// 区切り4c：予約取消（btnYoyakuTorikesi_Click）
//   ・台帳メモの確認・作業用の詳細・優先理由・担当者・「予約を取り消してもよろしいですか？」・還付の確認はサーバーが現行の順で返す（登録と同じ形）
//   ・終わったら「取消が完了しました。」を出して予約を読み直す
// まだのもの（押すと「準備中」）：なし（2026-12-04 発注・イベント済みをつないで全部のボタンが動く）
// 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」「No.8 施設予約 区切り4（登録・新規作成）」「区切り4c（予約取消）」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, apiSendOnUnload, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { hasZenkaku, isValidMail } from './No014TantoDialog'
import No008AzukinDialog from './No008AzukinDialog'
import No008OutaiDialog from './No008OutaiDialog'
import No008TokkiDialog from './No008TokkiDialog'
import { No008DateDialog, No008PrintDataDialog, type PrtMode } from './No008PrintDialogs'
import No008HenToriDialog from './No008HenToriDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import layout from '../../layouts/no008.json'
import No011ShisetuYoyakuSyosai from './No011ShisetuYoyakuSyosai'
import No009SSInput from './No009SSInput'
import No037SsHacchu from './No037SsHacchu'
import No015KokyakuSyokai from './No015KokyakuSyokai'
import WinDialog from '../../components/WinDialog'
import no015Layout from '../../layouts/no015.json'
import No012YoyakuSyokai from './No012YoyakuSyokai'
import no012Layout from '../../layouts/no012.json'
import No018MitumoriSyokai from './No018MitumoriSyokai'
import no018Layout from '../../layouts/no018.json'
import GridButton from '../../components/GridButton'

const TITLE = '施設予約'
const API = '/yoyaku/no008'
// 書類（区切り6b 2026-12-03）：ボタン → [種類, 帳票名（PrintDataForm に渡す名前）, ファイル名（テンプレート名）]
type ShoruiKind = 'keikaku' | 'moushikomi' | 'kakunin' | 'henkou' | 'kkakunin'
const SHORUI: Record<string, [ShoruiKind, string, string]> = {
  btnPrtKeikaku: ['keikaku', '事業計画書', '事業計画書ご案内'],
  btnPrtMoushikomi: ['moushikomi', '予約申込書', 'ご予約申込書送付ご案内'],
  btnPrtKakunin: ['kakunin', '予約確認書', 'ご予約確認書送付ご案内'],
  btnPrtHenkou: ['henkou', '変更確認書', 'ご予約変更確認書送付ご案内'],
  btnPrtKKakunin: ['kkakunin', '仮予約確認書', '仮予約確認書送付ご案内'],
}

interface Code {
  cd: string
  nm: string
  suuji?: number
}
interface Combos {
  genmen: Code[]
  saiji: Code[]
  tanto: Code[]
  tantoOld: Code[]
  mokuteki: Code[]
  yusen: Code[]
  naiyo: Code[]
  ryuui: Code[]
  outai: Code[]
  shisetu: Code[]
}
interface Syosai {
  eda: string
  yoyeda: number
  /** 作業用の詳細（新規作成で足して、まだ登録していない） */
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
interface Seikyu {
  eda: string
  syurui: string
  kin: string
  seikyb: string
  nouki: string
  nyuymd: string
  jotai: string
}
type K = Record<string, string | number>
/** 画面の値（サーバーへ送る形。No.11 と同じ） */
interface Form {
  tx: Record<string, string>
  sel: Record<string, string>
  chk: Record<string, boolean>
}
/** サーバーからの確認（現行の MessageBox） */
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
  | { ok: false; messages: Message[]; confirm: Confirm | null; form: Form | null; warnings: Message[]; reloadGrid?: boolean }
type Mode = '登録' | '点検' | '弾込' | '取消'
const EMPTY: Form = { tx: {}, sel: {}, chk: {} }
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}/${String(d.getDate()).padStart(2, '0')}`
}
interface Yoyaku {
  yoyano: string
  /** 採番した新しい予約番号（予約共通がまだ無い） */
  isNew: boolean
  /** 作業用の詳細がある */
  hasWork: boolean
  /** 現行 DaiSyoSai（false なら登録するまで詳細を開けない） */
  daiSyoSai: boolean
  token: string
  k: K
  seikyuZG: number
  alert: string
  mituno: string
  /** 予約の見積の件数（現行 intMituCnt）。2026-12-03 No.18 見積照会で追加 */
  mituCnt: number
  syosai: Syosai[]
  seikyu: Seikyu[]
  alertS: string
  alertS2: string
  cancelmati: boolean
  supports: { n: number; mihac: number }
  can: string
  net: string
  azukin: boolean
  biko1: string
  kakutei: boolean
  kakflg2: boolean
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
  seijno: string
}
interface Kokyaku extends Record<string, unknown> {
  tanto: Tanto[]
  alert: string
  azukin: boolean
}

/** 顧客を読むと顧客の値になる欄（直した値は捨てる） */
const REN_TX = ['cmbRenkj', 'txtRenkn', 'txtRensyo', 'txtTelNum', 'txtFaxNum', 'txtKeiNum', 'txtMail1', 'txtSeiJno']
// 顧客備考・請求備考は「直した」に数えない（現行 btnTouroku_Color_CHG2：備考更新ボタンだけを赤紫にする）2026-12-03 区切り5
const BIKO_TX = ['txtBiko2', 'txtbiko3']
const KOK_TX = ['txtKokkj', 'txtKokkn', 'txtKokRya', 'txtZipNum', 'txtAddr1', 'txtAddr2', 'txtAddr3', 'txtAddr4', 'txtDaikj', 'txtDaikn', 'txtDaiyak', 'txtBiko2', ...REN_TX]
/** 直したあと押せない帳票・料金情報のボタン（現行 disp1・disp2・btnRyokin） */
const DIRTY_OFF = ['btnRyokin', 'btnPrtKeikaku', 'btnPrtKeikakuHT', 'btnPrtMoushikomi', 'btnPrtKakunin', 'btnPrtHenkou', 'btnHTMout']
const n0 = (v: unknown) => Number(v ?? 0).toLocaleString('ja-JP')
const opt = (cs: Code[] | undefined) => (cs ?? []).map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
/** コンボの選び方：コードを数で比べる（現行 CInt(...) = 値） */
const pick = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => Number(c.cd) === Number(v) && String(v) !== '')?.cd ?? ''
const pickS = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => c.cd === String(v ?? ''))?.cd ?? ''
/** 画面を開いたときの印（現行 strsdhms = Now.ToString("yyMMddHHmmss")） */
const makeSdhms = () => {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return `${p(d.getFullYear() % 100)}${p(d.getMonth() + 1)}${p(d.getDate())}${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`
}
const isoToday = () => today().replace(/\//g, '-')

interface Props {
  user: LoginUser
  yoyano?: string
  kokcd?: string
  onClose: () => void
}

export default function No008ShisetuYoyaku({ user, yoyano: initYoyano = '', kokcd: initKokcd = '', onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [yoyano, setYoyano] = useState(initYoyano)
  const [kokcd, setKokcd] = useState(initKokcd)
  const [y, setY] = useState<Yoyaku | null>(null)
  const [kok, setKok] = useState<Kokyaku | null>(null)
  const [renIdx, setRenIdx] = useState(0)
  const [outai, setOutai] = useState('')
  const [desc, setDesc] = useState(false)
  const [biko1, setBiko1] = useState('')
  const [tDisp, setTDisp] = useState(false)
  // 予約を読む前に「キャン中設定」を押したときのキャン中（現行は読む前も押せて、ボタンが「キャン中解除」・キャン中が「全部」になる）2026-12-04
  const [canPre, setCanPre] = useState('なし')
  const [editName, setEditName] = useState('')
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  // 開いている子画面（2026-12-03 区切り5）
  const [sub, setSub] = useState<'azukin' | 'tokki' | 'outai' | 'kokyaku' | 'yoyaku' | 'mitumori' | null>(null)
  // 見積作成で作った見積番号（現行は作ったあと見積番号で No.18 を開く）2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
  const [mituNew, setMituNew] = useState('')
  // 予約詳細枝番情報一覧の出力様式選択を開いているか（区切り6a 2026-12-03）
  const [prtIchiran, setPrtIchiran] = useState(false)
  // 書類の小窓（区切り6b）：日付の小窓（仮予約締日・予約確認書出力日）と施設予約帳票出力（PrintDataForm）
  const [prtDate, setPrtDate] = useState<{ btn: string; dlg: 'shime' | 'ykakunin' } | null>(null)
  // 変更取消申込書（区切り6c 2026-12-03）：0 事業計画・1 ご利用。htmOut はご利用を出したあとの「ご利用変更・取消」の日（現行は画面だけ今日にした）
  const [htm, setHtm] = useState<0 | 1 | null>(null)
  const [htmOut, setHtmOut] = useState<string | null>(null)
  const [prtData, setPrtData] = useState<{ btn: string; date: string } | null>(null)
  // 顧客備考・請求備考を直したか（現行 btnTouroku_Color_CHG2。備考更新で戻す）
  const [bikoEdited, setBikoEdited] = useState(false)
  // 特記事項の子画面で設定した名前（現行 lblTokki。名前だけでは「直した」にしない）
  const [tokkiNm, setTokkiNm] = useState<string | null>(null)
  /** 開いている予約詳細（No.11）の枝番 */
  const [detail, setDetail] = useState<number | null>(null)
  // サポートサービス入力（No.9）を開いている。2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
  const [ss, setSs] = useState(false)
  // サポートサービス発注（No.37）を開いているときの予約番号（2026-12-04 古屋さん依頼「No.8 施設予約の残り（発注）」）
  const [ssHac, setSsHac] = useState<string | null>(null)
  const locked = useRef(false)
  // メッセージを閉じたあと戻る欄（現行 e.Cancel = True で欄から出さない）2026-12-04
  const refocus = useRef<string | null>(null)
  /** 直した値（読み込んだ値との違いだけ持つ。空なら直していない） */
  const [ed, setEd] = useState<Form>(EMPTY)
  /** 顧客を読み直した（現行は顧客の欄が変わるので登録ボタンが赤紫になる） */
  const [kokDirty, setKokDirty] = useState(false)
  const [confirm, setConfirm] = useState<Confirm | null>(null)
  // 確認の答えを待っている登録（モード・押したときの画面の値・それまでの答え・止めたときの画面の値）。画面だけの確認は after に続きを持つ
  const pending = useRef<{ mode: Mode; form: Form; answers: Record<string, boolean>; back: Form | null } | { after: () => void } | null>(null)
  const sdhms = useRef(makeSdhms())
  // 新規作成の施設・部屋・使用日・時間帯（現行 cmbShisetu・cmbHeya・dtpShiyoubi・chkAM・chkPM・chkNT）
  const [sise, setSise] = useState('')
  const [heyaList, setHeyaList] = useState<Code[]>([])
  const [heyaTxt, setHeyaTxt] = useState('')
  const [siyoub, setSiyoub] = useState(isoToday())
  const [amPmNt, setAmPmNt] = useState({ chkAM: false, chkPM: false, chkNT: false })

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const notYet = (t: string) => setMessages([{ title: TITLE, message: `「${t}」は準備中です。` }])

  // 2026/12/07 現行アプリとの見比べ：現行 FormShisetuYoyaku_Shown で txtYoybn.Focus()（Designer の TabIndex 0 は「採番」だが、開くと予約番号に入る）
  const yoybnRef = useRef<HTMLInputElement>(null)
  useEffect(() => {
    yoybnRef.current?.focus()
  }, [])

  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`)
      .then((c) => {
        setCombos(c)
        setOutai(c.outai[0]?.cd ?? '')
      })
      .catch(fail)
    if (initYoyano) void readYoyaku(initYoyano)
    else if (initKokcd) void readKokyaku(initKokcd)
    // ブラウザのタブ・ウィンドウを閉じる／再読み込みするときも、編集中の印と作業用の詳細を消す（現行は画面を閉じると必ず消す）
    // 2026-12-04 古屋さん依頼（抜け漏れ調査 3-1「編集中の印が、タブを閉じたときに消えない」）
    const onPageHide = () => {
      if (locked.current) apiSendOnUnload('DELETE', '/seikyu/no023/lock')
      locked.current = false
      apiSendOnUnload('DELETE', `${API}/work`, { sdhms: sdhms.current })
    }
    window.addEventListener('pagehide', onPageHide)
    // 閉じたら編集中の印を消す（現行 FormClosed → yoyaku_fdel）
    return () => {
      window.removeEventListener('pagehide', onPageHide)
      if (locked.current) void apiSend('DELETE', '/seikyu/no023/lock', {}).catch(() => undefined)
      // 現行 FormClosed → DeleteWorkData
      void apiSend('DELETE', `${API}/work`, { sdhms: sdhms.current }).catch(() => undefined)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 編集中の印（現行 yoyaku_fput。No.23 と同じ f_dispchk） */
  const lock = async (no: string) => {
    try {
      const r = await apiSend<{ editName: string }>('POST', '/seikyu/no023/lock', { yoyano: no })
      setEditName(r.editName)
      locked.current = r.editName === ''
    } catch {
      setEditName('')
    }
  }

  /** 予約読込（現行 btnYoyRead_Click → ReadYoyaku）。keep：採番のあと（入れた値・読んだ顧客はそのまま） */
  const readYoyaku = async (no: string, before: Message[] = [], keep = false, iv = false) => {
    const v = no.trim()
    if (v === '') return setMessages([{ title: TITLE, message: '予約番号を入力してください。' }])
    if (v.length < 7) return setMessages([{ title: TITLE, message: '予約番号を正しく入力してください。' }])
    setBusy(true)
    try {
      const r = await apiGet<Yoyaku>(`${API}/yoyaku?yoyano=${encodeURIComponent(v)}&sdhms=${sdhms.current}`)
      setY(r)
      setHtmOut(null)
      // 2026-12-04 古屋さん依頼「注意とかのポップアップとかも調査して完全に移植」：現行 strIV。収入確定（kakflg=2）の予約でイベント済みを押したあとの読み直しは
      // 「収入確定が終わっているため…」のかわりに「予約段階が更新されました。」を出す
      const ms = iv ? r.messages.map((m) => (m.message === '収入確定が終わっているため、データの変更はできません。' ? { ...m, message: '予約段階が更新されました。' } : m)) : r.messages
      if (before.length > 0 || ms.length > 0) setMessages([...before, ...ms])
      setYoyano(r.yoyano)
      if (!keep) {
        setEd(EMPTY)
        setTokkiNm(null)
        setBikoEdited(false)
        setKokDirty(false)
        setKokcd(String(r.k.kokcd))
        setKok(null)
        setRenIdx(-1)
      }
      setBiko1(r.biko1)
      setDesc(false)
      setOutai(combos?.outai[0]?.cd ?? '')
      await lock(r.yoyano)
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
      // 顧客の欄は読んだ顧客の値になる（直した値は捨てる）
      if (y) setKokDirty(true)
      setEd((x) => ({ tx: Object.fromEntries(Object.entries(x.tx).filter(([n]) => !KOK_TX.includes(n))), sel: x.sel, chk: x.chk }))
    } catch (e) {
      fail(e)
    }
  }

  const reloadBiko = async (o: string, d: boolean) => {
    if (!y) return
    try {
      const r = await apiGet<{ biko1: string }>(`${API}/biko?yoyano=${y.yoyano}&outai=${o || 0}&desc=${d ? 1 : 0}`)
      setBiko1(r.biko1)
    } catch (e) {
      fail(e)
    }
  }

  /** 直したまま離れるときの確認（現行 btnClearAll_Click・FormClosing の「予約データが変更されております。破棄してもよろしいですか。」） */
  const discardCheck = (after: () => void) => {
    if (!dirty) return after()
    pending.current = { after }
    setConfirm({ id: '', title: TITLE, message: '予約データが変更されております。破棄してもよろしいですか。', yesNo: false, defaultCancel: true, proceedOnCancel: false })
  }

  /** 備考を直したまま閉じるときの確認（現行 btnClose_Click：備考更新ボタンが出ていて赤紫のとき）2026-12-03 区切り5 */
  const bikoCheck = (after: () => void) => {
    if (!(bikoDirty && b.btnBIKO)) return after()
    pending.current = { after }
    setConfirm({ id: '', title: TITLE, message: '備考データが変更されております。破棄してもよろしいですか。', yesNo: false, defaultCancel: true, proceedOnCancel: false })
  }
  /** 備考更新（現行 btnBIKO_Click：顧客備考・請求備考をすぐ書く）2026-12-03 区切り5 */
  const bikoUpdate = () => {
    if (!y) return
    pending.current = {
      after: () => {
        setBusy(true)
        apiSend<{ message: string }>('POST', `${API}/biko/update`, { yoyano: y.yoyano, kokcd, biko2: T.txtBiko2, biko3: T.txtbiko3 })
          .then((r) => {
            setBikoEdited(false)
            setMessages([{ title: TITLE, message: r.message }])
          })
          .catch(fail)
          .finally(() => setBusy(false))
      },
    }
    setConfirm({ id: '', title: TITLE, message: '顧客備考及び請求備考を更新してもよろしいでしょうか？。', yesNo: false, defaultCancel: true, proceedOnCancel: false })
  }

  /**
   * キャン中設定・キャン中解除（現行 btnCanCyu_Click）2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せないとか違いがあるのはなぜ」
   *   確認（OK・キャンセル、キャンセルが既定）→ サーバーで一覧の詳細（取消を除く）の予約詳細・予約状況のキャン中を書く
   *   → キャン中を「全部」／「なし」にし、一覧を読み直す → 「全ての部屋・時間帯をキャン中にしました」／「…を解除しました」
   *   予約を読む前も押せる（現行どおり。何も書かず、ボタンだけ「キャン中解除」になる）
   */
  const canCyu = () => {
    const on = (y ? y.can : canPre) === 'なし'
    pending.current = {
      after: () => {
        setBusy(true)
        apiSend<{ ok: boolean }>('POST', `${API}/cancyu`, { yoyano: y?.yoyano ?? '', sdhms: sdhms.current, on })
          .then(async () => {
            const can = on ? '全部' : 'なし'
            if (y) {
              setY((x) => (x ? { ...x, can } : x))
              await reloadGrid(y.yoyano, false)
            } else setCanPre(can)
            setMessages([{ title: TITLE, message: on ? '全ての部屋・時間帯をキャン中にしました' : '全ての部屋・時間帯のキャン中を解除しました' }])
          })
          .catch(fail)
          .finally(() => setBusy(false))
      },
    }
    setConfirm({
      id: '',
      title: TITLE,
      message: on ? '全ての部屋・時間帯がキャン中になりますがよろしいですか？' : '全ての部屋・時間帯のキャン中を解除しますがよろしいですか？',
      yesNo: false,
      defaultCancel: true,
      proceedOnCancel: false,
    })
  }

  /**
   * イベント済み（現行 btnChkEvent_Click）2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」
   *   OutputCheck（段階 3 で「決裁中」に印があるとき、使用目的・催物名がなければ止める）→ 使用人数が 0・空なら止める
   *   → サーバーで 本予約⇔イベント済み を切り替え（顧客の利用終了日・次回利用日も）→ 予約を読み直す（現行 ReadYoyaku・InsertBeforeSyosai）
   *   メッセージは出さない（現行どおり）
   */
  const chkEvent = () => {
    if (!y) return
    if (String(k.dankai ?? '') === '3' && ck('ChkMou1')) {
      if (Number(k.mokucd ?? 0) === 0) return setMessages([{ title: TITLE, message: '使用目的を選択して、登録処理を行ってください。' }])
      if (String(k.moyonm ?? '') === '') return setMessages([{ title: TITLE, message: '催物名を入力して、登録処理を行ってください。' }])
    }
    const ninzu = tx('txtNinzu')
    if (ninzu.length === 0) return setMessages([{ title: TITLE, message: '使用人数が空のためイベント済みとする事はできません。' }])
    if (Number(ninzu) === 0) return setMessages([{ title: TITLE, message: '使用人数が0のためイベント済みとする事はできません。' }])
    setBusy(true)
    apiSend('POST', `${API}/event`, { yoyano: y.yoyano, kokcd, endDate: tx('txtEndDate') })
      .then(() => readYoyaku(y.yoyano, [], false, Number(k.kakflg ?? 0) === 2))
      .catch(fail)
      .finally(() => setBusy(false))
  }
  /** 作業用の詳細があるまま離れるときの確認（現行 btnClearAll_Click・btnClose_Click の ReadYoyakuSyosaiWorkList） */
  const workCheck = (after: () => void) => {
    if (!y?.hasWork) return after()
    pending.current = { after }
    setConfirm({ id: '', title: TITLE, message: '未登録の予約詳細データがあります。破棄してもよろしいですか。', yesNo: false, defaultCancel: true, proceedOnCancel: false })
  }
  /** 作業用の詳細を消す（現行 DeleteWorkData） */
  const deleteWork = () => apiSend('DELETE', `${API}/work`, { sdhms: sdhms.current }).catch(() => undefined)

  /** 採番（現行 btnSaiban_Click → YoyakuSaiban） */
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

  /** 予約詳細の一覧だけ読み直す（新規作成のあと・登録で重なった作業用の詳細を消したあと） */
  const reloadGrid = async (no: string, canIchibu: boolean) => {
    const r = await apiGet<{ syosai: Syosai[]; hasWork: boolean; startDate: string; endDate: string }>(`${API}/grid?yoyano=${no}&sdhms=${sdhms.current}`)
    setY((x) =>
      x
        ? {
            ...x,
            syosai: r.syosai,
            hasWork: r.hasWork,
            // 現行 btnNew_Click：詳細を足すと「キャン中」の全部は一部
            can: canIchibu && x.can === '全部' ? '一部' : x.can,
            k: { ...x.k, startDate: r.startDate, endDate: r.endDate },
          }
        : x,
    )
  }

  /** 部屋のコンボ（現行 SetShisetu：施設と使用日で読み直す。選んでいた部屋はそのまま） */
  const loadHeya = async (cd: string, ymd: string) => {
    if (cd === '') return setHeyaList([])
    try {
      const r = await apiGet<{ list: Code[] }>(`${API}/heya?sisecd=${cd}&siyoub=${ymd.replace(/-/g, '')}`)
      setHeyaList(r.list)
    } catch (e) {
      fail(e)
    }
  }
  /** 部屋のコードを入れて離れたとき（現行 cmbHeya_Validating） */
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
      if (y) await reloadGrid(y.yoyano, true)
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
    setTokkiNm(null)
    setBikoEdited(false)
    setKokDirty(false)
    if (locked.current) void apiSend('DELETE', '/seikyu/no023/lock', {}).catch(() => undefined)
    locked.current = false
    setY(null)
    setCanPre('なし')
    setKok(null)
    setYoyano('')
    setKokcd('')
    setBiko1('')
    setEditName('')
    sdhms.current = makeSdhms()
  }

  // ── 表示する値（予約を読んだときは予約の値、顧客だけ読んだときは顧客の値。現行も同じ欄に入れていた）
  const k = y?.k ?? {}
  const kk = (kok ?? {}) as Record<string, unknown>
  const ren = kok && renIdx >= 0 ? kok.tanto[renIdx] : undefined
  const v = (name: string) => String((kok ? kk[name] : k[name]) ?? '')
  const tantoList = String(k.dankaiNm ?? '') === 'イベント済' || String(k.dankaiNm ?? '') === '取消済' ? combos?.tantoOld : combos?.tanto
  const yusen = combos?.yusen.find((c) => c.cd === String(k.usenkbn ?? ''))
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
    txtSeiJno: ren ? ren.seijno : String(k.seijno ?? ''),
    txtWebNum: String(k.webNum ?? ''),
    txtTourokuDate: String(k.yoyakb ?? ''),
    txtTorikesiDate: String(k.torib ?? ''),
    txtKeikakuDate: String(k.jigyob ?? ''),
    txtShinseiDate: String(k.sinseb ?? ''),
    txtKyokaDate: String(k.kyokab ?? ''),
    txtUtiawaseDate: String(k.chgsib ?? ''),
    txtChangeDate: String(k.chgkyb ?? ''),
    txtEventDate: String(k.karitb ?? ''),
    txtKKyokaDate: String(k.kypymd ?? ''),
    txtShimeDate: String(k.kysymd ?? ''),
    txtHTMout: htmOut ?? String(k.htmout ?? ''),
    txtMitumoribn: y?.mituno ?? '',
    txtCanC: y?.can ?? canPre,
    txtBiko1: biko1,
    txtBiko2: kok ? String(kk.biko2 ?? '') : String(k.biko2 ?? ''),
    txtbiko3: String(k.seikyubiko ?? ''),
    txtbiko4: String(k.biko3 ?? ''),
    txtmemo: String(k.memo ?? ''),
  }
  const M: Record<string, number | undefined> = y
    ? {
        txtShisetuR: Number(k.shisetuR), txtSyoshituR: Number(k.syoshituR), txtReidanR: Number(k.reidanR), txtEnchoR: Number(k.enchoR),
        txtSyoEnchoR: Number(k.syoEnchoR), txtZatuR: Number(k.zatuR), txtSupsR: Number(k.supsR), txtChosei1R: Number(k.chosei1R),
        txtChosei2R: Number(k.chosei2R), txtBihinR: Number(k.bihinR), txtSonotaR: Number(k.sonotaR), txtPenaltyR: Number(k.penaltyR),
        txtWarikinR: Number(k.warikinR), txtTotalR: Number(k.totalR), txtNyukin: Number(k.nyukin), txtKoFTG: Number(k.koFTG),
        txtShFTG: Number(k.shFTG), txtSeikyuZG: y.seikyuZG,
      }
    : {}
  const kyp = String(k.kypymd ?? '0000/00/00') !== '0000/00/00' && String(k.dankai ?? '') === '1'

  // ── 読み込んだ値（base）と直した値（ed）。送るのは base に ed を重ねたもの
  const baseTx: Record<string, string> = { ...T, txtKokcd: kokcd, cmbRenkj: ren ? ren.renkj : String(k.renkj ?? '') }
  const baseSel: Record<string, string> = {
    cmbSaiji: pick(combos?.saiji, k.saiji),
    cmbTanto1: kok ? pick(tantoList, kk.tantcd) : pick(tantoList, k.tantcd1),
    cmbTanto2: pick(tantoList, k.tantcd2),
    cmbGenmencd: kok ? pick(combos?.genmen, kk.genmcd) : pick(combos?.genmen, k.genmcd),
    numGenmenRate: String((kok ? kk.genmri : k.genmri) ?? 0),
    cmbMokutekicd: pick(combos?.mokuteki, k.mokucd),
    cmbYusen: pickS(combos?.yusen, k.usenkbn),
    cmbNaiyo: pickS(combos?.naiyo, k.jankbn),
    cmbRyuui: kok ? pickS(combos?.ryuui, kk.ryucd) : pickS(combos?.ryuui, k.ryukbn),
  }
  const baseChk: Record<string, boolean> = {
    chkKounou: Number(k.kounou) === 1,
    chkRieki: kok ? Number(kk.syuflg) === 1 : Number(k.rieflg) === 1,
    chkOto: kok ? Number(kk.otoflg) === 1 : Number(k.otoflg) === 1,
    chkWebReg: String(k.webNum ?? '') !== '',
    ChkUsen: Number(k.usenflg) === 1,
    ChkUchi: Number(k.uchiflg) === 1,
    ChkUchiNo: Number(k.uchiflg) === 2,
    ChkKei1: Number(k.jkcflg) === 1,
    ChkKei2: Number(k.jksflg) === 1,
    ChkMou1: Number(k.ymcflg) === 1,
    ChkMou2: Number(k.ymsflg) === 1,
    TekiF: Number(k.tekiflg) === 1,
  }
  const tx = (n: string) => (n in ed.tx ? ed.tx[n] : (baseTx[n] ?? ''))
  const sv = (n: string) => (n in ed.sel ? ed.sel[n] : (baseSel[n] ?? ''))
  const ck = (n: string) => (n in ed.chk ? ed.chk[n] : !!baseChk[n])
  const form = (): Form => ({ tx: { ...baseTx, ...ed.tx }, sel: { ...baseSel, ...ed.sel }, chk: { ...baseChk, ...ed.chk } })
  const lockedByOther = editName !== ''
  // 登録できるのは、ほかの人が編集中でなく、収入確定でないとき（現行 SkakFlg = 0。現行は予約を読む前・採番の前も入れられる）
  // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」：現行は SkakFlg = 1 でも入力欄は止めない（止めるのは登録・帳票などのボタンだけ）。
  // そのかわり直しても登録ボタンを赤紫にしない（btnTouroku_Color_CHG が何もしない）ので、帳票は押せたまま、離れるときの確認も出ない
  const editable = !lockedByOther && !y?.kakutei
  // 直した（採番した・新規作成で詳細を足した も同じ。現行 btnSaiban_Click・btnNew_Click → 登録ボタンが赤紫）
  const dirty =
    editable &&
    (!!y?.isNew ||
    !!y?.hasWork ||
    kokDirty ||
    kokcd !== String(k.kokcd ?? '') ||
    Object.keys(ed.tx).filter((n) => !BIKO_TX.includes(n)).length + Object.keys(ed.sel).length + Object.keys(ed.chk).length > 0)
  // 備考を直した（現行 btnBIKO が赤紫。収入確定のときは色を変えない）
  const bikoDirty = bikoEdited && !y?.kakutei
  // 段階に合う登録ボタン（現行 btnTouroku_Color_CHG）
  const dankaiNm = String(k.dankaiNm ?? '')
  const tourokuBtn = dankaiNm === '弾込' ? 'btnHikikomi' : dankaiNm === '点検' ? 'btnTenkenTouroku' : 'btnTouroku'
  const setTx = (n: string, v: string) => setEd((x) => ({ ...x, tx: { ...x.tx, [n]: v } }))
  const setSel = (n: string, v: string) =>
    setEd((x) => {
      const sel = { ...x.sel, [n]: v }
      // 減免理由が空なら減免率は 0（現行 SetGenmen）
      if (n === 'cmbGenmencd' && v === '') sel.numGenmenRate = '0'
      return { ...x, sel }
    })
  const setChk = (n: string, v: boolean) =>
    setEd((x) => {
      const chk = { ...x.chk, [n]: v }
      const t = { ...x.tx }
      // 決裁中・決裁済（事業計画）はどちらか1つ（現行 ChkKei1/2_CheckedChanged）
      if (n === 'ChkKei1' && v) chk.ChkKei2 = false
      if (n === 'ChkKei2' && v) chk.ChkKei1 = false
      // 打合（現行 ChkUchi_Click・ChkUchiNo_Click）：押すと今日、外すと 0000/00/00。もう片方は外す
      if (n === 'ChkUchi' || n === 'ChkUchiNo') {
        t.txtUtiawaseDate = v ? today() : '0000/00/00'
        chk[n === 'ChkUchi' ? 'ChkUchiNo' : 'ChkUchi'] = false
        if (!v) chk[n] = false
      }
      return { tx: t, sel: x.sel, chk }
    })
  /** 音注意を外すとき、音注意顧客なら外せない（現行 chkOto_CheckedChanged → ReadKokyaku_OTOCYUUI） */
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
  /** 名前から離れたとき、略称が空なら先頭15文字（現行 txtSaijiName_Leave・txtKokkj_Leave） */
  const ryaku = (from: string, to: string) => () => {
    const s = tx(from)
    if (s.length === 0 || tx(to).length !== 0) return
    setTx(to, s.slice(0, 15))
  }

  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n in T) {
      // 顧客備考・請求備考は、備考更新ボタンがあるとき（収入確定・取消済）も直せる（現行はこの 2 つを止めていない）2026-12-03 区切り5
      // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」：現行は収入確定済・ほかの人が編集中でも入力欄は止めない（登録などのボタンだけ止める）
      const ro = !!c.ro
      const bind: FieldBind = { value: tx(c.n), readOnly: ro, style: c.n === 'txtKKyokaDate' && kyp ? { color: 'red' } : undefined }
      if (ro) return bind
      bind.onChange = (s) => {
        setTx(c.n, s)
        if (BIKO_TX.includes(c.n)) setBikoEdited(true)
      }
      if (c.n === 'txtSaijiName') bind.onBlur = ryaku('txtSaijiName', 'txtSaijiRya')
      if (c.n === 'txtKokkj') bind.onBlur = ryaku('txtKokkj', 'txtKokRya')
      // 現行 txtMail1_Validating：全角 → 形 → 半角カナ → スペース の順に見て、だめならメッセージを出して欄から出さない
      // 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」
      if (c.n === 'txtMail1')
        bind.onBlur = () => {
          const v = tx('txtMail1')
          if (v === '') return
          const m = hasZenkaku(v)
            ? 'メールアドレスに全角文字は使用できません。'
            : !isValidMail(v)
              ? 'メールアドレスが不正のため確認してください。'
              : /[｡-ﾟ]/.test(v)
                ? 'メールアドレスに半角カタカナや半角句読点は使用できません。'
                : v.includes(' ')
                  ? 'メールアドレスにスペースは使用できません。'
                  : null
          if (!m) return
          setMessages([{ title: TITLE, message: m }])
          refocus.current = 'txtMail1'
        }
      if (c.n === 'txtEventCnt' || c.n === 'txtWebNum') bind.align = 'right'
      return bind
    }
    if (c.n in M) return { value: y ? n0(M[c.n]) : '0', readOnly: true, align: 'right', style: c.n === 'txtPenaltyR' && Number(M[c.n] ?? 0) !== 0 ? { color: 'red' } : undefined }
    const sel = (items: { value: string; label: string }[]): FieldBind => ({ value: sv(c.n), items, onChange: (s) => setSel(c.n, s) })
    // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せないとか違いがあるのはなぜ」：
    // 決裁中・決裁済・申込書・確認書の印（ChkKei1/2・ChkMou1/2）と公益（chkRieki）は、現行 ReadYoyaku が段階で押せる・押せないを決める（サーバーの btn）。
    // 予約を読む前・採番したあとは押せない（現行 ClearAll で Enabled = False のまま）
    const BTN_CHK = ['ChkKei1', 'ChkKei2', 'ChkMou1', 'ChkMou2']
    const chk = (): FieldBind => ({
      checked: ck(c.n),
      disabled: (BTN_CHK.includes(c.n) && (!y || !y.btn[c.n] || !editable)) || (c.n === 'chkRieki' && !!y && y.btn.chkRieki === false),
      onCheck: (v) => setChk(c.n, v),
    })
    switch (c.n) {
      case 'txtYoybn':
        return { value: yoyano, inputRef: yoybnRef, readOnly: !!y, inputMode: 'numeric', maxLength: 7, onChange: (s) => setYoyano(s.replace(/[^0-9]/g, '')), onKeyDown: (e) => e.key === 'Enter' && void readYoyaku(yoyano) }
      case 'txtKokcd':
        return { value: kokcd, inputMode: 'numeric', maxLength: 6, onChange: (s) => setKokcd(s.replace(/[^0-9]/g, '')), onKeyDown: (e) => e.key === 'Enter' && void readKokyaku(kokcd) }
      case 'cmbSaiji':
        return sel(opt(combos?.saiji))
      case 'cmbTanto1':
      case 'cmbTanto2':
        return sel(opt(tantoList))
      case 'cmbGenmencd':
        return sel(opt(combos?.genmen))
      case 'numGenmenRate':
        return {
          value: sv('numGenmenRate'),
          // 現行 SetGenmen：減免理由が空なら Enabled = False（読み取り専用でなく、押せない色）。2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」
          disabled: !editable || sv('cmbGenmencd') === '',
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
            // 現行は収入確定済・編集中でも選べる 2026-12-04
            onChange: (s) => {
              setRenIdx(s === '' ? -1 : Number(s))
              // 連絡者を選び直したら、連絡者の欄は選んだ人の値
              setEd((x) => ({ ...x, tx: Object.fromEntries(Object.entries(x.tx).filter(([n]) => !REN_TX.includes(n))) }))
            },
          }
        // 顧客を読んでいないとき：現行は文字も入れられるコンボ。Web版は文字の欄（render の cmbRenkj）で直す
        return undefined
      }
      case 'cmbOutai':
        return { value: outai, noBlank: true, items: opt(combos?.outai), disabled: !y, onChange: (s) => { setOutai(s); void reloadBiko(s, desc) } }
      case 'cmbShisetu':
        return {
          value: sise,
          items: opt(combos?.shisetu),
          onChange: (s) => {
            setSise(s)
            void loadHeya(s, siyoub)
          },
        }
      case 'dtpShiyoubi':
        return {
          value: siyoub,
          onChange: (s) => {
            if (s === '') return
            setSiyoub(s)
            // 現行 dtpShiyoubi_Validating
            if (sise === '') return setMessages([{ title: '警告', message: '施設コードをセットしてください。' }])
            void loadHeya(sise, s)
          },
        }
      case 'chkKounou':
      case 'chkRieki':
      case 'chkWebReg':
      case 'ChkUsen':
      case 'ChkKei1':
      case 'ChkKei2':
      case 'ChkMou1':
      case 'ChkMou2':
        return chk()
      case 'chkOto':
        return { checked: ck('chkOto'), onCheck: (v) => void checkOto(v) }
      case 'ChkUsenM':
        // 読み込んだときの優先（現行 ChkUsenM。隠れている）
        return { checked: Number(k.usenflg) === 1, disabled: true }
      // 打合：片方に印があれば、もう片方は押せない（現行 ChkUchi_Click・ChkUchiNo_Click）
      // 予約を読む前・採番したあとは押せない（現行 ClearAll で Enabled = False。採番では戻さない）2026-12-04
      case 'ChkUchi':
        return { checked: ck('ChkUchi'), disabled: !y || y.isNew || !editable || ck('ChkUchiNo'), onCheck: (v) => setChk('ChkUchi', v) }
      case 'ChkUchiNo':
        return { checked: ck('ChkUchiNo'), disabled: !y || y.isNew || !editable || ck('ChkUchi'), onCheck: (v) => setChk('ChkUchiNo', v) }
      case 'chkAM':
      case 'chkPM':
      case 'chkNT':
        return { checked: amPmNt[c.n], onCheck: (v) => setAmPmNt((x) => ({ ...x, [c.n]: v })) }
      case 'chkTDisp':
        // 現行は「取消除く」をいつでも押せる（Enabled を変えていない）2026-12-04
        return { checked: tDisp, onCheck: setTDisp }
    }
    return undefined
  }

  // ── ボタン
  const b = y?.btn ?? {}
  // 現行 yoyaku_fput：ほかの人が編集中なら、書き込み・帳票のボタンは押せない
  const LOCK_OFF = ['btnTouroku', 'btnYoyakuTorikesi', 'btnTenkenTouroku', 'btnHikikomi', 'btnPrtKeikaku', 'btnPrtMoushikomi', 'btnPrtKakunin', 'btnPrtKKakunin',
    'btnPrtHenkou', 'btnChkEvent', 'btnKokyakuSyokai', 'btnNew', 'btnCanCyu', 'btnSSinp', 'btnHenkoRireki']
  const disabled = (n: string) => {
    if (n === 'btnClose' || n === 'btnClearAll') return false
    // 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：現行は読み込んだあとも「読込」は押せる（使えなくするのは採番したとき：btnSaiban_Click）
    if (n === 'btnYoyRead') return !!y?.isNew || busy
    if (n === 'btnSaiban') return !!y || busy
    if (n === 'btnNew') return busy || !editable || (!!y && !b.btnNew)
    if (n === 'btnKokRead') return y ? !b.btnKokRead : false
    // 現行 txtMitumoribn_TextChanged：見積番号があるときだけ「見積照会」が押せる（2026-12-03 No.18 見積照会）
    if (n === 'btnMitusyo') return (y?.mituno ?? '') === ''
    // 現行 txtMail1_TextChanged：メールアドレスがあるときだけ押せる（予約を読む前も同じ）
    if (n === 'btnMail') return (T.txtMail1 ?? '').trim() === ''
    // 2026-12-04 古屋さん依頼「施設予約の変更履歴とか 現行は押せるけど WEB は押せないとか違いがあるのはなぜ」：
    // 予約を読む前は、現行の Designer（Enabled = False のもの）と ClearAll・SShac_chk のとおり。
    // 変更履歴・キャン中設定・料金情報・一覧出力・預り金・サポートサービス入力は、現行は押せる（押すとメッセージや空の画面になる）
    if (!y) {
      if (n === 'btnAzukin') return kok ? !kok.azukin : false
      return !['btnKokyakuSyokai', 'btnYoyakuSyokai', 'btnNew', 'btnCancelMati', 'btnHenkoRireki', 'btnCanCyu', 'btnRyokin', 'btnIchiranP', 'btnSSinp'].includes(n)
    }
    if (lockedByOther && LOCK_OFF.includes(n)) return true
    // 直したあと（現行 btnTouroku_Color_CHG）：段階に合う登録ボタンは押せる。サポートサービス入力・料金情報・帳票（disp1・disp2）は押せない
    if (dirty && editable && n === tourokuBtn) return busy
    if (dirty && tourokuBtn === 'btnTouroku' && DIRTY_OFF.includes(n)) return true
    if (dirty && n === 'btnSSinp') return true
    if (n === tourokuBtn || n === 'btnTouroku' || n === 'btnTenkenTouroku' || n === 'btnHikikomi') return busy || !editable || !b[n]
    if (n === 'btnCMSyokai') return !y.cancelmati
    if (n === 'btnAzukin') return !(kok ? kok.azukin : y.azukin)
    if (n === 'btnSort' || n === 'btnOutai' || n === 'btnTokki' || n === 'btnRyokin' || n === 'btnIchiranP' || n === 'btnYoyakuSyokai') return false
    if (n in b) return !b[n]
    return false
  }
  const buttonClass = (n: string): string | undefined => {
    if (!y) return n === 'btnCanCyu' && canPre !== 'なし' ? 'win-fc-red win-bc-inactive' : undefined
    if (dirty && n === tourokuBtn) return 'win-fc-fuchsia'
    // 現行 btnSaiban_Click：採番すると3つの登録ボタンが赤紫
    if (y.isNew && (n === 'btnTouroku' || n === 'btnTenkenTouroku' || n === 'btnHikikomi')) return 'win-fc-fuchsia'
    if (n === 'btnPrtKKakunin' && kyp) return 'win-fc-red'
    if (n === 'btnAzukin' && (kok ? kok.azukin : y.azukin)) return 'win-fc-red'
    if (n === 'btnCMSyokai' && y.cancelmati) return 'win-bc-info'
    if (n === 'btnCanCyu' && y.can !== 'なし') return 'win-fc-red win-bc-inactive'
    // 現行 ReadYoyaku：キャン中が無ければ ControlLight・黒（2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」）
    if (n === 'btnCanCyu') return 'win-fc-black win-bc-light'
    if (n === 'btnSShac' || n === 'btnSSinp') return `${y.supports.n > 0 ? 'win-bc-inactive ' : ''}${n === 'btnSShac' && y.supports.mihac > 0 ? 'win-fc-fuchsia' : 'win-fc-hot'}`
    if (n === 'btnBIKO' && b.btnBIKO) return bikoDirty ? 'win-fc-fuchsia' : 'win-fc-hot'
    return undefined
  }
  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        // 現行 btnClose_Click：作業用の詳細の確認（OK ですぐ消す）→ 直した確認
        return workCheck(() => {
          if (y?.hasWork) void deleteWork()
          discardCheck(() => bikoCheck(onClose))
        })
      case 'btnClearAll':
        return workCheck(() => discardCheck(clearAll))
      case 'btnSaiban':
        return void saiban()
      case 'btnNew':
        return void shinki()
      case 'btnTouroku':
        return post('登録', form(), {})
      case 'btnTenkenTouroku':
        return post('点検', form(), {})
      case 'btnHikikomi':
        return post('弾込', form(), {})
      case 'btnYoyakuTorikesi':
        // 区切り4c 2026-12-03：予約取消（確認・止めるメッセージは登録と同じ形でサーバーが返す）
        return post('取消', form(), {})
      case 'btnYoyRead':
        return void readYoyaku(yoyano)
      case 'btnKokRead': {
        // 2026-12-04 古屋さん依頼「注意とかのポップアップとかも調査して完全に移植」：
        // 現行 btnKokRead_Click は、顧客の欄（名前・住所・代表者・連絡者・電話・メール・留意）のどれかに文字があると
        // 「表示中の顧客に関する情報は全て削除されますがよろしいですか？」（OK・キャンセル、キャンセルが既定）を出し、キャンセルなら読まない
        const filled = ['txtKokkj', 'txtKokkn', 'txtKokRya', 'txtZipNum', 'txtAddr1', 'txtAddr2', 'txtAddr3', 'txtAddr4', 'txtDaikj', 'txtDaikn', 'txtDaiyak', 'cmbRenkj', 'txtRenkn', 'txtRensyo', 'txtTelNum', 'txtFaxNum', 'txtKeiNum', 'txtMail1'].some((x) => tx(x) !== '') || sv('cmbRyuui') !== ''
        if (!filled) return void readKokyaku(kokcd)
        pending.current = { after: () => void readKokyaku(kokcd) }
        return setConfirm({ id: '', title: TITLE, message: '表示中の顧客に関する情報は全て削除されますがよろしいですか？', yesNo: false, defaultCancel: true, proceedOnCancel: false })
      }
      case 'btnSort': {
        const d = !desc
        setDesc(d)
        return void reloadBiko(outai, d)
      }
      case 'btnRyokin':
        // 現行：請求入力（No.23）を予約番号で開く。Web版は同じ画面の中で移る
        // 2026-12-04：予約を読む前も押せる。予約番号の欄が空なら「予約番号を入力してください。」、入っていればその番号で開く（現行 btnRyokin_Click）
        if ((y?.yoyano ?? yoyano) === '') return setMessages([{ title: TITLE, message: '予約番号を入力してください。' }])
        return void (window.location.hash = `#/seikyu/no023?yoyano=${encodeURIComponent(y?.yoyano ?? yoyano)}`)
      case 'btnOutai':
        // 応対編集（現行 btnOutai_Click → FormBikoOT_UPD。閉じたら応対履歴を読み直す）2026-12-03 区切り5
        return y ? setSub('outai') : undefined
      case 'btnBIKO':
        return bikoUpdate()
      case 'btnTokki':
        // 特記事項（現行 btnTokki_Click → TokkiSelect）2026-12-03 区切り5
        return setSub('tokki')
      case 'btnAzukin':
        // 預り金情報（現行 btnAzukin_Click → FormAzukin）2026-12-03 区切り5
        if (kokcd.trim() === '') return setMessages([{ title: TITLE, message: '顧客コードを入力してください。' }])
        return setSub('azukin')
      case 'btnKokyakuSyokai':
        // 顧客照会（現行 btnKokyakuSyokai_Click：No.15 をモーダルで開き、「施設予約」で選んだ顧客を読む）2026-12-03 区切り5
        return setSub('kokyaku')
      case 'btnMitusyo':
        // 見積照会（現行 btnMitusyo_Click：見積が 1 件なら見積番号、ほかは予約番号で No.18 をモーダルで開く）2026-12-03 古屋さん依頼「見積 No.18 見積照会」
        return y ? setSub('mitumori') : undefined
      case 'btnPrtMitumori':
        // 見積作成（現行 btnPrtMitumori_Click）2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
        return startMitumori()
      case 'btnYoyakuSyokai':
        // 予約照会（現行 btnYoyakuSyokai_Click：作業用の詳細があれば確認して消し、顧客コードを渡して No.12 を開く）
        // 2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」
        return workCheck(() => {
          if (y?.hasWork) void deleteWork()
          setSub('yoyaku')
        })
      case 'btnPrtKeikaku':
      case 'btnPrtMoushikomi':
      case 'btnPrtKakunin':
      case 'btnPrtHenkou':
      case 'btnPrtKKakunin':
        // 書類（現行 btnPrtKeikaku_Click など）2026-12-03 区切り6b
        return startShorui(n)
      case 'btnCancelMati':
        // キャンセル待ち入力（現行 btnCancelmati_Click：顧客コードを渡して別のプログラムとして開く）。Web版は新しいタブで No.19
        // 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
        return void window.open(`${window.location.pathname}#/yoyaku/no019?kokcd=${encodeURIComponent(kokcd)}`, '_blank')
      case 'btnCMSyokai':
        // キャンセル待ち照会（現行 btnCMSyokai_Click：予約番号を渡して別のプログラムとして開く）。Web版は新しいタブで No.20 2026-12-03
        return void window.open(`${window.location.pathname}#/yoyaku/no020?yoyano=${encodeURIComponent(y?.yoyano ?? '')}`, '_blank')
      case 'btnHenkoRireki':
        // 予約変更履歴（現行 btnHenkoRireki_Click：別のプログラムとして開く）。Web版は新しいタブで No.13 を開く 2026-12-03
        return void window.open(`${window.location.pathname}#/yoyaku/no013?yoyano=${encodeURIComponent(y?.yoyano ?? yoyano)}`, '_blank')
      case 'btnPrtKeikakuHT':
      case 'btnHTMout':
        // 変更取消申込書（現行 btnPrtKeikakuHT_Click・btnHTMout_Click → FormHenToriMouOut）2026-12-03 区切り6c
        if (!y) return setMessages([{ title: TITLE, message: '予約登録されていないと変更取消申込書は出力できません。' }])
        return setHtm(n === 'btnHTMout' ? 1 : 0)
      case 'btnIchiranP':
        // 予約詳細枝番情報一覧（現行 btnIchiranP_Click）2026-12-03 区切り6
        return setPrtIchiran(true)
      case 'btnSShac': {
        // サポートサービス発注（現行 btnSShac_Click：予約番号（頭の 0 を外す）を渡して No.37 を施設予約の上に開き、閉じたら発注の色を読み直す（SShac_chk））
        // 現行は担当者（担当者1→担当者2→ログインした人）も渡すが、No.37 は予約を読んだあと予約の担当者1を選ぶので、Web版は渡さない（結果は同じ）
        // 2026-12-04 古屋さん依頼「No.8 施設予約の残り（発注）」
        const no = y?.yoyano ?? yoyano
        if (no === '') return setMessages([{ title: TITLE, message: '施設予約からサポートサービスの発注を行いたい場合は、予約番号を入力してください。' }])
        return setSsHac(String(Number(no)))
      }
      case 'btnCanCyu':
        return canCyu()
      case 'btnChkEvent':
        // イベント済み（現行 btnChkEvent_Click）2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」
        return chkEvent()
      case 'btnSSinp':
        // サポートサービス入力（現行 btnSSinp_Click：予約番号を渡して No.9 を開く。直したあとは押せない）2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
        if (!y) return setMessages([{ title: '施設予約', message: '予約番号が未入力の場合はサポートサービスの入力はできません。' }])
        return setSs(true)
      case 'btnMail': {
        const m = T.txtMail1
        return m ? void (window.location.href = `mailto:${m}`) : undefined
      }
      default: {
        const c = (layout as DLayout).ctls.find((x) => x.n === n)
        return notYet(String(c?.text ?? n).replace(/\s+/g, ''))
      }
    }
  }
  /**
   * 予約詳細枝番情報一覧の出力（現行 btnIchiranP_Click）
   *   一覧の行はサーバーが作り直す（画面の一覧と同じ）。見出しの担当者・利用開始日・終了日・顧客名・催事名は画面の値。
   *   「取消除く」（tDisp）なら取消の行を出さない（現行 chkTDisp）
   */
  const outputIchiran = async (mode: OutputMode) => {
    // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」：現行は予約を読む前も出せる（行の無い一覧）
    const body = {
      yoyano: y?.yoyano ?? '',
      sdhms: sdhms.current,
      tanto: (tantoList ?? []).find((c) => c.cd === sv('cmbTanto1'))?.nm ?? '',
      startDate: tx('txtStartDate'),
      endDate: tx('txtEndDate'),
      kokkj: tx('txtKokkj'),
      saiji: tx('txtSaijiName'),
      tDisp,
    }
    try {
      if (mode === 'excel') await downloadFile(`${API}/print/ichiran`, { ...body, format: 'xlsx' }, '予約詳細枝番情報一覧.xlsx')
      else await openPrintPreview(`${API}/print/ichiran`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
    }
  }
  /**
   * 見積作成（現行 btnPrtMitumori_Click → SetMitumoriTable）
   *   ① 作業用の詳細があれば「未登録の予約詳細データは、書類に反映されません。」（OK・キャンセル）
   *   ② サーバーが見積番号を採番し、見積・見積明細・見積書を書く（失敗したら「見積データ作成に失敗しました。」）
   *   ③ 作った見積番号で No.18 見積照会を開く。見積の件数を 1 つ足す（現行 intMituCnt）
   * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
   */
  const startMitumori = () => {
    if (!y) return
    const go = () => {
      setBusy(true)
      apiSend<{ ok: boolean; mitubn: number; messages: Message[] }>('POST', `${API}/mitumori`, { yoyano: y.yoyano })
        .then((r) => {
          if (r.messages.length > 0) setMessages(r.messages)
          if (!r.ok) return
          const no = String(r.mitubn)
          setY((x) => (x ? { ...x, mituno: no, mituCnt: x.mituCnt + 1 } : x))
          setMituNew(no)
          setSub('mitumori')
        })
        .catch(fail)
        .finally(() => setBusy(false))
    }
    if (!y.hasWork) return go()
    pending.current = { after: go }
    setConfirm({ id: '', title: TITLE, message: '未登録の予約詳細データは、書類に反映されません。', yesNo: false, defaultCancel: true, proceedOnCancel: false })
  }
  /**
   * 書類を出す前の確認（現行 btnPrtKeikaku_Click・btnPrtMoushikomi_Click・btnPrtKakunin_Click・btnPrtHenkou_Click・btnPrtKKakunin_Click）
   *   ① 作業用の詳細があれば「未登録の予約詳細データは、書類に反映されません。」（OK・キャンセル）
   *   ② 確認書・変更確認書・仮予約確認書は OutputCheck（段階 3 で「決裁中」に印があるとき、使用目的・催物名がなければ止める）
   *   ③ 予約確認書は出力日、仮予約確認書は締日の小窓 → ④ 施設予約帳票出力（PrintDataForm）
   */
  const startShorui = (btn: string) => {
    if (!y) return
    const [kind] = SHORUI[btn]
    const go = () => {
      if (kind === 'kakunin' || kind === 'henkou' || kind === 'kkakunin') {
        if (String(k.dankai ?? '') === '3' && ck('ChkMou1')) {
          if (Number(k.mokucd ?? 0) === 0) return setMessages([{ title: TITLE, message: '使用目的を選択して、登録処理を行ってください。' }])
          if (String(k.moyonm ?? '') === '') return setMessages([{ title: TITLE, message: '催物名を入力して、登録処理を行ってください。' }])
        }
      }
      if (kind === 'kakunin') return setPrtDate({ btn, dlg: 'ykakunin' })
      if (kind === 'kkakunin') return setPrtDate({ btn, dlg: 'shime' })
      setPrtData({ btn, date: '' })
    }
    if (!y.hasWork) return go()
    pending.current = { after: go }
    setConfirm({ id: '', title: TITLE, message: '未登録の予約詳細データは、書類に反映されません。', yesNo: false, defaultCancel: true, proceedOnCancel: false })
  }
  /**
   * 書類の出力（現行 PrintDataForm → OutPutJigyouKeikaku・OutPutYoyakuKakunin）
   *   サーバーが書類を作り、出力日・段階・変更申込書用データを書いてから返す。そのあと予約を読み直す（現行 ReadYoyaku・InsertBeforeSyosai）
   *   画面の値：担当者の名前（担当者コード1）・優先（印があるときだけ）・Web申込番号（印があるときだけ）・催事名・利用開始日・終了日
   */
  const outputShorui = async (mode: PrtMode, kigen: number): Promise<boolean> => {
    if (!y || !prtData) return false
    const [kind, , file] = SHORUI[prtData.btn]
    const ys = combos?.yusen.find((c) => c.cd === sv('cmbYusen'))
    const body = {
      kind,
      yoyano: y.yoyano,
      sdhms: sdhms.current,
      tanto: (tantoList ?? []).find((c) => Number(c.cd) === Number(k.tantcd1))?.nm ?? '',
      yusen: ck('ChkUsen') ? { cd: sv('cmbYusen'), nm: ys?.nm ?? '' } : null,
      webNum: ck('chkWebReg') ? tx('txtWebNum') : null,
      saiji: tx('txtSaijiName'),
      startDate: tx('txtStartDate'),
      endDate: tx('txtEndDate'),
      ykakuninDate: kind === 'kakunin' ? prtData.date : null,
      shimeDate: kind === 'kkakunin' ? prtData.date : null,
      kigen,
      chkMou1: ck('ChkMou1'),
    }
    try {
      if (mode === 'excel') await downloadFile(`${API}/print/shorui`, { ...body, format: 'xlsx' }, `${file}.xlsx`)
      else await openPrintPreview(`${API}/print/shorui`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
      return false
    }
    void readYoyaku(y.yoyano)
    return true
  }
  /** 登録・予約取消を送る（確認が返ってきたら答えを待つ。No.11 と同じ） */
  const post = (mode: Mode, f: Form, answers: Record<string, boolean>) => {
    if (!y) return
    setBusy(true)
    const req =
      mode === '取消'
        ? apiSend<PostResult>('POST', `${API}/torikesi`, { yoyano: y.yoyano, sdhms: sdhms.current, ...f, answers })
        : apiSend<PostResult>('POST', `${API}/touroku`, { yoyano: y.yoyano, mode, token: y.token, sdhms: sdhms.current, ...f, answers })
    req
      .then((r) => {
        if (r.ok) {
          pending.current = null
          return readYoyaku(y.yoyano, [...r.warnings, { title: TITLE, message: r.message }])
        }
        if (r.confirm) {
          pending.current = { mode, form: f, answers, back: r.form }
          if (r.warnings.length > 0) setMessages(r.warnings)
          setConfirm(r.confirm)
          return
        }
        pending.current = null
        applyForm(r.form)
        const ms = [...r.warnings, ...r.messages]
        if (ms.length > 0) setMessages(ms)
        // 重なった作業用の詳細をサーバーが消した（現行 SyosaiWORKLIST_DELETE → InsertBeforeSyosai）
        if (r.reloadGrid) return reloadGrid(y.yoyano, false)
      })
      .catch(fail)
      .finally(() => setBusy(false))
  }
  /** サーバーが画面の値を変えたとき（顧客略称を顧客名から入れた など）、変わったものだけ直した値にする */
  const applyForm = (f: Form | null) => {
    if (!f) return
    const cur = form()
    const diff = <T,>(a: Record<string, T>, b: Record<string, T>) => Object.fromEntries(Object.entries(a).filter(([n, v]) => b[n] !== v))
    setEd((x) => ({ tx: { ...x.tx, ...diff(f.tx, cur.tx) }, sel: { ...x.sel, ...diff(f.sel, cur.sel) }, chk: { ...x.chk, ...diff(f.chk, cur.chk) } }))
  }
  const onConfirm = (ok: boolean) => {
    const c = confirm
    const p = pending.current
    setConfirm(null)
    pending.current = null
    if (!c || !p) return
    if ('after' in p) return ok ? p.after() : undefined
    if (ok || c.proceedOnCancel) return post(p.mode, p.form, { ...p.answers, [c.id]: ok })
    applyForm(p.back)
  }

  const text = (c: DCtl): string | undefined => {
    switch (c.n) {
      case 'lblDispTan':
        return `編集中：${editName}`
      case 'lblAlert':
        return kok ? kok.alert : (y?.alert ?? '')
      case 'lblAlertS':
        return y?.alertS ?? ''
      case 'lblAlertS2':
        return y?.alertS2 ?? ''
      case 'lblNetDisp':
        return y?.net ?? ''
      case 'lblTokki':
        // 特記事項の子画面で設定した名前（2026-12-03 区切り5）。設定していなければ読み込んだ値
        return tokkiNm ?? String(k.tokki ?? '')
      case 'TekiF':
        return Number(k.tekiflg) === 1 ? '市負担適用有' : ''
      case 'btnCMSyokai':
        return y?.cancelmati ? 'キャンセル待ちあり' : 'キャンセル待ちなし'
      case 'btnCanCyu':
        return (y ? y.can : canPre) !== 'なし' ? 'キャン中解除' : 'キャン中設定'
      case 'btnSort':
        return desc ? '降順' : '昇順'
      case 'chkTDisp':
        return tDisp ? '取消表示' : '取消除く'
      case 'tabP1':
        return T.txtBiko2.trim() !== '' ? '顧客備考あり' : '顧客備考'
      case 'tabP2':
        return T.txtbiko3.trim() !== '' ? '請求備考あり' : '請求備考'
    }
    return undefined
  }

  const rows = (y?.syosai ?? []).filter((r) => !tDisp || r.torflg !== 2)
  /** 一覧の「詳細」（現行 dgvSyosai_CellContentClick） */
  const openDetail = (r: Syosai) => {
    if (!y) return
    if (!y.daiSyoSai) return setMessages([{ title: TITLE, message: '催事規模を入力し登録/更新してから予約詳細を選択してください。' }])
    // 作業用の詳細はまだ予約詳細に無いので開かない（現行も何もしない）
    discardCheck(() => (r.work ? undefined : setDetail(r.yoyeda)))
  }
  const SY_COLS: [string, number, 'left' | 'center' | 'right'][] = [
    ['選択', 45, 'center'], ['枝番', 40, 'left'], ['使用施設', 150, 'left'], ['使用部屋', 210, 'left'], ['使用日', 90, 'center'], ['曜日', 30, 'center'],
    ['時間帯1', 30, 'center'], ['時間帯2', 30, 'center'], ['開始時刻', 45, 'right'], ['終了時刻', 45, 'right'], ['打合', 30, 'center'], ['諸室', 30, 'center'],
    ['備品', 30, 'center'], ['雑収', 30, 'center'], ['使用料', 100, 'right'], ['メモ', 30, 'center'], ['キャン中', 30, 'center'],
  ]

  // サポートサービス発注（No.37）：現行は施設予約の上に開く画面（ShowDialog）。閉じたら予約を読み直す（発注の色）2026-12-04
  if (ssHac !== null) {
    return (
      <No037SsHacchu
        user={user}
        yoyano={ssHac}
        onClose={() => {
          setSsHac(null)
          document.title = TITLE
          if (y) void readYoyaku(y.yoyano, [], true)
        }}
      />
    )
  }
  // サポートサービス入力（No.9）：現行は施設予約の上に開く画面（ShowDialog）。閉じたらサポート料・合計・発注の色を読み直す
  // （現行は登録/更新を押さなくてよい＝2025-05-01。Web版は予約を読み直す。直したまま開くことはできないので、捨てる値は無い）
  if (y && ss) {
    return (
      <No009SSInput
        yoyano={y.yoyano}
        onClose={() => {
          setSs(false)
          document.title = TITLE
          void readYoyaku(y.yoyano, [], true)
        }}
      />
    )
  }

  // 予約詳細（No.11）：現行は施設予約の上に開く画面（ShowDialog）。Web版は同じ場所に出し、閉じたら予約を読み直す
  if (y && detail !== null) {
    const tantoText = (v: unknown) => opt(tantoList).find((o) => o.value === pick(tantoList, v))?.label ?? ''
    return (
      <No011ShisetuYoyakuSyosai
        yoyano={y.yoyano}
        eda={detail}
        kakutei={y.kakflg2}
        disp={lockedByOther}
        tanto1={tantoText(k.tantcd1)}
        tanto2={tantoText(k.tantcd2)}
        onClose={() => {
          setDetail(null)
          document.title = TITLE
          void readYoyaku(y.yoyano)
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
        // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行 btnSaiban_Click・btnTouroku_Color_CHG の disp1・disp2.Enabled = False
        // （採番したあと・直して登録していないとき、帳票の枠ごと使えない。枠の題名も灰色）
        off={(n) => (n === 'disp1' || n === 'disp2') && !!y && (y.isNew || (dirty && tourokuBtn === 'btnTouroku'))}
        buttonClass={buttonClass}
        text={text}
        show={{
          lblDispTan: lockedByOther,
          lblCanDisp: (yusen?.suuji ?? 0) === 1,
          // 優先の印があるときだけ優先理由を出す（現行 ChkUsen_CheckedChanged）
          cmbYusen: ck('ChkUsen'),
          SftnF: false,
          TekiF: Number(kok ? kk.sftnflg : k.sftnflg) === 1,
          btnBIKO: !!b.btnBIKO,
        }}
        render={{
          // 部屋（現行は一覧から選ぶか、部屋コードを入れる ComboBox。Web版は候補つきの文字の欄）
          cmbHeya: (
            <>
              <input
                className="win-input"
                style={{ width: '100%', height: '100%' }}
                aria-label="cmbHeya"
                list="no008-heya"
                value={heyaTxt}
                // 現行は収入確定済・編集中でも入れられる 2026-12-04
                maxLength={40}
                onChange={(e) => setHeyaTxt(e.target.value)}
                onBlur={() => void checkHeya()}
              />
              <datalist id="no008-heya">
                {heyaList.map((h) => (
                  <option key={h.cd} value={`${h.cd} : ${h.nm}`} />
                ))}
              </datalist>
            </>
          ),
          cmbRenkj: kok ? undefined : (
            <input
              className="win-input win-combo"
              style={{ width: '100%', height: '100%' }}
              aria-label="cmbRenkj"
              value={tx('cmbRenkj')}
              // 現行は収入確定済・編集中でも入れられる 2026-12-04
              maxLength={20}
              onChange={(e) => setTx('cmbRenkj', e.target.value)}
            />
          ),
          // 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：現行 dgvSyosai は見出しの高さ 70・折り返し・中央、文字は 11.25pt（見出しも行も）、
          // 行の高さ 30（RowTemplate.Height）。左の列の見出しは「選択」
          dgvSyosai: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed', fontSize: 15 }}>
                <thead>
                  <tr style={{ height: 70 }}>
                    {SY_COLS.map(([h, w]) => (
                      <th key={h} style={{ width: w, cursor: 'default', whiteSpace: 'normal', wordBreak: 'break-all', textAlign: 'center', verticalAlign: 'middle', fontSize: 15, lineHeight: 1.15 }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => {
                    // 現行：取消（torflg=2）の行は灰色
                    const bg = r.torflg === 2 ? 'rgb(175,175,175)' : undefined
                    const cells = [r.eda, r.sisenm, r.heyanm, r.siyou, r.youbi, r.h1, r.h2, r.sta, r.end, r.uchi, r.syo, r.bih, r.zatu, r.ryo, r.memo, r.can]
                    return (
                      <tr key={r.yoyeda} style={{ background: bg, height: 30 }}>
                        <td style={{ padding: 1, textAlign: 'center' }}>
                          <GridButton onClick={() => openDetail(r)}>
                            詳細
                          </GridButton>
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
          // 2026-12-04 古屋さん依頼「表示の崩れがある　全体見直して」：現行 dgvSeikyu の見出しは 9.75pt・中央・高さ 25（ColumnHeadersDefaultCellStyle）、
          // 中身も 9.75pt（DefaultCellStyle）
          dgvSeikyu: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed', fontSize: 13 }}>
                <thead>
                  <tr>
                    {([['枝番', 40], ['種類', 40], ['金額', 95], ['請求日', 80], ['納期日', 80], ['入金日', 80], ['状態', 40]] as const).map(([h, w]) => (
                      <th key={h} style={{ width: w, cursor: 'default', textAlign: 'center', height: 25, fontSize: 13 }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {(y?.seikyu ?? []).map((s) => (
                    <tr key={s.eda} style={{ height: 30 }}>
                      <td style={{ textAlign: 'right' }}>{s.eda}</td>
                      <td style={{ textAlign: 'center' }}>{s.syurui}</td>
                      <td style={{ textAlign: 'right' }}>{s.kin}</td>
                      <td style={{ textAlign: 'center' }}>{s.seikyb}</td>
                      <td style={{ textAlign: 'center' }}>{s.nouki}</td>
                      <td style={{ textAlign: 'center' }}>{s.nyuymd}</td>
                      <td style={{ textAlign: 'center' }}>{s.jotai}</td>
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
      {sub === 'outai' && y && (
        <No008OutaiDialog
          yoyano={y.yoyano}
          outaiList={(combos?.outai ?? []).map((c) => ({ cd: c.cd, nm: c.nm }))}
          outai={outai}
          onClose={() => {
            setSub(null)
            void reloadBiko(outai, desc)
          }}
        />
      )}
      {sub === 'tokki' && (
        <No008TokkiDialog
          value={ed.tx.wkTokkiCD ?? String(k.tokkijk ?? '')}
          onSet={(cd, names) => {
            // 現行：番号が変わったときだけ登録ボタンを赤紫にする（btnTouroku_Color_CHG）。名前はいつも出し直す
            if (cd !== (ed.tx.wkTokkiCD ?? String(k.tokkijk ?? ''))) setTx('wkTokkiCD', cd)
            setTokkiNm(names)
          }}
          onClose={() => setSub(null)}
        />
      )}
      {sub === 'kokyaku' && (
        <WinDialog show layout={no015Layout as DLayout} onHide={() => setSub(null)}>
          <No015KokyakuSyokai
            onClose={() => setSub(null)}
            pick={{
              layout: no015Layout as DLayout,
              button: 'btnMoveShisetsuYoyaku',
              onPick: (cd) => {
                // 現行：顧客コードを入れて ReadKokyaku・chkAzuzan（預り金は読込の結果に入っている）
                setSub(null)
                setKokcd(cd)
                void readKokyaku(cd)
              },
              // 現行は顧客照会の「顧客登録」で No.14 を別の窓で開く。Web版は別のタブで開く（施設予約は残す）
              openTouroku: (cd) => void window.open(`${window.location.pathname}#/yoyaku/no014?kokcd=${encodeURIComponent(cd)}`, '_blank'),
            }}
          />
        </WinDialog>
      )}
      {sub === 'yoyaku' && (
        // 予約照会（現行は施設予約を隠して開く。「施設予約」で選んだ予約を新しい施設予約で開き、照会の「閉じる」では施設予約も閉じる）
        // Web版：選んだ予約をこの画面で読み直す。照会を閉じるとこの画面も閉じる（メニューへ）。2026-12-03
        <WinDialog show layout={no012Layout as DLayout} onHide={() => { setSub(null); onClose() }}>
          <No012YoyakuSyokai
            kokcd={kokcd.trim()}
            onClose={() => {
              setSub(null)
              onClose()
            }}
            fromNo8={{
              onPick: (no) => {
                setSub(null)
                clearAll()
                void readYoyaku(no)
              },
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
            setMituNew('')
          }}
        >
          <No018MitumoriSyokai
            yoybn={mituNew !== '' || y.mituCnt === 1 ? '' : y.yoyano}
            mitubn={mituNew !== '' ? mituNew : y.mituCnt === 1 ? y.mituno : ''}
            onClose={() => {
              setSub(null)
              setMituNew('')
            }}
          />
        </WinDialog>
      )}
      {sub === 'azukin' && <No008AzukinDialog kokcd={kokcd.trim()} koknm={T.txtKokkj ?? ''} onClose={() => setSub(null)} />}
      {/* 出力様式選択（現行 FormOutputSelect2：プリンタ・EXCEL・PDF）2026-12-03 区切り6 */}
      <OutputSelectDialog
        show={prtIchiran}
        onClose={(mode) => {
          setPrtIchiran(false)
          if (mode) void outputIchiran(mode)
        }}
      />
      {/* 書類の小窓（区切り6b 2026-12-03）：日付（ShimeForm・YkakuninForm）→ 施設予約帳票出力（PrintDataForm） */}
      <No008DateDialog
        kind={prtDate?.dlg ?? null}
        current={prtDate?.dlg === 'shime' ? tx('txtShimeDate') : tx('txtKyokaDate')}
        onOk={(ymd) => {
          const b = prtDate?.btn ?? ''
          setPrtDate(null)
          setPrtData({ btn: b, date: ymd })
        }}
        onCancel={() => setPrtDate(null)}
      />
      <No008PrintDataDialog prtName={prtData ? SHORUI[prtData.btn][1] : null} onPrint={(m, kg) => outputShorui(m, kg)} onClose={() => setPrtData(null)} />
      <No008HenToriDialog
        syori={htm}
        yoyano={y?.yoyano ?? ''}
        sdhms={sdhms.current}
        onClose={(out) => {
          // ご利用を出したら「ご利用変更・取消」の日を今日にする（現行 btnHTMout_Click。事業計画は変えない）
          if (out && htm === 1) {
            const d = new Date()
            setHtmOut(`${d.getFullYear()}/${String(d.getMonth() + 1).padStart(2, '0')}/${String(d.getDate()).padStart(2, '0')}`)
          }
          setHtm(null)
        }}
      />
      <MessageDialog
        messages={messages}
        onClose={(rest) => {
          setMessages(rest)
          const n = refocus.current
          if (rest.length === 0 && n) {
            refocus.current = null
            setTimeout(() => document.querySelector<HTMLElement>(`[aria-label="${n}"]`)?.focus(), 0)
          }
        }}
      />
    </div>
  )
}
