// No.24 その他使用料（現行 Act.Kakutei.Sonota の FormSonotaKakutei。画面の題名「その他使用料確定」）
//
// 上の「入金処理」に 2 つのタブ、下に「その他使用料確定処理」。現行のまま再現したもの：
//   その他使用料（雑収入）タブ
//   ・入金日（消費税率もこの日で決まる）・入金場所・予約番号（7 桁で予約の顧客・催物名を読む）・顧客コード（顧客を読む）・顧客名
//   ・内訳：雑収入の備品（88xx）ごとに数量を入れる（数字だけ・999,999 まで。使用料＝単価×数量）。顧客名・顧客コードを
//     変えると内訳は入れ直し（現行のまま）
//   ・入金一覧：入金日の分（「前日未確定表示」で前日の未確定も）。入金場所で全て／A のみ／D のみ。「選択」で入力欄に出す
//     （領収書発行済・確定済は内訳を直せない）
//   ・登録/更新 →（確認）→ 書く → 領収書を印刷（現行 PrintRyosyu(0)：番号を採って印刷）
//   ・削除（処理中・確定済は不可）・領収書再発（直していれば上書きしてから。出力様式選択）・クリア
//   ・「その他使用料確定済にする」：確定取消中の日を確定日にして登録する
//   駐車場使用料タブ（月極駐車場）
//   ・採番/呼出：予約番号が空なら新しい番号（押した時点で番号を進める）、あればその番号の駐車場の入金を出す（削除できる）
//   ・登録：顧客・使用料・入金額（一部入金）・入金方法・口座・計上日・入金日・入金確定済にする（確定日）→ 予約・請求・入金を作る
//   ・表示：入金日・計上日の範囲で一覧
//   その他使用料確定処理
//   ・対象を表示（状態：処理前・処理中・確定取消・確定済、入金日指定、前日未確定含む）→ チェック表出力（処理前を処理中に）
//     → 表示データを確定する（請求「別紙のとおり」・入金・備品予約を作る）／表示データを確定取消／選択行除外
// Web版で変えたところ（docs/画面/No024_その他使用料.md・確認事項 59）：
//   ・書き込みは 1 つのトランザクション。登録・削除の前に DB の今の状態（領収書発行済・確定済）でも止める
//   ・印刷はブラウザの印刷画面（現行はプリンタへ直接）
// 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no024.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import { useEnterNext } from '../../lib/useEnterNext'
import GridButton from '../../components/GridButton'

const TITLE = 'その他使用料'
const API = '/kingaku/no024'
const layout = layoutJson as DLayout

interface ListRow {
  snendo: number | null
  srenbn: number | null
  seieda: number | null
  entno: number
  kakflg: number
  kakymd: number
  ryosyu: number
  ryono: number
  ryoeda: number
  basyo: string
  kokcd: string
  kokkj: string
  kingaku: number
  jyotai: string
  zenjitu: string
}
interface InRow {
  cd: string
  name: string
  suryo: number
  tani: string
  tanka: number
  siryo: number
  id: number | null
}
interface KRow {
  jyotai: string
  id: number
  entno: number
  siyoub: number
  basyo: string
  kokcd: string
  kokkj: string
  bihnm: string
  suryo: number
  tanka: number
  zenjitu: string
  siryo: number
  rewymd: number
  entymd: number
  kakymd: number
  kakflg: number
  ryono: number
}
interface CRow {
  seino: string
  nyuymd: number
  kokcd: string
  kokkj: string
  keiymd: number
  kingaku: number
  nyukin: number
  nyuho: string
  kouza: string
  jyotai: string
}
/** 選んだ入金（現行の隠れた欄 txtEntNo・txtKakflg・txtRyosyu…） */
interface Sel {
  entno: number | null
  snendo: number | null
  srenbn: number | null
  seieda: number | null
  kakflg: number
  kakflgMoto: number
  ryosyu: number
  ryono: number
  ryoeda: number
  kakymd: number
  kakymdMoto: number
  siyoryo: number
}
const SEL0: Sel = { entno: null, snendo: null, srenbn: null, seieda: null, kakflg: 0, kakflgMoto: 0, ryosyu: 0, ryono: 0, ryoeda: 0, kakymd: 0, kakymdMoto: 0, siyoryo: 0 }

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const isoToYmd = (s: string) => Number(s.replace(/-/g, '')) || 0
const ymdToIso = (n: number) => {
  const s = String(n)
  return s.length === 8 ? `${s.slice(0, 4)}-${s.slice(4, 6)}-${s.slice(6, 8)}` : ''
}
/** yyyymmdd → yyyy/MM/dd（現行の一覧の表示。0 は 0000/00/00 のまま） */
const slash = (n: number) => {
  const s = String(n).padStart(8, '0')
  return `${s.slice(0, 4)}/${s.slice(4, 6)}/${s.slice(6, 8)}`
}
/** yyyy-mm-dd → 「yyyy年MM月dd日分」 */
const nenGappi = (iso: string) => `${iso.slice(0, 4)}年${iso.slice(5, 7)}月${iso.slice(8, 10)}日分`
const comma = (n: number) => n.toLocaleString('ja-JP')

type Align = 'left' | 'center' | 'right'
const gridStyle = { width: '100%', height: '100%', overflow: 'auto' as const }
const cell = (a: Align, extra: object = {}) => ({ textAlign: a, whiteSpace: 'nowrap' as const, overflow: 'hidden', textOverflow: 'ellipsis', ...extra })

