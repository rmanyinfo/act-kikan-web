// No.23 請求情報の「請求分割」（現行 Act.Seikyu.SeikyuNyuryoku の FormSeikyuBunkatu）
//
// 現行のまま再現したもの：
//   ・分割元（分割1）情報：金額指定分割（種類ごとに分割額を入れる）と内訳指定分割（明細の行を選んで、数量・時間帯・金額を分ける）
//     どちらか一方（分割方法指定）。3割・7割・市負担は選べない。前に分割していれば同じ方法に固定
//   ・分割指定 → 分割先情報（分割先の明細）→ 請求情報（顧客）を入れて「分割確定/更新」→ 分割結果に1行足す。何回でも分けられる
//   ・分割番号を選んで「呼出」すると、その分割先の請求情報（顧客）を直せる
//   ・「登録」で分割の請求を書き込む（API 側で現行 FuncBunkatuDataRegist・FuncBunkatuDataWrite）
// Web版で変えたところ（確認事項 25）：
//   ・合計の計算で、調整減算額を足していた（符号を変えて表示した値をそのまま足していた）→ 引く
//   ・金額指定分割の合計の欄は入力できない（現行は入れられたが、入れてもすぐ計算し直される）
//   ・2回目の金額指定分割で「指定済金額計」が前の分だけずれていた → ずれないようにした
// 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import bunLayout from '../../layouts/no023_FormSeikyuBunkatu.json'
import kokLayout from '../../layouts/no023_FormKokyakuSyokai.json'
import No015KokyakuSyokai from '../Yoyaku/No015KokyakuSyokai'

const API = '/seikyu/no023'

/** 金額の列（現行 udtBunkatuResultFields・金額指定分割の列の順） */
const KIN = ['kijuns', 'chokas', 'syosis', 'syoencho', 'bihins', 'reis', 'cyusyar', 'sonots', 'ssryo', 'mchosgk', 'kchosgk', 'gokeis'] as const
type KinKey = (typeof KIN)[number]
const KIN_CAP = ['施設基準使用料', '施設延長使用料', '諸室基準使用料', '諸室延長使用料', '備品使用料', '冷暖房使用料', '駐車場使用料', '（その他）使用料', 'ｻﾎﾟｰﾄｻｰﾋﾞｽ料', '調整減算額', '調整加算額', '合計']
const KIN_W = [120, 120, 120, 120, 120, 120, 120, 120, 120, 100, 100, 150]
type Kin = Record<KinKey, number>

interface Meisai {
  recno: number
  siyou: string
  mei1: string
  mei2: string
  sise: string
  suryo: number
  a: number
  p: number
  n: number
  e: number
  tanka: number
  kin: number
  biko: string
  siyokbn: number
  dup: boolean
}
interface Info {
  gokei: Kin
  meisai: Meisai[]
  fixed: 'none' | 'kin' | 'uti' | null
}

/** 内訳指定分割の1行（現行 dgvBMuti の行。null は空の欄） */
interface UtiRow {
  base: Meisai
  m: { su: number | null; a: number | null; p: number | null; n: number | null; e: number | null; tanka: number | null; kin: number }
  mTag: { su: number; a: number; p: number; n: number; e: number; tanka: number; kin: number }
  mBiko: string
  b: { su: number | null; a: number | null; p: number | null; n: number | null; e: number | null; kin: number | null }
  bTag: { su: number; a: number; p: number; n: number; e: number; kin: number }
  bBiko: string
  color: 'moto' | 'select' | 'iti' | 'all' | 'caution'
  sitei: '0' | '1' | '2' | '9'
}

/** 分割先情報の1行（現行 udtBunSakiInfoFields） */
interface Saki {
  recno: number
  ymd: string
  sise: string
  mei1: string
  mei2: string
  sryo: number
  sryoa: number
  sryop: number
  sryon: number
  sryoe: number
  tanka: number
  siryo: number
  biko: string
  siyokbn: number
  sitei: number
  mbiko: string
}

interface Cust {
  kokcd: string
  kokpst: string
  addr1: string
  addr2: string
  addr3: string
  addr4: string
  kokkj: string
  kokkn: string
  rentel: string
}
const EMPTY_CUST: Cust = { kokcd: '', kokpst: '', addr1: '', addr2: '', addr3: '', addr4: '', kokkj: '', kokkn: '', rentel: '' }

/** 分割結果の1行（現行 udtBunkatuResultFields） */
interface Result extends Kin, Cust {
  title: string
  bunsei: number
  bunsyu: 'G' | 'O' | 'K' | 'U'
  seikyb: number
  nouki: number
  meisaino: number
  siyoym: number
  mei1: string
  mei2: string
  suryo: number
  suryoa: number
  suryop: number
  suryon: number
  suryoe: number
  tanka: number
  siryo: number
  biko: string
  sitei: number
  uti: Saki[]
}

export interface BunkatuHeader {
  seino: string
  yoyano: string
  kokcd: string
  seisyu: string
  seisyuNm: string
  siyobs: string
  siyobe: string
  moyonm: string
  kokkj: string
  seikyb: number
  nouki: number
}

const n0 = (v: number | null | undefined) => (v === null || v === undefined ? '' : v.toLocaleString('ja-JP'))
const toI = (s: string) => Number(s.replace(/[^0-9]/g, '')) || 0
const BG: Record<UtiRow['color'], string> = { moto: 'white', select: 'lime', iti: 'yellow', all: 'lightgray', caution: 'pink' }

