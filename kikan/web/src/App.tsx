// 画面の切り替え：ログインしていなければログイン画面、していれば統合メニュー
// 現行も「ログイン → 統合メニュー」の順で、メニューの「終了」で終わる。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
import { useEffect, useState } from 'react'
import { ApiError, fetchMe, type LoginUser, type Message } from './api'
import LoginForm from './components/LoginForm'
import MenuForm from './components/MenuForm'
import MessageDialog from './components/MessageDialog'
import SampleCodeList from './pages/Common/SampleCodeList'
import No078CodeMst from './pages/Master/No078CodeMst'
import No075KanriMenu from './pages/Master/No075KanriMenu'

/** アドレスの # の部分（共通部品のサンプル画面を開くのに使う。2026-12-01 古屋さん依頼「共通部品②」） */
function useHash(): [string, (h: string) => void] {
  const [hash, setHash] = useState(window.location.hash)
  useEffect(() => {
    const on = () => setHash(window.location.hash)
    window.addEventListener('hashchange', on)
    return () => window.removeEventListener('hashchange', on)
  }, [])
  return [hash, (h: string) => { window.location.hash = h }]
}

export default function App() {
  // undefined = 確認中、null = ログインしていない
  const [user, setUser] = useState<LoginUser | null | undefined>(undefined)
  const [messages, setMessages] = useState<Message[]>([])
  const [hash, setHash] = useHash()

  useEffect(() => {
    fetchMe()
      .then(setUser)
      .catch((e) => {
        setUser(null)
        if (e instanceof ApiError) setMessages(e.messages)
      })
  }, [])

  if (user === undefined) {
    return <div className="p-3 text-muted">読み込み中…</div>
  }

  return (
    <>
      {!user ? (
        <LoginForm onLogin={setUser} />
      ) : hash === '#/sample/codes' ? (
        <SampleCodeList user={user} onClose={() => setHash('')} />
      ) : hash === '#/master/no078' ? (
        // 見本画面：No.78 コードマスタ メンテナンス（現行はマスタメンテの別メニューから開く。2026-12-01 古屋さん依頼「見本画面」）
        // 「閉じる」でシステム管理メニュー（#/kanri）に戻る（2026-12-01 古屋さん決定）
        <No078CodeMst user={user} onClose={() => setHash('#/kanri')} />
      ) : hash === '#/kanri' ? (
        // No.75 システム管理メニュー（統合メニューとは別の画面。2026-12-01 古屋さん決定）
        <No075KanriMenu user={user} onNavigate={setHash} onClose={() => setHash('')} />
      ) : (
        <MenuForm user={user} onLogout={() => setUser(null)} />
      )}
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
