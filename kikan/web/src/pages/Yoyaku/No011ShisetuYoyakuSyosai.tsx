// No.11 予約詳細（現行 Act.Yoyaku.ShisetuYoyakuSyosai の FormShisetuYoyakuSyosai）
//
// 区切り2（表示）で現行のまま再現したもの：
//   ・No.8 の予約詳細の一覧の「詳細」から開く（現行と同じく、予約番号・枝番・収入確定済・担当者・ほかの人が編集中かを渡す）
//   ・予約詳細の全部の欄、金額の合算、軽減率、減免の印、キャン中（A・P・N）、メモの色、他部屋規制の色、諸室・備品・雑収入の一覧
//   ・押せる・押せないとメッセージ（取消済・収入確定済・編集中・確認書 2019/09/30 以前）は現行 Load の順のとおり（API が組み立てる）
// まだのもの：なし（区切り5・6 で子画面・印刷・計算をつないだ。2026-12-04 確かめた：配置のボタンは全部つないである）
// 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
//
// 区切り3（登録・取消）で足したもの：
//   ・押せる欄は入力できる（現行の ReadOnly の欄・押せない欄は入力できない）
//   ・「登録」「取消」は API に画面の値をそのまま送り、チェック・計算・書き込みはサーバーで現行の順に行う
//   ・確認（現行の MessageBox の OK／キャンセル・はい／いいえ）が返ってきたら確認を出し、
//     OK（はい）なら押したときの画面の値に答えを足して送り直す。キャンセルなら、サーバーが返した値（現行がチェックの途中で
//     書き換えた値）を画面に入れて終わる（proceedOnCancel の確認だけは「いいえ」の答えを足して送り直す）
//   ・できたら、予約詳細を読み直す（次の登録で「ほかの人が変えていないか」を見る印を新しくするため）
//   現行との違い：現行は値を変えたとき（TextChanged など）に画面の中で時間や料金を出し直していたが、Web版は登録のときにサーバーで出し直す。
// 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
//
// No.17 見積詳細（現行 Act.Yoyaku.MitumoriSyosai）も、この画面を mitu で使う（現行の No.17 は No.11 の写しを直したもの）。
//   ・API は /yoyaku/no017（表示・登録・使用料計算・取消。子画面と備品明細書は No.11 と同じ）
//   ・配置は No.11 の配置から、No.17 に無いボタン・チェック（キャンセル待ち・打合せ情報出力・変更履歴・音注意・ネット・看板・メモの表示）を
//     隠したもの（No.17 の画面設計のソースが資料に無いため。ボタンの文字は現行の No.17 のプログラムにあるもの）
//   ・他部屋規制・メモ（A・P・N）・キャン中は、現行の No.17 では押しても何もしないので、押せなくしている
// 2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
import { useEffect, useMemo, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout11 from '../../layouts/no011.json'
import layout17 from '../../layouts/no017.json'
import No011SyoshituDialog from './No011SyoshituDialog'
import No011BihinDialog, { type BihinBody, type BihinData } from './No011BihinDialog'
import No011ZatuDialog from './No011ZatuDialog'
import No011TaheyaKiseiDialog from './No011TaheyaKiseiDialog'
import No006DaicyoMemo, { type SiseHeya } from './No006DaicyoMemo'
import WinDialog from '../../components/WinDialog'
import no006Layout from '../../layouts/no006.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'

const TITLE11 = '予約詳細'
const API11 = '/yoyaku/no011'
/** 市負担の期間（現行 KG_StaYMD・KG_EndYMD） */
const KG_STA = 20150401
const KG_END = 20990331
/** 押すと gamen_click を呼ぶ入れ物（現行 FormShisetuYoyakuSyosai_Click・pnlMain_Click・grp1/3/4_MouseCaptureChanged） */
const GAMEN_CLICK = ['form', 'pnlMain', 'grp1', 'grp3', 'grp4']

interface Code {
  cd: string
  nm: string
}
interface Combos {
  tanto: Code[]
  genmen: Code[]
  mokuteki: Code[]
  reisyb: Code[]
  shisetu: Code[]
}
interface Syosai {
  yoyano: string
  eda: number
  token: string
  tx: Record<string, string>
  sel: Record<string, string>
  chk: Record<string, boolean>
  en: Record<string, boolean>
  ryoh: string
  genTeki: string
  kgrShow: boolean
  memo: [boolean, boolean, boolean]
  tkiseiBack: string
  touColor: boolean
  cancelmati: boolean
  /** 予約の顧客コード（キャンセル待ち入力に渡す。2026-12-03） */
  kokcd: string
  editable: boolean
  syositu: { heyanm: string; sta: string; end: string; ryo: string }[]
  bihin: { basyo: string; kbn: string; nm: string; tanka: string; q: number[]; ryo: string }[]
  zatu: { nm: string; tanka: string; q: number[]; ryo: string }[]
  heya: Code[]
  messages: Message[]
}

/** 画面の値（登録・取消で送るもの） */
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
/** 送る種類（登録・取消・子画面を開く前の登録） */
type Kind = 'touroku' | 'torikesi' | 'syoshitu' | 'zatu' | 'bihin' | 'calc'
type PostResult =
  | { ok: true; message: string; warnings: Message[]; form: Form }
  | { ok: false; messages: Message[]; confirm: Confirm | null; form: Form | null; warnings: Message[]; idou?: boolean; idouData?: BihinData }

type Item = { value: string; label: string }
const cdnm = (cs: Code[] | undefined): Item[] => (cs ?? []).map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
/** 決まった並びのコンボ（現行 SetComboBoxData。先頭の空は 0） */
const fixed = (...labels: string[]): Item[] => labels.map((l, i) => ({ value: String(i + 1), label: l }))
const FIXED: Record<string, Item[]> = {
  cmbGaisen: [{ value: '0', label: '0 : 使用不可' }, { value: '1', label: '1 : 使用可' }, { value: '2', label: '2 : 外線無' }],
  cmbSiyouh1: ['A', 'P', 'N', 'Z'].map((x) => ({ value: x, label: x })),
  cmbSiyouh2: ['A', 'P', 'N'].map((x) => ({ value: x, label: x })),
  cmbHsyu1: fixed('施設使用料', '諸室使用料', '備品使用料', '雑収入'),
  cmbHsyu2: fixed('施設使用料', '諸室使用料', '備品使用料', '雑収入'),
  cmbSaidisp: fixed('なし', 'あり'),
  cmbTimedisp: fixed('なし', 'あり'),
  cmbRayout: fixed('スクール', 'シアター', 'スクール+シアター', 'ロの字', 'コの字', '平土間', 'その他'),
  cmbBihinsiyo: fixed('無料備品のみ', 'なし', 'あり'),
  cmbEizosiji: fixed('PC音あり', 'PC音なし', 'DVD音あり', 'DVD音なし'),
  cmbCablesiji: fixed('D-Sub', 'HDMI', 'D-Sub+HDMI', 'その他', '持込み'),
  cmbMochisiji: fixed('なし', 'あり'),
  cmbEatsiji: fixed('あり', 'なし'),
  cmbBuppsiji: fixed('あり', 'なし'),
  cmbNimosiji: fixed('あり', 'なし'),
}
/** 先頭の空の値が 0 のコンボ（現行 DictionaryEntry("", 0)） */
const BLANK0 = ['cmbHsyu1', 'cmbHsyu2', 'cmbSaidisp', 'cmbTimedisp', 'cmbRayout', 'cmbBihinsiyo', 'cmbEizosiji', 'cmbCablesiji', 'cmbMochisiji', 'cmbEatsiji', 'cmbBuppsiji', 'cmbNimosiji']

interface Props {
  yoyano: string
  eda: number
  /** 収入確定済（No.8 の予約共通の kakflg = 2） */
  kakutei: boolean
  /** ほかの人が編集中（No.8 の「編集中：名前」が出ているとき） */
  disp: boolean
  /** No.8 の担当者のコンボの表示（現行 cmbTanto1.Text・cmbTanto2.Text） */
  tanto1: string
  tanto2: string
  onClose: () => void
  /** No.17 見積詳細として開く（No.16 見積のみ登録の一覧の「選択」から）2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」 */
  mitu?: boolean
}

/** No.17 で押しても何もしないボタン（現行 No.17 には処理が無い） */
const DEAD17 = ['btnTKisei', 'btnMemA', 'btnMemP', 'btnMemN']

export default function No011ShisetuYoyakuSyosai({ yoyano, eda, kakutei, disp, tanto1, tanto2, onClose, mitu = false }: Props) {
  const TITLE = mitu ? '見積詳細' : TITLE11
  const API = mitu ? '/yoyaku/no017' : API11
  const layout = (mitu ? layout17 : layout11) as DLayout
  const [combos, setCombos] = useState<Combos | null>(null)
  const [d, setD] = useState<Syosai | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const [confirm, setConfirm] = useState<Confirm | null>(null)
  const [busy, setBusy] = useState(false)
  // 開いている子画面（2026-12-03 区切り5）
  const [sub, setSub] = useState<'syoshitu' | 'zatu' | 'bihin' | 'taheya' | null>(null)
  // 台帳メモ作成（No.6）を開いている時間帯。2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
  const [memoAt, setMemoAt] = useState<SiseHeya | null>(null)
  // 確認の答えを待っている登録・取消（押したときの画面の値と、それまでの答え）
  const pending = useRef<{ kind: Kind; form: Form; answers: Record<string, boolean>; back: Form | null } | null>(null)
  // 備品移動を待っている登録（施設・部屋・使用日・時間帯を変えたとき。現行 FormSubBihinIdou）2026-12-03 区切り5
  const [idou, setIdou] = useState<{ kind: Kind; form: Form; answers: Record<string, boolean>; warnings: Message[] } | null>(null)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const notYet = (t: string) => setMessages([{ title: TITLE, message: `「${t}」は準備中です。` }])
  // 帳票（区切り6a）：出力様式選択を開いている帳票。打合せ＝研修交流センター鍵使用書、備品明細＝備品ご利用明細書
  const [prt, setPrt] = useState<'uchiawase' | 'bihin' | null>(null)
  /** 帳票の出力（現行 PrintUchiawase・PrintBihinMeisai。登録していない入力は使わず、DB の予約詳細で作る＝現行どおり） */
  const output = async (kind: 'uchiawase' | 'bihin', mode: OutputMode) => {
    const body = { yoyano, eda }
    const name = kind === 'uchiawase' ? '研修交流センター鍵使用書.xlsx' : '備品ご利用明細書.xlsx'
    try {
      if (mode === 'excel') await downloadFile(`${API11}/print/${kind}`, { ...body, format: 'xlsx' }, name)
      else await openPrintPreview(`${API11}/print/${kind}`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
    }
  }

  const read = (before: Message[] = []) =>
    apiGet<Syosai>(`${API}/syosai?yoyano=${encodeURIComponent(yoyano)}&eda=${eda}&kakutei=${kakutei ? 1 : 0}&disp=${disp ? 1 : 0}`)
      .then((r) => {
        setD(r)
        if (before.length + r.messages.length > 0) setMessages([...before, ...r.messages])
      })
      .catch(fail)

  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
    void read()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 画面の値を入れ替える（サーバーが返した値） */
  const applyForm = (f: Form | null) => {
    if (!f) return
    setD((x) => (x ? { ...x, tx: { ...x.tx, ...f.tx }, sel: { ...x.sel, ...f.sel }, chk: { ...x.chk, ...f.chk } } : x))
  }

  const isSubKind = (kind: Kind) => kind === 'syoshitu' || kind === 'zatu' || kind === 'bihin'
  /** 登録・取消を送る（備品移動の読み込み・登録も同じ値で送る） */
  const send = (kind: Kind, form: Form, answers: Record<string, boolean>, idouPart?: Record<string, unknown>) => {
    const isSub = isSubKind(kind)
    return apiSend<PostResult>('POST', `${API}/${isSub ? 'touroku' : kind}`, {
      yoyano,
      eda,
      kakutei,
      disp,
      token: d?.token,
      ...form,
      memo: d?.memo,
      answers,
      sub: isSub,
      bflg: kind === 'bihin',
      ...(idouPart ? { idou: idouPart } : {}),
    })
  }

  /** 登録できたあと（子画面のボタンなら子画面を開く） */
  const done = (kind: Kind, r: { message: string; warnings: Message[]; form?: Form }, afterIdou: boolean) => {
    if (kind === 'calc') {
      // 使用料計算：計算した値を画面に出すだけ（書かない）
      applyForm(r.form ?? null)
      if (r.warnings.length > 0) setMessages(r.warnings)
      return
    }
    if (isSubKind(kind)) {
      // 備品移動のあとは設備備品の画面は出さない（現行 btnBihinEdit_Click：B_FLG の登録で備品移動を出したら終わり）
      if (kind === 'bihin' && afterIdou) return read(r.warnings)
      if (afterIdou) void read()
      if (r.warnings.length > 0) setMessages(r.warnings)
      setSub(kind)
      return
    }
    return read([...r.warnings, { title: TITLE, message: r.message }])
  }

  /** 登録・取消を送る（確認が返ってきたら答えを待つ） */
  const post = (kind: Kind, form: Form, answers: Record<string, boolean>) => {
    if (!d) return
    setBusy(true)
    // 子画面のボタンは、先に登録してから開く（現行 btnSyosituEdit_Click：CheckAndEdit → TourokuShori(False)。完了のメッセージは出さない）
    // 設備備品は現行 TourokuShori(True)（施設・部屋・使用日・時間帯を変えたら、備品が無くても備品移動を出す）
    send(kind, form, answers)
      .then((r) => {
        if (r.ok) {
          pending.current = null
          return done(kind, r, false)
        }
        if (r.idou) {
          // 備品移動を出す（登録は備品移動の登録といっしょに行う）
          pending.current = null
          setIdou({ kind, form, answers, warnings: r.warnings })
          return
        }
        if (r.confirm) {
          pending.current = { kind, form, answers, back: r.form }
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

  /**
   * キャン中 A・P・N（現行 chkCanA_Click → chkCanA_UPDATE ほか。CANset はいつも False なので、押すとすぐ書く）
   *   確認（OK／キャンセル、キャンセルが初め）→ 予約状況（画面の使用日・施設・部屋、分割部屋も）と予約詳細の印を書く → 完了のメッセージ。
   *   「キャン中」（chkCAN_Click）は、押せる時間帯を A・P・N の順に、それぞれ同じ確認・書き込み・メッセージで 1 つずつ行う。
   *   書いたあとは現行 Can_chk のとおり「なし・一部・全部」と、部屋・時間帯の押せる／押せないを直す（画面のほかの値はそのまま）
   * 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」（No.11 のキャン中が押せなかった）
   */
  const SLOT = { A: ['chkCanA', 'Ａ'], P: ['chkCanP', 'Ｐ'], N: ['chkCanN', 'Ｎ'] } as const
  type Slot = keyof typeof SLOT
  const canQueue = useRef<{ slot: Slot; on: boolean }[]>([])
  const [canAsk, setCanAsk] = useState<{ slot: Slot; on: boolean } | null>(null)
  const canNext = () => {
    const q = canQueue.current.shift()
    if (!q) return
    const z = SLOT[q.slot][1]
    setCanAsk(q)
    setConfirm({
      id: 'can',
      title: TITLE,
      message: q.on ? `時間帯””${z}””がキャン中になりますがよろしいですか？` : `時間帯””${z}””のキャン中を解除しますがよろしいですか？`,
      yesNo: false,
      defaultCancel: true,
      proceedOnCancel: false,
    })
  }
  /** 現行 Can_chk：キャン中の数で「なし・一部・全部」と、部屋・時間帯の押せる／押せない */
  const canChk = (x: Syosai, chk: Record<string, boolean>): Syosai => {
    const h = [x.sel.cmbSiyouh1 ?? '', x.sel.cmbSiyouh2 ?? '']
    const all = h.reduce((s, v) => s + (['A', 'P', 'N'].includes(v) ? 1 : v === 'Z' ? 3 : 0), 0)
    const cnt = ['chkCanA', 'chkCanP', 'chkCanN'].filter((n) => chk[n]).length
    const en = { ...x.en }
    const tx = { ...x.tx }
    if (cnt === 0) {
      if (!kakutei) {
        tx.txtCanC = 'なし'
        en.cmbHeyacd = en.cmbSiyouh1 = en.cmbSiyouh2 = true
      }
    } else if (all === cnt) {
      tx.txtCanC = '全部'
      en.cmbHeyacd = en.cmbSiyouh1 = en.cmbSiyouh2 = false
    } else {
      tx.txtCanC = '一部'
      en.cmbHeyacd = false
      en.cmbSiyouh1 = en.cmbSiyouh2 = true
    }
    return { ...x, chk, en, tx }
  }
  const canWrite = (q: { slot: Slot; on: boolean }) => {
    if (!d) return
    const z = SLOT[q.slot][1]
    setBusy(true)
    apiSend('POST', `${API11}/can`, {
      yoyano,
      eda,
      slot: q.slot,
      on: q.on,
      siyoub: d.sel.dtpSiyoub ?? '',
      sisecd: d.sel.cmbSisecd ?? '',
      heyacd: d.sel.cmbHeyacd ?? '',
    })
      .then(() => {
        setD((x) => (x ? canChk(x, { ...x.chk, [SLOT[q.slot][0]]: q.on }) : x))
        setMessages([{ title: '施設予約', message: q.on ? `時間帯””${z}””をキャン中にしました` : `時間帯””${z}””のキャン中を解除しました` }])
      })
      .catch((e) => {
        canQueue.current = []
        fail(e)
      })
      .finally(() => setBusy(false))
  }
  // 「キャン中」で続けて行うとき：完了のメッセージを閉じたら次の時間帯の確認を出す
  useEffect(() => {
    if (messages.length === 0 && !confirm && !busy && canQueue.current.length > 0) canNext()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [messages, confirm, busy])
  const canClick = (slots: { slot: Slot; on: boolean }[]) => {
    canQueue.current = slots
    canNext()
  }

  /**
   * 欄を離れたときの確かめ（現行の各欄の Validating。No.17 見積詳細にも同じものがある）
   *   ・時刻の欄：CheckTimeTextBox（ModuleCheckTime）→「入力が正しくありません」。使用時間は time_chk（空・分が 00／30 以外）も。
   *     使用時間の開始・終了を直したら、入室・退室が空なら同じ時刻を入れる（現行 txtStatim_Validating・txtEndtim_Validating）
   *   ・数の欄：CheckNum（数でない・マイナス）→ メッセージ。よければ #,##0 に書き直す。予定人数は本番人数へ写す
   *   ・入場料：市負担適用に印があって 1,000 円を超えたら、市負担適用を押せなくしてメッセージ
   *   現行は e.Cancel で欄から出られない。Web 版はメッセージを閉じたら、その欄に戻す
   * 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」（No.11 に欄を離れたときの確かめが無かった）
   */
  const TIME_FIELDS = ['txtStatim', 'txtEndtim', 'txtINtime', 'txtOUTtime', 'txtJsta', 'txtJend', 'txtRsta1', 'txtRend1', 'txtRsta2', 'txtRend2', 'txtRsta3', 'txtRend3',
    'txtKaijou1', 'txtKaijou2', 'txtKaijou3', 'txtHsta1', 'txtHend1', 'txtHsta2', 'txtHend2', 'txtHsta3', 'txtHend3',
    'txtReista1', 'txtReiend1', 'txtReista2', 'txtReiend2', 'txtReista3', 'txtReiend3', 'txtTsta', 'txtTend', 'txtSsta', 'txtSend']
  const NUM_FIELDS = ['txtNyujou1', 'txtNyujou2', 'txtNyujou3', 'txtNinzu1', 'txtNinzu2', 'txtNinzu3', 'txtPenar', 'txtWarikin', 'txtDenkis', 'txtDenkir', 'txtSuidos', 'txtSuidor',
    'txtTelr', 'txtReir', 'txtCyusyar', 'txtZatur', 'txtReihosei', 'txtYotenin1', 'txtYotenin2']
  const refocus = useRef<string | null>(null)
  useEffect(() => {
    if (messages.length === 0 && refocus.current) {
      const n = refocus.current
      refocus.current = null
      ;(document.querySelector(`[aria-label="${n}"]`) as HTMLInputElement | null)?.focus()
    }
  }, [messages])
  /** 現行 ModuleCheckTime.MAIN_SEC（RET 0 なら true） */
  const timeOk = (s: string): boolean => {
    if (s === '') return true
    const num = s.trim().replace(/,/g, '')
    if (num === '' || !Number.isFinite(Number(num)) || s.length < 3) return false
    const hs = s.length === 3 ? s.slice(0, 1) : s.slice(0, 2)
    const ms = s.length === 3 ? s.slice(1, 3) : s.slice(2, 4)
    if (!Number.isFinite(Number(hs.trim())) || !Number.isFinite(Number(ms.trim())) || hs.trim() === '' || ms.trim() === '') return false
    const h = Math.round(Number(hs)), m = Math.round(Number(ms))
    return !(h < 3 || 27 < h || 59 < m || 2700 < Number(num))
  }
  const leave = (n: string) => {
    if (!d) return
    const v = d.tx[n] ?? ''
    const ng = (message: string) => {
      refocus.current = n
      setMessages([{ title: TITLE, message }])
    }
    if (TIME_FIELDS.includes(n)) {
      if (!timeOk(v)) return ng('入力が正しくありません')
      if (n === 'txtStatim' || n === 'txtEndtim') {
        // 現行 time_chk
        if (v.length === 0) return ng('使用時間をセットしてください。')
        const mm = Number(v.length === 3 ? v.slice(1, 3) : v.slice(2, 4))
        if (!(mm === 0 || mm === 30)) return ng("使用時間が違います。\n使用時間の分は、'00'または'30'で入力してください。")
        const to = n === 'txtStatim' ? 'txtINtime' : 'txtOUTtime'
        if ((d.tx[to] ?? '') === '') setTx(to, v)
      }
      return
    }
    if (NUM_FIELDS.includes(n)) {
      // 現行 CheckNum（空はそのまま。入場料は空なら 0）
      let s = v.replace(/,/g, '')
      if (s === '' && n.startsWith('txtNyujou')) s = '0'
      let failed = false
      if (s !== '') {
        if (!/^[+-]?\s*\d+(\.\d+)?$/.test(s.trim())) {
          failed = true
          ng('数値を入力してください')
        } else if (Number(s) < 0 || s.startsWith('-') || s.startsWith('－')) {
          failed = true
          ng('マイナス値は入力できません')
        } else setTx(n, Math.round(Number(s)).toLocaleString('ja-JP'))
      }
      if (n === 'txtYotenin1') setTx('txtNinzu1', failed ? v : s === '' ? '' : Math.round(Number(s)).toLocaleString('ja-JP'))
      if (n === 'txtYotenin2') setTx('txtNinzu2', failed ? v : s === '' ? '' : Math.round(Number(s)).toLocaleString('ja-JP'))
      if (!failed && n.startsWith('txtNyujou') && d.chk.chkTeki && Number(s) > 1000) {
        setD((x) => (x ? { ...x, en: { ...x.en, chkTeki: false } } : x))
        ng('入場料が違います。\n市負担適用は入場料1,000円以下です。')
      }
    }
  }
  /**
   * 使用日を変える（現行 dtpSiyoub_MouseDown・KeyDown：キャン中 P・N に印があれば変えられない。現行は A を見ていない＝そのまま。
   * dtpSiyoub_Validating：市負担額があって市負担適用に印があり、使用日が市負担の期間の外なら、市負担適用を押せなくしてメッセージ）
   */
  const siyoubChange = (x: string) => {
    if (!d) return
    if (d.chk.chkCanP || d.chk.chkCanN) return setMessages([{ title: TITLE, message: '『キャン中』を解除してから選択してください' }])
    setSel('dtpSiyoub', x)
    // 2026-12-04：現行 dtpSiyoub_Validating のはじめの keigen_Check（使用日で率が変わる）。率を読み直してから期間を確かめる
    void keigen({ ...d, sel: { ...d.sel, dtpSiyoub: x } }).then((k) => {
      const kgr = k ?? Number((d.tx.txtKGR ?? '0').replace(/,/g, ''))
      const ymd = Number(x.replace(/-/g, ''))
      if (kgr !== 0 && d.chk.chkTeki && !(ymd >= KG_STA && ymd < KG_END)) {
        setD((y) => (y ? { ...y, en: { ...y.en, chkTeki: false } } : y))
        setMessages((m) => [...m, { title: TITLE, message: '使用日が違います。\n市負担適用は2015年4月1日からです。' }])
      }
    })
  }

  /**
   * 軽減率を読み直す（現行 keigen_Check）。サーバーで部屋別使用料・カレンダーから決めて txtKGR に入れる。
   * 部屋使用料が読めない・カレンダーに使用日が無いときのメッセージも出す。率を変えないとき（カレンダーに無い）は null
   * 2026-12-04 古屋さん依頼（待ちのうちソースで決められる分）「No.11・17 部屋を変えたときの市負担の確認」
   */
  const keigen = async (x: Syosai): Promise<number | null> => {
    const q = new URLSearchParams({ sisecd: x.sel.cmbSisecd ?? '', heyacd: x.sel.cmbHeyacd ?? '', siyoub: String(x.sel.dtpSiyoub ?? '').replace(/\D/g, '') })
    try {
      const r = await apiGet<{ kgr: number | null; messages: string[] }>(`${API11}/keigen?${q.toString()}`)
      if (r.messages.length > 0) setMessages((m) => [...m, ...r.messages.map((message) => ({ title: TITLE, message }))])
      if (r.kgr !== null) setTx('txtKGR', String(r.kgr))
      return r.kgr
    } catch (e) {
      fail(e)
      return null
    }
  }

  /**
   * 市負担適用を押せるか（現行 chksftn_control）。軽減率が 0 の部屋・営利・入場料が 1,000 円を超える・使用日が市負担の期間の外なら押せない。
   * 条件に合っても、chkTeki.Visible が False なら押せない。現行の chkTeki は Designer で Visible = False、表示に戻す行は
   * 2022-05-09 にコメントにしてあるので、いつも見えない＝ここではいつも押せない（軽減率の表示も変えない）。2026-12-04 ソースで確かめて直した
   */
  const sftnControl = (kgr: number) => {
    void kgr
    setD((x) => (x ? { ...x, en: { ...x.en, chkTeki: false } } : x))
  }

  /** 部屋を変えた（現行 cmbHeyacd_Validating の市負担のところ：率を読み直し、市負担適用に印があって率が 0 ならメッセージ） */
  const heyaChange = (v: string) => {
    if (!d) return
    setSel('cmbHeyacd', v)
    if (v === '') return
    const chkTeki = !!d.chk.chkTeki
    void keigen({ ...d, sel: { ...d.sel, cmbHeyacd: v } }).then((k) => {
      if (k === null) return
      if (chkTeki && k === 0) {
        setD((y) => (y ? { ...y, en: { ...y.en, chkTeki: false } } : y))
        setMessages((m) => [...m, { title: TITLE, message: '使用部屋が違います。\n指定した部屋は市負担適用できません。' }])
        return
      }
      sftnControl(k)
    })
  }

  /**
   * 画面の地（フォーム・pnlMain・枠）を押したとき（現行 gamen_click）。市負担適用に印があれば、使用日の期間・入場料を確かめる。
   * 印が無くて使用日が期間の外なら、市負担適用を押せなくして印を外す。そのあと部屋があれば率を読み直して、同じ確かめ（部屋が違う）をする
   */
  const gamenClick = () => {
    if (!d || busy) return
    const ymd = Number(String(d.sel.dtpSiyoub ?? '').replace(/\D/g, ''))
    const inKikan = ymd >= KG_STA && ymd < KG_END
    const nyu = (n: string) => Number((d.tx[n] ?? '0').replace(/,/g, '')) || 0
    const msgs: string[] = []
    if (d.chk.chkTeki) {
      if (!inKikan) {
        setD((y) => (y ? { ...y, en: { ...y.en, chkTeki: false } } : y))
        return setMessages([{ title: TITLE, message: '使用日が違います。\n市負担適用は2015年4月1日からです。' }])
      }
      if (nyu('txtNyujou1') > 1000) msgs.push('入場料が違います。\n市負担適用は入場料1,000円以下です。')
      if (nyu('txtNyujou2') > 1000) msgs.push('入場料が違います。\n市負担適用は入場料1,000円以下です。')
      if (msgs.length > 0) setD((y) => (y ? { ...y, en: { ...y.en, chkTeki: false } } : y))
    } else if (!inKikan) {
      setD((y) => (y ? { ...y, en: { ...y.en, chkTeki: false }, chk: { ...y.chk, chkTeki: false } } : y))
    }
    if (msgs.length > 0) setMessages(msgs.map((message) => ({ title: TITLE, message })))
    if ((d.sel.cmbHeyacd ?? '') === '') return
    if (!items('cmbHeyacd').some((it) => it.value !== '' && d.sel.cmbHeyacd === it.value)) {
      return setMessages((m) => [...m, { title: '警告', message: '部屋コードが正しくありません。' }])
    }
    const chkTeki = !!d.chk.chkTeki
    void keigen(d).then((k) => {
      if (k === null) return
      if (chkTeki && k === 0) {
        setD((y) => (y ? { ...y, en: { ...y.en, chkTeki: false } } : y))
        setMessages((m) => [...m, { title: TITLE, message: '使用部屋が違います。\n指定した部屋は市負担適用できません。' }])
      }
      sftnControl(k)
    })
  }

  /**
   * 音注意を押したとき（現行 chkOto_CheckedChanged）。規制マスタに無い部屋は付けられない・音注意の顧客ははずせない（メッセージ）。
   * 規制マスタにある部屋なら、音規制（マスタ自動）を付け・消しして予約詳細の音注意を書き、他部屋規制ボタンの色を直す
   */
  const otoClick = (v: boolean) => {
    if (!d) return
    setBusy(true)
    apiSend<{ ok: boolean; checked: boolean; message: string | null; tkiseiBack?: string }>('POST', `${API11}/oto`, {
      yoyano,
      eda,
      on: v,
      siyoub: d.sel.dtpSiyoub ?? '',
      sisecd: d.sel.cmbSisecd ?? '',
      heyacd: d.sel.cmbHeyacd ?? '',
      siyouh1: d.sel.cmbSiyouh1 ?? '',
      siyouh2: d.sel.cmbSiyouh2 ?? '',
    })
      .then((r) => {
        setD((x) => (x ? { ...x, chk: { ...x.chk, chkOto: r.checked }, ...(r.tkiseiBack ? { tkiseiBack: r.tkiseiBack } : {}) } : x))
        if (r.message) setMessages([{ title: '施設予約詳細', message: r.message }])
      })
      .catch(fail)
      .finally(() => setBusy(false))
  }

  const onConfirm = (ok: boolean) => {
    const c = confirm
    if (c?.id === 'can') {
      // キャン中の確認（キャンセルなら何もしない。続きもやめない＝現行は時間帯ごとに Exit Sub して次の時間帯へ進む）
      setConfirm(null)
      const q = canAsk
      setCanAsk(null)
      if (ok && q) canWrite(q)
      return
    }
    const p = pending.current
    setConfirm(null)
    if (!c || !p) return
    if (ok || c.proceedOnCancel) return post(p.kind, p.form, { ...p.answers, [c.id]: ok })
    pending.current = null
    applyForm(p.back)
  }

  const setTx = (n: string, v: string) => setD((x) => (x ? { ...x, tx: { ...x.tx, [n]: v } } : x))
  const setSel = (n: string, v: string) => setD((x) => (x ? { ...x, sel: { ...x.sel, [n]: v } } : x))
  /** ラジオの組（現行の GroupBox の中で1つだけ） */
  const RADIO: Record<string, string> = { radAdd1: 'radDec1', radDec1: 'radAdd1', radAdd2: 'radDec2', radDec2: 'radAdd2' }
  const setChk = (n: string, v: boolean) => {
    setD((x) => {
      if (!x) return x
      const chk = { ...x.chk, [n]: v }
      if (RADIO[n] && v) chk[RADIO[n]] = false
      const en = { ...x.en }
      const tx = { ...x.tx }
      const sel = { ...x.sel }
      // 2026-12-04 古屋さん依頼（開いたあとのボタン状態）：印を付けたときに押せる・押せないを変える（現行の CheckedChanged）
      if (n === 'chkNet' && !mitu) {
        // chkNet_CheckedChanged：ネット利用に印があるときだけ回線工事を押せる。回線工事の印は外す
        en.chkKkg = v
        chk.chkKkg = false
      }
      if (n === 'chkPena' && !mitu) {
        // chkPena_CheckedChanged：印があるときだけペナルティ額を入れられる。外すと 0（No.17 は色を変えるだけ）
        en.txtPenar = v
        if (!v) tx.txtPenar = '0'
      }
      if (n === 'chkWariflg') {
        // chkWariflg_CheckedChanged：印があるときだけ割引額を入れられる（No.17 は押せる・押せないを変えない）。外すと空。付けると下で金額を読む
        if (!mitu) en.txtWarikin = v
        if (!v) tx.txtWarikin = ''
      }
      if (n === 'chkCho1' || n === 'chkCho2') {
        // chkCho1・2_CheckedChanged：印があるときだけ調整額の枠を使える。外すと内容・金額・費用種別を空にして「加算」
        const k = n.slice(-1)
        en[`grpCho${k}`] = v
        if (!v) {
          tx[`txtUchi${k}`] = ''
          tx[`txtChogk${k}`] = ''
          sel[`cmbHsyu${k}`] = '0'
          chk[`radAdd${k}`] = true
          chk[`radDec${k}`] = false
        }
      }
      return { ...x, chk, en, tx, sel }
    })
    if (!d) return
    if (n === 'chkWariflg' && v) {
      const q = new URLSearchParams({
        sisecd: d.sel.cmbSisecd ?? '', heyacd: d.sel.cmbHeyacd ?? '', siyoub: String(d.sel.dtpSiyoub ?? '').replace(/\D/g, ''),
        siyouh1: d.sel.cmbSiyouh1 ?? '', siyouh2: d.sel.cmbSiyouh2 ?? '',
      })
      apiGet<{ warikin: string | null; messages: string[] }>(`${API11}/warikin?${q.toString()}`)
        .then((r) => {
          if (r.messages.length > 0) setMessages((m) => [...m, ...r.messages.map((message) => ({ title: TITLE, message }))])
          if (r.warikin !== null) setTx('txtWarikin', r.warikin)
        })
        .catch(fail)
    }
    // chkEiri_CheckedChanged：施設があれば軽減率を読み直して、市負担適用を押せるか決め直す
    if (n === 'chkEiri' && (d.sel.cmbSisecd ?? '') !== '') {
      void keigen(d).then((k) => sftnControl(k ?? Number((d.tx.txtKGR ?? '0').replace(/,/g, ''))))
    }
  }

  // 部品の親（GroupBox・Panel）をたどる。親が押せなければ中も押せない（現行の Enabled と同じ）
  const parent = useMemo(() => new Map(layout.ctls.map((c) => [c.n, c.p])), [layout])
  const enabled = (n: string): boolean => {
    if (!d) return false
    for (let x: string | undefined = n; x; x = parent.get(x)) if (d.en[x] === false) return false
    return true
  }

  const items = (n: string): Item[] => {
    switch (n) {
      case 'cmbTanto1':
      case 'cmbTanto2':
        return cdnm(combos?.tanto)
      case 'cmbGenmcd':
        return cdnm(combos?.genmen)
      case 'cmbSisecd':
        return cdnm(combos?.shisetu)
      case 'cmbHeyacd':
        return cdnm(d?.heya)
      case 'cmbMokucd1':
      case 'cmbMokucd2':
        return cdnm(combos?.mokuteki)
      case 'cmbReisyb1':
      case 'cmbReisyb2':
        return cdnm(combos?.reisyb)
    }
    return FIXED[n] ?? []
  }
  /** 候補に無い値は空（現行 SelectedValue に無い値を入れたときと同じ） */
  const selValue = (n: string): string => {
    const v = d?.sel[n] ?? ''
    if (BLANK0.includes(n) && v === '0') return ''
    return items(n).some((it) => it.value === v) ? v : ''
  }

  const field = (c: DCtl): FieldBind | undefined => {
    if (!d) return c.t === 'TextBox' ? { value: '', readOnly: true } : undefined
    const dis = !enabled(c.n) || busy
    switch (c.t) {
      case 'TextBox': {
        const v = c.n === 'txtTanto1' ? tanto1 : c.n === 'txtTanto2' ? tanto2 : (d.tx[c.n] ?? c.text ?? '')
        const align = c.ta?.endsWith('R') ? 'right' : c.ta?.endsWith('C') ? 'center' : undefined
        // 2026-12-04 古屋さん依頼「全体見直して　グリッドや色など」：ペナルティが 0 でなければ赤い文字（現行 penrchange・txtPenarD_TextChanged。
        // 現行は txtPenarD の上に同じ値の txtPenaltyR を赤で重ねて出す）
        const red = (c.n === 'txtPenar' || c.n === 'txtPenarD') && v !== '0' && v !== ''
        return {
          value: v,
          readOnly: !!c.ro || dis,
          disabled: dis,
          align,
          maxLength: c.max,
          onChange: (x) => setTx(c.n, x),
          onBlur: c.ro || dis ? undefined : () => leave(c.n),
          style: red ? { color: 'red' } : undefined,
        }
      }
      case 'NumericUpDown':
        return {
          value: d.sel[c.n] ?? '0',
          readOnly: dis,
          disabled: dis,
          align: 'right',
          inputMode: 'numeric',
          onChange: (x) => setSel(c.n, x.replace(/[^0-9]/g, '')),
        }
      case 'ComboBox':
        return {
          value: selValue(c.n),
          items: items(c.n),
          disabled: dis,
          // 先頭の空の値が 0 のコンボは、空を選んだら 0（現行 DictionaryEntry("", 0)）
          onChange: (x) => (c.n === 'cmbHeyacd' ? heyaChange(x) : setSel(c.n, x === '' && BLANK0.includes(c.n) ? '0' : x)),
        }
      case 'DateTimePicker':
        return { value: d.sel[c.n] ?? '', type: 'date', disabled: dis, onChange: (x) => (c.n === 'dtpSiyoub' ? siyoubChange(x) : setSel(c.n, x)) }
      case 'CheckBox':
      case 'RadioButton': {
        const checked = d.chk[c.n] ?? false
        // キャン中 A・P・N：印があれば薄い黄色に赤字、無ければ灰色（現行 LemonChiffon・LightGray）
        // 2026-12-04：押せる時間帯（サーバーの en）なら押せて、押すと確認してすぐ書く（No.17 には無い）
        if (c.n === 'chkCanA' || c.n === 'chkCanP' || c.n === 'chkCanN') {
          const slot = (c.n === 'chkCanA' ? 'A' : c.n === 'chkCanP' ? 'P' : 'N') as Slot
          return {
            checked,
            disabled: mitu || dis,
            onCheck: (v) => canClick([{ slot, on: v }]),
            style: checked ? { background: '#FFFACD', color: 'red' } : { background: '#D3D3D3', color: 'black' },
          }
        }
        if (c.n === 'chkCAN') {
          const any = !!(d.chk.chkCanA || d.chk.chkCanP || d.chk.chkCanN)
          // 現行 chkCAN_Click：黒（印なし）なら押せる時間帯の印の無いものを全部設定、赤なら印のあるものを全部解除
          const slots = (['A', 'P', 'N'] as Slot[]).filter((s) => enabled(SLOT[s][0]) && (any ? !!d.chk[SLOT[s][0]] : !d.chk[SLOT[s][0]])).map((s) => ({ slot: s, on: !any }))
          return { checked: false, disabled: mitu || dis, onCheck: () => canClick(slots), style: any ? { color: 'red' } : undefined }
        }
        // 2026-12-04：音注意は押すとすぐ音規制（マスタ自動）を書く（現行 chkOto_CheckedChanged・OTOKiseiAUTO。確認は無い）
        if (c.n === 'chkOto' && !mitu) return { checked, disabled: dis, onCheck: (v) => otoClick(v), style: dis ? { opacity: 0.6 } : undefined }
        return { checked, disabled: dis, onCheck: (v) => setChk(c.n, v), style: dis ? { opacity: 0.6 } : undefined }
      }
    }
    return undefined
  }

  const text = (c: DCtl): string | undefined => {
    if (c.n === 'lblRyoh') return d?.ryoh ?? ''
    if (c.n === 'lblGenTeki') return d?.genTeki ?? ''
    return undefined
  }

  const disabled = (n: string) => (n === 'btnClose' ? false : (mitu && DEAD17.includes(n)) || busy || !enabled(n))
  const buttonClass = (n: string): string | undefined => {
    if (!d) return undefined
    if (mitu && DEAD17.includes(n)) return undefined
    if (n === 'btnMemA' || n === 'btnMemP' || n === 'btnMemN') return d.memo['APN'.indexOf(n.slice(-1))] ? 'win-fc-fuchsia' : 'win-fc-hot'
    if (n === 'btnTKisei') return d.tkiseiBack === 'GradientInactiveCaption' ? 'win-bc-inactive' : d.tkiseiBack === 'ControlLightLight' ? 'win-bc-lightlight' : 'win-bc-light'
    if (n === 'btnTouroku' && d.touColor) return 'win-fc-fuchsia'
    return undefined
  }
  // 台帳メモ作成を閉じたらメモボタンの色を直す（現行 SetMemoBTN）。2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
  const closeMemo = () => {
    setMemoAt(null)
    if (!d) return
    apiSend<{ memo: [boolean, boolean, boolean]; memoD: string }>('POST', `${API11}/memobtn`, {
      memo: d.memo,
      sisecd: selValue('cmbSisecd'),
      heyacd: selValue('cmbHeyacd'),
      siyoub: d.sel.dtpSiyoub ?? '',
      siyouh1: selValue('cmbSiyouh1'),
      siyouh2: selValue('cmbSiyouh2'),
    })
      .then((r) => setD((x) => (x ? { ...x, memo: r.memo, tx: { ...x.tx, txtMemoD: r.memoD } } : x)))
      .catch(fail)
  }
  const onButton = (n: string) => {
    if (n === 'btnClose') return onClose()
    if (mitu && DEAD17.includes(n)) return
    // 使用料計算（現行 btnCalc_Click → CheckAndEdit）2026-12-03 区切り5
    if (n === 'btnCalc' && d) return post('calc', { tx: d.tx, sel: d.sel, chk: d.chk }, {})
    if (n === 'btnSyosituEdit' && d) return post('syoshitu', { tx: d.tx, sel: d.sel, chk: d.chk }, {})
    if (n === 'btnBihinEdit' && d) return post('bihin', { tx: d.tx, sel: d.sel, chk: d.chk }, {})
    if (n === 'btnZatuEdit' && d) {
      // 本番時間が無ければ止める（現行 btnZatuEdit_Click）
      if ((d.tx.txtHsta1 ?? '') === '' && (d.tx.txtHsta2 ?? '') === '' && (d.tx.txtHsta3 ?? '') === '')
        return setMessages([{ title: TITLE, message: '雑収入は本番時間を登録してから入力してください' }])
      return post('zatu', { tx: d.tx, sel: d.sel, chk: d.chk }, {})
    }
    // キャンセル待ち入力・照会（現行 btnCancelmati_Click・btnCMSyokai_Click：別のプログラムとして開く）。Web版は新しいタブで No.19・No.20
    // 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
    if (n === 'btnCancelmati') return void window.open(`${window.location.pathname}#/yoyaku/no019?kokcd=${encodeURIComponent(d?.kokcd ?? '')}`, '_blank')
    if (n === 'btnCMSyokai') return void window.open(`${window.location.pathname}#/yoyaku/no020?yoyano=${encodeURIComponent(d?.tx.txtYoyakuNo ?? yoyano)}`, '_blank')
    // 打合せ・備品明細（現行 btnUchiawase_Click・btnBihinMeisai_Click）2026-12-03 区切り6
    if (n === 'btnUchiawase') return setPrt('uchiawase')
    if (n === 'btnBihinMeisai') return setPrt('bihin')
    // 台帳メモ（現行 btnMemA_Click など → subMemoAdd：その部屋と分けた部屋の台帳メモ作成を開く。分けた部屋はサーバーで足す）
    // 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
    if ((n === 'btnMemA' || n === 'btnMemP' || n === 'btnMemN') && d) {
      const sisecd = selValue('cmbSisecd')
      const heyacd = selValue('cmbHeyacd')
      const ymd = Number(String(d.sel.dtpSiyoub ?? '').replace(/\D/g, ''))
      if (sisecd === '' || heyacd === '' || !ymd) return
      return setMemoAt({ taiymd: ymd, tkbn: n.slice(-1), sisecd, heyacd })
    }
    // 他部屋規制（現行 btnTKisei_Click：登録せずに開く）2026-12-03 区切り5
    if (n === 'btnTKisei' && d) return setSub('taheya')
    if ((n === 'btnTouroku' || n === 'btnTorikesi') && d) {
      return post(n === 'btnTouroku' ? 'touroku' : 'torikesi', { tx: d.tx, sel: d.sel, chk: d.chk }, {})
    }
    // 変更履歴（現行 btnHenkoRireki_Click：予約番号を渡して予約変更履歴を別のプログラムで開く）。Web版は新しいタブで No.13。
    // 見積詳細（No.17）の画面には現行で中身が無いので何もしない。2026-12-04 古屋さん依頼「取りこぼし一覧」
    if (n === 'btnHenkoRireki') {
      if (!mitu) window.open(`${window.location.pathname}#/yoyaku/no013?yoyano=${encodeURIComponent(yoyano)}`, '_blank')
      return
    }
    const c = layout.ctls.find((x) => x.n === n)
    return notYet(String(c?.text ?? n).replace(/\s+/g, ''))
  }

  const grid = (cols: [string, number, 'left' | 'right'][], rows: string[][]) => (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {cols.map(([h, w]) => (
              <th key={h} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => (
            <tr key={i}>
              {r.map((x, j) => (
                <td key={j} style={{ textAlign: cols[j][2] }}>
                  {x}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
  const Q: [string, number, 'right'][] = [['越前', 35, 'right'], ['午前', 35, 'right'], ['午後', 35, 'right'], ['夜間', 35, 'right'], ['越後', 35, 'right']]
  const q = (xs: number[]) => xs.map((x) => String(x))

  return (
    <div
      className="p-2"
      // 現行 gamen_click：フォーム・pnlMain を押したとき、grp1・grp3・grp4 の枠を押したとき（中の部品を押したときは呼ばない）
      onClick={(e) => {
        const el = e.target as HTMLElement
        const own = el.classList.contains('win-groupbox-frame') || el.classList.contains('win-groupbox-text') ? el.parentElement : el
        const name = own?.classList.contains('win-canvas') ? 'form' : own?.dataset.box
        if (name && GAMEN_CLICK.includes(name)) gamenClick()
      }}
    >
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：使えない枠（d.en が false）の中の文字・ボタンも灰色に（現行の Enabled と同じ）
        off={(n) => !!d && d.en[n] === false}
        buttonClass={buttonClass}
        text={text}
        show={{
          lblGenTeki: !!d && d.genTeki !== '',
          txtKGR: !!d?.kgrShow,
          lblKGR1: !!d?.kgrShow,
          lblKGR2: !!d?.kgrShow,
        }}
        render={{
          dgvSyoshitu: grid(
            [['部屋名', 350, 'left'], ['開始', 70, 'right'], ['終了', 70, 'right'], ['料金', 100, 'right']],
            (d?.syositu ?? []).map((r) => [r.heyanm, r.sta, r.end, r.ryo]),
          ),
          dgvBihin: grid(
            [['使用場所', 80, 'left'], ['備品区分', 80, 'left'], ['備品名', 120, 'left'], ['単価', 65, 'right'], ...Q, ['料金', 70, 'right']],
            (d?.bihin ?? []).map((r) => [r.basyo, r.kbn, r.nm, r.tanka, ...q(r.q), r.ryo]),
          ),
          dgvZatu: grid([['雑収入名', 250, 'left'], ['単価', 70, 'right'], ...Q, ['料金', 100, 'right']], (d?.zatu ?? []).map((r) => [r.nm, r.tanka, ...q(r.q), r.ryo])),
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
      {sub === 'syoshitu' && (
        <No011SyoshituDialog
          yoyano={yoyano}
          eda={eda}
          onClose={() => {
            // 閉じたら予約を読み直す（現行 ReadSyosituData・ReadShoriMain）
            setSub(null)
            void read()
          }}
        />
      )}
      {sub === 'zatu' && (
        <No011ZatuDialog
          yoyano={yoyano}
          eda={eda}
          tanto={combos?.tanto ?? []}
          onClose={() => {
            // 閉じたら予約を読み直す（現行 ReadZatuData・ReadShoriMain）
            setSub(null)
            void read()
          }}
        />
      )}
      {memoAt && (
        <WinDialog
          show
          layout={no006Layout as DLayout}
          onHide={() => closeMemo()}
        >
          <No006DaicyoMemo open={{ syosai: memoAt }} onClose={() => closeMemo()} />
        </WinDialog>
      )}
      {sub === 'taheya' && d && (
        <No011TaheyaKiseiDialog
          head={{
            yoyano: d.tx.txtYoyakuNo ?? yoyano,
            yoyeda: d.tx.txtYoyakuNoEda ?? String(eda),
            siyoub: d.sel.dtpSiyoub ?? '',
            siyouh1: d.sel.cmbSiyouh1 ?? '',
            siyouh2: d.sel.cmbSiyouh2 ?? '',
            statim: d.tx.txtStatim ?? '',
            endtim: d.tx.txtEndtim ?? '',
            enchob: d.tx.txtEnchob ?? '',
            enchoa: d.tx.txtEnchoa ?? '',
            siseNm: items('cmbSisecd').find((x) => x.value === selValue('cmbSisecd'))?.label ?? '',
            heyaNm: items('cmbHeyacd').find((x) => x.value === selValue('cmbHeyacd'))?.label ?? '',
            maxeda: d.tx.txtMaxEda ?? '',
          }}
          disp={disp}
          onClose={() => {
            // 閉じたら他部屋規制ボタンの色・押せるか・音注意だけを直す（現行 btnTKisei_Click の ShowDialog のあと。予約詳細は読み直さない）
            setSub(null)
            apiSend<{ tkiseiBack: string; enabled: boolean | null; otoOff: boolean }>('POST', `${API11}/taheya/close`, { yoyano, eda })
              .then((r) =>
                setD((x) =>
                  x
                    ? {
                        ...x,
                        tkiseiBack: r.tkiseiBack,
                        en: r.enabled === null ? x.en : { ...x.en, btnTKisei: r.enabled },
                        chk: r.otoOff ? { ...x.chk, chkOto: false } : x.chk,
                      }
                    : x,
                ),
              )
              .catch(fail)
          }}
        />
      )}
      {idou && (
        <No011BihinDialog
          yoyano={yoyano}
          eda={eda}
          tanto={combos?.tanto ?? []}
          genmen={combos?.genmen ?? []}
          idou={{
            load: () =>
              send(idou.kind, idou.form, idou.answers, { mode: 'open' }).then((r) =>
                !r.ok && r.idouData ? r.idouData : { messages: r.ok ? [] : [...r.warnings, ...r.messages] },
              ),
            save: (b: BihinBody, answers: Record<string, boolean>) =>
              send(idou.kind, idou.form, { ...idou.answers, ...answers }, { mode: 'touroku', ...b }).then((r) => {
                if (r.ok) {
                  const x = idou
                  setIdou(null)
                  void done(x.kind, { ...r, warnings: [...x.warnings, ...r.warnings] }, true)
                  return { ok: true as const }
                }
                if (r.confirm) return { confirm: r.confirm }
                return { messages: [...r.warnings, ...r.messages] }
              }),
          }}
          onClose={(saved) => {
            // 戻るは何も保存しない（現行 FormSubBihinIdou の戻る：予約詳細の登録もしない）
            if (!saved) setIdou(null)
          }}
        />
      )}
      {sub === 'bihin' && (
        <No011BihinDialog
          yoyano={yoyano}
          eda={eda}
          tanto={combos?.tanto ?? []}
          genmen={combos?.genmen ?? []}
          onClose={() => {
            // 閉じたら予約を読み直す（現行 ReadBihinData・ReadShoriMain）
            setSub(null)
            void read()
          }}
        />
      )}
      {/* 出力様式選択（現行 FormOutputSelect2：プリンタ・EXCEL・PDF）2026-12-03 区切り6 */}
      <OutputSelectDialog
        show={prt !== null}
        onClose={(mode) => {
          const k = prt
          setPrt(null)
          if (k && mode) void output(k, mode)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