/** 合計（現行 FuncBunkatuKeiCalc。調整減算額は表示が正の数なので引く：確認事項 25） */
function kei(r: Kin): Kin {
  const g = r.kijuns + r.chokas + r.syosis + r.syoencho + r.bihins + r.reis + r.cyusyar + r.sonots + r.ssryo - r.mchosgk + r.kchosgk
  return { ...r, gokeis: g }
}
const zeroKin = (): Kin => Object.fromEntries(KIN.map((k) => [k, 0])) as Kin

/** 内訳指定分割の行を作る（現行 FuncUnibunDataGridViewSet） */
function utiRows(ms: Meisai[]): UtiRow[] {
  return ms.map((x) => ({
    base: x,
    m: { su: x.suryo, a: x.a, p: x.p, n: x.n, e: x.e, tanka: x.tanka, kin: x.kin },
    mTag: { su: x.suryo, a: x.a, p: x.p, n: x.n, e: x.e, tanka: x.tanka, kin: x.kin },
    mBiko: x.biko,
    b: { su: null, a: null, p: null, n: null, e: null, kin: null },
    bTag: { su: 0, a: 0, p: 0, n: 0, e: 0, kin: 0 },
    bBiko: '',
    color: x.dup ? 'caution' : 'moto',
    sitei: '0',
  }))
}

interface Props {
  head: BunkatuHeader
  onClose: (ok: boolean) => void
}

