// No.15 顧客照会（現行 Act.Yoyaku.KokyakuSyokai の FormKokyakuSyokai）
//
// 現行のまま再現したもの：
//   ・検索条件設定：顧客CD／郵便番号／顧客名／留意区分（「00 : 全て」）／担当者（「00000 : 全て」）／事故暦あり／
//     代表者・連絡者（初期は連絡者）／氏名／TEL＆FAX＆携帯。顧客CD を入れると、郵便番号・顧客名・事故暦・留意区分・担当者は入力不可
//   ・検索開始：0件なら「対象データが見つかりません」。件数は「n件」
//   ・一覧の列：代表者・連絡者で出す列を切り替える（SettingKokyakuGrid と同じ列・幅）。列名は現行の画面と同じ（DB の列名のまま）
//   ・クリア：条件を初期値に戻して一覧を消し、顧客CD にフォーカス
//   ・下のボタン：行を選ばずに押すと「行を選択してください」。一覧をクリックすると押せるようになる
//   ・Enter で次の欄へ（FormHanyo）
// Web版で変えたところ（docs/画面/No015_顧客照会.md）：
//   ・「顧客登録」は No.14 の画面（詳細表示）へ。施設予約・キャンセル待ち登録は「準備中」。見積のみ登録は No.16 を開く（2026-12-03）。分割請求登録は現行どおり何もしない
//   ・一覧は共通の KanriList（簡易絞込・並替が付く）
// 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no015.json'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = '顧客照会'
const API = '/yoyaku/no015'

interface RyuRow {
  留意区分: string
  留意内容: string | null
}
interface TantoRow {
  担当者コード: string
  担当者名: string | null
}

// 一覧の列（m_kokyaku_Read.sql の並び。PostgreSQL は英字の別名を小文字にするので「顧客cd」などになる）
const ALL_COLUMNS: { key: string; width: number }[] = [
  { key: '事故cd', width: 100 },
  { key: '業種コード', width: 100 },
  { key: '事故名称', width: 100 },
  { key: '顧客cd', width: 50 },
  { key: '顧客名称漢字', width: 100 },
  { key: '顧客名称カナ', width: 100 },
  { key: '顧客郵便番号', width: 60 },
  { key: '都道府県', width: 50 },
  { key: '市町村郡', width: 80 },
  { key: '町村以下', width: 100 },
  { key: '顧客住所方書き', width: 100 },
  { key: '備考', width: 100 },
  { key: '代表者漢字', width: 70 },
  { key: '代表者カナ', width: 100 },
  { key: '代表者役職', width: 100 },
  { key: '代表者勤務先', width: 100 },
  { key: '代表者電話番号', width: 80 },
  { key: '代表者ＦＡＸ', width: 80 },
  { key: '連絡者no', width: 20 },
  { key: '連絡者名漢字', width: 70 },
  { key: '連絡者名カナ', width: 80 },
  { key: '連絡者所属', width: 100 },
  { key: '連絡者メールアドレス１', width: 100 },
  { key: '連絡者メールアドレス２', width: 100 },
  { key: '連絡者電話番号', width: 80 },
  { key: '連絡者ＦＡＸ', width: 80 },
  { key: '連絡者携帯番号', width: 80 },
  { key: '減免理由', width: 100 },
  { key: '減免率', width: 20 },
  { key: '留意区分', width: 20 },
  { key: '担当者', width: 20 },
  { key: '音注意', width: 20 },
  { key: '市負担可', width: 20 },
  { key: '収益団体', width: 20 },
  { key: '削除flg', width: 100 },
]

/** 現行 SettingKokyakuGrid：代表者は 2〜17・19〜33、連絡者は 2〜11・18〜26 の列を出す */
function columnsFor(mode: 'dai' | 'ren' | 'all'): KanriColumn[] {
  // 2026/12/07 現行アプリとの見比べ：開いた直後（まだ検索していない）は、現行は Load で m_kokyaku_Read の全部の列を出したまま
  // （SettingKokyakuGrid は検索したときだけ）。事故cd・業種コード・代表者の列も、幅は DataGridView の既定の 100 で出る
  if (mode === 'all') return ALL_COLUMNS.map((c) => ({ key: c.key, caption: c.key, width: 100, align: c.key === '減免率' ? 'right' : undefined }))
  const show = (i: number) => (mode === 'dai' ? (i >= 2 && i <= 17) || (i >= 19 && i <= 33) : (i >= 2 && i <= 11) || (i >= 18 && i <= 26))
  return ALL_COLUMNS.map((c, i) => ({ ...c, i }))
    .filter((c) => show(c.i))
    .map((c) => ({ key: c.key, caption: c.key, width: c.width, align: c.key === '減免率' ? 'right' : undefined }))
}

