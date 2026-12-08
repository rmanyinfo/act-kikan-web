// パスワード再設定・変更の「送信」の流れ（現行 reminder.js・change.js の loadlogin と、そのあとの goScreen）
//   1. 照合（RM0001_auth／CP0001_auth）。違えば jAlert(文言, "エラー")、通信できなければ alert("通信に失敗しました。")
//   2. OK なら完了の処理（RM0002／CP0002）。現行はこの間、マウスの形を「待ち」にしていた
//   3. 完了の処理がエラー画面（dispErrorPage）を返したら、エラー画面にする
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
import { ApiError, apiPost, type Message } from '../api'

export async function submitStep(o: {
  body: Record<string, string>
  auth: string
  kanryo: string
  onAlert: (m: Message) => Promise<void>
  onError: (message: string) => void
  onDone: () => void
}): Promise<void> {
  document.body.style.cursor = 'wait'
  try {
    try {
      await apiPost(o.auth, o.body)
    } catch (e) {
      document.body.style.cursor = 'default'
      if (e instanceof ApiError && e.messages.length) await o.onAlert(e.messages[0])
      else window.alert('通信に失敗しました。')
      return
    }
    try {
      await apiPost(o.kanryo, o.body)
      o.onDone()
    } catch (e) {
      if (e instanceof ApiError && e.errorPage) o.onError(e.errorPage)
      else if (e instanceof ApiError && e.messages.length) o.onError(e.messages[0].message)
      else o.onError('通信に失敗しました。')
    }
  } finally {
    document.body.style.cursor = 'default'
  }
}
