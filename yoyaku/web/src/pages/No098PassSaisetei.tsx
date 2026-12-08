// No.98 RM0001 パスワード再設定 → No.99 RM0002 パスワード再設定完了
// 現行：reminder/index.php → shared/modules/actions/RM0001/default.php・auth.php、RM0002/default.php、
//       テンプレート RM0001.tpl・RM0002.tpl、reminder/js/reminder.js、css/reminder_rwd.css
//   ・ログイン画面の「お忘れの方」から新しい窓で開く
//   ・送信：RM0001_auth で ID・カナ・メールアドレスを照合（違えば jAlert(文言, "エラー")）→ OK（"4"）なら RM0002 へ
//   ・RM0002：仮パスワードを作ってメールで送り、パスワードを書き換えて完了の画面。照合に失敗したらエラー画面「登録エラー」
//   ・完了の画面の「閉じる」は窓を閉じる
//   ・現行は完了画面の再読み込みをトークンで止めていた（「当画面のリロードは許可されていません。」）。
//     Web版は完了を画面の中の状態で持つので、再読み込みすると入力の画面に戻る（もう一度は送られない）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
import { useState } from 'react'
import ErrorPage from '../components/ErrorPage'
import { useJAlert } from '../components/JAlert'
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { submitStep } from './submitStep'

export default function No098PassSaisetei() {
  const ready = usePage({ title: 'パスワード再設定', css: ['reminder_rwd.css'] })
  const { jAlert } = useJAlert()
  const [uid, setUid] = useState('')
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [done, setDone] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // 現行 reminder.js の loadlogin（RM0001_auth → goScreen("act=RM0002")）
  const loadlogin = () =>
    submitStep({
      body: { uid, name, email },
      auth: '/no098/auth',
      kanryo: '/no099/kanryo',
      onAlert: (m) => jAlert(m.message, m.title),
      onError: setError,
      onDone: () => setDone(true),
    })

  if (error !== null) return <ErrorPage message={error} />

  return (
    <Page ready={ready}>
      <div id="contents">
        <h2><img src="/images/reminder/img_contact_hedder.jpg" alt="パスワード再設定" /></h2>
        <div className="inner">
          {done ? (
            <>
              <h3 className="st_basic blue">パスワード再設定いたしました。</h3>
              <p className="txt">
                パスワード再設定いただきました内容は、ご記入いただきましたメールアドレスにご送付させていただきました。<br />
                数時間待ってもメールがこない場合、ご記入いただきました内容に間違いがある可能性がございます。
              </p>
              <div className="btn-area">
                <input type="button" onClick={() => window.close()} className="next-btn" value="閉じる" />
              </div>
            </>
          ) : (
            <>
              <h3 className="st_basic blue">パスワード再設定</h3>
              <p className="txt">
                仮パスワードを発行します。<br />
                仮パスワードはパスワード変更画面にて新しいパスワードに変更して下さい。
              </p>
              <form name="fm1" onSubmit={(e) => e.preventDefault()}>
                <table>
                  <tbody>
                    <tr>
                      <th>ID</th>
                      <td><input type="text" size={40} name="uid" id="uid" maxLength={6} value={uid} onChange={(e) => setUid(e.target.value)} /></td>
                    </tr>
                    <tr>
                      <th>カナ</th>
                      <td><input type="text" size={40} name="name" id="name" maxLength={40} value={name} onChange={(e) => setName(e.target.value)} /></td>
                    </tr>
                    <tr>
                      <th>メールアドレス</th>
                      <td><input type="text" size={40} name="email" id="email" maxLength={60} value={email} onChange={(e) => setEmail(e.target.value)} /></td>
                    </tr>
                  </tbody>
                </table>
                <div className="btn-area">
                  <input type="button" onClick={loadlogin} className="next-btn" value="送 信" />
                </div>
              </form>
            </>
          )}
        </div>
      </div>
    </Page>
  )
}
