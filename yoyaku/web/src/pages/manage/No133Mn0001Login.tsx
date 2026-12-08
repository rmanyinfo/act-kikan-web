// No.133 MN0001 Web管理ログイン
// 現行：shared/modules/actions/MN0001/default.php・auth.php、MN0001.tpl、manage/js/login.js
//   ・「ログイン」で確かめ、よければ予約一覧（MN0002）へ。だめなら jAlert（ID・パスワードの間違い／パスワード未登録）
//   ・現行の form は送信のボタンが無く欄が 2 つなので、欄で Enter を押しても何も起きない（そのまま）
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useState } from 'react'
import { ApiError, apiPost } from '../../api'
import { useJAlert } from '../../components/JAlert'
import { usePage } from '../../components/usePage'
import { navigate } from '../../router'
import { MnFrame } from './No133Kanri'

export default function Mn0001() {
  const ready = usePage({ fullTitle: 'Web管理ログイン', base: 'old', css: ['login.css', 'manage.css'] })
  const { jAlert } = useJAlert()
  const [uid, setUid] = useState('')
  const [password, setPassword] = useState('')

  const login = async () => {
    try {
      await apiPost('/no133/auth', { uid, password })
      navigate('/manage/?act=MN0002')
    } catch (e) {
      if (e instanceof ApiError && e.messages.length) {
        await jAlert(e.messages[0].message, e.messages[0].title)
        return
      }
      window.alert('通信に失敗しました。')
    }
  }

  return (
    <MnFrame ready={ready} wide>
      <h2 className="style2">Web管理 ログイン</h2>
      <p>IDとパスワードを入力して下さい。</p>
      <form name="login" onSubmit={(e) => e.preventDefault()}>
        <table className="login-list">
          <tbody>
            <tr>
              <th>ID</th>
              <td><input type="text" size={40} name="uid" id="uid" maxLength={63} value={uid} onChange={(e) => setUid(e.target.value)} /></td>
            </tr>
            <tr>
              <th>パスワード</th>
              <td><input type="password" size={40} name="password" id="password" maxLength={32} value={password} onChange={(e) => setPassword(e.target.value)} /></td>
            </tr>
          </tbody>
        </table>
        <div className="btn-area">
          <input type="button" onClick={login} className="next-btn" value="ログイン" />
        </div>
      </form>
      <div className="space30px" />
      <div className="space50px" />
    </MnFrame>
  )
}
