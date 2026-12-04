// No.83 備品マスタ メンテナンス（現行 マスターメンテナンス/bihinKtMst の frmMain。システム管理メニュー「備品マスタ」）
//
// 現行のまま再現したもの：
//   ・検索：使用場所・備品区分・備品名称・現行単価・コード・貸出／管理／全部（大分類 88～90 は出さない）→ 分類および名称の一覧（最後の行「＊」）
//   ・一覧の「選 択」→ 備品名称・カナ（「更新」で m_code を更新）と、管理情報（規格№・規格名・保管施設・保管部屋・使用施設）の一覧
//   ・一覧の「＊」→「備品分類/名称新規登録」。反映すると一覧に行が増える（所有種別 1）
//   ・管理情報の「選 択」→ 管理情報と運用情報を出す。「＊」→ 管理情報を空にして「追加」
//   ・管理情報の「追加」「更新」、運用情報の入力は画面の中だけ（その行に「追加」「更新」の印を付ける）。「登録/更新」でまとめて書く
//   ・「削除」：選んだ管理情報（とセット内訳）を消す。「セット編集」：大分類 00 の備品のセット内訳
//   ・「一覧表Excel」：検索と同じ条件（貸出／管理・現行単価は使わない）でテンプレートに出す
// 現行と違うところ：
//   ・登録/更新に失敗したとき、現行は「…行いました。」と出ていたのを「…エラーにより行えませんでした。」にした（確認事項 12）
//   ・更新の適用開始日は、現行は画面に出ている日付を全部の行に書いていたのを、行ごとの値にした（確認事項 14）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no083.json'
import { downloadFile } from '../Common/download'
import No083BunruiDialog, { type Code } from './No083BunruiDialog'
import No083UchiwakeDialog, { type SetKey } from './No083UchiwakeDialog'

const TITLE = '備品マスタ メンテナンス'
const FORM_TEXT = '備品共通マスタ メンテ' // 現行 Me.Text（入力チェックのタイトル）
const API = '/master/no083'
const N = [1, 2, 3, 4] as const