export default function No023Bunkatu({ head, onClose }: Props) {
  const [info, setInfo] = useState<Info | null>(null)
  const [mode, setMode] = useState<'kin' | 'uti'>('kin')
  const [typeLock, setTypeLock] = useState(false)
  // 金額指定分割
  const [kMoto, setKMoto] = useState<Kin>(zeroKin())
  const [kTag, setKTag] = useState<Kin>(zeroKin())
  const [kBun, setKBun] = useState<Kin>(zeroKin())
  const [kEdit, setKEdit] = useState<{ k: KinKey; v: string; prev: number } | null>(null)
  const [kBunTag, setKBunTag] = useState(0)
  // 内訳指定分割
  const [uti, setUti] = useState<UtiRow[]>([])
  const [utiSel, setUtiSel] = useState(-1)
  // 分割指定
  const [cnt, setCnt] = useState(0)
  const [kinSum, setKinSum] = useState(0)
  const [siteiOk, setSiteiOk] = useState(true)
  const [clearOk, setClearOk] = useState(false)
  // 分割先・請求情報
  const [saki, setSaki] = useState<Saki[]>([])
  const [srcLock, setSrcLock] = useState(false)
  const [sgoukei, setSgoukei] = useState(0)
  const [cust, setCust] = useState<Cust>(EMPTY_CUST)
  const [sreturnOk, setSreturnOk] = useState(false)
  const [registOk, setRegistOk] = useState(false)
  const [bunnoItems, setBunnoItems] = useState<string[]>([])
  const [bunnoOk, setBunnoOk] = useState(false)
  const [bunno, setBunno] = useState('')
  const [bunnoEdit, setBunnoEdit] = useState<number | null>(null)
  // 分割結果
  const [results, setResults] = useState<Result[]>([])
  const [kokPick, setKokPick] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ title: string; message: string; then: () => void; defaultCancel?: boolean } | null>(null)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: '請求分割', message: String(e) }])
  const msg = (title: string, message: string) => setMessages([{ title, message }])

  // 開いたとき（現行 FormSeikyuBunkatu_Load）
  useEffect(() => {
    const q = new URLSearchParams({ seino: head.seino, seisyu: head.seisyu })
    apiGet<Info>(`${API}/bunkatu-info?${q.toString()}`)
      .then((r) => {
        setInfo(r)
        setKMoto(r.gokei)
        setKTag(r.gokei)
        setUti(utiRows(r.meisai))
        setResults([{ ...EMPTY_CUST, ...emptyResult(), ...r.gokei, title: '合計額', bunsyu: 'G', meisaino: -1 }])
        if (r.fixed === 'none') setTypeLock(true)
        else if (r.fixed) {
          setMode(r.fixed)
          setTypeLock(true)
        }
      })
      .catch(fail)
  }, [head.seino, head.seisyu])

  function emptyResult(): Omit<Result, keyof Cust | KinKey> {
    return { title: '', bunsei: 0, bunsyu: 'G', seikyb: 0, nouki: 0, meisaino: -1, siyoym: 0, mei1: '', mei2: '', suryo: 0, suryoa: 0, suryop: 0, suryon: 0, suryoe: 0, tanka: 0, siryo: 0, biko: '', sitei: 0, uti: [] }
  }

  // ── 金額指定分割（現行 dgvBMkin_CellEndEdit）
  const kinEnd = (k: KinKey, v: string, prev: number) => {
    setTypeLock(true) // 現行：分割額を入れたら分割方法は変えられない
    const src = kTag[k]
    const dst = toI(v)
    if (src < dst) {
      msg('内訳指定分割', '入力した値が分割元の値を超えます。')
      setKBun((x) => ({ ...x, [k]: prev }))
      return
    }
    const moto = { ...kMoto, [k]: src - dst }
    const bun = { ...kBun, [k]: dst }
    const sumM = KIN.slice(0, 11).reduce((s, c) => s + moto[c], 0)
    const sumB = KIN.slice(0, 11).reduce((s, c) => s + bun[c], 0)
    moto.gokeis = sumM
    bun.gokeis = sumB
    setKMoto(moto)
    setKBun(bun)
    // 現行 FuncBunkinSiteiSet：分割済数は 2、指定済金額計に増えた分を足す
    setCnt(2)
    const total = kinSum + (sumB - kBunTag)
    setKinSum(total)
    setKBunTag(total)
    // 現行 2017.08.07：元金額が 0 円になるなら分割指定できない
    if (sumM === 0) {
      msg('金額指定分割', '元金額がゼロになるので指定できません。')
      setSiteiOk(false)
    } else setSiteiOk(true)
  }

  // ── 内訳指定分割
  const setRow = (i: number, f: (r: UtiRow) => UtiRow) => setUti((xs) => xs.map((r, j) => (j === i ? f(r) : r)))

  /** 現行 FuncGridRowSet(False)：選ぶ前に戻す */
  const unselect = (r: UtiRow): UtiRow => ({
    ...r,
    m: { ...r.mTag },
    b: { su: null, a: null, p: null, n: null, e: null, kin: null },
    color: r.base.dup ? 'caution' : 'moto',
  })

  /** № をクリック（現行 dgvBMuti_CellMouseClick の №） */
  const clickNo = (i: number) => {
    if (mode !== 'uti' || srcLock) return
    const r = uti[i]
    if (r.color === 'select') {
      setRow(i, unselect)
      setUtiSel(-1)
    } else if ((r.color === 'moto' || r.color === 'caution') && utiSel === -1) {
      setTypeLock(true)
      setRow(i, (x) => ({
        ...x,
        color: 'select',
        b: { su: x.m.su, a: x.m.a, p: x.m.p, n: x.m.n, e: x.m.e, kin: x.m.kin },
        bTag: { su: x.m.su ?? 0, a: x.m.a ?? 0, p: x.m.p ?? 0, n: x.m.n ?? 0, e: x.m.e ?? 0, kin: x.m.kin },
        m: { ...x.m, su: 0, a: 0, p: 0, n: 0, e: 0, kin: 0 },
        bBiko: x.mBiko,
      }))
      setUtiSel(i)
    }
  }

  /** 分割する欄を入れ終えたとき（現行 dgvBMuti_CellEndEdit） */
  const utiEnd = (i: number, col: 'su' | 'a' | 'p' | 'n' | 'e' | 'kin', val: number) => {
    const r = uti[i]
    const org = r.base
    const mtn = r.m.tanka ?? 0
    if (col === 'a' || col === 'p' || col === 'n' || col === 'e') {
      const b = { ...r.b, [col]: val }
      const bam = b.a ?? 0, bpm = b.p ?? 0, bni = b.n ?? 0, ben = b.e ?? 0
      const sg = bam + bpm + bni + ben
      const sa = r.mTag.su - sg
      if (sa >= 0 && org.a >= bam && org.p >= bpm && org.n >= bni && org.e >= ben) {
        const w = { a: org.a - bam, p: org.p - bpm, n: org.n - bni, e: org.e - ben }
        setRow(i, (x) => ({
          ...x,
          b: { ...b, su: sg, kin: sg * mtn },
          m: { ...x.m, ...w, su: w.a + w.p + w.n + w.e, kin: sa * mtn },
        }))
      } else {
        msg('内訳指定分割', '入力した値が分割元の値を超えます。')
        // 現行 20201119：入れる前の値に戻す
        const w = { a: org.a - (r.m.a ?? 0), p: org.p - (r.m.p ?? 0), n: org.n - (r.m.n ?? 0), e: org.e - (r.m.e ?? 0) }
        setRow(i, (x) => ({ ...x, b: { ...x.b, ...w, su: w.a + w.p + w.n + w.e } }))
      }
    } else if (col === 'kin') {
      const sa = r.mTag.kin - val
      if (sa >= 0) {
        setRow(i, (x) => ({
          ...x,
          m: { su: null, a: null, p: null, n: null, e: null, tanka: null, kin: sa },
          b: { su: null, a: null, p: null, n: null, e: null, kin: val },
        }))
      } else {
        msg('内訳指定分割', '入力した値が分割元の値を超えます。')
        setRow(i, (x) => ({ ...x, b: { ...x.b, kin: x.bTag.kin } }))
      }
    } else {
      const sa = r.mTag.su - val
      if (sa >= 0) {
        setRow(i, (x) => ({
          ...x,
          m: { ...x.m, su: sa, a: null, p: null, n: null, e: null, kin: sa * mtn },
          b: { su: val, a: null, p: null, n: null, e: null, kin: val * mtn },
        }))
      } else {
        msg('内訳指定分割', '入力した値が分割元の値を超えます。')
        const wsu = org.suryo - (r.m.su ?? 0)
        setRow(i, (x) => ({ ...x, m: { ...x.m, a: null, p: null, n: null, e: null }, b: { su: wsu, a: null, p: null, n: null, e: null, kin: wsu * mtn } }))
      }
    }
  }

  /** 指定ボタン（現行 dgvBMuti_CellMouseClick の指定） */
  const clickSitei = (i: number) => {
    const r = uti[i]
    if (r.color !== 'select' || mode !== 'uti' || srcLock) return
    const go = () => {
      const sitei: UtiRow['sitei'] = (r.m.su ?? 0) > 0 ? '1' : r.m.kin > 0 ? '2' : '9'
      setRow(i, (x) => ({ ...x, sitei, color: sitei === '9' ? 'all' : 'iti' }))
      setCnt((c) => (c === 0 ? 2 : c + 1))
      setKinSum((s) => s + (r.b.kin ?? 0))
      setUtiSel(-1)
      setClearOk(true)
    }
    const all0 = [r.b.su, r.b.a, r.b.p, r.b.n, r.b.e, r.b.kin].every((v) => (v ?? 0) <= 0)
    if (all0) setConfirm({ title: '内訳指定分割', message: '分割指定が0です。', then: go, defaultCancel: true })
    else go()
  }

  // ── 分割指定のボタン
  const bmClear = () =>
    setConfirm({
      title: '請求分割',
      message: '入力した内容はクリアされます。',
      then: () => {
        // 現行 FuncKinbunClear
        setKMoto(kTag)
        setKBun(zeroKin())
        setKBunTag(0)
        setUti((xs) => xs.map((r) => ({ ...(r.color === 'iti' || r.color === 'all' || r.color === 'select' ? unselect(r) : r), sitei: '0' })))
        setCnt(0)
        setKinSum(0)
        setUtiSel(-1)
        setClearOk(false)
      },
    })

  const bmSitei = () => {
    if (kinSum <= 0) return msg('分割請求', '指定分割されておりません。')
    setConfirm({
      title: '分割請求',
      message: '分割内容の指定を終了します。引き続き分割請求書の請求情報を登録して下さい。',
      then: () => {
        const rows = utiSel >= 0 ? uti.map((r, j) => (j === utiSel ? unselect(r) : r)) : uti
        if (utiSel >= 0) {
          setUti(rows)
          setUtiSel(-1)
        }
        setSreturnOk(true)
        setSgoukei(kinSum)
        // 現行 FuncBunSakiContentsSet
        const list: Saki[] = rows
          .filter((r) => r.sitei !== '0')
          .map((r) => ({
            recno: r.base.recno, ymd: r.base.siyou, sise: r.base.sise, mei1: r.base.mei1, mei2: r.base.mei2,
            sryo: r.b.su ?? 0, sryoa: r.b.a ?? 0, sryop: r.b.p ?? 0, sryon: r.b.n ?? 0, sryoe: r.b.e ?? 0,
            tanka: r.m.tanka ?? 0, siryo: r.b.kin ?? 0, biko: r.bBiko.trim(), siyokbn: r.base.siyokbn, sitei: Number(r.sitei), mbiko: r.mBiko.trim(),
          }))
        if (list.length > 0) setSaki(list)
        setSrcLock(true)
        setBunno('')
        setBunnoOk(false)
      },
    })
  }

  const sReturn = () => {
    if (bunnoEdit === null) {
      if (sgoukei <= 0) return
      setConfirm({
        title: '分割請求',
        message: '入力した内容は全てクリアされます。',
        then: () => {
          setSaki([])
          setSgoukei(0)
          setSrcLock(false)
          setSreturnOk(false)
          if (bunnoItems.length > 0) setBunnoOk(true)
        },
      })
    } else {
      setSaki([])
      setCust(EMPTY_CUST)
      setSgoukei(0)
      setBunno('')
      setSreturnOk(false)
      setSrcLock(false)
      setBunnoEdit(null)
    }
  }

  /** 分割確定/更新（現行 btnSupdate_Click） */
  const sUpdate = () => {
    if (bunnoEdit !== null) {
      // 呼び出した分割の請求情報（顧客）を直す
      setResults((rs) => rs.map((r, j) => (j === bunnoEdit ? { ...r, ...cust } : r)))
      setCust(EMPTY_CUST)
      setSgoukei(0)
      setBunno('')
      setSreturnOk(false)
      setSrcLock(false)
      setBunnoEdit(null)
      setSaki([])
      return msg('請求情報更新', '請求情報を更新しました。')
    }
    if (sgoukei <= 0) return msg('分割請求', '分割指定されておりません。')
    if (cust.kokcd.trim() === '') return msg('分割請求', '顧客コードが入力されておりません。')
    if (cust.kokkj.trim() === '') return msg('分割請求', '顧客情報が設定されておりません。')
    setConfirm({ title: '分割請求', message: '分割内容を確定します。確定後の変更はできません。', then: kakutei })
  }

  /** 現行 FuncBunResultAdd → FuncBunResultSet → FuncBunkatuKakuteiAfter */
  const kakutei = () => {
    const rs = [...results]
    let moto: Result
    if (rs.length <= 1) {
      moto = { ...rs[0], title: '分割1', bunsyu: 'O', kokcd: cust.kokcd, meisaino: -1 }
      rs.push(moto)
    } else moto = { ...rs[1] }
    const common = { ...cust, seikyb: head.seikyb, nouki: head.nouki }
    // 金額指定分割
    if (kBun.gokeis > 0) {
      let k: Result = { ...EMPTY_CUST, ...emptyResult(), ...zeroKin(), title: `分割${rs.length}`, bunsyu: 'K', ...common, meisaino: -1 }
      for (const c of KIN.slice(0, 11)) {
        k = { ...k, [c]: k[c] + kBun[c] }
        moto = { ...moto, [c]: moto[c] - kBun[c] }
      }
      moto.bunsei += kBun.gokeis
      moto = { ...moto, ...kei(moto) }
      k = { ...k, ...kei(k) }
      rs.push(k)
      rs[1] = moto
    }
    // 内訳指定分割（分割先の行をまとめて1つの分割にする）
    if (saki.length > 0) {
      const COL: Record<number, KinKey> = { 0: 'kijuns', 1: 'chokas', 2: 'syosis', 3: 'syoencho', 4: 'bihins', 5: 'reis', 6: 'cyusyar', 7: 'sonots', 8: 'ssryo', 9: 'mchosgk', 10: 'kchosgk' }
      let u: Result = { ...EMPTY_CUST, ...emptyResult(), ...zeroKin(), title: `分割${rs.length}`, bunsyu: 'U', ...common }
      for (const s of saki) {
        const c = COL[s.siyokbn]
        if (c) {
          u = { ...u, [c]: u[c] + s.siryo }
          moto = { ...moto, [c]: moto[c] - s.siryo }
          moto.bunsei += s.siryo
        }
        const ymd = s.ymd.replace(/\//g, '')
        u = {
          ...u, meisaino: s.recno, siyoym: Number(ymd) || 0, mei1: s.mei1, mei2: s.mei2, suryo: s.sryo, suryoa: s.sryoa, suryop: s.sryop,
          suryon: s.sryon, suryoe: s.sryoe, tanka: s.tanka, siryo: s.siryo, biko: s.biko, sitei: s.sitei,
        }
        moto = { ...moto, ...kei(moto) }
        u = { ...u, ...kei(u) }
        rs[1] = moto
      }
      u.uti = saki.map((s) => ({ ...s, ymd: s.ymd.replace(/\//g, '') || '0' }))
      rs.push(u)
    }
    setResults(rs)

    // 分割確定の後処理：分割1 を新しい分割元にする
    const m1 = rs[1]
    const g: Kin = Object.fromEntries(KIN.map((c) => [c, m1[c]])) as Kin
    setKMoto(g)
    setKTag(g)
    setKBun(zeroKin())
    setKBunTag(0)
    // 現行 FuncSeikyuMeisaiUpdate：分けた明細を減らす（金額 0 の行は消す）
    const next: Meisai[] = []
    for (const r of uti) {
      if (r.sitei === '9') continue
      if (r.sitei === '1') next.push({ ...r.base, suryo: r.m.su ?? 0, a: r.m.a ?? 0, p: r.m.p ?? 0, n: r.m.n ?? 0, e: r.m.e ?? 0, kin: r.m.kin, biko: r.mBiko })
      else if (r.sitei === '2') next.push({ ...r.base, suryo: 0, a: 0, p: 0, n: 0, e: 0, tanka: 0, kin: r.m.kin, biko: r.mBiko })
      else next.push(r.base)
    }
    setUti(utiRows(next))
    setUtiSel(-1)
    setCnt(0)
    setKinSum(0)
    setSaki([])
    setCust(EMPTY_CUST)
    setSgoukei(0)
    setSrcLock(false)
    setSreturnOk(false)
    setRegistOk(true)
    setClearOk(false)
    if (rs.length > 2) setBunnoItems(rs.slice(2).map((_, j) => `分割${j + 2}`))
  }

  /** 呼出（現行 btnBSbunno_Click） */
  const callBunno = () => {
    const row = results.findIndex((r) => r.title === bunno)
    if (row < 0) return
    const r = results[row]
    setSaki(r.uti.map((s) => ({ ...s, ymd: s.ymd.length === 8 ? `${s.ymd.slice(0, 4)}/${s.ymd.slice(4, 6)}/${s.ymd.slice(6, 8)}` : s.ymd, siyokbn: -1 })))
    setCust({ kokcd: r.kokcd, kokpst: r.kokpst, addr1: r.addr1, addr2: r.addr2, addr3: r.addr3, addr4: r.addr4, kokkj: r.kokkj, kokkn: r.kokkn, rentel: r.rentel })
    setSrcLock(true)
    setSreturnOk(true)
    setBunnoEdit(row)
  }

  /** 顧客情報の表示（現行 KokyakuInfoDisp） */
  const kokyakuDisp = async (kokcd: string) => {
    try {
      const k = await apiGet<Partial<Cust> & { found: boolean }>(`${API}/bunkatu-kokyaku?kokcd=${encodeURIComponent(kokcd)}`)
      setCust((c) => ({
        ...c, kokcd, kokpst: k.kokpst ?? '', addr1: k.addr1 ?? '', addr2: k.addr2 ?? '', addr3: k.addr3 ?? '', addr4: k.addr4 ?? '',
        kokkj: k.kokkj ?? '', kokkn: k.kokkn ?? '', rentel: k.rentel ?? '',
      }))
    } catch (e) {
      fail(e)
    }
  }

  /** 登録（現行 btnRegist_Click） */
  const regist = () =>
    setConfirm({
      title: '分割請求',
      message: '分割請求登録を行います。登録後の変更はできません。',
      then: async () => {
        if (busy) return
        setBusy(true)
        try {
          await apiSend('POST', `${API}/bunkatu`, {
            seino: head.seino,
            seisyuNm: head.seisyuNm,
            results: results.map((r) => ({
              bunsyu: r.bunsyu, ...Object.fromEntries(KIN.map((c) => [c, r[c]])), bunsei: r.bunsei,
              kokcd: r.kokcd, kokpst: r.kokpst, addr1: r.addr1, addr2: r.addr2, addr3: r.addr3, addr4: r.addr4, kokkj: r.kokkj, kokkn: r.kokkn, rentel: r.rentel,
              seikyb: r.seikyb, nouki: r.nouki,
              uti: r.uti.map((s) => ({ recno: s.recno, sitei: String(s.sitei), sryo: s.sryo, sryoa: s.sryoa, sryop: s.sryop, sryon: s.sryon, sryoe: s.sryoe, tanka: s.tanka, siryo: s.siryo, biko: s.biko, mbiko: s.mbiko })),
            })),
          })
          setMessages([{ title: '分割請求', message: '分割請求登録を正常に行いました。' }])
          setDone(true)
        } catch (e) {
          fail(e)
        } finally {
          setBusy(false)
        }
      },
    })
  const [done, setDone] = useState(false)

  const cancel = () =>
    setConfirm({ title: '請求分割', message: '登録を中止し料金情報に戻ります。\r\n\r\n編集中の内容は全てクリアされますが、よろしいですか？', then: () => onClose(false) })

  // ── 画面
  const numCell = (v: number | null, opts?: { color?: string; right?: boolean }) => <td style={{ textAlign: opts?.right === false ? 'left' : 'right', color: opts?.color }}>{n0(v)}</td>
  const numInput = (value: number | null, onDone: (v: number) => void, disabled = false) => (
    <NumInput value={value} onDone={onDone} disabled={disabled} />
  )

  const field = (c: DCtl): FieldBind | undefined => {
    const T: Record<string, string> = {
      txtYoyano: head.yoyano, txtKokcd: head.kokcd, txtSeisyu: head.seisyuNm, txtSiyobS: head.siyobs, txtSiyobE: head.siyobe,
      txtMoyonm: head.moyonm, txtKokkj: head.kokkj, txtSeikyb: String(head.seikyb), txtNouki: String(head.nouki),
      txtBMcnt: n0(cnt), txtBMkin: n0(kinSum), txtSgoukei: n0(sgoukei),
    }
    if (c.n in T) return { value: T[c.n], readOnly: true, align: c.n === 'txtBMcnt' || c.n === 'txtBMkin' || c.n === 'txtSgoukei' ? 'right' : undefined }
    switch (c.n) {
      case 'rdbKin':
        return { checked: mode === 'kin', onCheck: () => setMode('kin'), disabled: typeLock }
      case 'rdbUti':
        return { checked: mode === 'uti', onCheck: () => setMode('uti'), disabled: typeLock }
      case 'txtSkokcd':
        return {
          value: cust.kokcd, maxLength: 6, inputMode: 'numeric',
          onChange: (v) => setCust((x) => ({ ...x, kokcd: v.replace(/[^0-9]/g, '') })),
          onBlur: () => cust.kokcd.trim() !== '' && void kokyakuDisp(cust.kokcd),
        }
      case 'cmbBSbunno':
        return { value: bunno, onChange: setBunno, items: bunnoItems.map((x) => ({ value: x, label: x })), disabled: !bunnoOk || srcLock }
    }
    const C: Record<string, keyof Cust> = { txtSkokpst: 'kokpst', txtSaddr1: 'addr1', txtSaddr2: 'addr2', txtSaddr3: 'addr3', txtSaddr4: 'addr4', txtSkokkj: 'kokkj', txtSkokkn: 'kokkn', txtSrentel: 'rentel' }
    if (c.n in C) return { value: cust[C[c.n]], readOnly: true }
    return undefined
  }
  const disabled = (n: string) => {
    switch (n) {
      case 'btnBMsitei':
        return srcLock || !siteiOk
      case 'btnBMclear':
        return srcLock || !clearOk
      case 'btnSreturn':
        return !sreturnOk
      case 'btnRegist':
        return !registOk || busy
      case 'btnBSbunno':
        return !bunnoOk || srcLock
    }
    return false
  }
  const onButton = (n: string) => {
    switch (n) {
      case 'btnCancel':
        return cancel()
      case 'btnBMclear':
        return bmClear()
      case 'btnBMsitei':
        return bmSitei()
      case 'btnSreturn':
        return sReturn()
      case 'btnSupdate':
        return sUpdate()
      case 'btnRegist':
        return regist()
      case 'btnKokyakuKensaku':
        return setKokPick(true)
      case 'btnBSbunno':
        return callBunno()
    }
  }

  const kinDisabled = mode !== 'kin' || srcLock
  const utiDisabled = mode !== 'uti' || srcLock
  const th = (h: string, w: number) => (
    <th key={h + w} style={{ width: w, cursor: 'default' }}>
      {h}
    </th>
  )

  return (
    <>
      <DesignerForm
        layout={bunLayout as DLayout}
        field={field}
        disabled={disabled}
        // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行 grpBunSrcInfo・grpBuntype の Enabled（btnBMsitei_Click・FuncYoyaInfoDisp）。枠の中の文字も灰色
        off={(n) => (n === 'grpBunSrcInfo' ? srcLock : n === 'grpBuntype' ? typeLock : false)}
        onButton={onButton}
        render={{
          DataGridView5: null,
          dgvBMkin: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%', opacity: kinDisabled ? 0.7 : 1 }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {th('種類', 70)}
                    {KIN_CAP.map((h, i) => th(h, KIN_W[i]))}
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <th style={{ cursor: 'default' }}>元金額</th>
                    {KIN.map((k) => (
                      <td key={k} style={{ textAlign: 'right', background: 'lightgray' }}>
                        {n0(kMoto[k])}
                      </td>
                    ))}
                  </tr>
                  <tr>
                    <th style={{ cursor: 'default' }}>分割額</th>
                    {KIN.map((k) =>
                      // 現行：調整減算額・調整加算額は入れられない（合計は Web版も入れられない）
                      kinDisabled || k === 'mchosgk' || k === 'kchosgk' || k === 'gokeis' ? (
                        <td key={k} style={{ textAlign: 'right' }}>
                          {n0(kBun[k])}
                        </td>
                      ) : (
                        <td key={k} style={{ padding: 0 }}>
                          <input
                            className="win-input"
                            style={{ width: '100%', border: 0, textAlign: 'right' }}
                            inputMode="numeric"
                            value={kEdit?.k === k ? kEdit.v : n0(kBun[k])}
                            onFocus={() => setKEdit({ k, v: String(kBun[k]), prev: kBun[k] })}
                            onChange={(ev) => setKEdit({ k, v: ev.target.value.replace(/[^0-9]/g, ''), prev: kEdit?.prev ?? kBun[k] })}
                            onBlur={() => {
                              const e = kEdit
                              setKEdit(null)
                              if (e && e.k === k) kinEnd(k, e.v, e.prev)
                            }}
                            onKeyDown={(ev) => ev.key === 'Enter' && (ev.target as HTMLInputElement).blur()}
                          />
                        </td>
                      ),
                    )}
                  </tr>
                </tbody>
              </table>
            </div>
          ),
          dgvBMuti: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%', opacity: utiDisabled ? 0.7 : 1 }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {(
                      [['№', 50], ['利用日', 110], ['ご利用施設・ご利用備品等', 200], ['数量', 70], ['A', 50], ['P', 50], ['N', 50], ['延', 50], ['単価', 90], ['金額', 100], ['備考', 180],
                        ['分割数量', 80], ['A', 50], ['P', 50], ['N', 50], ['延', 50], ['分割金額', 100], ['分割備考', 180], [' ', 60]] as const
                    ).map(([h, w], i) => (
                      <th key={i} style={{ width: w, cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {uti.map((r, i) => {
                    const sel = r.color === 'select' && !utiDisabled
                    const bg = r.color === 'caution' || r.color === 'select' || r.color === 'iti' || r.color === 'all' ? BG[r.color] : undefined
                    const saki2 = r.color === 'moto' ? 'beige' : bg
                    const inp = (key: 'su' | 'a' | 'p' | 'n' | 'e' | 'kin') =>
                      sel && r.b[key] !== null ? <td style={{ padding: 0, background: bg }}>{numInput(r.b[key], (v) => utiEnd(i, key, v))}</td> : numCell(r.b[key])
                    return (
                      <tr key={r.base.recno} style={{ background: bg }}>
                        <td style={{ textAlign: 'right', cursor: utiDisabled ? 'default' : 'pointer', textDecoration: utiDisabled ? undefined : 'underline' }} onClick={() => clickNo(i)}>
                          {r.base.recno}
                        </td>
                        <td style={{ textAlign: 'center' }}>{r.base.siyou}</td>
                        <td>{r.base.sise}</td>
                        {numCell(r.m.su)}
                        {numCell(r.m.a)}
                        {numCell(r.m.p)}
                        {numCell(r.m.n)}
                        {numCell(r.m.e)}
                        {numCell(r.m.tanka)}
                        {numCell(r.m.kin)}
                        {sel ? (
                          <td style={{ padding: 0 }}>
                            <input className="win-input" style={{ width: '100%', border: 0 }} value={r.mBiko} onChange={(ev) => setRow(i, (x) => ({ ...x, mBiko: ev.target.value }))} />
                          </td>
                        ) : (
                          <td style={{ background: saki2 }}>{r.mBiko}</td>
                        )}
                        {inp('su')}
                        {inp('a')}
                        {inp('p')}
                        {inp('n')}
                        {inp('e')}
                        {inp('kin')}
                        {sel ? (
                          <td style={{ padding: 0 }}>
                            <input className="win-input" style={{ width: '100%', border: 0 }} value={r.bBiko} onChange={(ev) => setRow(i, (x) => ({ ...x, bBiko: ev.target.value }))} />
                          </td>
                        ) : (
                          <td style={{ background: saki2 }}>{r.color === 'moto' || r.color === 'caution' ? '' : r.bBiko}</td>
                        )}
                        <td style={{ padding: 1, textAlign: 'center' }}>
                          <button type="button" className="win-btn" style={{ fontSize: 12, padding: '0 8px' }} disabled={!sel} onClick={() => clickSitei(i)}>
                            指定
                          </button>
                        </td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          ),
          dgvBSlist: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {(
                      [['№', 50], ['利用日', 110], ['ご利用施設・ご利用備品等', 200], ['数量', 70], ['A', 50], ['P', 50], ['N', 50], ['延', 50], ['単価', 90], ['金額', 100], ['備考', 200],
                        ['使用区分', 70], ['指定', 60], ['元備考', 150]] as const
                    ).map(([h, w], i) => (
                      <th key={i} style={{ width: w, cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {saki.map((s, i) => (
                    <tr key={i}>
                      {numCell(s.recno)}
                      <td style={{ textAlign: 'center' }}>{s.ymd}</td>
                      <td>{s.sise}</td>
                      {numCell(s.sryo)}
                      {numCell(s.sryoa)}
                      {numCell(s.sryop)}
                      {numCell(s.sryon)}
                      {numCell(s.sryoe)}
                      {numCell(s.tanka)}
                      {numCell(s.siryo)}
                      <td>{s.biko}</td>
                      <td style={{ textAlign: 'center' }}>{s.siyokbn}</td>
                      <td style={{ textAlign: 'center' }}>{s.sitei}</td>
                      <td>{s.mbiko}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
          dgvBRlist: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {th('', 70)}
                    {KIN_CAP.map((h, i) => th(h, KIN_W[i]))}
                    {(
                      [['今回分割先請求額', 140], ['分割種別', 70], ['顧客コード', 90], ['郵便番号', 90], ['都道府県', 90], ['市区町村', 110], ['町村番地', 160], ['方書', 160],
                        ['請求者名', 200], ['請求者名カナ', 200], ['連絡者電話番号', 120], ['請求日', 90], ['納期', 90], ['明細№', 60], ['利用日', 90], ['名称1', 150], ['名称2', 150],
                        ['数量', 50], ['A', 50], ['P', 50], ['N', 50], ['延', 50], ['単価', 90], ['金額', 100], ['備考', 200], ['指定', 50]] as const
                    ).map(([h, w], i) => (
                      <th key={`x${i}`} style={{ width: w, cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {results.map((r) => (
                    <tr key={r.title}>
                      <th style={{ cursor: 'default' }}>{r.title}</th>
                      {KIN.map((k) => (
                        <td key={k} style={{ textAlign: 'right' }}>
                          {n0(r[k])}
                        </td>
                      ))}
                      {numCell(r.bunsei)}
                      <td style={{ textAlign: 'center' }}>{r.bunsyu}</td>
                      {/* 現行 2017.08.02：分割1 の顧客コードは見えないようにする */}
                      <td style={{ textAlign: 'center', color: r.title === '分割1' ? 'white' : undefined }}>{r.kokcd}</td>
                      <td style={{ textAlign: 'center' }}>{r.kokpst}</td>
                      <td>{r.addr1}</td>
                      <td>{r.addr2}</td>
                      <td>{r.addr3}</td>
                      <td>{r.addr4}</td>
                      <td>{r.kokkj}</td>
                      <td>{r.kokkn}</td>
                      <td>{r.rentel}</td>
                      <td style={{ textAlign: 'center' }}>{r.seikyb || ''}</td>
                      <td style={{ textAlign: 'center' }}>{r.nouki || ''}</td>
                      <td style={{ textAlign: 'center' }}>{r.meisaino}</td>
                      <td style={{ textAlign: 'center' }}>{r.siyoym || ''}</td>
                      <td>{r.mei1}</td>
                      <td>{r.mei2}</td>
                      {numCell(r.suryo)}
                      {numCell(r.suryoa)}
                      {numCell(r.suryop)}
                      {numCell(r.suryon)}
                      {numCell(r.suryoe)}
                      {numCell(r.tanka)}
                      {numCell(r.siryo)}
                      <td>{r.biko}</td>
                      <td style={{ textAlign: 'center' }}>{r.sitei}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
        }}
        text={(c) => (c.n === 'lblMode' ? '登録' : undefined)}
      />
      {!info && <div style={{ position: 'absolute', top: 8, left: 200 }}>読み込み中…</div>}

      {/* 顧客照会（現行 Act.Seikyu の FormKokyakuSyokai。No.15 と同じ検索。「分割請求登録」で選ぶ） */}
      <WinDialog show={kokPick} layout={kokLayout as DLayout} onHide={() => setKokPick(false)}>
        {kokPick && (
          <No015KokyakuSyokai
            onClose={() => setKokPick(false)}
            pick={{
              layout: kokLayout as DLayout,
              onPick: (cd) => {
                setKokPick(false)
                setCust((x) => ({ ...x, kokcd: cd }))
                void kokyakuDisp(cd)
              },
            }}
          />
        )}
      </WinDialog>

      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        defaultCancel={confirm?.defaultCancel}
        onClose={(yes) => {
          const then = confirm?.then
          setConfirm(null)
          if (yes && then) void then()
        }}
      />
      <MessageDialog
        messages={messages}
        onClose={(rest) => {
          setMessages(rest)
          if (rest.length === 0 && done) onClose(true)
        }}
      />
    </>
  )
}

/** 数字だけの入力欄。離れたとき（Enter でも）に値を渡す（現行：CellEndEdit） */
function NumInput({ value, onDone, disabled }: { value: number | null; onDone: (v: number) => void; disabled?: boolean }) {
  const [v, setV] = useState<string | null>(null)
  return (
    <input
      className="win-input"
      style={{ width: '100%', border: 0, textAlign: 'right' }}
      inputMode="numeric"
      disabled={disabled}
      value={v ?? (value === null ? '' : String(value))}
      onFocus={() => setV(value === null ? '' : String(value))}
      onChange={(ev) => setV(ev.target.value.replace(/[^0-9]/g, ''))}
      onBlur={() => {
        const x = v
        setV(null)
        if (x !== null && x !== (value === null ? '' : String(value))) onDone(Number(x) || 0)
      }}
      onKeyDown={(ev) => ev.key === 'Enter' && (ev.target as HTMLInputElement).blur()}
    />
  )
}