interface Props {
  user?: LoginUser
  onNavigate?: (hash: string) => void
  onClose: () => void
  /** 選ぶための画面として開くとき（No.23 請求分割の「顧客照会」＝現行 Act.Seikyu の FormKokyakuSyokai）：配置と、「分割請求登録」で選んだ顧客CD（6桁） */
  pick?: {
    layout: DLayout
    onPick: (kokcd: string) => void
    /** 選ぶボタン（省略時は「分割請求登録」）。No.8 施設予約から開いたときは「施設予約」（現行 gfrmYTouroku がある btnMoveShisetsuYoyaku_Click）2026-12-03 */
    button?: string
    /** 「顧客登録」で No.14 を開く（呼び出し元の画面を残したまま。No.8 から開いたとき）2026-12-03 */
    openTouroku?: (kokcd: string) => void
  }
}

export default function No015KokyakuSyokai({ onNavigate, onClose, pick }: Props) {
  const [ryuList, setRyuList] = useState<RyuRow[]>([])
  const [tantoList, setTantoList] = useState<TantoRow[]>([])
  const [kokcd, setKokcd] = useState('')
  const [kokpst, setKokpst] = useState('')
  const [kokkj, setKokkj] = useState('')
  const [ryu, setRyu] = useState('') // '' = 00 : 全て
  const [tanto, setTanto] = useState('') // '' = 00000 : 全て
  const [jiko, setJiko] = useState(false)
  const [mode, setMode] = useState<'dai' | 'ren'>('ren')
  const [name, setName] = useState('')
  const [tel, setTel] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [shownMode, setShownMode] = useState<'dai' | 'ren' | 'all'>('all')
  const [selected, setSelected] = useState<KanriRow | null>(null)
  const [enabled, setEnabled] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  const kokcdRef = useRef<HTMLInputElement>(null)
  useEnterNext(formRef)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  useEffect(() => {
    if (!pick) document.title = TITLE
    apiGet<{ ryu: RyuRow[]; tanto: TantoRow[] }>(`${API}/combos`)
      .then((r) => {
        setRyuList(r.ryu)
        setTantoList(r.tanto)
      })
      .catch(fail)
    kokcdRef.current?.focus()
  }, [])

  // 顧客CD が入っていれば、ほかの条件は使えない（現行 txtKokcd_Clear）
  const lock = kokcd !== ''

  const search = async () => {
    if (busy) return
    setBusy(true)
    try {
      const q = new URLSearchParams({ mode })
      if (kokcd) q.set('kokcd', kokcd)
      if (!lock) {
        if (kokpst) q.set('kokpst', kokpst)
        if (kokkj) q.set('kokkj', kokkj)
        if (ryu) q.set('ryucd', ryu)
        if (tanto) q.set('tanto', tanto)
        if (jiko) q.set('jiko', '1')
      }
      if (name) q.set('name', name)
      if (tel) q.set('tel', tel)
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/search?${q.toString()}`)
      setShownMode(mode)
      setRows(r.rows)
      setEnabled(false)
      if (r.rows.length === 0) setMessages([{ title: TITLE, message: '対象データが見つかりません' }])
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  // 現行 Clear_Syori
  const clear = () => {
    setKokcd('')
    setKokpst('')
    setKokkj('')
    setTel('')
    setName('')
    setJiko(false)
    setMode('ren')
    setRyu('')
    setTanto('')
    setRows([])
    setEnabled(false)
    kokcdRef.current?.focus()
  }

  const selectedKokcd = (): string | null => {
    if (!selected) {
      setMessages([{ title: TITLE, message: '行を選択してください' }])
      return null
    }
    return String(selected['顧客cd'] ?? '')
  }

  const toTouroku = () => {
    const cd = selectedKokcd()
    if (cd === null) return
    if (pick?.openTouroku) return pick.openTouroku(cd)
    onNavigate?.(`#/yoyaku/no014?kokcd=${encodeURIComponent(cd)}&from=no015`)
  }

  const count = rows.length.toLocaleString('ja-JP')

  // 配置・文字・色は現行 FormKokyakuSyokai.Designer.vb どおり（layouts/no015.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtKokcd':
        return { value: kokcd, onChange: setKokcd, inputMode: 'numeric', inputRef: kokcdRef }
      case 'txtKokpst':
        return { value: kokpst, onChange: setKokpst, disabled: lock }
      case 'txtKokkj':
        return { value: kokkj, onChange: setKokkj, disabled: lock, maxLength: 60 }
      case 'cmbRyucd':
        return {
          value: ryu,
          onChange: setRyu,
          disabled: lock,
          noBlank: true,
          items: [{ value: '', label: '00 : 全て' }, ...ryuList.map((r) => ({ value: r.留意区分, label: `${r.留意区分} : ${r.留意内容}` }))],
        }
      case 'cmbTanto':
        return {
          value: tanto,
          onChange: setTanto,
          disabled: lock,
          noBlank: true,
          items: [{ value: '', label: '00000 : 全て' }, ...tantoList.map((x) => ({ value: x.担当者コード, label: `${x.担当者コード} : ${x.担当者名}` }))],
        }
      case 'chkJiko':
        return { checked: jiko, onCheck: setJiko, disabled: lock }
      case 'RadioButton1':
        return { checked: mode === 'dai', onCheck: () => setMode('dai') }
      case 'RadioButton2':
        return { checked: mode === 'ren', onCheck: () => setMode('ren') }
      case 'txtDaikj':
        return { value: name, onChange: setName, maxLength: 20 }
      case 'txtTelFaxKei':
        return { value: tel, onChange: setTel, inputMode: 'numeric' }
    }
    return undefined
  }
  const onButton = (n: string) => {
    // 選ぶための画面として開いたとき：選ぶボタンで、選んだ行の顧客CD を返す（2026-12-03 No.8 施設予約の「顧客照会」でも使う）
    if (pick && n === (pick.button ?? 'btnBunkatuSTouroku')) {
      const cd = selectedKokcd()
      if (cd !== null) pick.onPick(String(Number(cd) || 0).padStart(6, '0'))
      return
    }
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnClear':
        return clear()
      case 'btnSearch':
        return void search()
      case 'btnMoveShisetsuYoyaku': {
        // 施設予約（現行：選んだ顧客の顧客CD で施設予約を開き、顧客照会は隠す）。閉じると顧客照会に戻る
        // 2026-12-04 古屋さん依頼「取りこぼし一覧」（No.8 ができたのでつないだ）
        const cd = selectedKokcd()
        if (cd === null) return
        const h = `#/yoyaku/no008?kokcd=${encodeURIComponent(String(Number(cd) || 0).padStart(6, '0'))}&from=no015`
        return onNavigate ? onNavigate(h) : void window.open(`${window.location.pathname}${h}`, '_blank')
      }
      case 'btnMoveMitumoriTouroku': {
        // 2026-12-03 No.16 見積のみ登録ができたので開く（現行：選んだ顧客の顧客コードを渡して開く）
        const cd = selectedKokcd()
        if (cd === null) return
        const h = `#/yoyaku/no016?kokcd=${encodeURIComponent(String(Number(cd) || 0).padStart(6, '0'))}`
        // 施設予約の上に開いたとき（onNavigate なし）は、施設予約を残して別のタブで開く
        return onNavigate ? onNavigate(h) : void window.open(`${window.location.pathname}${h}`, '_blank')
      }
      case 'btnMoveKokyakuTouroku':
        return toTouroku()
      case 'btnMoveCancelMTouroku': {
        // キャンセル待ち登録（現行：顧客コードを渡して No.19 を開き、顧客照会は隠す）。閉じると顧客照会に戻る 2026-12-03
        const cd = selectedKokcd()
        if (cd !== null) onNavigate?.(`#/yoyaku/no019?kokcd=${encodeURIComponent(String(Number(cd) || 0).padStart(6, '0'))}&from=no015`)
        return
      }
      // 現行の btnBunkatuSTouroku_Click は中身がなく、押しても何も起きない（No.23 から選ぶために開いたときは、選んだ顧客CD を返す）
      case 'btnBunkatuSTouroku': {
        if (!pick) return
        const cd = selectedKokcd()
        if (cd !== null) pick.onPick(String(Number(cd) || 0).padStart(6, '0'))
        return
      }
    }
  }
  const MOVE = ['btnMoveShisetsuYoyaku', 'btnMoveMitumoriTouroku', 'btnMoveKokyakuTouroku', 'btnMoveCancelMTouroku', 'btnBunkatuSTouroku']

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={pick?.layout ?? (layout as DLayout)}
        field={field}
        onButton={onButton}
        disabled={(n) => (MOVE.includes(n) ? !enabled : n === 'btnSearch' ? busy : false)}
        text={(c) => (c.n === 'lblDataCount' ? `${count}件` : undefined)}
        render={{
          dgvKokyaku: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={columnsFor(shownMode)}
              rows={rows}
              rowKey={(r) => `${String(r['顧客cd'])}-${String(r['連絡者no'] ?? '')}`}
              storageKey={`No015KokyakuSyokai-${shownMode}`}
              startEmpty={false}
              hideToolbar
              onSelect={(r) => {
                setSelected(r)
                // 現行 dgvKokyaku_CellClick：一覧をクリックすると上のボタンが押せるようになる（単独で開いたときは全部）
                if (r) setEnabled(true)
              }}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
