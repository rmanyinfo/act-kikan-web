// No.86 編集中メンテナンス（現行 マスターメンテナンス/dispchk の dispchfrm。システム管理メニュー「編集中メンテナンス」）
//
// 現行のまま再現したもの：
//   ・見出し「編集中情報メンテナンス」、一覧（予約番号 7桁・担当者コード・オペレーター名・処理開始日 yyyy/MM/dd・処理開始時刻 h：mm：ss）
//     f_dispchk を予約番号順。並べ替えはできない。行は複数選べる（Ctrl・Shift＋クリック）。最初はどれも選ばない
//   ・「選択した予約番号の編集中を解除する」：一覧が空なら何もしない。「選択したデータ削除してよろしいですか」（OK／キャンセル）
//     → 1件ずつ消して「削除が完了しました」または「削除できないデータがありました」（削除）→ 一覧を読み直す
//   ・「閉じる」は確認なしで閉じる（現行も確認はコメントアウト）
// Web版で変えたところ：読込に失敗したとき、現行は黙って空の一覧だったが、Web版は「読込エラー」を出す
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState, type MouseEvent } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

const TITLE = '編集中メンテナンス'
const API = '/master/no086/list'

interface Row {
  yoybn: number
  loginid: number | null
  loginname: string | null
  entymd: number | null
  enttim: number | null
}

/** 現行 clsCommon.OtoDS：20261202 → 2026/12/02（0 は 2199/12/31） */
const ymd = (v: number | null) => {
  const n = Number(v ?? 0)
  const t = n > 0 ? String(n).padStart(8, '0') : '21991231'
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}
/** 現行 ItoTime：93015 → 9：30：15（6桁にして全角コロン、先頭の 0 を1つ取る） */
const time = (v: number | null) => {
  const n = Math.trunc(Number(v ?? 0))
  if (String(n).length > 6) return ''
  let t = String(n).padStart(6, '0')
  t = `${t.substring(0, 2)}：${t.substring(2, 4)}：${t.substring(4, 6)}`
  return t.startsWith('0') ? t.substring(1) : t
}

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No086Dispchk({ user, onClose }: Props) {
  const [rows, setRows] = useState<Row[]>([])
  const [sel, setSel] = useState<Set<number>>(new Set())
  const [anchor, setAnchor] = useState<number | null>(null)
  const [confirm, setConfirm] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const load = useCallback(async () => {
    try {
      const r = await apiGet<{ rows: Row[] }>(API)
      setRows(r.rows)
    } catch (e) {
      setRows([])
      fail(e)
    }
    setSel(new Set())
    setAnchor(null)
  }, [])

  useEffect(() => {
    document.title = TITLE
    void load()
  }, [load])

  // DataGridView の FullRowSelect・複数選択と同じ：クリックで1行、Ctrl で追加/外す、Shift で範囲
  const click = (i: number, e: MouseEvent) => {
    if (e.shiftKey && anchor !== null) {
      const [a, b] = anchor < i ? [anchor, i] : [i, anchor]
      setSel(new Set(rows.slice(a, b + 1).map((r) => r.yoybn)))
      return
    }
    const yoybn = rows[i].yoybn
    if (e.ctrlKey || e.metaKey) {
      const next = new Set(sel)
      if (next.has(yoybn)) next.delete(yoybn)
      else next.add(yoybn)
      setSel(next)
    } else {
      setSel(new Set([yoybn]))
    }
    setAnchor(i)
  }

  const del = async () => {
    try {
      const r = await apiSend<{ messages: Message[] }>('DELETE', API, { yoybns: [...sel] })
      setMessages(r.messages)
    } catch (e) {
      fail(e)
    }
    await load()
  }

  return (
    <div className="p-3" style={{ maxWidth: 800, background: 'tan', minHeight: 411 }}>
      <div className="d-flex align-items-start mb-2">
        <h5 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          編集中情報メンテナンス
        </h5>
        <Button style={{ width: 83, height: 41, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="kanri-grid" style={{ height: 311, background: '#fff' }}>
        <table style={{ tableLayout: 'fixed' }}>
          <thead>
            <tr>
              <th style={{ width: 100, cursor: 'default' }}>予約番号</th>
              <th style={{ width: 120, cursor: 'default' }}>担当者コード</th>
              <th style={{ width: 140, cursor: 'default' }}>オペレーター名</th>
              <th style={{ width: 140, cursor: 'default' }}>処理開始日</th>
              <th style={{ width: 160, cursor: 'default' }}>処理開始時刻</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r, i) => (
              <tr key={r.yoybn} className={sel.has(r.yoybn) ? 'selected' : undefined} onClick={(e) => click(i, e)} style={{ userSelect: 'none' }}>
                <td className="text-center">{String(r.yoybn).padStart(7, '0')}</td>
                <td className="text-center">{Number(r.loginid ?? 0)}</td>
                <td className="text-center">{r.loginname ?? ''}</td>
                <td className="text-center">{ymd(r.entymd)}</td>
                <td className="text-center">{time(r.enttim)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className="text-center mt-2">
        <Button variant="light" className="border" style={{ width: 329, height: 42 }} onClick={() => rows.length > 0 && setConfirm(true)}>
          選択した予約番号の編集中を解除する
        </Button>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.86</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <ConfirmDialog
        title="削除"
        message={confirm ? '選択したデータ削除してよろしいですか' : null}
        onClose={(yes) => {
          setConfirm(false)
          if (yes) void del()
          else setSel(new Set()) // 現行：キャンセルでも選択を外す（CurrentCell = Nothing）
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
