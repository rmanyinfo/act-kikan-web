// No.81 分割部屋マスタ メンテナンス（現行 マスターメンテナンス/bnktHeyaMst の frmBnktHeyaMst）
//
// 現行の流れ：
//   部屋マスタ（No.80）の「分割部屋設定」から、施設・部屋コードを受け取って開く（施設・一覧は変えられない）。
//   受け取らずに開いたときは、施設を選び、部屋の一覧から「選択」する。
//   部屋構成 01〜30（同じ施設の部屋から選ぶ。空も可）・備考（20）・登録年月日・最終更新日
//   「登録/更新」：設定がなければ「「施設」　「コード 名称」  の部屋構成を新規登録しますか？」（新規登録）、
//     あれば「…の部屋構成を更新しますか？」（更新）→「…を新規登録しました。」「…を更新しました。」（失敗は「…失敗しました。」）
//   「削除」：設定があるときだけ。「…の部屋構成を削除しますか？」→「…を削除しました。」→ 入力欄を空にして「新規」の状態に
//   新規のときの登録年月日・最終更新日は今日。更新でも入力欄の日付をそのまま書く
// Web版で変えたところ：一覧の「*」（新規の行）はない（部屋を選んで、設定がなければ新規になる）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

const TITLE = '分割部屋マスタ メンテナンス'
const API = '/master/no081'
const NOS = Array.from({ length: 30 }, (_, i) => String(i + 1).padStart(2, '0'))

