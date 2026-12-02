// No.80 部屋マスタ メンテナンス（現行 マスターメンテナンス/heyaMst の frmMain。システム管理メニュー「部屋マスタ」）
//
// 現行の流れ：
//   施設を選ぶ → 部屋の一覧（コード・部屋名）。「選択」→ 入力欄に出る（部屋コードは変更不可）→ 更新／削除
//   一覧の最後の「*」→ 入力欄が空になり、適用開始日・運用開始日は 2199/12/31、登録年月日・最終更新日は今日 → 新規登録
//     （新規のときは部屋名<2>〜<4> は入力できない）
//   新規登録：部屋コードが空なら「部屋コードが入力されておりません。」、一覧にあれば「既に、部屋コードが使用されております。」
//   新規登録・更新・削除は「施設：「…」　部屋：「…」　を…します。よろしいですか？」のあと実行し、結果を出す
//   削除は、分割部屋設定がある部屋（部屋分割区分＝分割有）なら「※合わせて分割部屋設定も削除します。」も出す
//   コンボの値：区分は「0 …」「1 …」の先頭の数字。所属主室コードは一覧の何番目かで選び（現行どおり）、保存は先頭の4桁
//   分割個数・収容人数・面積・冷暖房料・内線番号は数字だけ
//   「分割部屋設定」（部屋分割区分＝分割有のとき押せる）は No.81 の画面へ（施設・部屋コードを渡す）
// Web版で変えたところ（No.78 と同じ）：一覧は共通の KanriList（「選択」は行の Enter／ダブルクリック、「*」は「新規」ボタン）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'

const TITLE = '部屋マスタ メンテナンス'
const API = '/master/no080'
const MAX_DATE = '2199-12-31' // 現行 clsDbs._MAX_DATE

// 現行の画面に直接書かれていたコンボの中身（先頭の数字がコード）
const KASKBN = ['0 貸出', '1 非貸出']
const BUNKBN = ['0 分割無', '1 分割有']
const OKUKBN = ['0 内', '1 外']
const TIMKBN = ['0 貸出無', '1 ホール系', '2 会議室系', '3 その他']
const SAIKBN = ['0 大・中不可', '1 大・中可']
const TEIKBN = ['0 指定可', '1 指定不可']
const SYUKBN = ['0 主室', '1 諸室']
const HEYAKBN = ['0 標準部屋', '1 延長部屋', '2 無料部屋']
const REIKBN = ['0 無', '1 有']
const GAIKBN = ['0 無', '1 有']

const COLUMNS: KanriColumn[] = [
  { key: 'heyacd', caption: 'コード', width: 80 },
  { key: 'heyanm', caption: '部屋名', width: 300 },
]

interface Code {
  cd: string
  nihong: string | null
}
interface Combos {
  sisetsu: { cd: string; nm: string }[]
  syucd: { heyacd: string; heyanm: string | null }[]
  mokucd: Code[]
  keitai: Code[]
}
type Mode = 'none' | 'new' | 'edit'
type Values = Record<string, string>

