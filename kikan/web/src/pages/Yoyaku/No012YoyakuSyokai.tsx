// No.12 予約照会（現行 Act.Yoyaku.YoyakuSyokai の FormYoyakuSyokai）
//
// 現行のまま再現したもの：
//   ・検索条件設定：顧客コード・顧客名・使用日・利用終了日・仮予約締日（「指定する」で日付を入れられる）・催物名・連絡者名・電話番号、
//     予約段階（引合い・仮予約確認書・事業計画書・予約申込書・本予約…。「全てチェック/外す」）、担当者・＊担当者（片方だけ）、
//     使用施設・使用部屋（使用日の名前）・使用目的・内容、直前割引・WEB申込・市負担適用・優先（理由）・減免（理由）・キャン中・
//     ネット利用（回線工事）・特記事項 1〜3
//   ・検索開始：予約番号の数が 9999 を超えたら「予約番号数が10000件を越えるため検索条件を設定してください。」。0 件なら「条件に合うデータが見つかりませんでした」
//   ・予約番号単位：予約ごとに一番小さい枝番だけ（予約枝番数は空）。取消枝番 除く：取消の枝番を出さない
//   ・取消の枝番の行は灰色。顧客コードを受け取って開いたときはすぐ読む（件数・メッセージなし）
//   ・下のボタンは行を選んでいないと「行を選択してください」（一覧を読むと 1 行目が選ばれている）
//   ・施設予約：予約段階が「見積」なら見積のみ登録（No.16）、ほかは施設予約（No.8）。No.8 から開いたときは見積照会・予約変更履歴は押せない
// Web版で変えたところ（docs/画面/No012_予約照会.md）：
//   ・コンボは選ぶだけ（現行は番号を打てて、違えば「…が正しくありません。」）。使用部屋は施設を選ぶまで押せない
//   ・予約変更履歴は新しいタブで No.13 を開く。見積照会（No.18）は新しいタブで開く（2026-12-03）。見積のみ登録（No.16）は予約番号で開く（2026-12-03）
//   ・同じ予約番号の中は枝番の順（現行は決めていなかった）
// 2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no012.json'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../../lib/useEnterNext'

const TITLE = '予約照会'
const API = '/yoyaku/no012'

/** 現行 SettingDataGridColumns（電話番号・取消FLG は隠す） */
const COLUMNS: KanriColumn[] = [
  { key: '予約番号', caption: '予約番号', width: 70 },
  { key: '枝番', caption: '枝番', width: 30, align: 'right' },
  { key: '使用日', caption: '使用日', width: 100 },
  { key: '曜日', caption: '曜日', width: 30 },
  { key: '連絡者名', caption: '連絡者名', width: 100 },
  { key: '催物名', caption: '催物名', width: 460 },
  { key: '開始日', caption: '開始日', width: 100 },
  { key: '終了日', caption: '終了日', width: 100 },
  { key: '顧客名', caption: '顧客名', width: 150 },
  { key: '使用施設', caption: '使用施設', width: 160 },
  { key: '使用部屋', caption: '使用部屋', width: 150 },
  { key: '予約段階', caption: '予約段階', width: 90 },
  { key: '請求状態', caption: '請求状態', width: 90 },
  { key: '仮予約締日', caption: '仮予約締日', width: 100 },
  { key: '予約担当者', caption: '予約担当者', width: 120 },
]

const CHKS = ['hikiai', 'kaknin1', 'kaknin2', 'jigyo1', 'jigyo2', 'jigyo3', 'shinsei1', 'shinsei2', 'yoyaku', 'event', 'mitu', 'torikeshi', 'tenken', 'hiki'] as const
type Chk = (typeof CHKS)[number]
/** 画面の部品名 → 段階 */
const CHK_CTL: Record<string, Chk> = {
  chkHikiai: 'hikiai',
  chkKaknin1: 'kaknin1',
  chkKaknin2: 'kaknin2',
  chkJigyo1: 'jigyo1',
  chkJigyo2: 'jigyo2',
  chkJigyo3: 'jigyo3',
  chkShinsei1: 'shinsei1',
  chkShinsei2: 'shinsei2',
  chkYoyaku: 'yoyaku',
  chkEvent: 'event',
  chkMitu: 'mitu',
  chkTorikeshi: 'torikeshi',
  chkTenken: 'tenken',
  chkHiki: 'hiki',
}
const NO_CHK = Object.fromEntries(CHKS.map((k) => [k, false])) as Record<Chk, boolean>

