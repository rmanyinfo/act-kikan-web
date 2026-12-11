// No.14 顧客登録（顧客情報登録。現行 Act.Yoyaku.KokyakuTouroku の FormKokyakuTouroku）
//
// 現行のまま再現したもの：
//   ・顧客CD を入れて「読込」。数字でなければ「顧客CDが正しくありません。」、数字なら左0埋め6桁で読み、
//     見つからなければ「顧客情報が見つかりません。」（ReadShori）
//   ・顧客照会から顧客CD を受け取って開いたときは、すぐ読み込む（FormKokyakuTouroku_Shown）
//   ・業種を選んで「採番」→ 新しい顧客CD（業種ごとの採番管理の最終値＋1）で新規入力（btnSaiban_Click）
//   ・顧客情報・代表者情報・減免・顧客備考・照会対象外・担当者・留意区分・音注意・収益団体の入力
//     （市負担可は現行も押せない。還付情報・最終利用日・次回利用日は現行で非表示なので出さない。値はそのまま残す）
//   ・顧客名から出たとき、略称が空なら顧客名の先頭15文字を入れる（txtKokkj_Leave）
//   ・郵便番号検索（ハイフンを取って県・市区・町村番地）、減免率が 0 より大きいのに減免理由が空なら「減免理由を選択してください。」
//   ・何か変えると「登録/更新」が押せて文字がピンクになり、施設予約・顧客照会・履歴のボタンが押せなくなる（btnComplete_Color_CHG）
//   ・編集中に「クリア」「閉じる」→「編集中ですが…よろしいですか。」（キャンセルが既定）
//   ・連絡者の追加・編集（連絡者情報入力。№の入れ替えも現行どおり）、違反データの追加・編集・削除（違反データ入力）
//   ・「登録/更新」で、顧客・連絡者・違反・請求先住所 No.1 をまとめて書く（btnComplete_Click）
//   ・予約履歴（取消済はグレー・見積のみは薄緑、取消済非表示・見積のみ登録非表示）、料金履歴（未納は入金日を空）、
//     規約違反履歴、アラート（未納・一部・過納）、預り金、連絡者の「非表示除く」
//   ・請求者住所（表示編集）：請求先住所登録（この画面の登録はすぐ DB に書く。現行どおり）
// まだ作っていないもの：なし（施設予約・予約履歴・料金情報もつないだ。2026-12-04 確かめた）
// 料金情報は 2026-12-02 No.23 請求情報（表示）を開くようにした
// Web 予約側の会員（web_kokyaku）のパスワードは読まない・書かない（確認事項 4。docs/画面/No014_顧客登録.md）
// 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」「No.14 顧客登録の残りを作る」
import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no014.json'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../../lib/useEnterNext'
import No014IhanDialog from './No014IhanDialog'
import No014SeikyuJDialog from './No014SeikyuJDialog'
import No014TantoDialog from './No014TantoDialog'
import { s, ymdSlash, type Code, type Ihan, type Tanto } from './No014Types'

const TITLE = '顧客情報登録'
const API = '/yoyaku/no014'

interface Combos {
  gyo: Code[]
  genm: Code[]
  tanto: { 担当者コード: string; 担当者名: string | null }[]
  ryu: { 留意区分: string; 留意内容: string | null }[]
  jiko: Code[]
}
type Row = Record<string, unknown>
type Mode = 'none' | 'add' | 'modify'

/** 画面の入力（現行のテキストボックス・コンボ・チェック） */
interface Form {
  gyocd: string
  kokkj: string
  kokkn: string
  kokrya: string
  kokpst: string
  addr1: string
  addr2: string
  addr3: string
  addr4: string
  daikj: string
  daikn: string
  daiyak: string
  daikin: string
  daitel: string
  daifax: string
  genmcd: string
  genmri: string
  biko: string
  delflg: boolean
  sftnflg: boolean
  tantcd: string // '' は未選択（登録すると -1）
  ryucd: string
  otoflg: boolean
  syuflg: boolean
  // 還付情報（現行は非表示の枠。読んだ値をそのまま書き戻す）
  kincd: string
  kinnm: string
  sitecd: string
  sitenm: string
  kousyu: string
  kouno: string
  koukn: string
  entymd: number
  rewtmd: number
}

