// 現行のテンプレートに共通の「ヘッダー（ロゴ・メニュー・ログアウト）」と「フッター（住所）」
//   ・ヘッダーのメニュー／ログアウトは、ログイン・パスワード・メニューの画面に出ていた（ME0001 は出ない＝gnav=false）
//   ・ログアウトは現行 webmaster/js/cmnFunc.js と同じく、確かめてから LI0001_logout（ログイン画面に「ログアウトしました。」）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import type { ReactNode } from 'react'
import { linkProps, navigate, url } from '../router'
import { useJAlert } from './JAlert'

/**
 * gnav：true＝メニュー（/admin/）とログアウト、'menu'＝メニュー（/menu/）だけ（検索の画面 SE・CA・FA）、false＝出さない
 */
export function Header({ gnav = true }: { gnav?: boolean | 'menu' }) {
  const { jConfirm } = useJAlert()
  const logout = async (e: React.MouseEvent) => {
    e.preventDefault()
    if (await jConfirm('本当にログアウトしてよろしいですか？', 'ログアウト')) {
      navigate('/login/?act=LI0001_logout')
    }
  }
  return (
    <div id="header">
      <div className="inner">
        <h1><img src={url('/images/common/img_logo.gif')} alt="アクトシティ浜松" /></h1>
        {gnav === 'menu' && (
          <div id="gnav">
            <ul>
              <li className="nav_menu"><a {...linkProps('/menu/')} className="menu-btn"><span>メニュー</span></a></li>
            </ul>
          </div>
        )}
        {gnav === true && (
          <div id="gnav">
            <ul>
              <li className="nav_menu"><a {...linkProps('/admin/')} className="menu-btn"><span>メニュー</span></a></li>
              <li className="nav_logout"><a href="#" className="logout-btn" onClick={logout}><span>ログアウト</span></a></li>
            </ul>
          </div>
        )}
      </div>
    </div>
  )
}

export function Footer() {
  return (
    <div id="footer">
      <p className="img_f"><img src={url('/images/common/img_footer_logo.jpg')} alt="" /></p>
      <address>
        〒430-7790　静岡県浜松市中央区板屋町111-1<br />
        tel : 053-451-1111 fax : 053-451-1123
      </address>
      <p id="copyright">Copyright &copy; ACTCITY HAMAMATSU All Rights Reserved.</p>
    </div>
  )
}

/** 画面の外枠。ready が false の間（個別の css を読んでいる間）は隠しておく */
export function Page({ ready, gnav = true, children }: { ready: boolean; gnav?: boolean | 'menu'; children: ReactNode }) {
  return (
    <div style={{ visibility: ready ? 'visible' : 'hidden' }}>
      <Header gnav={gnav} />
      {children}
      <Footer />
    </div>
  )
}
