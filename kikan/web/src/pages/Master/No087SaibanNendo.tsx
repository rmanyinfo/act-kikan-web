// No.87 システム採番年度更新（現行 マスターメンテナンス/saibanNendoKoushin の frmMain。システム管理メニュー「採番年度更新」）
//
// 現行のまま再現したもの：
//   ・見出し「システム採番年度更新処理」、入金番号：NYUNO・領収書番号：RYONO・予約番号：YOYANO・指令番号：SIRENO の
//     使用年度（SIYOUY）と最新番号（NEWNO）、「更新後」＝今年・0、背景 RosyBrown
//   ・「管理パスワード」を入れて「更新」→「伝票番号を表示の値に年度更新します。本当に更新してよろしいですか？」（OK／キャンセル）
//     → 4つとも使用年度＝更新後の年、最新番号＝0 →「伝票番号 年度更新を実施しました。」、表示も更新後の値にする
//   ・更新のあと（キャンセルでも）パスワード欄を空にする
// Web版で変えたところ：現行はパスワードがプログラムの中にあり、一致したときだけ「更新」が押せた。
//   Web版はパスワードをブラウザに渡さないので、入力があれば押せて、サーバーで比べる（違えば「管理パスワードが違います。」）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

const TITLE = 'システム採番年度更新'
const API = '/master/no087'

interface Row {
  saisyu: string
  siyouy: number | null
  newno: number | null
}

// 現行の並び（Label2〜5 の位置の順）
const ITEMS = [
  { saisyu: 'NYUNO', label: '入金番号：NYUNO' },
  { saisyu: 'RYONO', label: '領収書番号：RYONO' },
  { saisyu: 'YOYANO', label: '予約番号：YOYANO' },
  { saisyu: 'SIRENO', label: '指令番号：SIRENO' },
]

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No087SaibanNendo({ user, onClose }: Props) {
  const [rows, setRows] = useState<Row[]>([])
  const [newSiyouy, setNewSiyouy] = useState(0)
  const [newNewno, setNewNewno] = useState(0)
  const [pw, setPw] = useState('')
  const [confirm, setConfirm] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const load = useCallback(async () => {
    try {
      const r = await apiGet<{ rows: Row[]; newSiyouy: number; newNewno: number }>(API)
      setRows(r.rows)
      setNewSiyouy(r.newSiyouy)
      setNewNewno(r.newNewno)
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    void load()
  }, [load])

  const update = async () => {
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', API, { password: pw, siyouy: newSiyouy })
      // 現行：表示も更新後の値にする
      setRows(rows.map((x) => ({ ...x, siyouy: newSiyouy, newno: newNewno })))
      setMessages(r.messages)
    } catch (e) {
      fail(e)
    }
    setPw('')
  }

  const cell = { fontSize: '15.75pt' }
  const head = { ...cell, fontWeight: 'bold' as const }

  return (
    <div className="p-3" style={{ maxWidth: 966, minHeight: 696, background: 'rosybrown' }}>
      <div className="d-flex align-items-start mb-4">
        <h4 className="flex-grow-1 text-center mb-0" style={{ fontWeight: 'bold' }}>
          システム採番年度更新処理
        </h4>
        <Button variant="light" className="border" style={{ width: 88, height: 47 }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <table className="mx-auto" style={{ borderCollapse: 'separate', borderSpacing: '24px 28px' }}>
        <thead>
          <tr>
            <th />
            <th style={head}>使用年度：SIYOUY</th>
            <th style={head}>最新番号：NEWNO</th>
          </tr>
        </thead>
        <tbody>
          {ITEMS.map((it) => {
            const r = rows.find((x) => x.saisyu === it.saisyu)
            return (
              <tr key={it.saisyu}>
                <th style={head}>{it.label}</th>
                <td style={cell}>{r ? String(r.siyouy ?? '') : ''}</td>
                <td style={cell}>{r ? String(r.newno ?? '') : ''}</td>
              </tr>
            )
          })}
          <tr>
            <th style={{ ...head, textAlign: 'right' }}>更新後 </th>
            <td style={cell}>{newSiyouy || ''}</td>
            <td style={cell}>{newNewno}</td>
          </tr>
          <tr>
            <th style={{ ...head, textAlign: 'right' }}>管理パスワード</th>
            <td>
              <input
                type="password"
                className="win-input"
                style={{ width: 137, height: 29, fontSize: 16 }}
                maxLength={20}
                value={pw}
                onChange={(e) => setPw(e.target.value)}
                autoComplete="off"
              />
            </td>
            <td>
              <Button
                variant="light"
                className="border"
                style={{ width: 137, height: 29, padding: 0, color: 'deeppink', fontWeight: 'bold' }}
                disabled={pw === ''}
                onClick={() => setConfirm(true)}
              >
                更新
              </Button>
            </td>
          </tr>
        </tbody>
      </table>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.87</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <ConfirmDialog
        title={TITLE}
        message={confirm ? '伝票番号を表示の値に年度更新します。\n本当に更新してよろしいですか？' : null}
        onClose={(yes) => {
          setConfirm(false)
          if (yes) void update()
          else setPw('')
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