const EMPTY_FORM: Form = {
  gyocd: '', kokkj: '', kokkn: '', kokrya: '', kokpst: '', addr1: '', addr2: '', addr3: '', addr4: '',
  daikj: '', daikn: '', daiyak: '', daikin: '', daitel: '', daifax: '', genmcd: '', genmri: '0', biko: '',
  delflg: false, sftnflg: false, tantcd: '', ryucd: '', otoflg: false, syuflg: false,
  kincd: '', kinnm: '', sitecd: '', sitenm: '', kousyu: '', kouno: '', koukn: '', entymd: 0, rewtmd: 0,
}

const flag = (v: unknown): boolean => Number(v ?? 0) !== 0

/** 読んだ顧客 → 画面の入力（現行 SetKokyakuData） */
const toForm = (k: Row, combos: Combos | null): Form => {
  // 担当者は、担当者コードを数で比べて一致したものを選ぶ（なければ未選択）
  const tanto = combos?.tanto.find((t) => Number(t.担当者コード) === Number(k.tantcd))
  return {
    gyocd: s(k.gyocd), kokkj: s(k.kokkj), kokkn: s(k.kokkn), kokrya: s(k.kokrya), kokpst: s(k.kokpst),
    addr1: s(k.addr1), addr2: s(k.addr2), addr3: s(k.addr3), addr4: s(k.addr4),
    daikj: s(k.daikj), daikn: s(k.daikn), daiyak: s(k.daiyak), daikin: s(k.daikin), daitel: s(k.daitel), daifax: s(k.daifax),
    genmcd: s(k.genmcd), genmri: String(Number(k.genmri ?? 0)), biko: s(k.biko),
    delflg: flag(k.delflg), sftnflg: flag(k.sftnflg), tantcd: tanto ? tanto.担当者コード : '', ryucd: s(k.ryucd),
    otoflg: flag(k.otoflg), syuflg: flag(k.syuflg),
    kincd: s(k.kincd), kinnm: s(k.kinnm), sitecd: s(k.sitecd), sitenm: s(k.sitenm),
    // 現行：口座種別 kousyb=0 は口座番号があれば「普通」、なければ空。それ以外は「当座」
    kousyu: Number(k.kousyb ?? 0) === 0 ? (Number(k.kouno ?? 0) === 0 ? '' : '普通') : '当座',
    kouno: Number(k.kouno ?? 0) === 0 ? '' : s(k.kouno), koukn: s(k.koukn),
    entymd: Number(k.entymd ?? 0), rewtmd: Number(k.rewtmd ?? 0),
  }
}

const toTanto = (r: Row): Tanto => ({
  no: Number(r.no), renkj: s(r.renkj), renkn: s(r.renkn), rensyo: s(r.rensyo), rentel: s(r.rentel),
  renfax: s(r.renfax), renkei: s(r.renkei), mail1: s(r.mail1), mail2: s(r.mail2),
  rewymd: Number(r.rewymd ?? 0), entymd: Number(r.entymd ?? 0), delflg: s(r.delflg), seikyujno: Number(r.seikyujno ?? 0),
})

/** 違反は登録日の新しい順（現行 mdvIhan.Sort = "entymd DESC"） */
const sortIhan = (list: Ihan[]) => [...list].sort((a, b) => b.entymd - a.entymd)

/**
 * 連絡者の追加・編集で、№の入れ替えをする（現行 ShowSubTantoForm の手順そのまま）
 * list は № の順に並んでいる前提（現行の mdtTanto）。
 */
