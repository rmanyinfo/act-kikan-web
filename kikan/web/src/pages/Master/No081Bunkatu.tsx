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
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { PosLabel } from '../../components/Pos'
import layout from '../../layouts/no081.json'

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

export default function No081Bunkatu({ sisecd: argSise, heyacd: argHeya, onClose }: Props) {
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

  // 配置・文字・色は現行 bnktHeyaMst.Designer.vb どおり（layouts/no081.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const roomItems = rooms.map((r) => ({ value: r.heyacd, label: `${r.heyacd} ${r.heyanm}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    const m = /^cmbBuncd(\d\d)$/.exec(c.n)
    if (m) {
      const i = Number(m[1]) - 1
      return { value: buncd[i], items: roomItems, disabled: ro, onChange: (x) => setBuncd(buncd.map((b, k) => (k === i ? x : b))) }
    }
    switch (c.n) {
      case 'cmbSisecd':
        return {
          value: sisecd,
          items: sisetsu.map((s) => ({ value: s.cd, label: `${s.cd} ${s.nm}` })),
          disabled: fixed,
          onChange: (x) => {
            setSisecd(x)
            setHeyacd('')
            setLoaded(false)
            clearInput()
            void loadRooms(x)
          },
        }
      case 'txtBiko':
        return { value: biko, onChange: setBiko, readOnly: ro, maxLength: 20 }
      case 'dtpEntymd':
        return { value: entymd, onChange: (x) => x && setEntymd(x), disabled: ro }
      case 'dtpRewymd':
        return { value: rewymd, onChange: (x) => x && setRewymd(x), disabled: ro }
    }
    return undefined
  }
  const onButton = (n: string) => {
    if (n === 'btnClose') onClose()
    else if (n === 'btnClear') {
      if (!fixed) {
        setSisecd('')
        setRooms([])
        setHeyacd('')
        setLoaded(false)
      }
      clearInput()
    } else if (n === 'btnUpdate')
      setConfirm(
        exists
          ? { title: '更新', message: `${label} の部屋構成を更新しますか？`, run: () => send('PUT') }
          : { title: '新規登録', message: `${label} の部屋構成を新規登録しますか？`, run: () => send('POST') },
      )
    else if (n === 'btnDelete') setConfirm({ title: '削除', message: `${label} の部屋構成を削除しますか？`, run: () => send('DELETE') })
  }
  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            <th style={{ width: 80, cursor: 'default' }}>コード</th>
            <th style={{ width: 240, cursor: 'default' }}>部屋名</th>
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
  )

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnUpdate' ? !loaded : n === 'btnDelete' ? !loaded || !exists : false)}
        render={{ dgvList: grid }}
      >
        {/* Web 版だけ：選んだ部屋と、新規か更新か（現行は一覧の選択とボタンの文字で分かる） */}
        <PosLabel x={544} y={168} pt={11.25}>
          {heyacd !== '' ? `${heyacd} ${roomName}` : ''}
          <span className="ms-3" style={{ color: '#0078d7' }}>{loaded ? (exists ? '更新' : '新規') : ''}</span>
        </PosLabel>
      </DesignerForm>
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
