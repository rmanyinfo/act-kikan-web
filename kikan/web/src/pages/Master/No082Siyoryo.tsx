// No.82 使用料金マスタ メンテナンス（現行 マスターメンテナンス/syRknMs の frmMain。システム管理メニュー「使用料金マスタ」）
//
// 現行のまま再現したもの：
//   ・施設を選ぶ → 部屋の一覧。「選択」→ その部屋の使用料金（なければ空で、新規登録になる）
//   ・<使用料1>〜<使用料4>：入場料範囲（開始～終了）ごと5段の 午前・午後・夜・全日・延長(30分)、直前割引額▲（午前・午後・夜・全日）、
//     形態別利用料金率（準備・リハ・撤去・据置）、土日祝祭日料金率、営利料金率、リハ室料単独率、平日軽減率、土日祝軽減率、適用開始日
//     （新しく入力するときの適用開始日は、使用料1＝今日、2＝2199/12/29、3＝2199/12/30、4＝2199/12/31）
//   ・登録年月日・最終更新日（入力欄の値をそのまま書く）
//   ・「登録/更新」：設定がなければ「施設：「…」　部屋：「…」　を新規登録します。よろしいですか？」、あれば「…を更新します。…」
//     →「…を新規登録しました。」「…を更新しました。」（失敗は「…失敗しました。」）→ 一覧を読み直す
//   ・「削除」：設定があるときだけ。「…を削除します。…」→「…を削除しました。」
//   ・数の欄は数字だけ。書くときは先頭の数字（数でなければ 0）
//   ・「一覧表Excel」：表示中部屋のみ／表示中施設全部／全施設 を選んで「…一覧表をExcel出力します。よろしいですか？」→ Excel を保存
//     →「Excel出力が完了しました。」。部屋（施設）を選んでいないと「部屋（施設）選択されていないため出力するデータがありません」
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile } from '../Common/download'

const TITLE = '使用料金マスタ メンテナンス'
const API = '/master/no082'
const TABLES = [1, 2, 3, 4]
const BANDS = [1, 2, 3, 4, 5]
const PRICE = ['aryo', 'pryo', 'nryo', 'zryo', 'enryo']
const RATES: [string, string][] = [
  ['junbi', '準備:'], ['riha', 'リハ:'], ['tekyo', '撤去:'], ['sueo', '据置:'], ['kritu', '土日祝祭日料金率:'], ['eritu', '営利料金率:'],
  ['rihat', 'リハ室料単独率:'], ['hkrit', '平日軽減率:'], ['dkrit', '土日祝軽減率:'],
]
// 新しく入力するときの適用開始日（現行 infoAllClear）
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const DEFAULT_TEKIB: Record<number, () => string> = { 1: today, 2: () => '2199-12-29', 3: () => '2199-12-30', 4: () => '2199-12-31' }

