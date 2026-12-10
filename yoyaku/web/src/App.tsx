// 画面の振り分け（URL → 画面）。URL は現行のフォルダ名と同じにしている
//   /login/ ログイン（LI0001）、/admin/ メニュー（AD0001）、/menu/ 施設予約状況確認のメニュー（ME0001）、
//   /reminder/ パスワード再設定（RM0001・RM0002）、/change_password/ パスワード変更（CP0001・CP0002）
//   / 空き室情報（TP0001）、/search/ 施設名から検索（SE0001・SE0002）、/calendar/ カレンダーから検索（CA0001）、
//   /facility/ 施設名から空き状況検索（FA0001）、/reservation/ 研修交流センターの申込（RV0001〜RV0004。画面は pages/reservation/）
//   /discount/ 直前割引予約（DC0001〜DC0003。pages/discount/）、/status/ 予約状況確認・キャンセル申込（ST0001〜ST0003。pages/status/）
//   /manage/ Web管理（職員用。MN0001〜MN0004。pages/manage/）… 2026-12-08 ふるやさん依頼「止めてた対応やって」
//   /manage/chokuzen/ No.21 直前割引予約管理（職員用。現行は Windows の画面 actcity.exe）… 2026-12-10 ふるやさん「そっちでできるものはやって」
// まだ作っていない画面は「準備中」。エラー画面（error_wm）は ErrorPageProvider が出す。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」「（空き室・検索）」
import { ErrorPageProvider } from './components/ErrorPage'
import { JAlertProvider } from './components/JAlert'
import { useLocation } from './router'
import Junbi from './pages/Junbi'
import No096Akisitu from './pages/No096Akisitu'
import No097Login from './pages/No097Login'
import No098PassSaisetei from './pages/No098PassSaisetei'
import No100PassHenko from './pages/No100PassHenko'
import No102Menu from './pages/No102Menu'
import No128Menu from './pages/No128Menu'
import No129SisetuKensaku from './pages/No129SisetuKensaku'
import No131CalendarKensaku from './pages/No131CalendarKensaku'
import No132AkiJokyoKensaku from './pages/No132AkiJokyoKensaku'
import No110Moushikomi from './pages/reservation/No110Moushikomi'
import No103Waribiki from './pages/discount/No103Waribiki'
import No125JyokyoKakunin from './pages/status/No125JyokyoKakunin'
import No133Kanri from './pages/manage/No133Kanri'
import No021Chokuzen from './pages/manage/No021Chokuzen'

/** 現行の URL（/login、/login/index.php など）を /login/ の形にそろえる */
function normalize(path: string): string {
  const p = path.replace(/\/index\.(php|html)$/, '/').replace(/\/+$/, '')
  return p === '' ? '/' : `${p}/`
}

function Route() {
  const { path } = useLocation()
  const p = normalize(path)
  switch (p) {
    case '/':
      return <No096Akisitu />
    case '/search/':
      return <No129SisetuKensaku />
    case '/calendar/':
      return <No131CalendarKensaku />
    case '/facility/':
      return <No132AkiJokyoKensaku />
    case '/reservation/':
      return <No110Moushikomi />
    case '/discount/':
      return <No103Waribiki />
    case '/status/':
      return <No125JyokyoKakunin />
    case '/manage/':
      return <No133Kanri />
    case '/manage/chokuzen/':
      return <No021Chokuzen />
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
      <ErrorPageProvider>
        <Route />
      </ErrorPageProvider>
      <div style={{ position: 'fixed', right: 4, bottom: 2, fontSize: 10, color: '#bbb', pointerEvents: 'none' }}>
        build {__BUILD_AT__}
      </div>
    </JAlertProvider>
  )
}