export function applyTanto(list: Tanto[], mode: 'add' | 'edit', orgNo: number, d: Tanto): Tanto[] {
  const rows = list.map((r) => ({ ...r }))
  if (mode === 'add') {
    // 追加した№以降の行は、№を1つ下げる（最後に足すときは何もしない）
    for (let i = 0; i < rows.length; i++) {
      if (rows.length + 1 === d.no) break
      if (i + 1 >= d.no) rows[i].no += 1
    }
    rows.push({ ...d })
  } else {
    const org = orgNo - 1 // 元の行の位置
    const orgCnt = rows[org].no
    if (d.no < orgCnt) {
      for (let r = org - 1; r >= d.no - 1; r--) rows[r].no += 1
    } else if (d.no > orgCnt) {
      for (let r = org; r <= d.no - 1; r++) rows[r].no -= 1
    }
    rows[org] = { ...d }
  }
  return rows.sort((a, b) => a.no - b.no)
}

// 予約履歴・料金履歴の列（現行 dgvRireki・dgvSeikyu の幅。予約段階・参照請求番号などは非表示）
const RIREKI_COLS: KanriColumn[] = [
  { key: '予約番号', caption: '予約番号', width: 80 },
  { key: '催物名', caption: '催物名', width: 289 },
  { key: '開始日', caption: '開始日', width: 90 },
  { key: '連絡者名', caption: '連絡者名', width: 110 },
]
const SEIKYU_COLS: KanriColumn[] = [
  { key: '請求番号', caption: '請求番号', width: 100 },
  { key: '種類', caption: '種類', width: 45 },
  { key: '金額', caption: '金額', width: 109, align: 'right' },
  { key: '請求日', caption: '請求日', width: 90 },
  { key: '納期日', caption: '納期日', width: 90 },
  { key: '入金日', caption: '入金日', width: 90 },
  { key: '状態', caption: '状態', width: 45 },
]
// 現行：取消済（予約段階 7）はグレー、見積のみ（M）は薄い緑
const rirekiStyle = (r: KanriRow) =>
  s(r['予約段階']) === '7'
    ? { background: 'rgb(175,175,175)' }
    : s(r['予約段階']) === 'M'
      ? { background: 'rgb(198,255,198)' }
      : undefined

interface Props {
  user: LoginUser
  kokcd: string
  onNavigate: (hash: string) => void
  onClose: () => void
}

