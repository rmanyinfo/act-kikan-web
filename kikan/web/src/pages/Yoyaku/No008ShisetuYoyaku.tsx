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
// まだのもの（押すと「準備中」）：登録・取消・新規作成など書き込み（区切り3・4）、帳票（区切り6）、子画面（区切り5）
// 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no008.json'
import No011ShisetuYoyakuSyosai from './No011ShisetuYoyakuSyosai'

const TITLE = '施設予約'
const API = '/yoyaku/no008'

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
interface Yoyaku {
  yoyano: string
  k: K
  seikyuZG: number
  alert: string
  mituno: string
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

const n0 = (v: unknown) => Number(v ?? 0).toLocaleString('ja-JP')
const opt = (cs: Code[] | undefined) => (cs ?? []).map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
/** コンボの選び方：コードを数で比べる（現行 CInt(...) = 値） */
const pick = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => Number(c.cd) === Number(v) && String(v) !== '')?.cd ?? ''
const pickS = (cs: Code[] | undefined, v: unknown) => (cs ?? []).find((c) => c.cd === String(v ?? ''))?.cd ?? ''

interface Props {
  user: LoginUser
  yoyano?: string
  kokcd?: string
  onClose: () => void
}

export default function No008ShisetuYoyaku({ yoyano: initYoyano = '', kokcd: initKokcd = '', onClose }: Props) {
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
  const [editName, setEditName] = useState('')
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  /** 開いている予約詳細（No.11）の枝番 */
  const [detail, setDetail] = useState<number | null>(null)
  const locked = useRef(false)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const notYet = (t: string) => setMessages([{ title: TITLE, message: `「${t}」は準備中です。` }])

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
    // 閉じたら編集中の印を消す（現行 FormClosed → yoyaku_fdel）
    return () => {
      if (locked.current) void apiSend('DELETE', '/seikyu/no023/lock', {}).catch(() => undefined)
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

  /** 予約読込（現行 btnYoyRead_Click → ReadYoyaku） */
  const readYoyaku = async (no: string) => {
    const v = no.trim()
    if (v === '') return setMessages([{ title: TITLE, message: '予約番号を入力してください。' }])
    if (v.length < 7) return setMessages([{ title: TITLE, message: '予約番号を正しく入力してください。' }])
    setBusy(true)
    try {
      const r = await apiGet<Yoyaku>(`${API}/yoyaku?yoyano=${encodeURIComponent(v)}`)
      setY(r)
      setYoyano(r.yoyano)
      setKokcd(String(r.k.kokcd))
      setBiko1(r.biko1)
      setDesc(false)
      setOutai(combos?.outai[0]?.cd ?? '')
      setKok(null)
      setRenIdx(-1)
      if (r.messages.length > 0) setMessages(r.messages)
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

  /** 初期化（現行 btnClearAll_Click。書き込みが無いので、確認なしで消す） */
  const clearAll = () => {
    if (locked.current) void apiSend('DELETE', '/seikyu/no023/lock', {}).catch(() => undefined)
    locked.current = false
    setY(null)
    setKok(null)
    setYoyano('')
    setKokcd('')
    setBiko1('')
    setEditName('')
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
    txtHTMout: String(k.htmout ?? ''),
    txtMitumoribn: y?.mituno ?? '',
    txtCanC: y?.can ?? 'なし',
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

  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n in T) return { value: T[c.n], readOnly: true, style: c.n === 'txtKKyokaDate' && kyp ? { color: 'red' } : undefined }
    if (c.n in M) return { value: y ? n0(M[c.n]) : '0', readOnly: true, align: 'right', style: c.n === 'txtPenaltyR' && Number(M[c.n] ?? 0) !== 0 ? { color: 'red' } : undefined }
    const sel = (items: { value: string; label: string }[], value: string): FieldBind => ({ value, items, disabled: true })
    switch (c.n) {
      case 'txtYoybn':
        return { value: yoyano, readOnly: !!y, inputMode: 'numeric', maxLength: 7, onChange: (s) => setYoyano(s.replace(/[^0-9]/g, '')), onKeyDown: (e) => e.key === 'Enter' && void readYoyaku(yoyano) }
      case 'txtKokcd':
        return { value: kokcd, inputMode: 'numeric', maxLength: 6, onChange: (s) => setKokcd(s.replace(/[^0-9]/g, '')), onKeyDown: (e) => e.key === 'Enter' && void readKokyaku(kokcd) }
      case 'cmbSaiji':
        return sel(opt(combos?.saiji), pick(combos?.saiji, k.saiji))
      case 'cmbTanto1':
        return sel(opt(tantoList), kok ? pick(tantoList, kk.tantcd) : pick(tantoList, k.tantcd1))
      case 'cmbTanto2':
        return sel(opt(tantoList), pick(tantoList, k.tantcd2))
      case 'cmbGenmencd':
        return sel(opt(combos?.genmen), kok ? pick(combos?.genmen, kk.genmcd) : pick(combos?.genmen, k.genmcd))
      case 'numGenmenRate':
        return { value: String((kok ? kk.genmri : k.genmri) ?? 0), readOnly: true, align: 'right' }
      case 'cmbMokutekicd':
        return sel(opt(combos?.mokuteki), pick(combos?.mokuteki, k.mokucd))
      case 'cmbYusen':
        return sel(opt(combos?.yusen), pickS(combos?.yusen, k.usenkbn))
      case 'cmbNaiyo':
        return sel(opt(combos?.naiyo), pickS(combos?.naiyo, k.jankbn))
      case 'cmbRyuui':
        return sel(opt(combos?.ryuui), kok ? pickS(combos?.ryuui, kk.ryucd) : pickS(combos?.ryuui, k.ryukbn))
      case 'cmbRenkj': {
        const items = (kok?.tanto ?? []).map((t, i) => ({ value: String(i), label: t.renkj }))
        if (kok) return { value: renIdx >= 0 ? String(renIdx) : '', items, onChange: (s) => setRenIdx(s === '' ? -1 : Number(s)) }
        return { value: 'cur', items: [{ value: 'cur', label: String(k.renkj ?? '') }], noBlank: true, disabled: true }
      }
      case 'cmbOutai':
        return { value: outai, noBlank: true, items: opt(combos?.outai), disabled: !y, onChange: (s) => { setOutai(s); void reloadBiko(s, desc) } }
      case 'cmbShisetu':
        return { value: '', items: opt(combos?.shisetu), disabled: true }
      case 'cmbHeya':
        return { value: '', items: [], disabled: true }
      case 'dtpShiyoubi':
        return { value: '', disabled: true }
      case 'chkKounou':
        return { checked: Number(k.kounou) === 1, disabled: true }
      case 'chkRieki':
        return { checked: kok ? Number(kk.syuflg) === 1 : Number(k.rieflg) === 1, disabled: true }
      case 'chkOto':
        return { checked: kok ? Number(kk.otoflg) === 1 : Number(k.otoflg) === 1, disabled: true }
      case 'chkWebReg':
        return { checked: String(k.webNum ?? '') !== '', disabled: true }
      case 'ChkUsen':
      case 'ChkUsenM':
        return { checked: Number(k.usenflg) === 1, disabled: true }
      case 'ChkUchi':
        return { checked: Number(k.uchiflg) === 1, disabled: true }
      case 'ChkUchiNo':
        return { checked: Number(k.uchiflg) === 2, disabled: true }
      case 'ChkKei1':
        return { checked: Number(k.jkcflg) === 1, disabled: true }
      case 'ChkKei2':
        return { checked: Number(k.jksflg) === 1, disabled: true }
      case 'ChkMou1':
        return { checked: Number(k.ymcflg) === 1, disabled: true }
      case 'ChkMou2':
        return { checked: Number(k.ymsflg) === 1, disabled: true }
      case 'chkAM':
      case 'chkPM':
      case 'chkNT':
        return { checked: false, disabled: true }
      case 'chkTDisp':
        return { checked: tDisp, onCheck: setTDisp, disabled: !y }
    }
    return undefined
  }

  // ── ボタン
  const b = y?.btn ?? {}
  const lockedByOther = editName !== ''
  // 現行 yoyaku_fput：ほかの人が編集中なら、書き込み・帳票のボタンは押せない
  const LOCK_OFF = ['btnTouroku', 'btnYoyakuTorikesi', 'btnTenkenTouroku', 'btnHikikomi', 'btnPrtKeikaku', 'btnPrtMoushikomi', 'btnPrtKakunin', 'btnPrtKKakunin',
    'btnPrtHenkou', 'btnChkEvent', 'btnKokyakuSyokai', 'btnNew', 'btnCanCyu', 'btnSSinp', 'btnHenkoRireki']
  const disabled = (n: string) => {
    if (n === 'btnClose' || n === 'btnClearAll') return false
    if (n === 'btnYoyRead') return !!y || busy
    if (n === 'btnSaiban') return !!y
    if (n === 'btnKokRead') return y ? !b.btnKokRead : false
    if (!y) return !['btnKokyakuSyokai', 'btnYoyakuSyokai', 'btnMitusyo', 'btnNew', 'btnCancelMati'].includes(n)
    if (lockedByOther && LOCK_OFF.includes(n)) return true
    if (n === 'btnCMSyokai') return !y.cancelmati
    if (n === 'btnAzukin') return !(kok ? kok.azukin : y.azukin)
    if (n === 'btnSort' || n === 'btnOutai' || n === 'btnTokki' || n === 'btnRyokin' || n === 'btnIchiranP' || n === 'btnMail' || n === 'btnYoyakuSyokai' || n === 'btnMitusyo') return false
    if (n in b) return !b[n]
    return false
  }
  const buttonClass = (n: string): string | undefined => {
    if (!y) return undefined
    if (n === 'btnPrtKKakunin' && kyp) return 'win-fc-red'
    if (n === 'btnAzukin' && (kok ? kok.azukin : y.azukin)) return 'win-fc-red'
    if (n === 'btnCMSyokai' && y.cancelmati) return 'win-bc-info'
    if (n === 'btnCanCyu' && y.can !== 'なし') return 'win-fc-red win-bc-inactive'
    if (n === 'btnSShac' || n === 'btnSSinp') return `${y.supports.n > 0 ? 'win-bc-inactive ' : ''}${n === 'btnSShac' && y.supports.mihac > 0 ? 'win-fc-fuchsia' : 'win-fc-hot'}`
    if (n === 'btnBIKO' && b.btnBIKO) return 'win-fc-hot'
    return undefined
  }
  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnClearAll':
        return clearAll()
      case 'btnYoyRead':
        return void readYoyaku(yoyano)
      case 'btnKokRead':
        return void readKokyaku(kokcd)
      case 'btnSort': {
        const d = !desc
        setDesc(d)
        return void reloadBiko(outai, d)
      }
      case 'btnRyokin':
        // 現行：請求入力（No.23）を予約番号で開く。Web版は同じ画面の中で移る
        return void (window.location.hash = `#/seikyu/no023?yoyano=${y?.yoyano ?? ''}`)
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
        return String(k.tokki ?? '')
      case 'TekiF':
        return Number(k.tekiflg) === 1 ? '市負担適用有' : ''
      case 'btnCMSyokai':
        return y?.cancelmati ? 'キャンセル待ちあり' : 'キャンセル待ちなし'
      case 'btnCanCyu':
        return y && y.can !== 'なし' ? 'キャン中解除' : 'キャン中設定'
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
  const SY_COLS: [string, number, 'left' | 'center' | 'right'][] = [
    [' ', 45, 'center'], ['枝番', 40, 'left'], ['使用施設', 150, 'left'], ['使用部屋', 210, 'left'], ['使用日', 90, 'center'], ['曜日', 30, 'center'],
    ['時間帯1', 30, 'center'], ['時間帯2', 30, 'center'], ['開始時刻', 45, 'right'], ['終了時刻', 45, 'right'], ['打合', 30, 'center'], ['諸室', 30, 'center'],
    ['備品', 30, 'center'], ['雑収', 30, 'center'], ['使用料', 100, 'right'], ['メモ', 30, 'center'], ['キャン中', 30, 'center'],
  ]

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
        buttonClass={buttonClass}
        text={text}
        show={{
          lblDispTan: lockedByOther,
          lblCanDisp: (yusen?.suuji ?? 0) === 1,
          SftnF: false,
          TekiF: Number(kok ? kk.sftnflg : k.sftnflg) === 1,
          btnBIKO: !!b.btnBIKO,
        }}
        render={{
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
                    // 現行：取消（torflg=2）の行は灰色
                    const bg = r.torflg === 2 ? 'rgb(175,175,175)' : undefined
                    const cells = [r.eda, r.sisenm, r.heyanm, r.siyou, r.youbi, r.h1, r.h2, r.sta, r.end, r.uchi, r.syo, r.bih, r.zatu, r.ryo, r.memo, r.can]
                    return (
                      <tr key={r.yoyeda} style={{ background: bg, height: 30 }}>
                        <td style={{ padding: 1, textAlign: 'center' }}>
                          <button type="button" className="win-btn" style={{ fontSize: 12, padding: '0 6px' }} onClick={() => setDetail(r.yoyeda)}>
                            詳細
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
          dgvSeikyu: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {([['枝番', 40], ['種類', 40], ['金額', 95], ['請求日', 80], ['納期日', 80], ['入金日', 80], ['状態', 40]] as const).map(([h, w]) => (
                      <th key={h} style={{ width: w, cursor: 'default' }}>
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
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
