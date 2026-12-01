// 画面の切り替え：ログインしていなければログイン画面、していれば統合メニュー
// 現行も「ログイン → 統合メニュー」の順で、メニューの「終了」で終わる。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
import { useEffect, useState } from 'react'
import { ApiError, fetchMe, type LoginUser, type Message } from './api'
import LoginForm from './components/LoginForm'
import MenuForm from './components/MenuForm'
import MessageDialog from './components/MessageDialog'

export default function App() {
  // undefined = 確認中、null = ログインしていない
  const [user, setUser] = useState<LoginUser | null | undefined>(undefined)
  const [messages, setMessages] = useState<Message[]>([])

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
      {user ? <MenuForm user={user} onLogout={() => setUser(null)} /> : <LoginForm onLogin={setUser} />}
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}