type Row = Record<string, string>
interface Combos {
  tanto: Row[]
  tantoA: Row[]
  shisetu: Row[]
  mokuteki: Row[]
  naiyo: Row[]
  usen: Row[]
  gen: Row[]
  tokki: Row[]
}
interface Result {
  ycount: number | null
  ecount: number | null
  rows: KanriRow[]
  messages: Message[]
}

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
/** 現行 ToString("#,##0") */
const fmt = (n: number | null) => (n === null ? '' : n.toLocaleString('ja-JP'))
/** 現行：特記事項のコンボは「コードを 3 桁にした右 2 桁 : 名前」 */
const tokkiCd = (cd: string) => String(Number(cd) || 0).padStart(3, '0').slice(-2)
/** PostgreSQL は英字の別名を小文字にする（特記事項CD → 特記事項cd） */
const col = (r: Row, name: string) => String(r[name] ?? r[name.toLowerCase()] ?? '')

interface Props {
  user?: LoginUser
  /** 現行 New(vstrKokcd …)：顧客コードを受け取ったら開いたときに読む */
  kokcd?: string
  onClose: () => void
  /** No.8 施設予約から開いたとき（現行 gfrmYTouroku）：「施設予約」で選んだ予約を No.8 で読む */
  fromNo8?: { onPick: (yoyano: string) => void }
}

