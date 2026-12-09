// No.109 空き室情報エラー（現行の dispErrorPage → error_wm.tpl）
// 現行の error_wm.tpl は古い作りの css（style.css）で、ヘッダーに「メニュー（../admin/）」「ログアウト」、
// 上に空き室情報の画像、「エラー」の見出しと文言（p.notes）だけの画面だった。同じ作りにする。
//   ・画面の中から showErrorPage(文言) で切り替える（元の画面の css を外すため、App の一段上で出す）
//   ・別の画面に移ったら消える
//   ・現行のログアウトは確かめずに LI0001_logout へ飛んでいた（error_wm には cmnFunc の確認が付いていない）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
import { createContext, useCallback, useContext, useEffect, useRef, useState, type ReactNode } from 'react'
import { linkProps, navigate, useLocation, url } from '../router'
import { useJAlert } from './JAlert'
import { usePage } from './usePage'

/**
 * 古い作り（style.css）の画面の外枠。TP0001 とエラー画面で使う
 *   mainImg：上の画像（既定は空き室情報）。confirmLogout：ログアウトを確かめる（cmnFunc.js を読んでいた画面）
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」：RV0004_error でも使う
 */
export function OldPage({ ready, nav, children, mainImg, confirmLogout }: {
  ready: boolean
  nav: boolean
  children: ReactNode
  mainImg?: { src: string; alt: string }
  confirmLogout?: boolean
}) {
  const { jConfirm } = useJAlert()
  const logout = async (e: React.MouseEvent) => {
    e.preventDefault()
    if (await jConfirm('本当にログアウトしてよろしいですか？', 'ログアウト')) navigate('/login/?act=LI0001_logout')
  }
  const img = mainImg ?? { src: url('/images/top/img_header.jpg'), alt: '空き室情報' }
  return (
    <div style={{ visibility: ready ? 'visible' : 'hidden' }}>
      <div id="header">
        <h1 className={nav ? 'header-logo' : undefined}>
          <img width={194} height={52} alt="アクトシティ浜松" src={url('/images/common/img_logo.gif')} />
        </h1>
        {nav && (
          <div className="header-nav">
            <ul>
              <li><a {...linkProps('/admin/')} className="menu-btn">メニュー</a></li>
              <li>
                {confirmLogout ? (
                  <a href="#" className="logout-btn" onClick={logout}>ログアウト</a>
                ) : (
                  <a {...linkProps('/login/?act=LI0001_logout')} className="logout-btn">ログアウト</a>
                )}
              </li>
            </ul>
          </div>
        )}
      </div>
      <div id="container">
        <div id="main">
          <div className="main-img"><img src={img.src} width={810} height={150} alt={img.alt} /></div>
          <div className="indent">{children}</div>
        </div>
      </div>
      <div id="footer">
        <div id="footer-info">
          <dl>
            <dt>
              <a target="_blank" rel="noopener" href="http://www.hcf.or.jp/">
                <img width={173} height={36} alt="公益財団法人浜松市文化振興財団" src={url('/images/common/img_footer_logo.jpg')} />
              </a>
            </dt>
            <dd>
              〒430-7790&#12288;静岡県浜松市中央区板屋町111-1<br />
              tel : 053-451-1111 fax : 053-451-1123
            </dd>
          </dl>
          <div className="copyright">
            <img width={239} height={5} alt="Copyright(C) ACTCITY Hamamatsu. All Rights Reserved" src={url('/images/common/img_footer_copy.gif')} />
          </div>
        </div>
      </div>
    </div>
  )
}

export default function ErrorPage({ message }: { message: string }) {
  const ready = usePage({ base: 'old' })
  return (
    <OldPage ready={ready} nav>
      <div className="title-box">
        <h2 className="style1">エラー</h2>
      </div>
      <p className="notes">{message}</p>
      <div className="space50px"></div>
    </OldPage>
  )
}

const Ctx = createContext<(message: string) => void>(() => undefined)

/** 画面の中からエラー画面に切り替える */
export const useErrorPage = () => useContext(Ctx)

/** App の一番外に置く。エラー画面を出している間は、元の画面を外す（元の画面の css も外れる） */
export function ErrorPageProvider({ children }: { children: ReactNode }) {
  const [message, setMessage] = useState<string | null>(null)
  const { path, query } = useLocation()
  const where = path + '?' + query.toString()
  // 別の画面に移ったら消す。最初の表示では消さない（開いてすぐ出したエラー画面が消えないように。12/8 Web管理 MN0004 の読み直しで要った）
  const prev = useRef(where)
  useEffect(() => {
    if (prev.current === where) return
    prev.current = where
    setMessage(null)
  }, [where])
  const show = useCallback((m: string) => {
    setMessage(m)
    window.scrollTo(0, 0)
  }, [])
  return <Ctx.Provider value={show}>{message === null ? children : <ErrorPage message={message} />}</Ctx.Provider>
}