const str = (v: unknown) => (v === null || v === undefined ? '' : String(v))
/** 現行 clsCommon.OtoI（Val）：先頭の数字だけ */
const otoI = (v: unknown) => {
  const m = /^\s*[+-]?\d+/.exec(str(v).replace(/,/g, ''))
  return m ? parseInt(m[0], 10) : 0
}
/** yyyyMMdd ⇔ yyyy-MM-dd（0 は 2199/12/31。現行 OtoDS） */
const toInput = (v: unknown) => {
  const n = otoI(v)
  if (n <= 0) return MAX_DATE
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const toNum = (v: string) => String(Number(v.replace(/-/g, '')) || 0)
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

// 画面の項目（区分コンボは「選んだ番号」、所属主室・目的・形態は「一覧の何番目」、日付は yyyy-MM-dd、ほかは文字）
const EMPTY: Values = {
  heyanm: '', heyanm2: '', heyanm3: '', heyanm4: '', hntekib1: MAX_DATE, hntekib2: MAX_DATE, hntekib3: MAX_DATE, hntekib4: MAX_DATE,
  kikaku: '', kaskbn: '-1', bunkbn: '-1', bunsu: '', kai: '', okukbn: '-1',
  timkbn: '-1', btekib1: MAX_DATE, timkbn2: '-1', btekib2: MAX_DATE, timkbn3: '-1', btekib3: MAX_DATE, timkbn4: '-1', btekib4: MAX_DATE,
  saikbn: '-1', teikbn: '-1', syukbn: '-1', syucd: '-1', heyakbn: '-1', syukb2: '-1',
  reikbn: '-1', reiryo1: '', tekib1: MAX_DATE, reiryo2: '', tekib2: MAX_DATE, reiryo3: '', tekib3: MAX_DATE, reiryo4: '', tekib4: MAX_DATE,
  mokucd1: '-1', mokucd2: '-1', mokucd3: '-1', mokucd4: '-1', mokucd5: '-1', mokucd6: '-1',
  keitai1: '-1', ninzu1: '', keitai2: '-1', ninzu2: '', keitai3: '-1', ninzu3: '', keitai4: '-1', ninzu4: '',
  gaikbn: '-1', telgai: '', telno1: '', telno2: '', mensek: '', biko: '', entymd: today(), rewymd: today(),
}
const DATE_KEYS = ['hntekib1', 'hntekib2', 'hntekib3', 'hntekib4', 'btekib1', 'btekib2', 'btekib3', 'btekib4', 'tekib1', 'tekib2', 'tekib3', 'tekib4', 'entymd', 'rewymd']
const INDEX_KEYS = ['kaskbn', 'bunkbn', 'okukbn', 'timkbn', 'timkbn2', 'timkbn3', 'timkbn4', 'saikbn', 'teikbn', 'syukbn', 'heyakbn', 'syukb2', 'reikbn', 'gaikbn']

interface Props {
  user: LoginUser
  onNavigate: (hash: string) => void
  onClose: () => void
}

export default function No080Heya({ user, onNavigate, onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [sisecd, setSisecd] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [mode, setMode] = useState<Mode>('none')
  const [heyacd, setHeyacd] = useState('')
  const [v, setV] = useState<Values>(EMPTY)
  const [confirm, setConfirm] = useState<{ message: string; run: () => Promise<void> } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const siseText = (() => {
    const s = combos?.sisetsu.find((x) => x.cd === sisecd)
    return s ? `${s.cd} ${s.nm}` : ''
  })()
  // 目的・形態・所属主室のコンボの中身（先頭は空。現行 comboBoxContensSet(topNull)）
  const mokuItems = ['', ...(combos?.mokucd ?? []).map((c) => `${c.cd} ${c.nihong ?? ''}`)]
  const keitaiItems = ['', ...(combos?.keitai ?? []).map((c) => `${c.cd} ${c.nihong ?? ''}`)]
  const syuItems = ['', ...(combos?.syucd ?? []).map((c) => `${c.heyacd} ${c.heyanm ?? ''}`)]

  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
  }, [])

  const clearInput = () => {
    setMode('none')
    setHeyacd('')
    setV({ ...EMPTY, entymd: today(), rewymd: today() })
  }

  const load = async (cd: string) => {
    clearInput()
    if (cd === '') {
      setRows([])
      return
    }
    try {
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/list?sisecd=${encodeURIComponent(cd)}`)
      setRows(r.rows)
    } catch (e) {
      setRows([])
      fail(e)
    }
  }

  /** 現行 comboBoxKeySet：先頭の数字が値と同じ項目を選ぶ（なければ選ばない） */
  const keyIndex = (items: string[], value: unknown) => String(items.findIndex((t) => otoI(t) === otoI(value)))

  const select = (r: KanriRow) => {
    const x: Values = { ...EMPTY }
    for (const k of Object.keys(EMPTY)) {
      if (DATE_KEYS.includes(k)) x[k] = toInput(r[k])
      else if (INDEX_KEYS.includes(k)) x[k] = String(otoI(r[k])) // 現行 comboBoxSet：SelectedIndex ＝ 値
      else x[k] = str(r[k])
    }
    x.syucd = String(otoI(r.syucd)) // 現行：所属主室コードも「値＝何番目」で選ぶ
    for (const n of [1, 2, 3, 4, 5, 6]) x[`mokucd${n}`] = keyIndex(mokuItems, r[`mokucd${n}`])
    for (const n of [1, 2, 3, 4]) x[`keitai${n}`] = keyIndex(keitaiItems, r[`keitai${n}`])
    setHeyacd(str(r.heyacd))
    setV(x)
    setMode('edit')
  }

  const newRow = () => {
    if (sisecd === '') return
    clearInput()
    setV({ ...EMPTY, entymd: today(), rewymd: today() })
    setMode('new')
  }

  /** 画面の値 → 現行が SQL に入れていた値 */
  const body = () => {
    const out: Record<string, string> = {}
    for (const [k, val] of Object.entries(v)) {
      if (DATE_KEYS.includes(k)) out[k] = toNum(val)
      else if (INDEX_KEYS.includes(k)) out[k] = Number(val) >= 0 ? String(Number(val)) : '0' // 現行 comboBoxCodeGet（未選択は 0）
      else out[k] = val
    }
    // 所属主室：先頭（空）以外なら先頭の数字を4桁、空なら空（2018.01.11[006][007]）
    const si = Number(v.syucd)
    out.syucd = si > 0 && syuItems[si] !== undefined ? String(otoI(syuItems[si])).padStart(4, '0') : ''
    for (const n of [1, 2, 3, 4, 5, 6]) out[`mokucd${n}`] = String(otoI(mokuItems[Number(v[`mokucd${n}`])] ?? ''))
    for (const n of [1, 2, 3, 4]) out[`keitai${n}`] = String(otoI(keitaiItems[Number(v[`keitai${n}`])] ?? ''))
    return { sisecd, heyacd, siseText, values: out, entymd: out.entymd }
  }

  const nameText = () => `施設：「${siseText}」　部屋：「${heyacd} ${v.heyanm}」`

  const send = async (method: 'POST' | 'PUT' | 'DELETE') => {
    try {
      const r = await apiSend<{ messages: Message[] }>(method, `${API}/heya`, body())
      setMessages(r.messages)
      await load(sisecd) // 現行：一覧を読み直して入力欄を空にする
    } catch (e) {
      fail(e)
    }
  }

  const addNew = () => {
    const cd = heyacd.trim()
    if (cd === '') return setMessages([{ title: '新規登録', message: '部屋コードが入力されておりません。' }])
    if (rows.some((r) => str(r.heyacd).trim() !== '' && str(r.heyacd).trim() === cd)) {
      return setMessages([{ title: '新規登録', message: '既に、部屋コードが使用されております。' }])
    }
    setConfirm({ message: `${nameText()}　を新規登録します。\n\nよろしいですか？`, run: () => send('POST') })
  }

  const ro = mode === 'none'
  const set = (k: string, val: string) => setV({ ...v, [k]: val })
  const digits = (s: string) => s.replace(/[^0-9]/g, '')

  const txt = (label: string, k: string, max: number, width: number, opts: { num?: boolean; readOnly?: boolean; suffix?: string } = {}) => (
    <div className="d-flex align-items-center gap-2 mb-1">
      <span style={{ width: 140 }}>{label}</span>
      <input
        className="win-input"
        style={{ width, height: 24 }}
        maxLength={max}
        value={v[k]}
        readOnly={ro || opts.readOnly}
        onChange={(e) => set(k, opts.num ? digits(e.target.value) : e.target.value)}
      />
      {opts.suffix && <span>{opts.suffix}</span>}
    </div>
  )
  const sel = (label: string, k: string, items: string[], width = 180) => (
    <div className="d-flex align-items-center gap-2 mb-1">
      <span style={{ width: 140 }}>{label}</span>
      <select className="win-input" style={{ width, height: 24 }} value={v[k]} disabled={ro} onChange={(e) => set(k, e.target.value)}>
        <option value="-1" />
        {items.map((t, i) =>
          t === '' ? null : (
            <option key={i} value={i}>
              {t}
            </option>
          ),
        )}
      </select>
    </div>
  )
  const date = (label: string, k: string) => (
    <div className="d-flex align-items-center gap-2 mb-1">
      <span style={{ width: 140 }}>{label}</span>
      <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={v[k]} disabled={ro} onChange={(e) => e.target.value && set(k, e.target.value)} />
    </div>
  )
  const nameRow = (n: 1 | 2 | 3 | 4) => {
    const k = n === 1 ? 'heyanm' : `heyanm${n}`
    return (
      <div className="d-flex align-items-center gap-2 mb-1">
        <span style={{ width: 140 }}>部屋名 &lt;{n}&gt;</span>
        <input className="win-input" style={{ width: 300, height: 24 }} maxLength={30} value={v[k]} readOnly={ro || (mode === 'new' && n > 1)} onChange={(e) => set(k, e.target.value)} />
        <span className="ms-3">適用開始日</span>
        <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={v[`hntekib${n}`]} disabled={ro} onChange={(e) => e.target.value && set(`hntekib${n}`, e.target.value)} />
      </div>
    )
  }

  return (
    <div className="p-3" style={{ maxWidth: 1600, background: 'tan', minHeight: 861 }}>
      <div className="d-flex align-items-start mb-3">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button className="me-2" style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={() => { setSisecd(''); setRows([]); clearInput() }}>
          クリア
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex gap-3">
        <div style={{ width: 420 }}>
          <div className="d-flex align-items-center gap-2 mb-2">
            <span>施設</span>
            <select
              className="win-input"
              style={{ width: 240, height: 26 }}
              value={sisecd}
              onChange={(e) => {
                setSisecd(e.target.value)
                void load(e.target.value)
              }}
              aria-label="施設"
            >
              <option value="" />
              {combos?.sisetsu.map((s) => (
                <option key={s.cd} value={s.cd}>
                  {s.cd} {s.nm}
                </option>
              ))}
            </select>
            <Button size="sm" variant="light" className="border ms-auto" disabled={sisecd === ''} onClick={newRow} title="現行の一覧の最後の行「*」">
              ＊ 新規
            </Button>
          </div>
          <KanriList
            columns={COLUMNS}
            rows={rows}
            rowKey={(r) => str(r.heyacd)}
            storageKey="No080Heya"
            startEmpty={false}
            hideToolbar
            onOpen={select}
            onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            height={640}
          />
        </div>

        <div className="flex-grow-1">
          <fieldset className="border rounded px-3 pb-2 mb-2">
            <legend className="float-none w-auto px-1 fs-6 mb-0">部屋基本情報</legend>
            <div className="d-flex align-items-center gap-2 mb-1">
              <span style={{ width: 140 }}>部屋コード</span>
              <input className="win-input" style={{ width: 70, height: 24 }} maxLength={4} value={heyacd} readOnly={mode !== 'new'} onChange={(e) => setHeyacd(e.target.value)} />
              <span className="ms-auto" />
              <Button size="sm" variant="light" className="border" disabled={mode !== 'new'} onClick={addNew}>
                新規登録
              </Button>
              <Button size="sm" variant="light" className="border" disabled={mode !== 'edit'} onClick={() => setConfirm({ message: `${nameText()}　を更新します。\n\nよろしいですか？`, run: () => send('PUT') })}>
                更新
              </Button>
              <Button
                size="sm"
                style={{ background: '#646464', color: '#fff', border: 'none' }}
                disabled={mode !== 'edit'}
                onClick={() =>
                  setConfirm({
                    message: `${nameText()}　を削除します。\n\n${Number(v.bunkbn) > 0 ? '※合わせて分割部屋設定も削除します。\n\n' : ''}よろしいですか？`,
                    run: () => send('DELETE'),
                  })
                }
              >
                削除
              </Button>
            </div>
            {nameRow(1)}
            {nameRow(2)}
            {nameRow(3)}
            {nameRow(4)}
            <div className="d-flex flex-wrap gap-4">
              <div>
                {txt('規格', 'kikaku', 20, 200)}
                {sel('貸出対象', 'kaskbn', KASKBN)}
                <div className="d-flex align-items-center gap-2">
                  {sel('部屋分割区分', 'bunkbn', BUNKBN)}
                  <Button size="sm" variant="light" className="border mb-1" disabled={mode !== 'edit' || Number(v.bunkbn) <= 0} onClick={() => onNavigate(`#/master/no081?sisecd=${encodeURIComponent(sisecd)}&heyacd=${encodeURIComponent(heyacd)}&from=no080`)}>
                    分割部屋設定
                  </Button>
                </div>
                {txt('分割個数', 'bunsu', 3, 60, { num: true })}
                {txt('階', 'kai', 2, 50)}
                {sel('屋内外区分', 'okukbn', OKUKBN)}
                {sel('催事規模区分', 'saikbn', SAIKBN)}
                {sel('ｻﾎﾟｰﾄｻｰﾋﾞｽ提供区分', 'teikbn', TEIKBN)}
                {sel('主室区分', 'syukbn', SYUKBN)}
                {sel('所属主室コード', 'syucd', syuItems, 240)}
                {sel('諸室部屋区分', 'heyakbn', HEYAKBN)}
                {sel('主室区分2', 'syukb2', SYUKBN)}
              </div>
              <div>
                {[1, 2, 3, 4].map((n) => (
                  <div key={n} className="d-flex align-items-center gap-2">
                    {sel(`時間帯区分 <${n}>`, n === 1 ? 'timkbn' : `timkbn${n}`, TIMKBN, 140)}
                    {date('適用開始日', `btekib${n}`)}
                  </div>
                ))}
              </div>
            </div>
          </fieldset>

          <div className="d-flex flex-wrap gap-3">
            <fieldset className="border rounded px-3 pb-2">
              <legend className="float-none w-auto px-1 fs-6 mb-0">冷暖房料金情報</legend>
              {sel('冷暖房料金', 'reikbn', REIKBN, 100)}
              {[1, 2, 3, 4].map((n) => (
                <div key={n} className="d-flex align-items-center gap-2">
                  {txt(`冷暖房料 <${n}>`, `reiryo${n}`, 7, 90, { num: true, suffix: '円／時' })}
                  {date('適用開始日', `tekib${n}`)}
                </div>
              ))}
            </fieldset>

            <fieldset className="border rounded px-3 pb-2">
              <legend className="float-none w-auto px-1 fs-6 mb-0">付帯情報</legend>
              <div className="d-flex gap-4">
                <div>
                  {[1, 2, 3, 4, 5, 6].map((n) => (
                    <div key={n}>{sel(n === 1 ? '使用目的コード' : '', `mokucd${n}`, mokuItems, 220)}</div>
                  ))}
                </div>
                <div>
                  {[1, 2, 3, 4].map((n) => (
                    <div key={n} className="d-flex align-items-center gap-2">
                      {sel(n === 1 ? '収容人数' : '', `keitai${n}`, keitaiItems, 160)}
                      <input className="win-input mb-1" style={{ width: 70, height: 24 }} maxLength={5} value={v[`ninzu${n}`]} readOnly={ro} onChange={(e) => set(`ninzu${n}`, digits(e.target.value))} />
                      <span>人</span>
                    </div>
                  ))}
                  {sel('外線有無', 'gaikbn', GAIKBN, 80)}
                  {txt('外線番号', 'telgai', 9, 110)}
                  {txt('内線番号(1)', 'telno1', 4, 60, { num: true })}
                  {txt('内線番号(2)', 'telno2', 4, 60, { num: true })}
                  {txt('面積', 'mensek', 5, 70, { num: true, suffix: '㎡' })}
                  {txt('備考', 'biko', 40, 320)}
                </div>
              </div>
            </fieldset>

            <div>
              {date('登録年月日', 'entymd')}
              {date('最終更新日', 'rewymd')}
            </div>
          </div>
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.80</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <ConfirmDialog
        title={TITLE}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (yes && run) void run()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