export default function No012YoyakuSyokai({ kokcd: initKokcd = '', onClose, fromNo8 }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [heyaList, setHeyaList] = useState<Row[]>([])
  const [kokcd, setKokcd] = useState(initKokcd)
  const [koknm, setKoknm] = useState('')
  const [tel, setTel] = useState('')
  const [saiji, setSaiji] = useState('')
  const [rennm, setRennm] = useState('')
  // 期間（「指定する」・開始・終了）
  const [siyoub, setSiyoub] = useState(false)
  const [sta, setSta] = useState(today())
  const [end, setEnd] = useState(today())
  const [rendb, setRendb] = useState(false)
  const [rsta, setRsta] = useState(today())
  const [rend, setRend] = useState(today())
  const [simeb, setSimeb] = useState(false)
  const [ssta, setSsta] = useState(today())
  const [send, setSend] = useState(today())
  const [chk, setChk] = useState<Record<Chk, boolean>>(NO_CHK)
  // 現行 ChkFLG（「全てチェック/外す」の次の動き。クリアでは戻さない）
  const chkFlg = useRef(false)
  const [tanto, setTanto] = useState('')
  const [tantoA, setTantoA] = useState('')
  const [shisetu, setShisetu] = useState('')
  const [heya, setHeya] = useState('')
  const [mokuteki, setMokuteki] = useState('')
  const [naiyo, setNaiyo] = useState('')
  const [wari, setWari] = useState(false)
  const [web, setWeb] = useState(false)
  const [sftn, setSftn] = useState(false)
  const [usen, setUsen] = useState(false)
  const [usenCd, setUsenCd] = useState('')
  const [gen, setGen] = useState(false)
  const [genCd, setGenCd] = useState('')
  const [can, setCan] = useState(false)
  const [net, setNet] = useState(false)
  const [kkg, setKkg] = useState<'all' | 'ari' | 'nasi'>('all')
  const [tokki, setTokki] = useState<[string, string, string]>(['', '', ''])
  const [rows, setRows] = useState<KanriRow[]>([])
  const [ycount, setYcount] = useState<number | null>(null)
  const [ecount, setEcount] = useState<number | null>(null)
  const [selected, setSelected] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const body = (mode: string) => ({
    mode,
    kokcd,
    koknm,
    tel,
    saiji,
    rennm,
    chk,
    useday: siyoub ? [sta, end] : null,
    endday: rendb ? [rsta, rend] : null,
    kysymd: simeb ? [ssta, send] : null,
    wari,
    web,
    sftn,
    usen,
    usenCd,
    gen,
    genCd,
    can,
    net,
    kkg,
    tokki: tokki.map((i) => (i === '' || !combos ? '' : tokkiCd(col(combos.tokki[Number(i)], '特記事項CD')))),
    // 現行：担当者が入っていれば担当者、なければ＊担当者
    tanto: tanto || tantoA,
    shisetu,
    heya,
    mokuteki,
    naiyo,
  })

  const run = async (mode: 'search' | 'tcut' | 'yoyaku' | 'load') => {
    if (busy) return
    setBusy(true)
    // 現行：押したらまず件数を空にして一覧を消す
    setYcount(null)
    setEcount(null)
    setRows([])
    setSelected(null)
    try {
      const r = await apiSend<Result>('POST', `${API}/search`, body(mode))
      const list = r.rows.map((x, i) => ({ ...x, __i: String(i) }))
      setYcount(r.ycount)
      setEcount(r.ecount)
      setRows(list)
      // 現行：一覧を読むと 1 行目が選ばれている（CurrentCellAddress）
      setSelected(list.length > 0 ? '0' : null)
      if (r.messages.length > 0) setMessages(r.messages)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    // No.8 から開いたときは No.8 の題名のまま
    if (!fromNo8) document.title = TITLE
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
    // 現行 Load：顧客コードを受け取っていればすぐ読む
    if (initKokcd !== '') void run('load')
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 部屋のコンボ（現行 SetShisetu：使用日・利用終了日の「指定する」の終わりの日（両方なら遅いほう）、なければ今日の名前で出す。選んでいた部屋はそのまま）
  const heyaDay = (siyoub && rendb ? (end >= rend ? end : rend) : siyoub ? end : rendb ? rend : today()).replace(/-/g, '')
  useEffect(() => {
    if (shisetu === '') {
      setHeyaList([])
      setHeya('')
      return
    }
    apiGet<{ list: Row[] }>(`${API}/heya?sisecd=${encodeURIComponent(shisetu)}&siyoubi=${heyaDay}`)
      .then((r) => {
        setHeyaList(r.list)
        setHeya((h) => (r.list.some((x) => col(x, '部屋コード') === h) ? h : ''))
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [shisetu, heyaDay])

  // 現行 btnClear_Click（ChkFLG はそのまま）
  const clear = () => {
    setKokcd('')
    setKoknm('')
    for (const f of [setSta, setEnd, setRsta, setRend, setSsta, setSend]) f(today())
    setSiyoub(false)
    setRendb(false)
    setSimeb(false)
    setTel('')
    setSaiji('')
    setRennm('')
    setChk(NO_CHK)
    setTanto('')
    setTantoA('')
    setShisetu('')
    setHeya('')
    setMokuteki('')
    setNaiyo('')
    setWari(false)
    setWeb(false)
    setSftn(false)
    setUsen(false)
    setGen(false)
    setCan(false)
    setNet(false)
    setKkg('all')
    setUsenCd('')
    setGenCd('')
    setYcount(null)
    setEcount(null)
    setTokki(['', '', ''])
    setRows([])
    setSelected(null)
    formRef.current?.querySelector<HTMLInputElement>('[aria-label="txtKokCd"]')?.focus()
  }

  // 現行 btnChkCLR_Click：全部に印を付ける／外すを交互に
  const chkAll = () => {
    const v = !chkFlg.current
    chkFlg.current = v
    setChk(Object.fromEntries(CHKS.map((k) => [k, v])) as Record<Chk, boolean>)
  }

  const current = (): KanriRow | null => {
    const r = selected === null ? null : (rows.find((x) => x.__i === selected) ?? null)
    if (!r) setMessages([{ title: '', message: '行を選択してください' }])
    return r
  }

  const moveShisetu = () => {
    const r = current()
    if (!r) return
    const no = String(r['予約番号'])
    // 現行：予約段階が「見積」なら見積のみ登録（FormMitumoriSakusei）
    // 2026-12-03 No.16 見積のみ登録ができたので開く（No.8 から開いたときも見積のみ登録へ移る）
    if (r['予約段階'] === '見積') return void (window.location.hash = `#/yoyaku/no016?yoyano=${encodeURIComponent(no)}`)
    if (fromNo8) return fromNo8.onPick(no)
    window.location.hash = `#/yoyaku/no008?yoyano=${encodeURIComponent(no)}`
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnClear':
        return clear()
      case 'btnSearch':
        return void run('search')
      case 'btnYoyaku':
        return void run('yoyaku')
      case 'btnTCut':
        return void run('tcut')
      case 'btnChkCLR':
        return chkAll()
      case 'btnMoveShisetsuYoyaku':
        return moveShisetu()
      case 'btnMitsumoriSyokai':
      {
        // 現行：Act.Yoyaku.MitumoriSyokaiStart.exe を予約番号で開く（別のプログラム）。Web版は新しいタブで No.18（2026-12-03 古屋さん依頼「見積 No.18 見積照会」）
        const r = current()
        if (r) window.open(`${window.location.pathname}#/yoyaku/no018?yoybn=${encodeURIComponent(String(r['予約番号']))}`, '_blank')
        return
      }
      case 'btnYoyakuRireki': {
        // 現行：Act.Yoyaku.YoyakuhenkouRirekiStart.exe を予約番号で開く（別のプログラム）。Web版は新しいタブで No.13
        const r = current()
        if (r) window.open(`${window.location.pathname}#/yoyaku/no013?yoyano=${encodeURIComponent(String(r['予約番号']))}`, '_blank')
        return
      }
    }
  }

  const codeItems = (list: Row[] | undefined, cd: string, nm: string) => (list ?? []).map((r) => ({ value: col(r, cd), label: `${col(r, cd)} : ${col(r, nm)}` }))
  const tokkiItems = (combos?.tokki ?? []).map((r, i) => ({ value: String(i), label: `${tokkiCd(col(r, '特記事項CD'))} : ${col(r, '特記事項')}` }))
  const date = (v: string, set: (s: string) => void, on: boolean, after?: (s: string) => void): FieldBind => ({
    value: v,
    disabled: !on,
    onChange: (s) => {
      if (s === '') return
      set(s)
      after?.(s)
    },
  })

  const field = (c: DCtl): FieldBind | undefined => {
    const k = CHK_CTL[c.n]
    if (k) return { checked: chk[k], onCheck: (v) => setChk((x) => ({ ...x, [k]: v })) }
    switch (c.n) {
      case 'txtKokCd':
        return { value: kokcd, onChange: setKokcd }
      case 'txtKokNm':
        return { value: koknm, onChange: setKoknm }
      case 'txtTelNum':
        return { value: tel, onChange: setTel }
      case 'txtSaijiNm':
        return { value: saiji, onChange: setSaiji }
      case 'txtRenNm':
        return { value: rennm, onChange: setRennm }
      case 'txtYcount':
        return { value: fmt(ycount), readOnly: true, align: 'right' }
      case 'txtEcount':
        return { value: fmt(ecount), readOnly: true, align: 'right' }
      case 'chkSiyoub':
        return { checked: siyoub, onCheck: setSiyoub }
      // 現行 dtpStaymd_ValueChanged など：開始が終了より後なら、終了を開始に合わせる
      case 'dtpStaymd':
        return date(sta, setSta, siyoub, (s) => setEnd((e) => (e < s ? s : e)))
      case 'dtpEndymd':
        return date(end, setEnd, siyoub)
      case 'chkRendb':
        return { checked: rendb, onCheck: setRendb }
      case 'dtpRstaymd':
        return date(rsta, setRsta, rendb, (s) => setRend((e) => (e < s ? s : e)))
      case 'dtpRendymd':
        return date(rend, setRend, rendb)
      case 'chkSimeb':
        return { checked: simeb, onCheck: setSimeb }
      case 'dtpSisymd':
        return date(ssta, setSsta, simeb, (s) => setSend((e) => (e < s ? s : e)))
      case 'dtpSieymd':
        return date(send, setSend, simeb)
      // 現行 cmbTanto_TextChanged・cmbTantoA_TextChanged：片方に入れると、もう片方は入れられない
      case 'cmbTanto':
        return { value: tanto, onChange: setTanto, disabled: tantoA !== '', items: codeItems(combos?.tanto, '担当者コード', '担当者名漢字') }
      case 'cmbTantoA':
        return { value: tantoA, onChange: setTantoA, disabled: tanto !== '', items: codeItems(combos?.tantoA, '担当者コード', '担当者名漢字') }
      case 'cmbShisetsu':
        return { value: shisetu, onChange: setShisetu, items: codeItems(combos?.shisetu, '施設コード', '施設名漢字') }
      case 'cmbHeya':
        // 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」：
        // 現行は部屋のコンボを止めず、施設が空のまま押すと「先に施設コードを選択してください。」を出して一覧を開かない（cmbHeya_MouseDown・cmbHeya_DropDown）
        return {
          value: heya,
          onChange: setHeya,
          items: codeItems(heyaList, '部屋コード', '部屋名'),
          onMouseDown: (e) => {
            if (shisetu !== '') return
            e.preventDefault()
            setMessages([{ title: '警告', message: '先に施設コードを選択してください。' }])
          },
        }
      case 'cmbMokuteki':
        return { value: mokuteki, onChange: setMokuteki, items: codeItems(combos?.mokuteki, '目的コード', '目的名漢字') }
      case 'cmbNaiyo':
        return { value: naiyo, onChange: setNaiyo, items: codeItems(combos?.naiyo, '内容コード', '内容名漢字') }
      case 'Chkwari':
        return { checked: wari, onCheck: setWari }
      case 'Chkweb':
        return { checked: web, onCheck: setWeb }
      case 'Chksftn':
        return { checked: sftn, onCheck: setSftn }
      // 現行 Chkusen_CheckedChanged・Chkgen_CheckedChanged：印があるときだけ理由を選べる
      case 'Chkusen':
        return { checked: usen, onCheck: setUsen }
      case 'cmbUsen':
        return { value: usenCd, onChange: setUsenCd, disabled: !usen, items: codeItems(combos?.usen, '優先コード', '優先名漢字') }
      case 'Chkgen':
        return { checked: gen, onCheck: setGen }
      case 'cmbGen':
        return { value: genCd, onChange: setGenCd, disabled: !gen, items: codeItems(combos?.gen, '減免コード', '減免名漢字') }
      case 'Chkcan':
        return { checked: can, onCheck: setCan }
      // 現行 ChkNet_CheckedChanged：印を付けると回線工事を選べる。付けても外しても「有/無全て」に戻す
      case 'ChkNet':
        return {
          checked: net,
          onCheck: (v) => {
            setNet(v)
            setKkg('all')
          },
        }
      case 'radKKG_ALL':
        return { checked: kkg === 'all', onCheck: () => setKkg('all'), disabled: !net }
      case 'radKKG_ARI':
        return { checked: kkg === 'ari', onCheck: () => setKkg('ari'), disabled: !net }
      case 'radKKG_NASI':
        return { checked: kkg === 'nasi', onCheck: () => setKkg('nasi'), disabled: !net }
      case 'cmbTokki1':
      case 'cmbTokki2':
      case 'cmbTokki3': {
        const i = Number(c.n.slice(-1)) - 1
        return {
          value: tokki[i],
          onChange: (v) => setTokki((t) => t.map((x, j) => (j === i ? v : x)) as [string, string, string]),
          items: tokkiItems,
        }
      }
    }
    return undefined
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行 KKGgrp は Enabled=False で、ネット利用に印を付けると使える（ChkNet_CheckedChanged）
        off={(n) => n === 'KKGgrp' && !net}
        // 現行 Load：No.8 から開いたときは見積照会・予約変更履歴は押せない
        disabled={(n) => (['btnSearch', 'btnYoyaku', 'btnTCut'].includes(n) ? busy : fromNo8 ? n === 'btnMitsumoriSyokai' || n === 'btnYoyakuRireki' : false)}
        render={{
          dgvYoyaku: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No012YoyakuSyokai"
              startEmpty={false}
              hideToolbar
              selectedKey={selected}
              // 一覧が入れ替わったときの「選んでいない」（null）は使わない（読んだら 1 行目を選ぶため。消すのは run・clear）
              onSelect={(r) => {
                if (r) setSelected(String(r.__i))
              }}
              // 現行 dgvYoyaku_CellFormatting：取消の枝番（取消FLG＝2）は灰色
              rowStyle={(r) => (r['取消FLG'] === '2' ? { background: '#D3D3D3' } : undefined)}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