type Values = Record<string, string>
const allKeys = (): string[] => {
  const k: string[] = []
  for (const t of TABLES) {
    for (const b of BANDS) for (const f of ['nyus', 'nyue', ...PRICE]) k.push(`${f}${t}${b}`)
    for (const x of ['a', 'p', 'n', 'z']) k.push(`wkingk${t}${x}`)
    for (const [f] of RATES) k.push(`${f}${t}`)
  }
  return k
}
const toInput = (v: unknown) => {
  const n = Number(v ?? 0) || 0
  if (n <= 0) return '2199-12-31'
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const emptyValues = (): Values => {
  const v: Values = {}
  for (const k of allKeys()) v[k] = ''
  for (const t of TABLES) v[`tekib${t}`] = DEFAULT_TEKIB[t]()
  v.entymd = today()
  v.rewymd = today()
  return v
}

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No082Siyoryo({ user, onClose }: Props) {
  const [sisetsu, setSisetsu] = useState<{ cd: string; nm: string }[]>([])
  const [sisecd, setSisecd] = useState('')
  const [rooms, setRooms] = useState<{ heyacd: string; heyanm: string }[]>([])
  const [heyacd, setHeyacd] = useState('')
  const [exists, setExists] = useState(false)
  const [v, setV] = useState<Values>(emptyValues())
  const [excelDlg, setExcelDlg] = useState(false)
  const [excelList, setExcelList] = useState(1)
  const [confirm, setConfirm] = useState<{ message: string; run: () => Promise<void> } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const siseText = (() => {
    const s = sisetsu.find((x) => x.cd === sisecd)
    return s ? `${s.cd} ${s.nm}` : ''
  })()
  const roomName = rooms.find((r) => r.heyacd === heyacd)?.heyanm ?? ''
  const nameText = `施設：「${siseText}」　部屋：「${heyacd} ${roomName}」`
  const loaded = heyacd !== ''

  useEffect(() => {
    document.title = TITLE
    apiGet<{ sisetsu: { cd: string; nm: string }[] }>('/master/no080/combos')
      .then((r) => setSisetsu(r.sisetsu))
      .catch(fail)
  }, [])

  const loadRooms = async (cd: string) => {
    setHeyacd('')
    setExists(false)
    setV(emptyValues())
    if (cd === '') return setRooms([])
    try {
      const r = await apiGet<{ rows: { heyacd: string; heyanm: string }[] }>(`${API}/rooms?sisecd=${encodeURIComponent(cd)}`)
      setRooms(r.rows)
    } catch (e) {
      fail(e)
    }
  }

  const select = async (hc: string) => {
    try {
      const r = await apiGet<{ row: Record<string, unknown> | null }>(`${API}/siyoryo?sisecd=${encodeURIComponent(sisecd)}&heyacd=${encodeURIComponent(hc)}`)
      setHeyacd(hc)
      if (r.row) {
        const x: Values = {}
        for (const k of allKeys()) x[k] = String(r.row[k] ?? '')
        for (const t of TABLES) x[`tekib${t}`] = toInput(r.row[`tekib${t}`])
        x.entymd = toInput(r.row.entymd)
        x.rewymd = toInput(r.row.rewymd)
        setV(x)
        setExists(true)
      } else {
        setV(emptyValues())
        setExists(false)
      }
    } catch (e) {
      fail(e)
    }
  }

  const body = () => {
    const out: Values = {}
    for (const k of allKeys()) out[k] = v[k]
    for (const t of TABLES) out[`tekib${t}`] = v[`tekib${t}`].replace(/-/g, '')
    out.entymd = v.entymd.replace(/-/g, '')
    out.rewymd = v.rewymd.replace(/-/g, '')
    return { sisecd, heyacd, name: nameText, values: out }
  }

  const send = async (method: 'POST' | 'PUT' | 'DELETE') => {
    try {
      const r = await apiSend<{ messages: Message[] }>(method, `${API}/siyoryo`, method === 'DELETE' ? { sisecd, heyacd, name: nameText } : body())
      setMessages(r.messages)
      await loadRooms(sisecd) // 現行：一覧を読み直して入力欄を空にする
    } catch (e) {
      fail(e)
    }
  }

  const doExcel = async () => {
    const titles: Record<number, string> = { 1: '表示中部屋のみ', 2: '表示中施設全部', 3: '全施設' }
    setExcelDlg(false)
    if (heyacd === '' && excelList === 1) return setMessages([{ title: '', message: '部屋選択されていないため出力するデータがありません' }])
    if (sisecd === '' && excelList === 2) return setMessages([{ title: '', message: '施設選択されていないため出力するデータがありません' }])
    setConfirm({
      message: `${titles[excelList]}一覧表をExcel出力します。\n\nよろしいですか？`,
      run: async () => {
        try {
          await downloadFile(`${API}/excel`, { list: excelList, sisecd, heyacd }, '使用料金マスタ一覧.xlsx')
          setMessages([{ title: TITLE, message: 'Excel出力が完了しました。' }])
        } catch (e) {
          fail(e)
        }
      },
    })
  }

  const set = (k: string, val: string) => setV({ ...v, [k]: val.replace(/[^0-9]/g, '') })
  const num = (k: string, width = 70, max = 8) => (
    <input className="win-input text-end" style={{ width, height: 22, fontSize: 12 }} maxLength={max} value={v[k]} disabled={!loaded} onChange={(e) => set(k, e.target.value)} />
  )

  const table = (t: number) => (
    <fieldset key={t} className="border rounded px-2 pb-2" style={{ background: 'tan' }}>
      <legend className="float-none w-auto px-1 fs-6 mb-0">&lt;使用料{t}&gt;</legend>
      <table style={{ fontSize: 12 }}>
        <thead>
          <tr>
            <th className="text-center">入場料範囲</th>
            <th className="text-center">午前</th>
            <th className="text-center">午後</th>
            <th className="text-center">夜</th>
            <th className="text-center">全日</th>
            <th className="text-center">延長(30分)</th>
          </tr>
        </thead>
        <tbody>
          {BANDS.map((b) => (
            <tr key={b}>
              <td>
                {num(`nyus${t}${b}`, 64)}～{num(`nyue${t}${b}`, 64)}
              </td>
              {PRICE.map((f) => (
                <td key={f}>{num(`${f}${t}${b}`)}</td>
              ))}
            </tr>
          ))}
          <tr>
            <td className="text-end">直前割引額：▲</td>
            {['a', 'p', 'n', 'z'].map((x) => (
              <td key={x}>{num(`wkingk${t}${x}`)}</td>
            ))}
            <td />
          </tr>
        </tbody>
      </table>
      <div className="d-flex flex-wrap gap-2 mt-1" style={{ fontSize: 12 }}>
        <span>形態別利用料金率</span>
        {RATES.map(([f, label]) => (
          <span key={f} className="d-inline-flex align-items-center gap-1">
            {label}
            {num(`${f}${t}`, 40, 3)}%
          </span>
        ))}
        <span className="d-inline-flex align-items-center gap-1">
          適用開始日:
          <input type="date" className="win-input" style={{ width: 140, height: 22, fontSize: 12 }} value={v[`tekib${t}`]} disabled={!loaded} onChange={(e) => e.target.value && setV({ ...v, [`tekib${t}`]: e.target.value })} />
        </span>
      </div>
    </fieldset>
  )

  return (
    <div className="p-3" style={{ maxWidth: 1700, background: 'tan', minHeight: 861 }}>
      <div className="d-flex align-items-start mb-2">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button variant="light" className="border me-2" style={{ width: 100, height: 47, fontSize: 12 }} onClick={() => setExcelDlg(true)}>
          一覧表Excel
        </Button>
        <Button
          className="me-2"
          style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }}
          onClick={() => {
            setSisecd('')
            setRooms([])
            setHeyacd('')
            setExists(false)
            setV(emptyValues())
          }}
        >
          クリア
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex gap-3">
        <div style={{ width: 300 }}>
          <div className="d-flex align-items-center gap-2 mb-2">
            <span>施設</span>
            <select
              className="win-input"
              style={{ width: 240, height: 26 }}
              value={sisecd}
              aria-label="施設"
              onChange={(e) => {
                setSisecd(e.target.value)
                void loadRooms(e.target.value)
              }}
            >
              <option value="" />
              {sisetsu.map((s) => (
                <option key={s.cd} value={s.cd}>
                  {s.cd} {s.nm}
                </option>
              ))}
            </select>
          </div>
          <div className="kanri-grid" style={{ height: 700, background: '#fff' }}>
            <table style={{ tableLayout: 'fixed' }}>
              <tbody>
                {rooms.map((r) => (
                  <tr key={r.heyacd} className={r.heyacd === heyacd ? 'selected' : undefined}>
                    <td style={{ width: 50 }}>
                      <button type="button" className="win-btn-cell" onClick={() => void select(r.heyacd)}>
                        選択
                      </button>
                    </td>
                    <td style={{ width: 50 }}>{r.heyacd}</td>
                    <td>{r.heyanm}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        <div className="flex-grow-1">
          <div className="d-flex align-items-center gap-2 mb-2">
            <span className="fw-bold">{loaded ? `${heyacd} ${roomName}` : ''}</span>
            <span style={{ color: '#0078d7' }}>{loaded ? (exists ? '更新' : '新規') : ''}</span>
            <span className="ms-auto" />
            <Button
              variant="light"
              className="border"
              disabled={!loaded}
              onClick={() =>
                setConfirm({
                  message: `${nameText}　を${exists ? '更新' : '新規登録'}します。\n\nよろしいですか？`,
                  run: () => send(exists ? 'PUT' : 'POST'),
                })
              }
            >
              登録/更新
            </Button>
            <Button
              style={{ background: '#646464', color: '#fff', border: 'none' }}
              disabled={!loaded || !exists}
              onClick={() => setConfirm({ message: `${nameText}　を削除します。\n\nよろしいですか？`, run: () => send('DELETE') })}
            >
              削除
            </Button>
          </div>
          <div className="d-grid" style={{ gridTemplateColumns: '1fr 1fr', gap: 8 }}>
            {TABLES.map(table)}
          </div>
          <div className="d-flex align-items-center gap-2 mt-2">
            <span>登録年月日</span>
            <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={v.entymd} disabled={!loaded} onChange={(e) => e.target.value && setV({ ...v, entymd: e.target.value })} />
            <span className="ms-3">最終更新日</span>
            <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={v.rewymd} disabled={!loaded} onChange={(e) => e.target.value && setV({ ...v, rewymd: e.target.value })} />
          </div>
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.82</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      {/* 現行 Form1「Excel出力選択」 */}
      <Modal show={excelDlg} onHide={() => setExcelDlg(false)} centered backdrop="static" size="sm">
        <Modal.Header className="py-2">
          <Modal.Title as="h6" className="mb-0">
            Excel出力選択
          </Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <div className="mb-2">出力情報選択</div>
          {['表示中部屋のみ', '表示中施設全部', '全施設'].map((t, i) => (
            <label key={t} className="d-block win-radio">
              <input type="radio" name="excelList" checked={excelList === i + 1} onChange={() => setExcelList(i + 1)} /> {t}
            </label>
          ))}
        </Modal.Body>
        <Modal.Footer className="py-1">
          <Button size="sm" variant="light" className="border" onClick={() => void doExcel()}>
            出力実行
          </Button>
          <Button size="sm" variant="light" className="border" onClick={() => setExcelDlg(false)}>
            閉じる
          </Button>
        </Modal.Footer>
      </Modal>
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
