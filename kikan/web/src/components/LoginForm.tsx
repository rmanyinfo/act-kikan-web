// ログイン画面（現行 Act.Menu.Login の FormLogin）
// 配置・文言・キー操作は現行に合わせる。
//   ・オペレーターID で Enter → パスワードへ移動（Ctrl+Enter は何もしない）
//   ・パスワードで Enter → ログイン（Ctrl+Enter は何もしない）
//   ・OK(O) / キャンセル(C)、ラベルの (U)(P) は Alt+キーで動く（現行のアクセスキー）
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
import { useEffect, useRef, useState, type KeyboardEvent } from 'react'
import { ApiError, login, type LoginUser, type Message } from '../api'
import MessageDialog from './MessageDialog'

interface Props {
  onLogin: (user: LoginUser) => void
}

/** 「オペレーターID(&U)」の & の次の文字に下線を引く（現行の表示に合わせる） */
function AccessText({ text }: { text: string }) {
  const i = text.indexOf('&')
  if (i < 0) return <>{text}</>
  return (
    <>
      {text.substring(0, i)}
      <u>{text.charAt(i + 1)}</u>
      {text.substring(i + 2)}
    </>
  )
}

export default function LoginForm({ onLogin }: Props) {
  const [loginId, setLoginId] = useState('')
  const [password, setPassword] = useState('')
  const [messages, setMessages] = useState<Message[]>([])
  const [busy, setBusy] = useState(false)
  const [focusAfter, setFocusAfter] = useState<'loginId' | 'password' | null>(null)
  const idRef = useRef<HTMLInputElement>(null)
  const pwRef = useRef<HTMLInputElement>(null)

  // 現行: FormLogin_Load で txtLoginId.Focus()
  useEffect(() => {
    idRef.current?.focus()
  }, [])

  const doLogin = async () => {
    if (busy) return
    setBusy(true)
    try {
      const user = await login(loginId, password)
      onLogin(user)
    } catch (e) {
      if (e instanceof ApiError) {
        setMessages(e.messages)
        setFocusAfter(e.focus === 'loginId' ? 'loginId' : 'password')
      } else {
        setMessages([{ title: 'エラー', message: String(e) }])
      }
    } finally {
      setBusy(false)
    }
  }

  // 現行のキャンセルはログイン画面を閉じてアプリを終了していた。
  // ブラウザの画面は閉じられないので、入力を消して最初の状態に戻す。
  const cancel = () => {
    setLoginId('')
    setPassword('')
    idRef.current?.focus()
  }

  const onIdKey = (e: KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Enter' && !e.ctrlKey) {
      e.preventDefault()
      pwRef.current?.focus()
    }
  }

  const onPwKey = (e: KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Enter' && !e.ctrlKey) {
      e.preventDefault()
      void doLogin()
    }
  }

  const closeMessage = (rest: Message[]) => {
    setMessages(rest)
    if (rest.length === 0) {
      if (focusAfter === 'loginId') idRef.current?.focus()
      else pwRef.current?.focus()
    }
  }

  return (
    <div className="login-page">
      <div className="win-dialog" style={{ width: 401 }}>
        <div className="win-title">施設管理システムログイン</div>
        <div className="win-client" style={{ width: 401, height: 192 }}>
          <div className="login-logo" style={{ left: 0, top: 0, width: 165, height: 193 }} />
          <label className="abs win-label" htmlFor="txtLoginId" style={{ left: 171, top: 20, width: 220, height: 23 }}>
            <AccessText text="オペレーターID(&U)" />
          </label>
          <input
            id="txtLoginId"
            ref={idRef}
            className="abs win-input"
            style={{ left: 173, top: 40, width: 220, height: 19 }}
            value={loginId}
            onChange={(e) => setLoginId(e.target.value)}
            onKeyDown={onIdKey}
            accessKey="u"
            autoComplete="username"
          />
          <label className="abs win-label" htmlFor="txtPassword" style={{ left: 171, top: 77, width: 220, height: 23 }}>
            <AccessText text="パスワード(&P)" />
          </label>
          <input
            id="txtPassword"
            ref={pwRef}
            type="password"
            className="abs win-input"
            style={{ left: 173, top: 97, width: 220, height: 19 }}
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            onKeyDown={onPwKey}
            accessKey="p"
            autoComplete="current-password"
          />
          <button
            type="button"
            className="abs win-button"
            style={{ left: 196, top: 157, width: 94, height: 23 }}
            onClick={() => void doLogin()}
            disabled={busy}
            accessKey="o"
          >
            <AccessText text="OK(&O)" />
          </button>
          <button
            type="button"
            className="abs win-button"
            style={{ left: 299, top: 157, width: 94, height: 23 }}
            onClick={cancel}
            accessKey="c"
          >
            <AccessText text="キャンセル(&C)" />
          </button>
        </div>
      </div>
      <MessageDialog messages={messages} onClose={closeMessage} />
    </div>
  )
}
