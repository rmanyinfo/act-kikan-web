// No.100 CP0001 パスワード変更 → No.101 CP0002 パスワード変更完了
// 現行：change_password/index.php → shared/modules/actions/CP0001/default.php・auth.php、CP0002/default.php、
//       テンプレート CP0001.tpl・CP0002.tpl、change_password/js/change.js、css/change_password_rwd.css
//   ・ログイン画面の「変更したい方」から新しい窓で開く
//   ・送信：CP0001_auth で ID・現在のパスワードを照合し、新しいパスワード（英字と数字を両方含む 6〜10 文字）と確認用を確かめる。
//     違えば jAlert(文言, "エラー")。OK（"5"）なら CP0002 で変更し、完了の画面
//   ・完了の画面の「閉じる」は窓を閉じる。再読み込みについては No098PassSaisetei.tsx と同じ
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
import { useState } from 'react'
import ErrorPage from '../components/ErrorPage'
import { useJAlert } from '../components/JAlert'
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { submitStep } from './submitStep'

export default function No100PassHenko() {
  const ready = usePage({ title: 'パスワード変更', css: ['change_password_rwd.css'] })
  const { jAlert } = useJAlert()
  const [f, setF] = useState({ uid: '', password: '', passwordnew: '', passwordnewcheck: '' })
  const [done, setDone] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const set = (k: keyof typeof f) => (e: React.ChangeEvent<HTMLInputElement>) => setF({ ...f, [k]: e.target.value })

  // 現行 change.js の loadlogin（CP0001_auth → goScreen("act=CP0002")）
  const loadlogin = () =>
    submitStep({
      body: f,
      auth: '/no100/auth',
      kanryo: '/no101/kanryo',
      onAlert: (m) => jAlert(m.message, m.title),
      onError: setError,
      onDone: () => setDone(true),
    })

  if (error !== null) return <ErrorPage message={error} />

  return (
    <Page ready={ready}>
      <div id="contents">
        <h2><img src="/images/change_password/img_contact_hedder.jpg" alt="パスワード変更" /></h2>
        <div className="inner">
          {done ? (
            <>
              <h3 className="st_basic">パスワード変更完了</h3>
              <p className="txt">パスワードを変更いたしました。</p>
              <div className="btn-area">
                <input type="button" onClick={() => window.close()} className="next-btn" value="閉じる" />
              </div>
            </>
          ) : (
            <>
              <h3 className="st_basic">パスワード変更</h3>
              <p className="txt">
                ID・現在のパスワード・新しいパスワードを入力し、登録ボタンを押してください。<br />
                （ご登録完了後、ログイン画面からご予約にお進み下さい。）
              </p>
              <form name="fm1" onSubmit={(e) => e.preventDefault()}>
                <table className="chgpw-list">
                  <tbody>
                    <tr>
                      <th>ID</th>
                      <td><input type="text" size={40} name="uid" id="uid" maxLength={6} value={f.uid} onChange={set('uid')} /></td>
                    </tr>
                    <tr>
                      <th>現在のパスワード</th>
                      <td><input type="password" size={40} name="password" id="password" maxLength={12} value={f.password} onChange={set('password')} /></td>
                    </tr>
                    <tr>
                      <th>新しいパスワード</th>
                      <td><input type="password" size={40} name="passwordnew" id="passwordnew" maxLength={12} value={f.passwordnew} onChange={set('passwordnew')} /></td>
                    </tr>
                    <tr>
                      <th>パスワードの確認</th>
                      <td><input type="password" size={40} name="passwordnewcheck" id="passwordnewcheck" maxLength={12} value={f.passwordnewcheck} onChange={set('passwordnewcheck')} /></td>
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
