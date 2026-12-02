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
//   ・「顧客登録」は No.14 の画面（詳細表示）へ。施設予約・見積のみ登録・キャンセル待ち登録は「準備中」。分割請求登録は現行どおり何もしない
//   ・一覧は共通の KanriList（簡易絞込・並替が付く）
// 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
import { useEffect, useRef, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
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
function columnsFor(mode: 'dai' | 'ren'): KanriColumn[] {
  const show = (i: number) => (mode === 'dai' ? (i >= 2 && i <= 17) || (i >= 19 && i <= 33) : (i >= 2 && i <= 11) || (i >= 18 && i <= 26))
  return ALL_COLUMNS.map((c, i) => ({ ...c, i }))
    .filter((c) => show(c.i))
    .map((c) => ({ key: c.key, caption: c.key, width: c.width, align: c.key === '減免率' ? 'right' : undefined }))
}

interface Props {
  user: LoginUser
  onNavigate: (hash: string) => void
  onClose: () => void
}

export default function No015KokyakuSyokai({ user, onNavigate, onClose }: Props) {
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
  const [shownMode, setShownMode] = useState<'dai' | 'ren'>('ren')
  const [selected, setSelected] = useState<KanriRow | null>(null)
  const [enabled, setEnabled] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  const kokcdRef = useRef<HTMLInputElement>(null)
  useEnterNext(formRef)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  useEffect(() => {
    document.title = TITLE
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

  const notYet = (title: string, no: number) => {
    if (selectedKokcd() === null) return
    setMessages([{ title: TITLE, message: `「${title}」は準備中です。\n（プログラム一覧 No.${no}）` }])
  }

  const toTouroku = () => {
    const cd = selectedKokcd()
    if (cd !== null) onNavigate(`#/yoyaku/no014?kokcd=${encodeURIComponent(cd)}&from=no015`)
  }

  const count = rows.length.toLocaleString('ja-JP')

  return (
    <div className="p-3" ref={formRef} style={{ maxWidth: 1600 }}>
      <div className="d-flex align-items-start mb-2">
        <h4 className="flex-grow-1 mb-0">{TITLE}</h4>
        <Button variant="light" className="border" style={{ width: 88, height: 40 }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <fieldset className="border rounded px-3 pb-2 mb-2">
        <legend className="float-none w-auto px-1 fs-6 mb-0">検索条件設定</legend>
        <div className="d-flex flex-wrap align-items-center gap-3">
          <label>
            顧客CD：
            <input ref={kokcdRef} className="win-input ms-1" style={{ width: 110, height: 24 }} value={kokcd} onChange={(e) => setKokcd(e.target.value)} inputMode="numeric" />
          </label>
          <label>
            郵便番号 ：
            <input className="win-input ms-1" style={{ width: 100, height: 24 }} value={kokpst} disabled={lock} onChange={(e) => setKokpst(e.target.value)} />
          </label>
          <label>
            顧客名 ：
            <input className="win-input ms-1" style={{ width: 260, height: 24 }} maxLength={60} value={kokkj} disabled={lock} onChange={(e) => setKokkj(e.target.value)} />
          </label>
          <label>
            留意区分 ：
            <select className="win-input ms-1" style={{ height: 24 }} value={ryu} disabled={lock} onChange={(e) => setRyu(e.target.value)}>
              <option value="">00 : 全て</option>
              {ryuList.map((r) => (
                <option key={r.留意区分} value={r.留意区分}>
                  {r.留意区分} : {r.留意内容}
                </option>
              ))}
            </select>
          </label>
          <label>
            担当者 ：
            <select className="win-input ms-1" style={{ height: 24 }} value={tanto} disabled={lock} onChange={(e) => setTanto(e.target.value)}>
              <option value="">00000 : 全て</option>
              {tantoList.map((t) => (
                <option key={t.担当者コード} value={t.担当者コード}>
                  {t.担当者コード} : {t.担当者名}
                </option>
              ))}
            </select>
          </label>
          <label className="win-radio">
            <input type="checkbox" checked={jiko} disabled={lock} onChange={(e) => setJiko(e.target.checked)} />
            事故暦あり
          </label>
        </div>
        <div className="d-flex flex-wrap align-items-center gap-3 mt-2">
          <label className="win-radio">
            <input type="radio" name="no015mode" checked={mode === 'dai'} onChange={() => setMode('dai')} />
            代表者
          </label>
          <label className="win-radio">
            <input type="radio" name="no015mode" checked={mode === 'ren'} onChange={() => setMode('ren')} />
            連絡者
          </label>
          <label>
            氏名 ：
            <input className="win-input ms-1" style={{ width: 200, height: 24 }} maxLength={20} value={name} onChange={(e) => setName(e.target.value)} />
          </label>
          <label>
            TEL＆FAX＆携帯 ：
            <input className="win-input ms-1" style={{ width: 160, height: 24 }} value={tel} onChange={(e) => setTel(e.target.value)} inputMode="tel" />
          </label>
          <span className="flex-grow-1" />
          <Button variant="light" className="border" onClick={() => void search()} disabled={busy}>
            検索開始
          </Button>
          <Button variant="light" className="border" onClick={clear}>
            クリア
          </Button>
        </div>
      </fieldset>

      <div className="d-flex align-items-center gap-3 mb-1">
        <strong>顧客照会結果</strong>
        <span>{count}件</span>
      </div>

      <KanriList
        columns={columnsFor(shownMode)}
        rows={rows}
        rowKey={(r) => `${String(r['顧客cd'])}-${String(r['連絡者no'] ?? '')}`}
        storageKey={`No015KokyakuSyokai-${shownMode}`}
        startEmpty={false}
        onSelect={(r) => {
          setSelected(r)
          // 現行 dgvKokyaku_CellClick：一覧をクリックすると下のボタンが押せるようになる（単独で開いたときは全部）
          if (r) setEnabled(true)
        }}
        onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
        height={420}
      />

      <div className="d-flex flex-wrap gap-2 mt-2">
        <Button variant="light" className="border" disabled={!enabled} onClick={() => notYet('施設予約', 8)}>
          施設予約
        </Button>
        <Button variant="light" className="border" disabled={!enabled} onClick={() => notYet('見積のみ登録', 16)}>
          見積のみ登録
        </Button>
        <Button variant="light" className="border" disabled={!enabled} onClick={toTouroku}>
          顧客登録
        </Button>
        <Button variant="light" className="border" disabled={!enabled} onClick={() => notYet('キャンセル待ち登録', 19)}>
          キャンセル待ち登録
        </Button>
        {/* 現行の btnBunkatuSTouroku_Click は中身がなく、押しても何も起きない */}
        <Button variant="light" className="border" disabled={!enabled} onClick={() => undefined}>
          分割請求登録
        </Button>
      </div>

      <div className="win-status mt-2 border">
        <span className="win-status-item">No.15</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