export default function No014KokyakuTouroku({ user, kokcd: initialKokcd, onNavigate, onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const combosRef = useRef<Combos | null>(null)
  const [mode, setMode] = useState<Mode>('none')
  const [kokcd, setKokcd] = useState(initialKokcd)
  const [f, setF] = useState<Form>(EMPTY_FORM)
  const [bikoOrg, setBikoOrg] = useState('') // 読込のときの顧客備考（現行 WK_BIKO_CHK）
  const [before, setBefore] = useState<Partial<Form>>({}) // 読込のときの顧客名・住所（現行 txt*_B）
  const [tanto, setTanto] = useState<Tanto[]>([])
  // WEB申込パスワード：入っているか（null は分からない）と、新しく入力してまだ登録していないもの（2026-12-11 太田さん回答 確認事項 No.19）
  const [webPassSet, setWebPassSet] = useState<boolean | null>(null)
  const [webPass, setWebPass] = useState('')
  const [ihan, setIhan] = useState<Ihan[]>([])
  const ihanKey = useRef(0)
  const [dirty, setDirty] = useState(false) // 現行：登録/更新ボタンがピンク（Fuchsia）
  const [rireki, setRireki] = useState<KanriRow[]>([])
  const [seikyu, setSeikyu] = useState<KanriRow[]>([])
  const [alert, setAlert] = useState('')
  const [azukin, setAzukin] = useState('')
  const [hideDel, setHideDel] = useState(false) // 連絡者「非表示除く」
  const [hideTorikeshi, setHideTorikeshi] = useState(false) // 予約履歴「取消済非表示」
  const [hideMitumori, setHideMitumori] = useState(false) // 予約履歴「見積のみ登録非表示」
  const [selRireki, setSelRireki] = useState<KanriRow | null>(null)
  const [selSeikyu, setSelSeikyu] = useState<KanriRow | null>(null)
  const [tantoDlg, setTantoDlg] = useState<{ mode: 'add' | 'edit'; row: Tanto | null } | null>(null)
  const [ihanDlg, setIhanDlg] = useState<{ mode: 'add' | 'edit'; row: Ihan | null } | null>(null)
  const [seikyujDlg, setSeikyujDlg] = useState(false) // 請求者住所（表示編集）
  const [confirm, setConfirm] = useState<{ message: string; then: () => void } | null>(null)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  const kokcdRef = useRef<HTMLInputElement>(null)
  const kokkjRef = useRef<HTMLInputElement>(null)
  useEnterNext(formRef)

  // 一覧に渡す行は毎回作り直さない（作り直すと KanriList が選択行を戻してしまう）
  const rirekiView = useMemo(
    () => rireki.filter((r) => (!hideTorikeshi || s(r['予約段階']) !== '7') && (!hideMitumori || s(r['予約段階']) !== 'M')),
    [rireki, hideTorikeshi, hideMitumori],
  )

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const resetAll = () => {
    setMode('none')
    setF(EMPTY_FORM)
    setBikoOrg('')
    setBefore({})
    setTanto([])
    setWebPassSet(null)
    setWebPass('')
    setIhan([])
    setRireki([])
    setSeikyu([])
    setAlert('')
    setAzukin('')
    setDirty(false)
    setHideDel(false)
    setHideTorikeshi(false)
    setHideMitumori(false)
    setSelRireki(null)
    setSelSeikyu(null)
  }

  const read = useCallback(async (cd: string) => {
    try {
      const r = await apiGet<{
        kokcd: string
        kokyaku: Row
        tanto: Row[]
        ihan: Row[]
        rireki: KanriRow[]
        seikyu: KanriRow[]
        alert: string
        azukin: string
        webPass: boolean | null
      }>(`${API}/kokyaku?kokcd=${encodeURIComponent(cd)}`)
      const form = toForm(r.kokyaku, combosRef.current)
      setKokcd(r.kokcd)
      setF(form)
      setBikoOrg(s(r.kokyaku.biko))
      setBefore({ kokkj: form.kokkj, kokkn: form.kokkn, kokpst: form.kokpst, addr1: form.addr1, addr2: form.addr2, addr3: form.addr3, addr4: form.addr4 })
      setTanto(r.tanto.map(toTanto).sort((a, b) => a.no - b.no))
      // WEB申込パスワード：入っているかだけ（中身は受け取らない）。読み直したら、入力途中の新しいパスワードは捨てる
      setWebPassSet(r.webPass)
      setWebPass('')
      setIhan(
        sortIhan(
          r.ihan.map((x) => ({
            key: ++ihanKey.current, jikocd: s(x.jikocd), entymd: Number(x.entymd ?? 0), biko: s(x.biko), entname: s(x.entname), updname: s(x.updname),
          })),
        ),
      )
      setRireki(r.rireki)
      // 現行：状態が「未納」の行は入金日を空にする
      setSeikyu(r.seikyu.map((x) => (x['状態'] === '未納' ? { ...x, 入金日: '' } : x)))
      setAlert(r.alert)
      setAzukin(r.azukin)
      setSelRireki(null)
      setSelSeikyu(null)
      setMode('modify')
      setDirty(false)
      setTimeout(() => kokkjRef.current?.focus(), 0)
    } catch (e) {
      fail(e)
      kokcdRef.current?.focus()
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`)
      .then((c) => {
        combosRef.current = c
        setCombos(c)
        if (initialKokcd) void read(initialKokcd)
      })
      .catch(fail)
    if (!initialKokcd) kokcdRef.current?.focus()
  }, [initialKokcd, read])

  // ── 入力（何か変えたら登録/更新が押せる。現行 btnComplete_Color_CHG）
  const edit = (patch: Partial<Form>) => {
    setF((cur) => ({ ...cur, ...patch }))
    if (mode !== 'none') setDirty(true)
  }
  /** テキスト。現行 ClipDEL：貼り付けた改行は取る */
  const locked = mode === 'none' // 現行 pnlDetail.Enabled = False


  // ── 上のボタン
  const saiban = async () => {
    if (f.gyocd === '') {
      setMessages([{ title: '業種未選択', message: '業種を選択してください。' }])
      return
    }
    try {
      const r = await apiGet<{ kokcd: string }>(`${API}/saiban?gyocd=${encodeURIComponent(f.gyocd)}`)
      setKokcd(r.kokcd)
      setMode('add')
      setDirty(false)
      setTimeout(() => kokkjRef.current?.focus(), 0)
    } catch (e) {
      fail(e)
    }
  }

  const post = async () => {
    try {
      const r = await apiGet<{ addr1: string; addr2: string; addr3: string }>(`${API}/post?pst=${encodeURIComponent(f.kokpst)}`)
      edit({ addr1: s(r.addr1), addr2: s(r.addr2), addr3: s(r.addr3) })
    } catch (e) {
      fail(e)
    }
  }

  const save = async () => {
    setBusy(true)
    try {
      const body = {
        mode: mode === 'add' ? 'add' : 'modify',
        kokcd,
        ...f,
        genmri: Number(f.genmri || 0),
        tantcd: f.tantcd === '' ? null : Number(f.tantcd),
        bikoOrg,
        before,
        tanto,
        ihan: ihan.map(({ jikocd, entymd, biko, entname, updname }) => ({ jikocd, entymd, biko, entname, updname })),
        // 新しく入力したときだけ送る（2026-12-11 太田さん回答 確認事項 No.19）
        ...(webPass !== '' ? { webPass } : {}),
      }
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/kokyaku`, body)
      setMessages(r.messages)
      // 登録したら読み直す（現行は「更新」モードに切り替えて画面の値をそのまま使っていた）
      await read(kokcd)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  const askIfDirty = (message: string, then: () => void) => (dirty ? setConfirm({ message, then }) : then())

  const clear = () =>
    askIfDirty('編集中ですがクリアしてもよろしいですか。', () => {
      resetAll()
      setKokcd('')
      setTimeout(() => kokcdRef.current?.focus(), 0)
    })

  const visibleTanto = tanto.filter((t) => !hideDel || t.delflg !== '1')

  // 配置・文字・色は現行 FormKokyakuTouroku.Designer.vb どおり（layouts/no014.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  // 部品の名前 → 画面の値（現行の名前と列名が違うものだけ書く。ほかは txt＋列名）
  const TXT: Record<string, [keyof Form, number]> = {
    txtKokkn: ['kokkn', 40], txtKokrs: ['kokrya', 15], txtKokpst: ['kokpst', 10],
    txtAddr1: ['addr1', 8], txtAddr2: ['addr2', 10], txtAddr3: ['addr3', 42], txtAddr4: ['addr4', 40],
    txtDaikj: ['daikj', 20], txtDaikn: ['daikn', 20], txtDaiyak: ['daiyak', 40], txtDaikin: ['daikin', 40], txtDaitel: ['daitel', 13], txtDaifax: ['daifax', 13],
  }
  const CHK: Record<string, keyof Form> = { ChkOto: 'otoflg', ChkSyu: 'syuflg', chkDelflg: 'delflg' }
  const fieldOf = (c: DCtl): FieldBind | undefined => {
    const tx = TXT[c.n]
    if (tx) {
      const [k, max] = tx
      return { value: String(f[k]), maxLength: max, disabled: locked, onChange: (v) => edit({ [k]: v.replace(/[\r\n]/g, '') } as Partial<Form>) }
    }
    const ck = CHK[c.n]
    if (ck) return { checked: Boolean(f[ck]), disabled: locked, onCheck: (v) => edit({ [ck]: v } as Partial<Form>) }
    switch (c.n) {
      case 'txtKokcd':
        return { value: kokcd, onChange: setKokcd, readOnly: mode !== 'none', inputMode: 'numeric', inputRef: kokcdRef }
      case 'cmbGyocd':
        return {
          value: f.gyocd,
          disabled: mode !== 'none',
          onChange: (v) => setF({ ...f, gyocd: v }),
          items: (combos?.gyo ?? []).map((g) => ({ value: g.cd, label: `${g.cd} : ${g.nihong ?? ''}` })),
        }
      case 'txtKokkj':
        return {
          value: f.kokkj,
          maxLength: 60,
          disabled: locked,
          inputRef: kokkjRef,
          onChange: (v) => edit({ kokkj: v.replace(/[\r\n]/g, '') }),
          // 現行 txtKokkj_Leave：略称が空なら、顧客名の先頭15文字を入れる
          onBlur: () => {
            if (f.kokrya === '' && f.kokkj !== '') edit({ kokrya: f.kokkj.substring(0, 15) })
          },
        }
      case 'cmbTanto':
        return {
          value: f.tantcd,
          disabled: locked,
          onChange: (v) => edit({ tantcd: v }),
          items: (combos?.tanto ?? []).map((x) => ({ value: String(x.担当者コード), label: `${x.担当者コード} : ${x.担当者名 ?? ''}` })),
        }
      case 'cmbRyucd':
        return {
          value: f.ryucd,
          disabled: locked,
          onChange: (v) => edit({ ryucd: v }),
          items: (combos?.ryu ?? []).map((r) => ({ value: String(r.留意区分), label: `${r.留意区分} : ${r.留意内容 ?? ''}` })),
        }
      // 現行も押せない（ChkSftn.Enabled = False）
      case 'ChkSftn':
        return { checked: f.sftnflg, disabled: true }
      case 'cmbGenmcd':
        return {
          value: f.genmcd,
          disabled: locked,
          onChange: (v) => edit({ genmcd: v }),
          items: (combos?.genm ?? []).map((g) => ({ value: g.cd, label: `${g.cd} : ${g.nihong ?? ''}` })),
        }
      case 'numGenmri':
        return {
          value: f.genmri,
          disabled: locked,
          align: 'right',
          inputMode: 'numeric',
          onChange: (v) => edit({ genmri: v.replace(/[^0-9]/g, '') }),
          onBlur: () => {
            // 現行 numGenmri_Validating（タイトルも現行のまま「備品予約」）
            const n = Math.min(100, Math.max(0, Math.trunc(Number(f.genmri) || 0)))
            if (n > 0 && f.genmcd === '') {
              setMessages([{ title: '備品予約', message: '減免理由を選択してください。' }])
              edit({ genmri: '0' })
            } else if (String(n) !== f.genmri) {
              edit({ genmri: String(n) })
            }
          },
        }
      case 'txtBiko':
        return { value: f.biko, disabled: locked, onChange: (v) => edit({ biko: v }) }
      case 'txtEntymd':
        return { value: mode === 'modify' ? ymdSlash(f.entymd) : '' }
      case 'txtRewtmd':
        return { value: mode === 'modify' ? ymdSlash(f.rewtmd) : '' }
      // 2026/12/07 現行アプリとの見比べ：非表示除く・取消済非表示・見積のみ登録 非表示は pnlDetail の中（GroupBox3 も pnlDetail の中）なので、
      // 顧客を読む前（現行 pnlDetail.Enabled = False）は押せない
      case 'chkTDisp':
        return { checked: hideDel, onCheck: setHideDel, disabled: locked }
      case 'chkTDispY':
        return { checked: hideTorikeshi, onCheck: setHideTorikeshi, disabled: locked }
      case 'chkTDispYM':
        return { checked: hideMitumori, onCheck: setHideMitumori, disabled: locked }
    }
    return undefined
  }
  const onButton = (n: string) => {
    switch (n) {
      case 'btnKokyakuSyokai':
        return onNavigate('#/yoyaku/no015')
      case 'btnShisetuYoyaku': {
        // 施設予約（現行 btnShisetuYoyaku_Click：顧客CD を 6 けたにして、施設予約を別のプログラムで開く）。Web版は新しいタブで No.8。
        // 顧客が見つからないときは No.8 の読込で知らせる。2026-12-04 古屋さん依頼「取りこぼし一覧」（No.8 ができたのでつないだ）
        const z = kokcd.replace(/[０-９]/g, (ch) => String.fromCharCode(ch.charCodeAt(0) - 0xfee0)).trim()
        if (!/^\d+$/.test(z)) return setMessages([{ title: '警告', message: '顧客CDが正しくありません。' }])
        const cd = z.padStart(6, '0')
        setKokcd(cd)
        return void window.open(`${window.location.pathname}#/yoyaku/no008?kokcd=${encodeURIComponent(cd)}`, '_blank')
      }
      case 'btnComplete':
        return void save()
      case 'btnClear':
        return clear()
      case 'btnClose':
        return askIfDirty('編集中ですが閉じてもよろしいですか。', onClose)
      case 'btnRead':
        return void read(kokcd)
      case 'btnSaiban':
        return void saiban()
      case 'btnPost':
        return void post()
      case 'btnSeiAdd':
        return setSeikyujDlg(true)
      case 'btnRenAdd':
        return setTantoDlg({ mode: 'add', row: null })
      case 'btnIhanAdd':
        return setIhanDlg({ mode: 'add', row: null })
      case 'btnYoyakuRireki':
        // 2026-12-03 見積のみ（M）は No.16 見積のみ登録、ほかは No.8 施設予約を予約番号で開く（どちらもできたので）
        // 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」：
        // 現行は別のプログラム（Process.Start）で開き、顧客登録は開いたまま残る → Web 版も新しいタブで開く（前は同じタブで移っていた）
        return selRireki
          ? void window.open(`${window.location.pathname}#/yoyaku/${s(selRireki['予約段階']) === 'M' ? 'no016' : 'no008'}?yoyano=${encodeURIComponent(s(selRireki['予約番号']))}`, '_blank')
          : setMessages([{ title: '', message: '行を選択してください' }])
      case 'btnRyokinJyoho':
        return selSeikyu
          ? // 2026-12-02 No.23 請求情報（表示）ができたので開く。請求番号を渡す（現行と同じ）。2026-12-04 新しいタブで開く（現行 Process.Start）
            void window.open(`${window.location.pathname}#/seikyu/no023?seino=${encodeURIComponent(s(selSeikyu['請求番号']))}&from=no014&kokcd=${encodeURIComponent(kokcd)}`, '_blank')
          : setMessages([{ title: '', message: '行を選択してください' }])
    }
  }
  const disabled = (n: string) =>
    (
      ({
        btnKokyakuSyokai: dirty,
        btnShisetuYoyaku: mode !== 'modify' || dirty,
        btnComplete: !dirty || busy,
        btnRead: mode !== 'none',
        btnSaiban: mode === 'modify',
        btnPost: locked,
        // 現行：新規（登録前）は請求先住所がまだないので押せない
        btnSeiAdd: mode !== 'modify',
        btnRenAdd: mode !== 'modify',
        btnIhanAdd: locked,
        btnYoyakuRireki: !selRireki || dirty,
        btnRyokinJyoho: !selSeikyu || dirty,
      }) as Record<string, boolean>
    )[n] ?? false

  const tantoGrid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {/* 現行：更新日・登録日は非表示、先頭に「編集」ボタン */}
            {/* 2026/12/07 現行アプリとの見比べ：見出しは「編集」（現行 colBtnEdit.Name = "編集"。HeaderText が空なので Name が出る）、幅 39 */}
            {[['編集', 39], ['No.', 40], ['氏名', 150], ['氏名カナ', 150], ['所属', 150], ['TEL', 110], ['FAX', 110], ['携帯', 110], ['メール1', 170], ['メール2', 170], ['住所No', 60], ['非表示', 50]].map(([h, w]) => (
              <th key={String(h)} style={{ width: Number(w), cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {visibleTanto.map((x) => (
            // 現行：削除フラグ 1 の行はグレー（175,175,175）
            <tr key={x.no} style={{ background: x.delflg === '1' ? 'rgb(175,175,175)' : undefined }}>
              <td>
                <button type="button" className="win-btn-cell" disabled={locked} onClick={() => setTantoDlg({ mode: 'edit', row: x })}>
                  編集
                </button>
              </td>
              <td>{x.no}</td>
              <td>{x.renkj}</td>
              <td>{x.renkn}</td>
              <td>{x.rensyo}</td>
              <td>{x.rentel}</td>
              <td>{x.renfax}</td>
              <td>{x.renkei}</td>
              <td>{x.mail1}</td>
              <td>{x.mail2}</td>
              <td>{x.seikyujno}</td>
              <td>{x.delflg}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
  const ihanGrid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {/* 2026/12/07 現行アプリとの見比べ：見出しは「編集」（現行 colBtnEdit.Name = "編集"、幅 80） */}
            <th style={{ width: 80, cursor: 'default' }}>編集</th>
            <th style={{ width: 80, cursor: 'default' }}>事故ｺｰﾄﾞ</th>
            <th style={{ width: 100, cursor: 'default' }}>登録日</th>
            <th style={{ width: 900, cursor: 'default' }}>違反内容</th>
          </tr>
        </thead>
        <tbody>
          {ihan.map((r) => (
            <tr key={r.key}>
              <td>
                <button type="button" className="win-btn-cell" disabled={locked} onClick={() => setIhanDlg({ mode: 'edit', row: r })}>
                  編集
                </button>
              </td>
              <td className="text-center">{r.jikocd}</td>
              <td className="text-center">{ymdSlash(r.entymd)}</td>
              <td>{r.biko}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={fieldOf}
        onButton={onButton}
        disabled={disabled}
        // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行 pnlDetail.Enabled = False（ResetForm）。枠の中の文字も灰色
        off={(n) => n === 'pnlDetail' && locked}
        buttonClass={(n) => (n === 'btnComplete' && dirty ? 'win-magenta' : undefined)}
        text={(c) =>
          c.n === 'lblAlert' ? alert : c.n === 'lblAzkin' ? azukin : c.n === 'chkTDisp' ? (hideDel ? '全表示' : '非表示除く') : undefined
        }
        render={{
          dgvTanto: tantoGrid,
          dgvIhan: ihanGrid,
          dgvRireki: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={RIREKI_COLS}
              rows={rirekiView}
              rowKey={(r) => s(r['予約番号'])}
              storageKey="no014.rireki"
              onSelect={setSelRireki}
              rowStyle={rirekiStyle}
              hideToolbar
              startEmpty={false}
              onMessage={(title, message) => setMessages([{ title, message }])}
            />
          ),
          dgvSeikyu: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={SEIKYU_COLS}
              rows={seikyu}
              rowKey={(r) => s(r['請求番号'])}
              storageKey="no014.seikyu"
              onSelect={setSelSeikyu}
              hideToolbar
              startEmpty={false}
              onMessage={(title, message) => setMessages([{ title, message }])}
            />
          ),
        }}
      />
      <No014TantoDialog
        show={tantoDlg !== null}
        mode={tantoDlg?.mode ?? 'add'}
        row={tantoDlg?.row ?? null}
        count={tanto.length}
        kokcd={kokcd}
        kokkj={f.kokkj}
        webPassSet={webPassSet}
        webPass={webPass}
        onClose={(d, p) => {
          if (d && tantoDlg) {
            if (p !== undefined && p !== webPass) setWebPass(p)
            setTanto(applyTanto(tanto, tantoDlg.mode, tantoDlg.row?.no ?? 0, d))
            setDirty(true)
          }
          setTantoDlg(null)
        }}
      />
      <No014IhanDialog
        show={ihanDlg !== null}
        mode={ihanDlg?.mode ?? 'add'}
        row={ihanDlg?.row ?? null}
        jiko={combos?.jiko ?? []}
        loginName={user.loginName}
        onClose={(d) => {
          if (d && ihanDlg) {
            const target = ihanDlg.row
            if (d === 'delete') setIhan(ihan.filter((x) => x.key !== target?.key))
            else if (ihanDlg.mode === 'add' || !target) setIhan(sortIhan([...ihan, { key: ++ihanKey.current, ...d }]))
            else setIhan(sortIhan(ihan.map((x) => (x.key === target.key ? { ...x, ...d } : x))))
            setDirty(true)
          }
          setIhanDlg(null)
        }}
      />
      <No014SeikyuJDialog show={seikyujDlg} kokcd={kokcd} kokkj={f.kokkj} onClose={() => setSeikyujDlg(false)} />
      <ConfirmDialog
        title="警告"
        message={confirm?.message ?? null}
        defaultCancel
        onClose={(yes) => {
          const then = confirm?.then
          setConfirm(null)
          if (yes && then) then()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
