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
// まだ作っていないもの（押すと「準備中」）：施設予約・見積のみ作成（別の画面）
// 料金情報は 2026-12-02 No.23 請求情報（表示）を開くようにした
// Web 予約側の会員（web_kokyaku）のパスワードは読まない・書かない（確認事項 4。docs/画面/No014_顧客登録.md）
// 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」「No.14 顧客登録の残りを作る」
import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../Common/useEnterNext'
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
      }>(`${API}/kokyaku?kokcd=${encodeURIComponent(cd)}`)
      const form = toForm(r.kokyaku, combosRef.current)
      setKokcd(r.kokcd)
      setF(form)
      setBikoOrg(s(r.kokyaku.biko))
      setBefore({ kokkj: form.kokkj, kokkn: form.kokkn, kokpst: form.kokpst, addr1: form.addr1, addr2: form.addr2, addr3: form.addr3, addr4: form.addr4 })
      setTanto(r.tanto.map(toTanto).sort((a, b) => a.no - b.no))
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
  const txt = (k: keyof Form) => (e: React.ChangeEvent<HTMLInputElement>) => edit({ [k]: e.target.value.replace(/[\r\n]/g, '') } as Partial<Form>)
  const locked = mode === 'none' // 現行 pnlDetail.Enabled = False

  const field = (label: string, k: keyof Form, max: number, width = 260, extra?: Partial<React.InputHTMLAttributes<HTMLInputElement>>) => (
    <div className="d-flex align-items-center mb-1">
      <span className="no014-label">{label}</span>
      <input className="win-input" style={{ width, height: 24 }} maxLength={max} value={String(f[k])} onChange={txt(k)} disabled={locked} {...extra} />
    </div>
  )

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

  const notYet = (title: string) => setMessages([{ title: TITLE, message: `「${title}」は準備中です。` }])

  const visibleTanto = tanto.filter((t) => !hideDel || t.delflg !== '1')

  return (
    <div className="p-3" ref={formRef} style={{ maxWidth: 1600 }}>
      <div className="d-flex align-items-start mb-2 gap-2">
        <h4 className="flex-grow-1 mb-0">{TITLE}</h4>
        <Button variant="light" className="border" onClick={() => onNavigate('#/yoyaku/no015')} disabled={dirty}>
          顧客照会
        </Button>
        <Button variant="light" className="border" onClick={() => notYet('施設予約')} disabled={mode !== 'modify' || dirty}>
          施設予約
        </Button>
        <Button variant="light" className="border" onClick={() => void save()} disabled={!dirty || busy} style={dirty ? { color: 'fuchsia' } : undefined}>
          登録/更新
        </Button>
        <Button variant="light" className="border" onClick={clear}>
          クリア
        </Button>
        <Button variant="light" className="border" onClick={() => askIfDirty('編集中ですが閉じてもよろしいですか。', onClose)}>
          閉じる
        </Button>
      </div>

      <div className="d-flex align-items-center gap-2 mb-2">
        <span>顧客CD</span>
        <input
          ref={kokcdRef}
          className="win-input"
          style={{ width: 110, height: 24 }}
          value={kokcd}
          onChange={(e) => setKokcd(e.target.value)}
          readOnly={mode !== 'none'}
          inputMode="numeric"
        />
        <Button size="sm" variant="light" className="border" onClick={() => void read(kokcd)} disabled={mode !== 'none'}>
          読込
        </Button>
        <Button size="sm" variant="light" className="border" onClick={() => void saiban()} disabled={mode === 'modify'}>
          採番
        </Button>
        <span className="ms-3">業種：</span>
        <select
          className="win-input"
          style={{ width: 240, height: 24 }}
          value={f.gyocd}
          onChange={(e) => setF({ ...f, gyocd: e.target.value })}
          disabled={mode !== 'none'}
          aria-label="業種"
        >
          <option value="" />
          {combos?.gyo.map((g) => (
            <option key={g.cd} value={g.cd}>
              {g.cd} : {g.nihong ?? ''}
            </option>
          ))}
        </select>
      </div>

      <div className="d-flex flex-wrap gap-4">
        <fieldset className="border rounded px-3 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">顧客情報</legend>
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">顧客名 ：</span>
            <input
              ref={kokkjRef}
              className="win-input"
              style={{ width: 360, height: 24 }}
              maxLength={60}
              value={f.kokkj}
              onChange={txt('kokkj')}
              disabled={locked}
              onBlur={() => {
                // 現行 txtKokkj_Leave：略称が空なら、顧客名の先頭15文字を入れる
                if (f.kokrya === '' && f.kokkj !== '') edit({ kokrya: f.kokkj.substring(0, 15) })
              }}
            />
          </div>
          {field('顧客名カナ ：', 'kokkn', 40, 360)}
          {field('顧客名略称 ：', 'kokrya', 15, 360)}
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">郵便番号 ：</span>
            <input className="win-input" style={{ width: 110, height: 24 }} maxLength={10} value={f.kokpst} onChange={txt('kokpst')} disabled={locked} />
            <Button size="sm" variant="light" className="border ms-2" onClick={() => void post()} disabled={locked}>
              郵便番号検索
            </Button>
          </div>
          {field('県 ：', 'addr1', 8, 110)}
          {field('市区 ：', 'addr2', 10, 260)}
          {field('町村番地 ：', 'addr3', 42, 360)}
          {field('方書き ：', 'addr4', 40, 360)}
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">担当者 ：</span>
            <select className="win-input" style={{ width: 240, height: 24 }} value={f.tantcd} onChange={(e) => edit({ tantcd: e.target.value })} disabled={locked}>
              <option value="" />
              {combos?.tanto.map((t) => (
                <option key={t.担当者コード} value={t.担当者コード}>
                  {t.担当者コード} : {t.担当者名 ?? ''}
                </option>
              ))}
            </select>
          </div>
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">留意区分 ：</span>
            <select className="win-input" style={{ width: 240, height: 24 }} value={f.ryucd} onChange={(e) => edit({ ryucd: e.target.value })} disabled={locked}>
              <option value="" />
              {combos?.ryu.map((r) => (
                <option key={r.留意区分} value={r.留意区分}>
                  {r.留意区分} : {r.留意内容 ?? ''}
                </option>
              ))}
            </select>
          </div>
          <div className="d-flex gap-3 mt-1">
            <label className="win-radio">
              <input type="checkbox" checked={f.otoflg} onChange={(e) => edit({ otoflg: e.target.checked })} disabled={locked} />
              音注意顧客
            </label>
            <label className="win-radio">
              <input type="checkbox" checked={f.syuflg} onChange={(e) => edit({ syuflg: e.target.checked })} disabled={locked} />
              収益団体
            </label>
            <label className="win-radio">
              {/* 現行も押せない（ChkSftn.Enabled = False） */}
              <input type="checkbox" checked={f.sftnflg} readOnly disabled />
              市負担可
            </label>
          </div>
        </fieldset>

        <fieldset className="border rounded px-3 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">代表者情報</legend>
          {field('氏名 ：', 'daikj', 20)}
          {field('氏名カナ ：', 'daikn', 20)}
          {field('役職名 ：', 'daiyak', 40)}
          {field('勤務先 ：', 'daikin', 40)}
          {field('TEL ：', 'daitel', 13, 160)}
          {field('FAX ：', 'daifax', 13, 160)}
        </fieldset>
      </div>

      <fieldset className="border rounded px-3 pb-2 mt-2">
        <legend className="float-none w-auto px-1 fs-6 mb-0">連絡者情報</legend>
        <label className="win-radio mb-1">
          <input type="checkbox" checked={hideDel} onChange={(e) => setHideDel(e.target.checked)} />
          {/* 現行：チェックすると文言が「全表示」に変わる */}
          {hideDel ? '全表示' : '非表示除く'}
        </label>
        <div className="kanri-grid" style={{ maxHeight: 200 }}>
          <table style={{ tableLayout: 'fixed' }}>
            <thead>
              <tr>
                {/* 現行：更新日・登録日は非表示、先頭に「編集」ボタン */}
                {['', 'No.', '氏名', '氏名カナ', '所属', 'TEL', 'FAX', '携帯', 'メール1', 'メール2', '住所No', '非表示'].map((h) => (
                  <th key={h} style={{ cursor: 'default' }}>
                    {h}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {visibleTanto.map((t) => (
                // 現行：削除フラグ 1 の行はグレー（175,175,175）
                <tr key={t.no} style={{ background: t.delflg === '1' ? 'rgb(175,175,175)' : undefined }}>
                  <td>
                    <button type="button" className="win-btn-cell" disabled={locked} onClick={() => setTantoDlg({ mode: 'edit', row: t })}>
                      編集
                    </button>
                  </td>
                  <td>{t.no}</td>
                  <td>{t.renkj}</td>
                  <td>{t.renkn}</td>
                  <td>{t.rensyo}</td>
                  <td>{t.rentel}</td>
                  <td>{t.renfax}</td>
                  <td>{t.renkei}</td>
                  <td>{t.mail1}</td>
                  <td>{t.mail2}</td>
                  <td>{t.seikyujno}</td>
                  <td>{t.delflg}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="d-flex gap-2 mt-1">
          {/* 現行：新規（登録前）は請求先住所がまだないので押せない */}
          <Button size="sm" variant="light" className="border" disabled={mode !== 'modify'} onClick={() => setTantoDlg({ mode: 'add', row: null })}>
            連絡者追加
          </Button>
        </div>
      </fieldset>

      <div className="d-flex flex-wrap gap-4 mt-2">
        <div>
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">減免理由 ：</span>
            <select className="win-input" style={{ width: 240, height: 24 }} value={f.genmcd} onChange={(e) => edit({ genmcd: e.target.value })} disabled={locked}>
              <option value="" />
              {combos?.genm.map((g) => (
                <option key={g.cd} value={g.cd}>
                  {g.cd} : {g.nihong ?? ''}
                </option>
              ))}
            </select>
          </div>
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">減免率 ：</span>
            <input
              type="number"
              min={0}
              max={100}
              className="win-input"
              style={{ width: 80, height: 24 }}
              value={f.genmri}
              onChange={(e) => edit({ genmri: e.target.value })}
              disabled={locked}
              onBlur={() => {
                // 現行 numGenmri_Validating（タイトルも現行のまま「備品予約」）
                const n = Math.min(100, Math.max(0, Math.trunc(Number(f.genmri) || 0)))
                if (n > 0 && f.genmcd === '') {
                  setMessages([{ title: '備品予約', message: '減免理由を選択してください。' }])
                  edit({ genmri: '0' })
                } else if (String(n) !== f.genmri) {
                  edit({ genmri: String(n) })
                }
              }}
            />
            <span className="ms-1">％</span>
          </div>
          <div className="d-flex align-items-start mb-1">
            <span className="no014-label">顧客備考 ：</span>
            <textarea className="win-input" style={{ width: 480, height: 80 }} value={f.biko} onChange={(e) => edit({ biko: e.target.value })} disabled={locked} />
          </div>
          <label className="win-radio mt-1">
            <input type="checkbox" checked={f.delflg} onChange={(e) => edit({ delflg: e.target.checked })} disabled={locked} />
            照会対象外にする
          </label>
        </div>
        <div>
          {/* 現行：最終利用日・次回利用日は非表示 */}
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">登録年月日 ：</span>
            <span className="win-input no014-value" style={{ width: 110 }}>
              {mode === 'modify' ? ymdSlash(f.entymd) : ''}
            </span>
          </div>
          <div className="d-flex align-items-center mb-1">
            <span className="no014-label">更新年月日 ：</span>
            <span className="win-input no014-value" style={{ width: 110 }}>
              {mode === 'modify' ? ymdSlash(f.rewtmd) : ''}
            </span>
          </div>
        </div>
        <div>
          {/* 現行 Label31「規約違反履歴」と dgvIhan（事故ｺｰﾄﾞ・登録日・違反内容、先頭に「編集」） */}
          <div className="d-flex align-items-center gap-2 mb-1">
            <span>規約違反履歴</span>
            <Button size="sm" variant="light" className="border" disabled={locked} onClick={() => setIhanDlg({ mode: 'add', row: null })}>
              違反データ追加
            </Button>
          </div>
          <div className="kanri-grid" style={{ maxHeight: 120, width: 520 }}>
            <table style={{ tableLayout: 'fixed' }}>
              <thead>
                <tr>
                  <th style={{ width: 50, cursor: 'default' }} />
                  <th style={{ width: 60, cursor: 'default' }}>事故ｺｰﾄﾞ</th>
                  <th style={{ width: 90, cursor: 'default' }}>登録日</th>
                  <th style={{ cursor: 'default' }}>違反内容</th>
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
          <div className="d-flex align-items-center gap-2 mt-2">
            <span>請求者住所：</span>
            {/* 現行：新規（登録前）は押せない */}
            <Button size="sm" variant="light" className="border" disabled={mode !== 'modify'} onClick={() => setSeikyujDlg(true)}>
              表示編集
            </Button>
          </div>
        </div>
      </div>

      {/* 現行：アラート（未納・一部・過納）と預り金（返金予定／なし） */}
      <div className="d-flex gap-4 mt-2">
        <span>
          アラート：<span style={{ color: 'red', fontWeight: 'bold' }}>{alert}</span>
        </span>
        <span>
          預り金 ：<span style={{ color: azukin === '返金予定' ? 'red' : undefined, fontWeight: 'bold' }}>{azukin}</span>
        </span>
      </div>

      <div className="d-flex flex-wrap gap-4 mt-2">
        <div style={{ width: 640 }}>
          <div className="d-flex align-items-center gap-3 mb-1">
            <span>予約履歴</span>
            <label className="win-radio">
              <input type="checkbox" checked={hideTorikeshi} onChange={(e) => setHideTorikeshi(e.target.checked)} />
              取消済非表示
            </label>
            <label className="win-radio">
              <input type="checkbox" checked={hideMitumori} onChange={(e) => setHideMitumori(e.target.checked)} />
              見積のみ登録非表示
            </label>
            <Button
              size="sm"
              variant="light"
              className="border ms-auto"
              disabled={!selRireki || dirty}
              onClick={() =>
                selRireki
                  ? notYet(s(selRireki['予約段階']) === 'M' ? '見積のみ作成（No.16）' : '施設予約（No.8）')
                  : setMessages([{ title: '', message: '行を選択してください' }])
              }
            >
              選択した予約を表示
            </Button>
          </div>
          <KanriList
            columns={RIREKI_COLS}
            rows={rirekiView}
            rowKey={(r) => s(r['予約番号'])}
            storageKey="no014.rireki"
            onSelect={setSelRireki}
            rowStyle={rirekiStyle}
            hideToolbar
            startEmpty={false}
            height={220}
            onMessage={(title, message) => setMessages([{ title, message }])}
          />
        </div>
        <div style={{ width: 640 }}>
          <div className="d-flex align-items-center gap-3 mb-1">
            <span>料金履歴</span>
            <Button
              size="sm"
              variant="light"
              className="border ms-auto"
              disabled={!selSeikyu || dirty}
              onClick={() =>
                selSeikyu
                  ? // 2026-12-02 No.23 請求情報（表示）ができたので開く。請求番号を渡す（現行と同じ）
                    onNavigate(`#/seikyu/no023?seino=${encodeURIComponent(s(selSeikyu['請求番号']))}&from=no014&kokcd=${encodeURIComponent(kokcd)}`)
                  : setMessages([{ title: '', message: '行を選択してください' }])
              }
            >
              選択した料金情報を表示
            </Button>
          </div>
          <KanriList
            columns={SEIKYU_COLS}
            rows={seikyu}
            rowKey={(r) => s(r['請求番号'])}
            storageKey="no014.seikyu"
            onSelect={setSelSeikyu}
            hideToolbar
            startEmpty={false}
            height={220}
            onMessage={(title, message) => setMessages([{ title, message }])}
          />
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.14 {mode === 'add' ? '（新規）' : mode === 'modify' ? '（更新）' : ''}</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <No014TantoDialog
        show={tantoDlg !== null}
        mode={tantoDlg?.mode ?? 'add'}
        row={tantoDlg?.row ?? null}
        count={tanto.length}
        kokcd={kokcd}
        kokkj={f.kokkj}
        onClose={(d) => {
          if (d && tantoDlg) {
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
