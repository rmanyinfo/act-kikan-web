// 画面の振り分け（URL → 画面）。URL は現行のフォルダ名と同じにしている
//   /login/ ログイン（LI0001）、/admin/ メニュー（AD0001）、/menu/ 施設予約状況確認のメニュー（ME0001）、
//   /reminder/ パスワード再設定（RM0001・RM0002）、/change_password/ パスワード変更（CP0001・CP0002）
// まだ作っていない画面は「準備中」。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { JAlertProvider } from './components/JAlert'
import { useLocation } from './router'
import Junbi from './pages/Junbi'
import No097Login from './pages/No097Login'
import No098PassSaisetei from './pages/No098PassSaisetei'
import No100PassHenko from './pages/No100PassHenko'
import No102Menu from './pages/No102Menu'
import No128Menu from './pages/No128Menu'

/** 現行の URL（/login、/login/index.php など）を /login/ の形にそろえる */
function normalize(path: string): string {
  const p = path.replace(/\/index\.(php|html)$/, '/').replace(/\/+$/, '')
  return p === '' ? '/' : `${p}/`
}

function Route() {
  const { path } = useLocation()
  const p = normalize(path)
  switch (p) {
    case '/login/':
      return <No097Login />
    case '/admin/':
      return <No102Menu />
    case '/menu/':
      return <No128Menu />
    case '/reminder/':
      return <No098PassSaisetei />
    case '/change_password/':
      return <No100PassHenko />
    default:
      return <Junbi path={p} />
  }
}

export default function App() {
  return (
    <JAlertProvider>
      <Route />
      <div style={{ position: 'fixed', right: 4, bottom: 2, fontSize: 10, color: '#bbb', pointerEvents: 'none' }}>
        build {__BUILD_AT__}
      </div>
    </JAlertProvider>
  )
}