interface Room {
  heyacd: string
  heyanm: string
}
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const toInput = (v: unknown) => {
  const n = Number(v ?? 0)
  if (!n) return '2199-12-31'
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const toNum = (v: string) => (v === '2199-12-31' ? 0 : Number(v.replace(/-/g, '')) || 0) // 現行 clsCommon.HtoI（最大日付は 0）

interface Props {
  user: LoginUser
  /** 部屋マスタから受け取った施設・部屋（なければ空） */
  sisecd: string
  heyacd: string
  onClose: () => void
}

export default function No081Bunkatu({ user, sisecd: argSise, heyacd: argHeya, onClose }: Props) {
  const fixed = argSise !== '' && argHeya !== ''
  const [sisetsu, setSisetsu] = useState<{ cd: string; nm: string }[]>([])
  const [sisecd, setSisecd] = useState(argSise)
  const [rooms, setRooms] = useState<Room[]>([])
  const [heyacd, setHeyacd] = useState(argHeya)
  const [exists, setExists] = useState(false)
  const [loaded, setLoaded] = useState(false)
  const [buncd, setBuncd] = useState<string[]>(Array(30).fill(''))
  const [biko, setBiko] = useState('')
  const [entymd, setEntymd] = useState(today())
  const [rewymd, setRewymd] = useState(today())
  const [confirm, setConfirm] = useState<{ title: string; message: string; run: () => Promise<void> } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const clearInput = () => {
    setBuncd(Array(30).fill(''))
    setBiko('')
    setEntymd(today())
    setRewymd(today())
  }

  const loadRooms = useCallback(async (cd: string) => {
    if (cd === '') return setRooms([])
    try {
      const r = await apiGet<{ rows: Room[] }>(`${API}/rooms?sisecd=${encodeURIComponent(cd)}`)
      setRooms(r.rows)
    } catch (e) {
      fail(e)
    }
  }, [])

  const loadBunkatu = useCallback(async (cd: string, hc: string) => {
    try {
      const r = await apiGet<{ row: Record<string, unknown> | null }>(`${API}/bunkatu?sisecd=${encodeURIComponent(cd)}&heyacd=${encodeURIComponent(hc)}`)
      if (r.row) {
        const x = r.row
        setBuncd(NOS.map((n) => String(x[`buncd${n}`] ?? '').trim()))
        setBiko(String(x.biko ?? ''))
        setEntymd(toInput(x.entymd))
        setRewymd(toInput(x.rewymd))
        setExists(true)
      } else {
        clearInput()
        setExists(false)
      }
      setLoaded(true)
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    apiGet<{ sisetsu: { cd: string; nm: string }[] }>('/master/no080/combos')
      .then((r) => setSisetsu(r.sisetsu))
      .catch(fail)
    if (fixed) {
      void loadRooms(argSise)
      void loadBunkatu(argSise, argHeya)
    }
  }, [fixed, argSise, argHeya, loadRooms, loadBunkatu])

  const siseText = (() => {
    const s = sisetsu.find((x) => x.cd === sisecd)
    return s ? `${s.cd} ${s.nm}` : ''
  })()
  const roomName = rooms.find((r) => r.heyacd === heyacd)?.heyanm ?? ''
  const label = `「${siseText}」　「${heyacd} ${roomName}」 `

  const body = () => ({
    sisecd, heyacd, label, biko, entymd: toNum(entymd), rewymd: toNum(rewymd),
    ...Object.fromEntries(NOS.map((n, i) => [`buncd${n}`, buncd[i]])),
  })

  const send = async (method: 'POST' | 'PUT' | 'DELETE') => {
    try {
      const r = await apiSend<{ messages: Message[] }>(method, `${API}/bunkatu`, method === 'DELETE' ? { sisecd, heyacd, label } : body())
      setMessages(r.messages)
      if (method === 'DELETE') {
        clearInput()
        setExists(false)
      } else {
        setExists(true)
      }
    } catch (e) {
      fail(e)
    }
  }

  const ro = !loaded

  return (
    <div className="p-3" style={{ maxWidth: 1400, background: 'tan', minHeight: 700 }}>
      <div className="d-flex align-items-start mb-3">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button
          className="me-2"
          style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }}
          onClick={() => {
            if (!fixed) {
              setSisecd('')
              setRooms([])
              setHeyacd('')
              setLoaded(false)
            }
            clearInput()
          }}
        >
          クリア
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex gap-4">
        <div style={{ width: 360 }}>
          <div className="d-flex align-items-center gap-2 mb-2">
            <span>施設</span>
            <select
              className="win-input"
              style={{ width: 240, height: 26 }}
              value={sisecd}
              disabled={fixed}
              aria-label="施設"
              onChange={(e) => {
                setSisecd(e.target.value)
                setHeyacd('')
                setLoaded(false)
                clearInput()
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
          <div className="kanri-grid" style={{ height: 560, background: '#fff' }}>
            <table style={{ tableLayout: 'fixed' }}>
              <thead>
                <tr>
                  <th style={{ width: 80, cursor: 'default' }}>コード</th>
                  <th style={{ cursor: 'default' }}>部屋名</th>
                </tr>
              </thead>
              <tbody>
                {rooms.map((r) => (
                  <tr
                    key={r.heyacd}
                    className={r.heyacd === heyacd ? 'selected' : undefined}
                    onClick={() => {
                      if (fixed) return
                      setHeyacd(r.heyacd)
                      void loadBunkatu(sisecd, r.heyacd)
                    }}
                  >
                    <td>{r.heyacd}</td>
                    <td>{r.heyanm}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        <div className="flex-grow-1">
          <div className="d-flex align-items-center gap-2 mb-2">
            <span className="fw-bold">部屋構成</span>
            <span className="ms-2">{heyacd !== '' ? `${heyacd} ${roomName}` : ''}</span>
            <span className="ms-2" style={{ color: '#0078d7' }}>{loaded ? (exists ? '更新' : '新規') : ''}</span>
          </div>
          <div className="d-grid" style={{ gridTemplateColumns: 'repeat(3, 1fr)', gap: '4px 16px' }}>
            {[0, 10, 20].map((col) => (
              <div key={col}>
                {NOS.slice(col, col + 10).map((n, j) => (
                  <div key={n} className="d-flex align-items-center gap-2 mb-1">
                    <span style={{ width: 24 }}>{n}</span>
                    <select
                      className="win-input"
                      style={{ width: 230, height: 24 }}
                      value={buncd[col + j]}
                      disabled={ro}
                      onChange={(e) => setBuncd(buncd.map((b, k) => (k === col + j ? e.target.value : b)))}
                    >
                      <option value="" />
                      {rooms.map((r) => (
                        <option key={r.heyacd} value={r.heyacd}>
                          {r.heyacd} {r.heyanm}
                        </option>
                      ))}
                    </select>
                  </div>
                ))}
              </div>
            ))}
          </div>
          <div className="d-flex align-items-center gap-2 mt-3">
            <span style={{ width: 80 }}>備考</span>
            <input className="win-input" style={{ width: 300, height: 24 }} maxLength={20} value={biko} readOnly={ro} onChange={(e) => setBiko(e.target.value)} />
          </div>
          <div className="d-flex align-items-center gap-2 mt-2">
            <span style={{ width: 80 }}>登録年月日</span>
            <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={entymd} disabled={ro} onChange={(e) => e.target.value && setEntymd(e.target.value)} />
            <span className="ms-4" style={{ width: 80 }}>最終更新日</span>
            <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={rewymd} disabled={ro} onChange={(e) => e.target.value && setRewymd(e.target.value)} />
          </div>
          <div className="d-flex gap-2 mt-3">
            <Button
              variant="light"
              className="border"
              disabled={!loaded}
              onClick={() =>
                setConfirm(
                  exists
                    ? { title: '更新', message: `${label} の部屋構成を更新しますか？`, run: () => send('PUT') }
                    : { title: '新規登録', message: `${label} の部屋構成を新規登録しますか？`, run: () => send('POST') },
                )
              }
            >
              登録/更新
            </Button>
            <Button
              style={{ background: '#646464', color: '#fff', border: 'none' }}
              disabled={!loaded || !exists}
              onClick={() => setConfirm({ title: '削除', message: `${label} の部屋構成を削除しますか？`, run: () => send('DELETE') })}
            >
              削除
            </Button>
          </div>
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.81</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <ConfirmDialog
        title={confirm?.title ?? ''}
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