type Codes = { syosyb: Code[]; daibun: Code[]; daichu: Code[]; bihsyb: Code[]; bihkbn: Code[]; tani: Code[]; shisetu: { cd: string; nm: string }[] }
type Rec = Record<string, string | number>
type Group = { syosyb: number; daibun: string; chubun: string; syobun: string; recs: Rec[] }
type Kanri = {
  shown: boolean
  kikacd: string
  kikacdRO: boolean
  kikanm: string
  kikanmRO: boolean
  hsiscd: string
  hsiscdEn: boolean
  heyaList: { cd: string; nm: string }[]
  hheycd: string
  hheycdEn: boolean
  ssicd1: string
  ssicd1En: boolean
  addEn: boolean
  updEn: boolean
  grpEn: boolean
}
type Unyo = Record<string, string>

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const ymd = (s: string) => parseInt(s.replace(/-/g, ''), 10) || 0
const toDate = (n: number) => {
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const DT: Record<number, string> = { 2: '2199-12-29', 3: '2199-12-30', 4: '2199-12-31' }
// 現行 clsCommon.OtoI（先頭の数字。「,」は除く・「/」も除く）
const otoI = (v: unknown) => {
  const s = String(v ?? '')
  const t = (s.includes(',') ? s.replace(/,/g, '') : s.replace(/\//g, '')).replace(/^[ \t]+/, '')
  const m = /^[+-]?\d+/.exec(t)
  return m ? parseInt(m[0], 10) : 0
}
const kanriInit = (): Kanri => ({
  shown: false, kikacd: '', kikacdRO: true, kikanm: '', kikanmRO: true, hsiscd: '', hsiscdEn: false, heyaList: [], hheycd: '', hheycdEn: false,
  ssicd1: '', ssicd1En: false, addEn: false, updEn: false, grpEn: false,
})
// 現行 unyoInfoClear：空にして入力不可（日付は今日）
const unyoInit = (): Unyo => ({
  zaiko: '', bihkbn: '', kaskbn: '', tanicd: '', siyou1: '', siyou2: '', siyou3: '', siyou4: '',
  tekib1: today(), tekib2: today(), tekib3: today(), tekib4: today(), bihfki: '', huzoku: '', entymd: today(), rewymd: today(),
})
const KEY = ['syosyb', 'daibun', 'chubun', 'syobun', 'kikacd', 'hsiscd', 'hheycd']

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No083Bihin({ onClose }: Props) {
  const [codes, setCodes] = useState<Codes>({ syosyb: [], daibun: [], daichu: [], bihsyb: [], bihkbn: [], tani: [], shisetu: [] })
  // 検索
  const [ssicd1S, setSsicd1S] = useState('')
  const [bihkbnS, setBihkbnS] = useState('')
  const [nihongS, setNihongS] = useState('')
  const [tankaS, setTankaS] = useState('')
  const [codeS, setCodeS] = useState('')
  const [kaskbnS, setKaskbnS] = useState<'ok' | 'ng' | 'all'>('ok')
  // 一覧
  const [groups, setGroups] = useState<Group[] | null>(null)
  const groupsRef = useRef<Group[] | null>(null)
  const setG = (g: Group[] | null) => {
    groupsRef.current = g
    setGroups(g)
  }
  const [cd, setCd] = useState('')
  const [bunruiRow, setBunruiRow] = useState(-1)
  const [kanriRow, setKanriRow] = useState(-1)
  const [update, setUpdate] = useState(false)
  // 備品名称
  const [bnm, setBnm] = useState('')
  const [bkn, setBkn] = useState('')
  const [bEditable, setBEditable] = useState(false)
  // 管理情報・運用情報
  const [kanri, setKanri] = useState<Kanri>(kanriInit())
  const [unyo, setUnyo] = useState<Unyo>(unyoInit())
  const [unyoEnabled, setUnyoEnabled] = useState(false)
  const [setEditEn, setSetEditEn] = useState(false)
  const [btnUpdate, setBtnUpdate] = useState(false)
  const [btnDelete, setBtnDelete] = useState(false)
  const [bunruiDlg, setBunruiDlg] = useState(false)
  const [setDlg, setSetDlg] = useState<{ key: SetKey; names: { bihinnm: string; kikanm: string; hsisnm: string; hheynm: string } } | null>(null)
  const [confirm, setConfirm] = useState<{ title: string; message: string; run: (yes: boolean) => void } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const nm = (list: { cd: string; nm: string }[], c: string) => list.find((x) => x.cd === c)?.nm ?? ''
  const ask = (title: string, message: string, run: (yes: boolean) => void) => setConfirm({ title, message, run })

  useEffect(() => {
    document.title = TITLE
    apiGet<Codes>(`${API}/combos`).then(setCodes).catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const bihinInfoClear = () => {
    setBnm('')
    setBkn('')
    setBEditable(false)
  }
  const kanriInfoClear = () => setKanri(kanriInit())
  const unyoInfoClear = () => {
    setUnyo(unyoInit())
    setUnyoEnabled(false)
    setSetEditEn(false)
  }

  // 現行 unyouKanriInfoUpdateCheck：分類を足したあと（保存していない）なら確かめる
  const updateCheck = (then: () => void) => {
    if (!update) return then()
    ask(FORM_TEXT, '管理情報または運用情報に更新データがあります。\n\n更新データを保存しませんが、よろしいですか？', (yes) => yes && then())
  }

  const loadHeya = async (sisecd: string) => {
    if (sisecd === '') return []
    try {
      return (await apiGet<{ rows: { cd: string; nm: string }[] }>(`${API}/heya?sisecd=${encodeURIComponent(sisecd)}`)).rows
    } catch (e) {
      fail(e)
      return []
    }
  }

  const filters = () => ({
    ssicd1: ssicd1S === '**' ? '' : ssicd1S,
    bihkbn: bihkbnS === '' || bihkbnS === '*' ? -1 : otoI(bihkbnS),
    nihong: nihongS,
    code: codeS,
  })

  // 現行 btnBsearch_Click
  const search = () =>
    updateCheck(async () => {
      setUpdate(false)
      setBtnUpdate(false)
      setBtnDelete(false)
      try {
        const res = await apiSend<{ rows: Rec[] }>('POST', `${API}/search`, { ...filters(), tanka: tankaS, kaskbn: kaskbnS })
        // 現行 bihinKyotuStructCreate：所有種別＋大・中・小分類ごとにまとめる
        const list: Group[] = []
        for (const row of res.rows) {
          const k = `${row.syosyb}${row.daibun}${row.chubun}${row.syobun}`
          const last = list[list.length - 1]
          const rec: Rec = { ...row, status: 0, heyanm: String(row.heyanm ?? '') }
          if (last && `${last.syosyb}${last.daibun}${last.chubun}${last.syobun}` === k) last.recs.push(rec)
          else list.push({ syosyb: otoI(row.syosyb), daibun: String(row.daibun), chubun: String(row.chubun), syobun: String(row.syobun), recs: [rec] })
        }
        setG(list)
      } catch (e) {
        setG([])
        fail(e)
      }
      bihinInfoClear()
      kanriInfoClear()
      unyoInfoClear()
      setKanriRow(-1)
    })

  const groupIdx = (c: string, g = groupsRef.current) =>
    (g ?? []).findIndex((x) => otoI(c.substring(0, 1)) === x.syosyb && c.substring(1, 3) === x.daibun && c.substring(3, 5) === x.chubun && c.substring(5, 7) === x.syobun)
  const tag = (g: Group) => `${g.syosyb}${g.daibun}${g.chubun}${g.syobun}`

  // 分類および名称の「選 択」
  const clickGroup = (i: number) => {
    const g = groups?.[i]
    if (!g) return
    setCd(tag(g))
    setBunruiRow(i)
    setKanri({ ...kanriInit(), shown: true, grpEn: true })
    setBtnDelete(false)
    const c6 = g.daibun + g.chubun + g.syobun
    setBnm(nm(codes.bihsyb, c6))
    setBkn(codes.bihsyb.find((x) => x.cd === c6)?.kn ?? '')
    setBEditable(true)
    unyoInfoClear()
  }

  // 分類および名称の「＊」→ 備品分類/名称新規登録を閉じたとき
  const bunruiClosed = (c: { dai: string; chu: string; syo: string } | null) => {
    setBunruiDlg(false)
    if (!c) return
    const key = `1${c.dai}${c.chu}${c.syo}`
    setCd(key)
    if (groupIdx(key) >= 0) return setMessages([{ title: '登録', message: '既に登録済みのため、登録できませんでした。' }])
    setG([...(groupsRef.current ?? []), { syosyb: 1, daibun: c.dai, chubun: c.chu, syobun: c.syo, recs: [] }])
    setUpdate(true)
  }

  // 備品名称の「更新」
  const nameUpdate = () =>
    ask('更新', '備品名称および備品名カナを更新しますか？', async (yes) => {
      if (!yes) return
      try {
        const r = await apiSend<{ messages: Message[]; ok: boolean }>('PUT', `${API}/name`, { cd: cd.substring(1), nihong: bnm, eisukn: bkn })
        if (r.ok) {
          const c6 = cd.substring(1)
          setCodes((x) => ({ ...x, bihsyb: x.bihsyb.map((b) => (b.cd === c6 ? { ...b, nm: bnm.trim(), kn: bkn.trim() } : b)) }))
        }
        setMessages(r.messages)
      } catch (e) {
        fail(e)
      }
    })

  // 現行 unyoInfoSet（編集）：行の値を運用情報に出す
  const unyoFromRec = (r: Rec): Unyo => {
    const n = (k: string) => Number(r[k] ?? 0) || 0
    const kas = n('kaskbn')
    const u: Unyo = {
      zaiko: String(n('zaiko')),
      bihkbn: codes.bihkbn.some((x) => x.cd === String(n('bihkbn'))) ? String(n('bihkbn')) : '',
      kaskbn: kas === 0 || kas === 1 ? String(kas) : '',
      tanicd: codes.tani.some((x) => x.cd === String(n('tanicd')).padStart(2, '0')) ? String(n('tanicd')).padStart(2, '0') : '',
      bihfki: String(r.bihfki ?? ''),
      huzoku: String(r.huzoku ?? ''),
      entymd: n('entymd') === 0 ? today() : toDate(n('entymd')),
      rewymd: n('rewymd') === 0 ? today() : toDate(n('rewymd')),
    }
    for (const i of N) {
      u[`siyou${i}`] = String(n(`siyou${i}`))
      u[`tekib${i}`] = n(`tekib${i}`) === 0 ? (i === 1 ? today() : DT[i]) : toDate(n(`tekib${i}`))
    }
    return u
  }

  // 管理情報の「選 択」
  const clickKanri = async (j: number) => {
    const g = groups?.[bunruiRow]
    const r = g?.recs[j]
    if (!g || !r) return
    const hs = String(r.hsiscd ?? '')
    const heya = await loadHeya(hs)
    setKanri({
      shown: true, kikacd: String(r.kikacd), kikacdRO: true, kikanm: String(r.kikanm ?? ''), kikanmRO: false,
      hsiscd: codes.shisetu.some((x) => x.cd === hs) ? hs : '', hsiscdEn: false, heyaList: heya,
      hheycd: heya.some((x) => x.cd === String(r.hheycd)) ? String(r.hheycd) : '', hheycdEn: false,
      ssicd1: codes.shisetu.some((x) => x.cd === String(r.ssicd1)) ? String(r.ssicd1) : '', ssicd1En: true,
      addEn: false, updEn: true, grpEn: true,
    })
    setUnyo(unyoFromRec(r))
    setUnyoEnabled(true)
    setKanriRow(j)
    setBtnDelete(Number(r.status) !== 1)
    // 現行：セット編集はセット備品（大分類 00）で、追加でなく、保存済み（そのまま／更新）の行
    setSetEditEn(cd.substring(1, 3) === '00' && (Number(r.status) === 0 || Number(r.status) === 2))
  }

  // 管理情報の「＊」
  const clickKanriAdd = () => {
    setKanri((k) => ({ ...k, shown: true, kikacd: '', kikacdRO: false, kikanm: '', kikanmRO: false, hsiscd: '', hsiscdEn: true, heyaList: [], hheycd: '', hheycdEn: true, ssicd1: '', ssicd1En: true, addEn: true, updEn: false }))
    unyoInfoClear()
    setKanriRow(-1)
    setBtnDelete(false)
  }

  // 行（グループ bunruiRow の kanriRow 行）を書き換える
  const patchRec = (gi: number, j: number, patch: Rec, mark = true) => {
    const g = groupsRef.current
    if (!g || !g[gi] || !g[gi].recs[j]) return
    const next = g.map((x, i) =>
      i !== gi ? x : { ...x, recs: x.recs.map((r, k) => (k !== j ? r : { ...r, ...patch, status: mark && Number(r.status) === 0 ? 2 : r.status })) },
    )
    setG(next)
  }

  // 管理情報の「追加」
  const kanriAdd = () => {
    const checks: [string, string][] = [
      [kanri.kikacd, '規格№を入力して下さい。'], [kanri.hsiscd, '保管施設を選択して下さい。'], [kanri.hheycd, '保管部屋を選択して下さい。'], [kanri.ssicd1, '使用施設を選択して下さい。'],
    ]
    const ng = checks.find(([v]) => v.trim() === '')
    if (ng) return setMessages([{ title: FORM_TEXT, message: ng[1] }])
    ask('追加', '管理情報へ追加します。\n\nよろしいですか？', (yes) => {
      if (!yes) return
      const g = groupsRef.current
      const gi = groupIdx(cd)
      if (!g || gi < 0) return
      // 現行 unyouInfoKeyCheck：規格№（文字のまま）・保管施設・保管部屋が同じ行があれば追加しない
      if (g[gi].recs.some((r) => String(r.kikacd) === kanri.kikacd.trim() && r.hsiscd === kanri.hsiscd && r.hheycd === kanri.hheycd)) {
        return setMessages([{ title: '追加', message: '既に登録されているため管理情報へ追加できません。' }])
      }
      const rec: Rec = {
        status: 1, syosyb: g[gi].syosyb, daibun: g[gi].daibun, chubun: g[gi].chubun, syobun: g[gi].syobun,
        kikacd: otoI(kanri.kikacd), hsiscd: kanri.hsiscd, hheycd: kanri.hheycd, heyanm: nm(kanri.heyaList, kanri.hheycd), kikanm: kanri.kikanm, ssicd1: kanri.ssicd1,
        zaiko: 0, huzoku: '', kaskbn: 0, tanicd: 0, bihkbn: 0, siyou1: 0, tekib1: 0, siyou2: 0, tekib2: 0, siyou3: 0, tekib3: 0, siyou4: 0, tekib4: 0, bihfki: '',
        rewymd: ymd(unyo.rewymd), entymd: ymd(unyo.entymd),
      }
      const next = g.map((x, i) => (i === gi ? { ...x, recs: [...x.recs, rec] } : x))
      setG(next)
      setMessages([{ title: '追加', message: '管理情報へ追加しました。\n\n運用情報を入力して「登録/更新」ボタンを押下して下さい。' }])
      setKanri((k) => ({ ...k, kikacdRO: true, hsiscdEn: false, hheycdEn: false, addEn: false, updEn: true }))
      setKanriRow(next[gi].recs.length - 1)
      // 現行 unyoInfoSet（追加）：空にして入力できるようにする（適用開始日は 今日・2199/12/29・2199/12/30・2199/12/31）
      setUnyo({ ...unyoInit(), tekib2: DT[2], tekib3: DT[3], tekib4: DT[4] })
      setUnyoEnabled(true)
      setBtnUpdate(true)
      setSetEditEn(cd.substring(1, 3) === '00')
    })
  }

  // 管理情報の「更新」
  const kanriUpdate = () =>
    ask('更新', '管理情報を更新します。\n\nよろしいですか？', (yes) => {
      if (!yes) return
      const gi = groupIdx(cd)
      if (gi < 0) return setMessages([{ title: '更新', message: '管理情報を更新できませんでした。' }])
      if (kanri.ssicd1 === '' || kanriRow < 0) return // 現行：使用施設が空だと例外で何もしない
      patchRec(gi, kanriRow, { kikanm: kanri.kikanm.trim(), ssicd1: kanri.ssicd1, entymd: ymd(unyo.entymd), rewymd: ymd(today()) })
      setUnyo((u) => ({ ...u, rewymd: today() }))
      setBtnUpdate(true)
      setMessages([{ title: '更新', message: '管理情報を更新しました。\n\n運用情報を確認して「登録/更新」ボタンを押下して下さい。' }])
    })

  // 運用情報の入力（現行：変えたらその行に「更新」の印、離れたら行に値を入れる）
  const setU = (k: string, v: string, toRec: (v: string) => string | number) => {
    setUnyo((u) => ({ ...u, [k]: v }))
    patchRec(bunruiRow, kanriRow, { [k]: toRec(v) })
    setBtnUpdate(true)
  }

  // 登録/更新
  const writeAll = () =>
    ask('登録/更新', '追加または更新した備品情報を登録します。\n\nよろしいですか？', async (yes) => {
      if (!yes) return
      const g = groupsRef.current ?? []
      const recs = g.flatMap((x) => x.recs.filter((r) => Number(r.status) === 1 || Number(r.status) === 2).map((r) => ({ ...r, syosyb: x.syosyb, daibun: x.daibun, chubun: x.chubun, syobun: x.syobun })))
      try {
        const r = await apiSend<{ messages: Message[]; ok: boolean }>('POST', `${API}/write`, { recs })
        if (r.ok) {
          if (recs.some((x) => Number((x as Rec).status) === 2)) setUnyo((u) => ({ ...u, rewymd: today() }))
          setG(g.map((x) => ({ ...x, recs: x.recs.map((rr) => ({ ...rr, status: 0 })) })))
        }
        setMessages(r.messages)
      } catch (e) {
        fail(e)
      }
    })

  // 削除（管理情報1行とセット内訳）
  const del = () =>
    ask('削除', '選択した備品情報を削除します。\n【注意】セット備品も同時に削除を行います。\n\nよろしいですか？', async (yes) => {
      if (!yes) return
      const g = groupsRef.current
      const gi = groupIdx(cd)
      const r = g?.[gi]?.recs[kanriRow]
      if (!g || gi < 0 || !r) return
      const key = Object.fromEntries(KEY.map((k) => [k, k === 'syosyb' ? g[gi].syosyb : k === 'daibun' || k === 'chubun' || k === 'syobun' ? g[gi][k] : r[k]]))
      try {
        const res = await apiSend<{ ok: boolean }>('POST', `${API}/delete`, { key })
        if (!res.ok) return
        setG(g.map((x, i) => (i === gi ? { ...x, recs: x.recs.filter((_, k) => k !== kanriRow) } : x)))
        setBtnDelete(false)
      } catch (e) {
        fail(e)
      }
    })

  const clearAll = () =>
    updateCheck(() => {
      setUpdate(false)
      setG(null)
      setSsicd1S('')
      setBihkbnS('')
      setNihongS('')
      setTankaS('')
      setCodeS('')
      bihinInfoClear()
      setCd('')
      kanriInfoClear()
      unyoInfoClear()
      setBtnUpdate(false)
      setBtnDelete(false)
      setKaskbnS('ok')
    })

  const excel = async () => {
    try {
      await downloadFile(`${API}/excel`, filters(), '備品マスタ一覧表.xlsx')
    } catch (e) {
      fail(e)
    }
  }

  const openSetEdit = () => {
    const hsText = kanri.hsiscd === '' ? '' : `${kanri.hsiscd} ${nm(codes.shisetu, kanri.hsiscd)}`
    const hhText = kanri.hheycd === '' ? '' : `${kanri.hheycd} ${nm(kanri.heyaList, kanri.hheycd)}`
    setSetDlg({
      key: { setsyu: otoI(cd.substring(0, 1)), setdai: cd.substring(1, 3), setchu: cd.substring(3, 5), setsyo: cd.substring(5, 7), setkik: otoI(kanri.kikacd), setsis: hsText.substring(0, 2), sethey: hhText.substring(0, 4) },
      names: { bihinnm: bnm, kikanm: kanri.kikanm, hsisnm: hsText, hheynm: hhText },
    })
  }

  const g = bunruiRow >= 0 ? groups?.[bunruiRow] : undefined
  const sisText = (c: string) => `${c} ${nm(codes.shisetu, c)}`
  // 配置・文字・色は現行 frmMain.Designer.vb どおり（layouts/no083.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const opt = (list: { cd: string; nm: string }[]) => list.map((s) => ({ value: s.cd, label: `${s.cd} ${s.nm}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      // 分類および名称（検索の条件）
      case 'cmbBsyosybS':
        return { value: ssicd1S, onChange: setSsicd1S, items: [{ value: '**', label: '** 全使用場所' }, ...opt(codes.shisetu)] }
      case 'cmbBbihkbnS':
        return { value: bihkbnS, onChange: setBihkbnS, items: [{ value: '*', label: '* 全て' }, ...opt(codes.bihkbn.slice(0, -1))] }
      case 'txtBnihongS':
        return { value: nihongS, onChange: setNihongS, maxLength: 40 }
      case 'txtBtankaS':
        return { value: tankaS, onChange: setTankaS, maxLength: 8, align: 'right' }
      case 'txtBcodeS':
        return { value: codeS, onChange: setCodeS, maxLength: 6 }
      case 'rbOK':
      case 'rbNG':
      case 'rbALL': {
        const k = ({ rbOK: 'ok', rbNG: 'ng', rbALL: 'all' } as const)[c.n]
        return { checked: kaskbnS === k, onCheck: () => setKaskbnS(k) }
      }
      case 'txtBnihong':
        return { value: bnm, onChange: setBnm, readOnly: !bEditable, maxLength: 40 }
      case 'txtBeisukn':
        return { value: bkn, onChange: setBkn, readOnly: !bEditable, maxLength: 20 }
      // 管理情報
      case 'txtKkikacd':
        return { value: kanri.kikacd, onChange: (v) => setKanri({ ...kanri, kikacd: v }), readOnly: kanri.kikacdRO || !kanri.grpEn, maxLength: 5 }
      case 'txtKkikanm':
        return { value: kanri.kikanm, onChange: (v) => setKanri({ ...kanri, kikanm: v }), readOnly: kanri.kikanmRO || !kanri.grpEn, maxLength: 20 }
      case 'cmbKhsiscd':
        return {
          value: kanri.hsiscd,
          items: opt(codes.shisetu),
          disabled: !kanri.hsiscdEn || !kanri.grpEn,
          onChange: async (v) => {
            setKanri((k) => ({ ...k, hsiscd: v, hheycd: '', heyaList: [] }))
            const heya = await loadHeya(v)
            setKanri((k) => ({ ...k, heyaList: heya }))
          },
        }
      case 'cmbKhheycd':
        return { value: kanri.hheycd, items: opt(kanri.heyaList), disabled: !kanri.hheycdEn || !kanri.grpEn, onChange: (v) => setKanri({ ...kanri, hheycd: v }) }
      case 'cmbKssicd1':
        return { value: kanri.ssicd1, items: opt(codes.shisetu), disabled: !kanri.ssicd1En || !kanri.grpEn, onChange: (v) => setKanri({ ...kanri, ssicd1: v }) }
      // 運用情報
      case 'cmbUbihkbn':
        return { value: unyo.bihkbn, items: opt(codes.bihkbn), disabled: !unyoEnabled, onChange: (v) => setU('bihkbn', v, otoI) }
      case 'cmbUkaskbn':
        return { value: unyo.kaskbn, items: [{ value: '0', label: '0 貸出' }, { value: '1', label: '1 管理' }], disabled: !unyoEnabled, onChange: (v) => setU('kaskbn', v, otoI) }
      case 'cmbUtanicd':
        return { value: unyo.tanicd, items: opt(codes.tani), disabled: !unyoEnabled, onChange: (v) => setU('tanicd', v, otoI) }
      case 'txtUbihfki':
        return { value: unyo.bihfki, readOnly: !unyoEnabled, maxLength: 256, onChange: (v) => setU('bihfki', v, (x) => x) }
      case 'txtUhuzoku':
        return { value: unyo.huzoku, readOnly: !unyoEnabled, maxLength: 78, onChange: (v) => setU('huzoku', v, (x) => x) }
    }
    const u = /^(txt|dtp)U(\w+)$/.exec(c.n)
    if (u) {
      const k = u[2]
      if (u[1] === 'dtp') return { value: unyo[k], disabled: !unyoEnabled, onChange: (v) => v && setU(k, v, ymd) }
      return { value: unyo[k], readOnly: !unyoEnabled, align: 'right', maxLength: k === 'zaiko' ? 5 : 8, onChange: (v) => setU(k, v, otoI) }
    }
    return undefined
  }
  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnClear':
        return clearAll()
      case 'btnExcel':
        return void excel()
      case 'btnCodeMst':
        return void window.open('#/master/no078', '_blank')
      case 'btnUpdate':
        return writeAll()
      case 'btnDelete':
        return del()
      case 'btnBsearch':
        return search()
      case 'btnBclear':
        bihinInfoClear()
        setCd('')
        kanriInfoClear()
        unyoInfoClear()
        return
      case 'btnBupdate':
        return nameUpdate()
      case 'btnKaddnew':
        return kanriAdd()
      case 'btnKupdate':
        return kanriUpdate()
      case 'btnUsetEdit':
        return openSetEdit()
    }
  }
  const disabled = (n: string) =>
    ({
      btnUpdate: !btnUpdate,
      btnDelete: !btnDelete,
      btnBupdate: !bEditable,
      btnKaddnew: !kanri.addEn || !kanri.grpEn,
      btnKupdate: !kanri.updEn || !kanri.grpEn,
      btnUsetEdit: !setEditEn,
    })[n] ?? false

  const bunruiGrid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            <th style={{ width: 50 }} />
            <th style={{ width: 110 }}>所有種別</th>
            <th style={{ width: 150 }}>大分類</th>
            <th style={{ width: 150 }}>中分類</th>
            <th style={{ width: 40 }}>種別</th>
            <th style={{ width: 230 }}>備品名称</th>
            <th style={{ width: 160 }}>備品名カナ</th>
          </tr>
        </thead>
        <tbody>
          {groups &&
            [...groups, null].map((x, i) => {
              const c6 = x ? x.daibun + x.chubun + x.syobun : ''
              return (
                <tr key={i} className={x && i === bunruiRow ? 'selected' : undefined}>
                  <td>
                    <button type="button" className="win-btn-cell" onClick={() => (x ? clickGroup(i) : setBunruiDlg(true))}>
                      {x ? '選 択' : '＊'}
                    </button>
                  </td>
                  <td>{x && `${x.syosyb} ${nm(codes.syosyb, String(x.syosyb))}`}</td>
                  <td>{x && `${x.daibun} ${nm(codes.daibun, x.daibun)}`}</td>
                  <td>{x && `${x.chubun} ${nm(codes.daichu, x.daibun + x.chubun)}`}</td>
                  <td>{x?.syobun}</td>
                  <td>{x && nm(codes.bihsyb, c6)}</td>
                  <td>{x && (codes.bihsyb.find((b) => b.cd === c6)?.kn ?? '')}</td>
                </tr>
              )
            })}
        </tbody>
      </table>
    </div>
  )
  const kanriGrid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            <th style={{ width: 50 }} />
            <th style={{ width: 60 }}>規格№</th>
            <th style={{ width: 150 }}>規格名</th>
            <th style={{ width: 130 }}>保管施設</th>
            <th style={{ width: 150 }}>保管部屋</th>
            <th style={{ width: 130 }}>使用施設</th>
          </tr>
        </thead>
        <tbody>
          {kanri.shown &&
            g &&
            [...g.recs, null].map((r, j) => (
              <tr key={j} className={r && j === kanriRow ? 'selected' : undefined}>
                <td>
                  <button type="button" className="win-btn-cell" disabled={!kanri.grpEn} onClick={() => (r ? void clickKanri(j) : clickKanriAdd())}>
                    {r ? '選 択' : '＊'}
                  </button>
                </td>
                <td>{r?.kikacd}</td>
                <td>{r?.kikanm}</td>
                <td>{r && sisText(String(r.hsiscd))}</td>
                <td>{r && `${r.hheycd} ${r.heyanm ?? ''}`}</td>
                <td>{r && sisText(String(r.ssicd1))}</td>
              </tr>
            ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <div className="p-2">
      {/* off は 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行 grpKanri・grpUnyo の Enabled（kanriInfoClear・unyoInfoClear・kanriInfoSet）。枠ごと使えない（文字も灰色） */}
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        off={(n) => (n === 'grpKanri' ? !kanri.grpEn : n === 'grpUnyo' ? !unyoEnabled : false)}
        render={{ dgvBlist: bunruiGrid, dgvKlist: kanriGrid }}
      />
      <No083BunruiDialog
        show={bunruiDlg}
        daibun={codes.daibun}
        daichu={codes.daichu}
        bihsyb={codes.bihsyb}
        onAdded={(kind, row) => setCodes((x) => ({ ...x, [kind]: [...x[kind], row] }))}
        onClose={bunruiClosed}
      />
      {setDlg && <No083UchiwakeDialog show setKey={setDlg.key} names={setDlg.names} codes={codes} onClose={() => setSetDlg(null)} />}
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (run) run(yes)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