export default function No024Sonota({ onClose }: { onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ title: string; message: string; next: () => void } | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const say = (message: string) => setMessages((m) => [...m, { title: TITLE, message }])
  const ask = (message: string, next: () => void) => setConfirm({ title: TITLE, message, next })
  const [tab, setTab] = useState(0)
  const [busy, setBusy] = useState(false)

  // ---------- その他使用料（雑収入） ----------
  const [date, setDate] = useState(todayIso())
  const [basyo, setBasyo] = useState('')
  const [rad, setRad] = useState<'' | 'A' | 'D'>('')
  const [mika, setMika] = useState(false)
  const [list, setList] = useState<ListRow[]>([])
  const [sum2, setSum2] = useState(0)
  const [yoybn, setYoybn] = useState('')
  const [kokcd, setKokcd] = useState('')
  const [kokkj, setKokkj] = useState('')
  // 領収書に出す住所・催物（現行の隠れた欄 txtPost・txtAddr1・txtAddr2・txtYoymn・txtsymd・txteymd）
  const [addr, setAddr] = useState({ kokpst: '', addr1: '', addr2: '' })
  const [yoy, setYoy] = useState({ yoymn: '', symd: 0, eymd: 0 })
  const [rows, setRows] = useState<InRow[]>([])
  const [edited, setEdited] = useState(false)
  const [sel, setSel] = useState<Sel>(SEL0)
  const [chkKakymd, setChkKakymd] = useState(false)
  const [kakymdOn, setKakymdOn] = useState(true)
  const [dtpKakymd, setDtpKakymd] = useState('')
  // 2026/12/07 現行アプリとの見比べ：「表示データを確定取消」は Designer で押せる。読んだ（ReadData・確定）あとは確定済の行があるときだけ
  const [kRead, setKRead] = useState(false)
  const [gridRO, setGridRO] = useState(false)
  const [kokOn, setKokOn] = useState(true)
  const [delOn, setDelOn] = useState(false)
  const [pickedEntno, setPickedEntno] = useState<number | null>(null)
  const [nyukoz, setNyukoz] = useState<{ cd: string; nihong: string }[]>([])

  const sum = rows.reduce((s, r) => s + r.siryo, 0)

  const loadList = async (d = date, r = rad, m = mika) => {
    const x = await apiGet<{ rows: ListRow[]; sum: number }>(`${API}/list?date=${isoToYmd(d)}&basyo=${r}&mika=${m ? 1 : 0}`)
    setList(x.rows)
    setSum2(x.sum)
  }
  /** 現行 setting_dgvInput：入金場所と顧客名があるときだけ内訳を読む */
  const loadInput = async (entno: number, d = date, b = basyo, k = kokkj) => {
    if (b === '' || k === '') return
    const x = await apiGet<{ rows: InRow[] }>(`${API}/input?entno=${entno}&date=${isoToYmd(d)}`)
    setRows(x.rows)
  }
  /** 現行 dataClear2 */
  const dataClear2 = (d = date, b = basyo, k = kokkj) => {
    setSel(SEL0)
    setGridRO(false)
    setChkKakymd(false)
    setKakymdOn(true)
    setDtpKakymd('')
    setAddr({ kokpst: '', addr1: '', addr2: '' })
    setEdited(false)
    setPickedEntno(null)
    loadInput(0, d, b, k).catch(fail)
  }
  /** 現行 CLR */
  const clr = () => {
    setRows([])
    setYoybn('')
    setKokcd('')
    setKokkj('')
    setYoy({ yoymn: '', symd: 0, eymd: 0 })
    setRad('')
    setDelOn(false)
    setKokOn(true)
  }

  useEffect(() => {
    // 2026-12-04 古屋さん依頼「通し確認」：タブの名前が前の画面のまま残っていたので、現行のフォームの Text にする
    document.title = 'その他使用料確定'
    apiGet<{ nyukoz: { cd: string; nihong: string }[] }>(`${API}/init?date=${isoToYmd(todayIso())}`)
      .then((x) => setNyukoz(x.nyukoz))
      .catch(fail)
    loadList().catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 dgvIchiran_CellContentClick（選択） */
  const pick = async (r: ListRow) => {
    setDelOn(true)
    const flg = r.kakflg
    setBasyo(r.basyo)
    setKokcd(r.kokcd.replace(/-/g, ''))
    setKokkj(r.kokkj)
    setAddr({ kokpst: '', addr1: '', addr2: '' })
    setSel({
      entno: r.entno, snendo: flg !== 0 ? r.snendo : null, srenbn: flg !== 0 ? r.srenbn : null, seieda: flg !== 0 ? r.seieda : null,
      kakflg: flg, kakflgMoto: flg, ryosyu: r.ryosyu, ryono: r.ryosyu === 1 ? r.ryono : 0, ryoeda: r.ryosyu === 1 ? r.ryoeda : 0,
      kakymd: r.kakymd, kakymdMoto: r.kakymd, siyoryo: r.kingaku,
    })
    setDtpKakymd(flg !== 0 ? ymdToIso(r.kakymd) : '')
    setChkKakymd(flg === 3)
    // 現行：確定済なら確定日は触れない。それ以外は触れる（処理中・確定取消でいったん止めたあとに戻している）
    setKakymdOn(flg !== 2)
    const ro = r.ryosyu === 1 || flg === 2
    setGridRO(ro)
    setKokOn(!ro)
    setEdited(false)
    setPickedEntno(r.entno)
    try {
      const x = await apiGet<{ rows: InRow[] }>(`${API}/input?entno=${r.entno}&date=${isoToYmd(date)}`)
      setRows(x.rows)
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 txtKokyakuCode_TextChanged：顧客を読んで、内訳を入れ直す */
  const onKokcd = async (v: string) => {
    setKokcd(v)
    let name = kokkj
    try {
      const k = await apiGet<{ found: boolean; kokkj?: string; kokpst?: string; addr1?: string; addr2?: string }>(`${API}/kokyaku?kokcd=${encodeURIComponent(v)}`)
      if (k.found) {
        name = k.kokkj ?? ''
        setKokkj(name)
        setAddr({ kokpst: k.kokpst ?? '', addr1: k.addr1 ?? '', addr2: k.addr2 ?? '' })
      }
      await loadInput(0, date, basyo, name)
    } catch (e) {
      fail(e)
    }
  }
  /** 現行 txtYoybn_TextChanged：7 桁になったら予約を読む */
  const onYoybn = async (v: string) => {
    setYoybn(v)
    if (v.length !== 7) return
    try {
      const y = await apiGet<{ found: boolean; kokcd?: string; kokkj?: string; kokpst?: string; addr1?: string; addr2?: string; moyonm?: string; staymd?: number; endymd?: number }>(
        `${API}/yoyaku?yoybn=${encodeURIComponent(v)}`,
      )
      if (!y.found) return say('該当する予約がありません')
      setKokcd(y.kokcd ?? '')
      setKokkj(y.kokkj ?? '')
      setAddr({ kokpst: y.kokpst ?? '', addr1: y.addr1 ?? '', addr2: y.addr2 ?? '' })
      setYoy({ yoymn: y.moyonm ?? '', symd: y.staymd ?? 0, eymd: y.endymd ?? 0 })
      await loadInput(0, date, basyo, y.kokkj ?? '')
    } catch (e) {
      fail(e)
    }
  }

  /** 内訳の数量（現行 dgvInput_KeyPress・CellEndEdit：数字だけ、999,999 を超えたら「値が大きすぎます。」で 0） */
  const onSuryo = (i: number, v: string) => {
    const s = v.replace(/\D/g, '')
    let q = s === '' ? 0 : Number(s)
    if (q > 999999) {
      say('値が大きすぎます。')
      q = 0
    }
    setRows((rs) => rs.map((r, j) => (j === i ? { ...r, suryo: q, siryo: q * r.tanka } : r)))
    setEdited(true)
  }

  const ryosyuBody = (entno: number) => ({
    entno, date: isoToYmd(date), kokkj, kokpst: addr.kokpst, addr1: addr.addr1, addr2: addr.addr2, yoymn: yoy.yoymn, symd: yoy.symd, eymd: yoy.eymd,
  })

  /** 登録のあとの初期化（現行 btnUpdate_Click の後半） */
  const afterTouroku = async () => {
    await loadList()
    dataClear2(date, basyo, '')
    setDelOn(false)
    setYoybn('')
    setKokcd('')
    setKokkj('')
    setYoy({ yoymn: '', symd: 0, eymd: 0 })
    setRows([])
  }

  const send = async () => {
    const body = {
      date: isoToYmd(date), basyo, kokcd, kokkj, entno: sel.entno, kakflg: sel.kakflg, kakymd: sel.kakymd,
      snendo: sel.snendo, srenbn: sel.srenbn, seieda: sel.seieda, rows: rows.map((r) => ({ cd: r.cd, suryo: r.suryo })),
    }
    return apiSend<{ entno: number; messages: Message[] }>('POST', `${API}/touroku`, body)
  }

  /** 現行 btnUpdate_Click */
  const touroku = () => {
    if (basyo === '') return say('収入場所を選択してください。')
    if (kokkj === '') return say('顧客名を入力してください。')
    if (sel.ryosyu !== 0) return say('領収書発行済のため更新できません。')
    if (sel.kakflg === 2) return say('確定しているため更新できません。')
    if (!rows.some((r) => r.suryo !== 0)) return say('データが入力されていません。')
    const isNew = sel.entno === null
    ask(isNew ? '登録します' : '登録済みデータが上書き更新されますが、本当によろしいですか？', async () => {
      setBusy(true)
      try {
        const r = await send()
        setMessages(r.messages)
        // 現行：登録したら領収書を印刷（PrintRyosyu(0)）
        try {
          await openPrintPreview(`${API}/ryosyu`, { ...ryosyuBody(r.entno), format: 'html' }, true)
        } catch (e) {
          fail(e)
          say('もう一度印刷を行ってください。')
        }
        await afterTouroku()
      } catch (e) {
        fail(e)
      } finally {
        setBusy(false)
      }
    })
  }

  /** 現行 btnDelete_Click */
  const sakujo = () => {
    if (sel.kakflg === 1) return say('その他使用料確定処理中のため削除できません。')
    if (sel.kakflg === 2) return say('確定しているため削除できません。')
    ask('データを削除します。', async () => {
      try {
        const r = await apiSend<{ messages: Message[] }>('DELETE', `${API}/sonota?entno=${sel.entno ?? 0}`, {})
        setMessages(r.messages)
        await loadList()
        dataClear2(date, basyo, '')
        clr()
      } catch (e) {
        fail(e)
      }
    })
  }

  // 領収書再発（現行 btnRyosyu_Click：出力様式選択）
  const [outFor, setOutFor] = useState<'ryosyu' | 'check' | null>(null)
  const ryosyuSaihatu = () => {
    const go = () => setOutFor('ryosyu')
    if (sum === sel.siyoryo && !edited) return go()
    ask('登録済みデータが上書き更新されますが、本当によろしいですか？', async () => {
      try {
        await send()
        go()
      } catch (e) {
        fail(e)
      }
    })
  }
  const outRyosyu = async (mode: OutputMode) => {
    if (sel.entno === null) return
    try {
      const body = ryosyuBody(sel.entno)
      if (mode === 'excel') await downloadFile(`${API}/ryosyu`, { ...body, format: 'xlsx' }, '領収書.xlsx')
      else await openPrintPreview(`${API}/ryosyu`, { ...body, format: 'html' }, true)
    } catch (e) {
      fail(e)
      say('もう一度印刷を行ってください。')
    }
    await loadList().catch(fail)
    dataClear2()
    setDelOn(false)
  }

  // ---------- 駐車場使用料 ----------
  const [yoybnC, setYoybnC] = useState('')
  const [yoybnRO, setYoybnRO] = useState(false)
  const [saibanOn, setSaibanOn] = useState(true)
  const [delCOn, setDelCOn] = useState(false)
  const [tourokuCOn, setTourokuCOn] = useState(false)
  const [nyuymd, setNyuymd] = useState(todayIso())
  const [keiymd, setKeiymd] = useState(todayIso())
  const [kokcdC, setKokcdC] = useState('')
  const [koknm, setKoknm] = useState('')
  const [gaku, setGaku] = useState('')
  const [chkNyu, setChkNyu] = useState(false)
  const [nyukin, setNyukin] = useState('')
  const [nyuho, setNyuho] = useState('振込')
  const [koz, setKoz] = useState<string | null>(null)
  const [nyuKak, setNyuKak] = useState(false)
  const [kakymdC, setKakymdC] = useState(todayIso())
  const [chkNyuymdC, setChkNyuymdC] = useState(false)
  const [nstaC, setNstaC] = useState(todayIso())
  const [nendC, setNendC] = useState(todayIso())
  const [chkKeiymdC, setChkKeiymdC] = useState(false)
  const [kstaC, setKstaC] = useState(todayIso())
  const [kendC, setKendC] = useState(todayIso())
  const [cyusya, setCyusya] = useState<CRow[]>([])
  const [cyuSel, setCyuSel] = useState(-1)
  const [cyuGokei, setCyuGokei] = useState('')
  // 現行：口座は一覧の 3 つ目（空の行の次の次）が初め
  const kozValue = koz ?? nyukoz[1]?.cd ?? ''

  const cyusyaReset = () => {
    setYoybnRO(false)
    setSaibanOn(true)
    setDelCOn(false)
    setTourokuCOn(false)
    setYoybnC('')
    setNyuymd(todayIso())
    setKokcdC('')
    setKoknm('')
    setNyuKak(false)
    setKakymdC(todayIso())
    setKeiymd(todayIso())
    setGaku('')
    setChkNyu(false)
    setNyukin('')
    setNyuho('振込')
    setKoz(null)
  }

  /** 現行 btnSaibanC_Click */
  const saibanC = async () => {
    try {
      if (yoybnC.length === 0) {
        const r = await apiSend<{ yoybn: string }>('POST', `${API}/cyusya/saiban`, {})
        setYoybnC(r.yoybn)
        setYoybnRO(true)
        setSaibanOn(false)
        setDelCOn(false)
        setTourokuCOn(true)
        return
      }
      if (yoybnC.length !== 7) return say('予約番号を正しく入力してください。')
      const r = await apiGet<{ rows: CRow[]; sum: number }>(`${API}/cyusya/list?yoybn=${encodeURIComponent(yoybnC)}`)
      setCyusya(r.rows)
      setCyuSel(0)
      setYoybnRO(true)
      setSaibanOn(false)
      setDelCOn(true)
      setCyuGokei(comma(r.sum))
    } catch (e) {
      fail(e)
    }
  }
  /** 現行 btnDispC_Click */
  const dispC = async () => {
    try {
      const q = `nyu=${chkNyuymdC ? 1 : 0}&nsta=${isoToYmd(nstaC)}&nend=${isoToYmd(nendC)}&kei=${chkKeiymdC ? 1 : 0}&ksta=${isoToYmd(kstaC)}&kend=${isoToYmd(kendC)}`
      setCyusya([])
      setCyuSel(-1)
      const r = await apiGet<{ rows: CRow[]; sum: number }>(`${API}/cyusya/list?${q}`)
      setCyusya(r.rows)
      setCyuGokei(comma(r.sum))
    } catch (e) {
      fail(e)
    }
  }
  const onKokcdC = async (v: string) => {
    setKokcdC(v)
    try {
      const k = await apiGet<{ found: boolean; kokkj?: string }>(`${API}/cyusya/kokyaku?kokcd=${encodeURIComponent(v)}`)
      if (k.found) setKoknm(k.kokkj ?? '')
    } catch (e) {
      fail(e)
    }
  }
  /** 現行 btnTourokuC_Click（入力チェックは現行の順。サーバーでも同じに確かめる） */
  const tourokuC = () => {
    if (kokcdC === '') return say('顧客コードを入力してください')
    if (koknm === '') return say('顧客名を入力してください')
    if (gaku === '0' || gaku === '') return say('駐車場使用料を入力してください')
    if (chkNyu) {
      if (nyukin === '') return say('入金額を入力してください')
      if (Number(nyukin) <= 0 || Number(nyukin) >= Number(gaku)) return say('入力された数値が不正です')
    }
    const kz = nyuho === '現金' ? '' : kozValue
    if (nyuho === '振込' && kz === '') return say('入金先口座が選択されていません')
    ask('登録してもよろしいですか？', async () => {
      try {
        const r = await apiSend<{ messages: Message[] }>('POST', `${API}/cyusya`, {
          yoybn: yoybnC, nyuymd: isoToYmd(nyuymd), keiymd: isoToYmd(keiymd), kokcd: kokcdC, kokkj: koknm, gaku, chkNyu, nyukin,
          nyuho, nyukoz: kz, nyuKak, kakymd: isoToYmd(kakymdC),
        })
        setMessages(r.messages)
        cyusyaReset()
      } catch (e) {
        fail(e)
      }
    })
  }
  /** 現行 btnDelC_Click */
  const delC = () => {
    if (cyuSel < 0 || !cyusya[cyuSel]) return setMessages([{ title: '', message: '行を選択してください' }])
    const seino = cyusya[cyuSel].seino
    ask('データを削除します。', async () => {
      try {
        const r = await apiSend<{ messages: Message[] }>('DELETE', `${API}/cyusya?seino=${encodeURIComponent(seino)}`, {})
        setCyusya((cs) => cs.filter((_, i) => i !== cyuSel))
        setCyuSel(-1)
        setMessages(r.messages)
      } catch (e) {
        fail(e)
      }
    })
  }

  // ---------- その他使用料確定処理 ----------
  const [chkNyuymd, setChkNyuymd] = useState(true)
  const [kak, setKak] = useState({ kak0: true, kak1: true, kak2: true, kak3: true })
  const [zenD, setZenD] = useState(true)
  const [sta, setSta] = useState(todayIso())
  const [end, setEnd] = useState(todayIso())
  const [shori, setShori] = useState(todayIso())
  const [chkKakymd2, setChkKakymd2] = useState(false)
  const [kakymd2, setKakymd2] = useState(todayIso())
  const [krows, setKrows] = useState<KRow[]>([])
  const [ksel, setKsel] = useState(-1)
  const [jogaiOn, setJogaiOn] = useState(true)
  const [shown, setShown] = useState(false)
  const [lastQ, setLastQ] = useState('')

  const kakClr = () => {
    setChkNyuymd(true)
    setKak({ kak0: true, kak1: true, kak2: true, kak3: true })
    setZenD(true)
    setSta(todayIso())
    setEnd(todayIso())
    setShori(todayIso())
    setChkKakymd2(false)
    setKakymd2(todayIso())
    setKrows([])
    setKsel(-1)
    setShown(false)
  }
  const kakuteiQ = () =>
    `kak0=${kak.kak0 ? 1 : 0}&kak1=${kak.kak1 ? 1 : 0}&kak2=${kak.kak2 ? 1 : 0}&kak3=${kak.kak3 ? 1 : 0}&nyuymd=${chkNyuymd ? 1 : 0}&sta=${isoToYmd(sta)}&end=${isoToYmd(end)}&zend=${zenD ? 1 : 0}`
  /** 現行 ReadData：同じ条件で読み直す。無ければ「対象データが存在しません」 */
  const readData = async (q: string) => {
    const r = await apiGet<{ rows: KRow[]; sum: number }>(`${API}/kakutei-list?${q}`)
    setKrows(r.rows)
    setKRead(true)
    setKsel(-1)
    if (r.rows.length === 0) say('対象データが存在しません')
    return r.rows
  }
  /** 現行 btnDispTaisyo_Click */
  const dispTaisyo = async () => {
    if (!kak.kak0 && !kak.kak1 && !kak.kak2 && !kak.kak3) return say('状態チェックボックスは必ず1箇所はチェックしてください')
    if (!chkNyuymd && kak.kak2) return say('確定済データを表示対象とする場合は入金日を指定してください')
    setJogaiOn(true)
    setKrows([])
    try {
      const q = kakuteiQ()
      setLastQ(q)
      await readData(q)
      setShown(true)
      setShori(sta)
      setKakymd2(sta)
      setChkKakymd2(false)
    } catch (e) {
      fail(e)
    }
  }
  const kgokei = krows.reduce((s, r) => s + r.siryo, 0)
  const cancelOn = !kRead || krows.some((r) => r.jyotai === '確定済')

  /** 現行 btnKakutei_Click */
  const kakutei = () => {
    // 現行 btnKakutei_Click：0 件なら確定取消も押せなくする（btnCancel.Enabled = False）
    if (krows.length === 0) {
      setKRead(true)
      return say('対象データがありません')
    }
    for (const r of krows) {
      if (slash(isoToYmd(shori)) === slash(r.kakymd) && r.jyotai === '確定済') return say('既に確定済みの日と同一の確定日を指定した場合は確定不可')
      if (r.jyotai === '確定済') return say('既に確定済の内訳がリストに含まれている場合は確定処理は行なえません')
    }
    if (!shown) return say('処理日を指定して呼出を実行してください')
    const d = chkKakymd2 ? kakymd2 : shori
    ask(`${nenGappi(d)}　確定処理を実行します`, async () => {
      try {
        const r = await apiSend<{ messages: Message[] }>('POST', `${API}/kakutei`, {
          ids: krows.map((x) => x.id), shoriDate: isoToYmd(shori), kakymd2: chkKakymd2 ? isoToYmd(kakymd2) : 0,
        })
        await readData(lastQ)
        setMessages(r.messages)
      } catch (e) {
        fail(e)
        say('確定できませんでした')
      }
    })
  }
  /** 現行 btnCancel_Click */
  const torikesi = () => {
    if (krows.length === 0) return say('呼出されている確定済データがありません')
    ask(`${nenGappi(sta)}　確定済データの取消を実行します`, async () => {
      try {
        await apiSend('POST', `${API}/torikesi`, { ids: krows.map((x) => x.id), date: isoToYmd(sta) })
        await readData(lastQ)
      } catch (e) {
        fail(e)
        say('取消できませんでした')
      }
    })
  }
  /** 現行 btnJyogai_Click */
  const jogai = async () => {
    if (ksel < 0 || !krows[ksel]) return say('除外するデータを選択してください')
    try {
      await apiSend('POST', `${API}/jogai`, { id: krows[ksel].id })
      const rest = krows.filter((_, i) => i !== ksel)
      setKrows(rest)
      setKsel(-1)
      setJogaiOn(rest.length > 0)
    } catch (e) {
      fail(e)
      say('処理前に戻せませんでした')
    }
  }
  /** 現行 btnChkPR_Click：チェック表 → 処理前の行を処理中に → 読み直す */
  const outCheck = async (mode: OutputMode) => {
    const body = { ids: krows.map((x) => x.id), sta: isoToYmd(sta) }
    try {
      if (mode === 'excel') await downloadFile(`${API}/check-print`, { ...body, format: 'xlsx' }, 'その他使用料チェック表.xlsx')
      else await openPrintPreview(`${API}/check-print`, { ...body, format: 'html' }, true)
      await readData(lastQ)
    } catch (e) {
      fail(e)
    }
  }

  // ---------- 画面のつなぎ ----------
  /** 現行 btnCLRINP_Click（全部クリア：開いているタブだけ） */
  const clrInp = () => {
    if (tab === 0) {
      const t = todayIso()
      setDate(t)
      setBasyo('')
      setYoybn('')
      setKokOn(true)
      setKokcd('')
      setKokkj('')
      setRad('')
      setDelOn(false)
      setRows([])
      setMika(false)
      loadList(t, '', false).catch(fail)
      dataClear2(t, '', '')
    } else {
      cyusyaReset()
      setCyusya([])
      setCyuSel(-1)
      setChkNyuymdC(false)
      setNstaC(todayIso())
      setNendC(todayIso())
      setChkKeiymdC(false)
      setKstaC(todayIso())
      setKendC(todayIso())
    }
    kakClr()
  }

  const ro = (v: string, align: Align = 'left'): FieldBind => ({ value: v, readOnly: true, align })
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      // その他使用料（雑収入）
      case 'dtpShiyobiDate':
        return {
          value: date, type: 'date',
          onChange: (v) => {
            if (v === '') return
            setDate(v)
            loadList(v).catch(fail)
            dataClear2(v)
            setDelOn(false)
          },
        }
      case 'cmbSyunyu':
        return {
          value: basyo, noBlank: false, items: [{ value: 'A', label: 'A' }, { value: 'D', label: 'D' }],
          onChange: (v) => {
            setBasyo(v)
            if (v !== '') dataClear2(date, v)
          },
        }
      case 'txtYoybn':
        return { value: yoybn, onChange: (v) => void onYoybn(v.replace(/\D/g, '')), maxLength: 7, inputMode: 'numeric' }
      case 'txtKokyakuCode':
        return { value: kokcd, onChange: (v) => void onKokcd(v), disabled: !kokOn, maxLength: 20 }
      case 'txtKokyakuName':
        return {
          value: kokkj, disabled: !kokOn, maxLength: 60,
          onChange: (v) => {
            setKokkj(v)
            loadInput(0, date, basyo, v).catch(fail)
          },
        }
      case 'radAll':
      case 'radA':
      case 'radD': {
        const r = c.n === 'radAll' ? '' : c.n === 'radA' ? 'A' : 'D'
        return {
          checked: rad === r,
          onCheck: () => {
            setRad(r)
            loadList(date, r).catch(fail)
          },
        }
      }
      case 'chkMika':
        return {
          checked: mika,
          onCheck: (v) => {
            setMika(v)
            loadList(date, rad, v).catch(fail)
            dataClear2()
            setDelOn(false)
          },
        }
      case 'chkKakymd':
        return {
          checked: chkKakymd, disabled: !kakymdOn,
          onCheck: (v) => {
            setChkKakymd(v)
            setSel((s) => (v ? { ...s, kakflg: 3, kakymd: isoToYmd(dtpKakymd) } : { ...s, kakflg: s.kakflgMoto, kakymd: s.kakymdMoto }))
          },
        }
      case 'dtpKakymd':
        return {
          // 2026/12/07 現行アプリとの見比べ：現行の DateTimePicker は空にできず、押せないときも今日が出ている（dtpKakymd.Text = "" でも値は今日のまま）
          value: dtpKakymd === '' && !kakymdOn ? todayIso() : dtpKakymd, type: 'date', disabled: !kakymdOn,
          onChange: (v) => {
            setDtpKakymd(v)
            setSel((s) => ({ ...s, kakymd: isoToYmd(v) }))
          },
        }
      case 'txtSum':
        return ro(comma(sum), 'right')
      case 'txtSum2':
        return ro(comma(sum2), 'right')
      // 駐車場使用料
      case 'txtYoybnC':
        return { value: yoybnC, readOnly: yoybnRO, onChange: (v) => setYoybnC(v.replace(/\D/g, '')), maxLength: 7, inputMode: 'numeric' }
      case 'dtpNyuymd':
        return { value: nyuymd, type: 'date', onChange: (v) => v && setNyuymd(v) }
      case 'dtpKeiymd':
        return { value: keiymd, type: 'date', onChange: (v) => v && setKeiymd(v) }
      case 'txtKokcd':
        return { value: kokcdC, onChange: (v) => void onKokcdC(v), maxLength: 20 }
      case 'txtKoknm':
        return { value: koknm, onChange: setKoknm, maxLength: 60 }
      case 'txtCNyukinGaku':
        return { value: gaku, onChange: (v) => setGaku(v.replace(/[^\d-]/g, '')), maxLength: 9, inputMode: 'numeric', align: 'right' }
      case 'chkNyu':
        return { checked: chkNyu, onCheck: setChkNyu }
      case 'txtNyukin':
        return { value: nyukin, onChange: (v) => setNyukin(v.replace(/[^\d-]/g, '')), disabled: !chkNyu, maxLength: 9, inputMode: 'numeric', align: 'right' }
      case 'cmbNyuho':
        return {
          value: nyuho, noBlank: true, items: [{ value: '現金', label: '現金' }, { value: '振込', label: '振込' }],
          onChange: (v) => {
            setNyuho(v)
            if (v === '現金') setKoz('')
          },
        }
      case 'cmbNyukoz':
        return {
          value: nyuho === '現金' ? '' : kozValue, disabled: nyuho === '現金', items: nyukoz.map((k) => ({ value: k.cd, label: `${k.cd} : ${k.nihong}` })),
          onChange: (v) => setKoz(v),
        }
      case 'chkNyuKak':
        return { checked: nyuKak, onCheck: setNyuKak }
      case 'dtpKakymdC':
        return { value: kakymdC, type: 'date', onChange: (v) => v && setKakymdC(v) }
      case 'chkNyuymdC':
        return { checked: chkNyuymdC, onCheck: setChkNyuymdC }
      case 'dtpStaymdC':
        return {
          value: nstaC, type: 'date', disabled: !chkNyuymdC,
          onChange: (v) => {
            if (!v) return
            setNstaC(v)
            if (nendC < v) setNendC(v)
          },
        }
      case 'dtpEndymdC':
        return { value: nendC, type: 'date', disabled: !chkNyuymdC, onChange: (v) => v && setNendC(v) }
      case 'chkKeiymdC':
        return { checked: chkKeiymdC, onCheck: setChkKeiymdC }
      case 'dtpKStymdC':
        return {
          value: kstaC, type: 'date', disabled: !chkKeiymdC,
          onChange: (v) => {
            if (!v) return
            setKstaC(v)
            if (kendC < v) setKendC(v)
          },
        }
      case 'dtpKEdymdC':
        return { value: kendC, type: 'date', disabled: !chkKeiymdC, onChange: (v) => v && setKendC(v) }
      case 'txtCyuGokei':
        return ro(cyuGokei, 'right')
      // 確定処理
      case 'chkNyuymd':
        return { checked: chkNyuymd, onCheck: setChkNyuymd }
      case 'dtpStaymd':
        return {
          value: sta, type: 'date', disabled: !chkNyuymd,
          onChange: (v) => {
            if (!v) return
            setSta(v)
            setEnd(v) // 現行 dtpStaymd_ValueChanged：終わりも同じ日に
          },
        }
      case 'dtpEndymd':
        return { value: end, type: 'date', disabled: !chkNyuymd, onChange: (v) => v && setEnd(v) }
      case 'chkZenD':
        return { checked: zenD, onCheck: setZenD }
      case 'chkKAK0':
      case 'chkKAK1':
      case 'chkKAK2':
      case 'chkKAK3': {
        const k = c.n.replace('chkKAK', 'kak') as keyof typeof kak
        return { checked: kak[k], onCheck: (v) => setKak((x) => ({ ...x, [k]: v })) }
      }
      case 'dtpShoriDate':
        return { value: shori, type: 'date', onChange: (v) => v && setShori(v) }
      case 'chkKakymd2':
        return { checked: chkKakymd2, onCheck: setChkKakymd2 }
      case 'dtpKakymd2':
        return { value: kakymd2, type: 'date', disabled: !chkKakymd2, onChange: (v) => v && setKakymd2(v) }
      case 'txtGoukei':
        return ro(shown ? comma(kgokei) : '', 'right')
    }
    return undefined
  }

  const text = (c: DCtl): string | undefined => {
    if (c.n === 'chkMika') return mika ? '前日未確定非表示' : '前日未確定表示'
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnCLRINP':
        return clrInp()
      case 'btnUpdate':
        return touroku()
      case 'btnClear':
        return ask('クリアしますか？', clr)
      case 'btnDelete':
        return sakujo()
      case 'btnRyosyu':
        return ryosyuSaihatu()
      case 'btnSaibanC':
        return void saibanC()
      case 'btnDispC':
        return void dispC()
      case 'btnTourokuC':
        return tourokuC()
      case 'btnDelC':
        return delC()
      case 'btnDispSyori':
        return void dispTaisyo()
      case 'btnKakutei':
        return kakutei()
      case 'btnCancel':
        return torikesi()
      case 'btnJyogai':
        return void jogai()
      case 'btnChkPR':
        if (krows.length === 0) return say('処理中のデータが存在しません')
        return setOutFor('check')
      case 'btnCLRKAK':
        return kakClr()
    }
  }

  const disabled = (n: string) => {
    if (n === 'btnUpdate') return busy
    if (n === 'btnDelete' || n === 'btnRyosyu') return !delOn
    if (n === 'btnSaibanC') return !saibanOn
    if (n === 'btnDelC') return !delCOn
    if (n === 'btnTourokuC') return !tourokuCOn
    if (n === 'btnDispC') return !(chkNyuymdC || chkKeiymdC)
    if (n === 'btnCancel') return !cancelOn
    if (n === 'btnJyogai') return !jogaiOn
    return false
  }

  const th = (h: string, w: number) => (
    <th key={h} style={{ width: w, cursor: 'default' }}>
      {h}
    </th>
  )
  // 2026-12-04 古屋さん依頼「全体見直して　グリッドや色など」：行の高さは現行 SettingDataGrid の RowTemplate.Height（dgvInput・dgvSelect 22、dgvKakutei・dgvCyusya 25）
  const selBtn = (on: () => void) => (
    <td style={{ padding: 1, textAlign: 'center' }}>
      <GridButton onClick={on}>
        選択
      </GridButton>
    </td>
  )
  const PALE = 'palegoldenrod'

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        text={text}
        onButton={onButton}
        disabled={disabled}
        onTab={(name, i) => name === 'TabControl1' && setTab(i)}
        // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行 setInvisible で登録通番の欄も隠す（ほかの隠れた欄と同じ）
        show={{ txtEntNo: false }}
        render={{
          // 内訳（現行 dgvInput：数量だけ入力できる）
          dgvInput: (
            <div className="kanri-grid" style={gridStyle}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {th('コード', 80)}
                    {th('名称', 308)}
                    {th('数量', 100)}
                    {th('単位', 80)}
                    {th('単価', 90)}
                    {th('使用料', 120)}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r, i) => (
                    <tr key={r.cd} style={{ height: 22 }}>
                      <td style={cell('center', { background: PALE })}>{r.cd}</td>
                      <td style={cell('left', { background: PALE })}>{r.name}</td>
                      <td style={{ padding: 0 }}>
                        <input
                          className="win-input"
                          aria-label={`数量${i}`}
                          style={{ width: '100%', textAlign: 'right', border: 0 }}
                          value={comma(r.suryo)}
                          readOnly={gridRO}
                          inputMode="numeric"
                          onChange={(e) => onSuryo(i, e.target.value)}
                        />
                      </td>
                      <td style={cell('center', { background: PALE })}>{r.tani}</td>
                      <td style={cell('right', { background: PALE })}>{comma(r.tanka)}</td>
                      <td style={cell('right', { background: PALE })}>{comma(r.siryo)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
          // 入金一覧（現行 dgvSelect）
          dgvSelect: (
            <div className="kanri-grid" style={gridStyle}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {th('選択', 50)}
                    {th('入金場所', 70)}
                    {th('顧客コード', 90)}
                    {th('顧客名称', 250)}
                    {th('金額', 90)}
                    {th('状態', 70)}
                    {th('領収書発行', 80)}
                    {th('前日未確定', 80)}
                  </tr>
                </thead>
                <tbody>
                  {list.map((r) => (
                    <tr key={r.entno} style={{ height: 22 }} className={pickedEntno === r.entno ? 'selected' : undefined}>
                      {selBtn(() => void pick(r))}
                      <td style={cell('center')}>{r.basyo}</td>
                      <td style={cell('center')}>{r.kokcd}</td>
                      <td style={cell('left')}>{r.kokkj}</td>
                      <td style={cell('right')}>{comma(r.kingaku)}</td>
                      <td style={cell('center')}>{r.jyotai}</td>
                      <td style={cell('right')}>{r.ryoeda}</td>
                      <td style={cell('center')}>{r.zenjitu}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
          // 駐車場の一覧（現行 dgvCyusya）
          dgvCyusya: (
            <div className="kanri-grid" style={gridStyle}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {th('請求番号', 100)}
                    {th('入金日', 100)}
                    {th('顧客コード', 100)}
                    {th('顧客名', 450)}
                    {th('計上日', 100)}
                    {th('金額', 100)}
                    {th('入金額', 100)}
                    {th('入金方法', 100)}
                    {th('口座', 120)}
                    {th('状態', 100)}
                  </tr>
                </thead>
                <tbody>
                  {cyusya.map((r, i) => (
                    <tr
                      key={r.seino}
                      style={{ height: 25 }}
                      className={cyuSel === i ? 'selected' : undefined}
                      onClick={() => {
                        setCyuSel(i)
                        setDelCOn(true) // 現行 dgvCyusya_CellContentClick
                      }}
                    >
                      <td style={cell('center')}>{r.seino}</td>
                      <td style={cell('center')}>{slash(r.nyuymd)}</td>
                      <td style={cell('center')}>{r.kokcd}</td>
                      <td style={cell('left')}>{r.kokkj}</td>
                      <td style={cell('center')}>{slash(r.keiymd)}</td>
                      <td style={cell('right')}>{comma(r.kingaku)}</td>
                      <td style={cell('right')}>{comma(r.nyukin)}</td>
                      <td style={cell('center')}>{r.nyuho}</td>
                      <td style={cell('center')}>{r.kouza}</td>
                      <td style={cell('center')}>{r.jyotai}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
          // 確定の一覧（現行 dgvKakutei：状態の欄は確定済が黄緑、確定取消が黄色）
          dgvKakutei: (
            <div className="kanri-grid" style={gridStyle}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {th('選択', 80)}
                    {th('状態', 100)}
                    {th('入金場所', 100)}
                    {th('顧客コード', 100)}
                    {th('顧客名', 500)}
                    {th('内訳名称', 200)}
                    {th('数量', 80)}
                    {th('単価', 80)}
                    {th('前日未確定', 100)}
                    {th('使用料', 80)}
                    {th('最終更新', 100)}
                    {th('登録年月日', 100)}
                    {th('その他使用料確定日', 150)}
                  </tr>
                </thead>
                <tbody>
                  {krows.map((r, i) => (
                    <tr key={r.id} style={{ height: 25 }} className={ksel === i ? 'selected' : undefined} onClick={() => setKsel(i)}>
                      {selBtn(() => setKsel(i))}
                      {/* 現行：選んだ行は Style.BackColor より選んだ色（青）が勝つ */}
                      <td style={cell('center', { background: ksel === i ? undefined : r.jyotai === '確定済' ? 'greenyellow' : r.jyotai === '確定取消' ? 'yellow' : undefined })}>{r.jyotai}</td>
                      <td style={cell('center')}>{r.basyo}</td>
                      <td style={cell('center')}>{r.kokcd}</td>
                      <td style={cell('left')}>{r.kokkj}</td>
                      <td style={cell('left')}>{r.bihnm}</td>
                      <td style={cell('right')}>{comma(r.suryo)}</td>
                      <td style={cell('right')}>{comma(r.tanka)}</td>
                      <td style={cell('center')}>{r.zenjitu}</td>
                      <td style={cell('right')}>{comma(r.siryo)}</td>
                      <td style={cell('center')}>{slash(r.rewymd)}</td>
                      <td style={cell('center')}>{slash(r.entymd)}</td>
                      <td style={cell('center')}>{slash(r.kakymd)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
        }}
      />
      <OutputSelectDialog
        show={outFor !== null}
        onClose={(mode) => {
          const f = outFor
          setOutFor(null)
          if (!mode) return
          if (f === 'ryosyu') void outRyosyu(mode)
          else void outCheck(mode)
        }}
      />
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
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
