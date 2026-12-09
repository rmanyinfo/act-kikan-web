// No.128 ME0001 メニュー（施設予約状況確認。ログイン不要）
// 現行：menu/index.php → shared/modules/actions/ME0001/default.php、テンプレート ME0001.tpl、css/menu_rwd.css
//   ・ヘッダーにメニュー／ログアウトは無い
//   ・施設名から検索（/search/）・カレンダーから検索（/calendar/）・施設名から空き状況検索（/facility/）
//   ・「Web予約」は新しい窓で /admin/?from=search（ログインしていなければログイン画面へ）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { linkProps, url } from '../router'

export default function No128Menu() {
  const ready = usePage({ title: 'メニュー', css: ['menu_rwd.css'] })
  return (
    <Page ready={ready} gnav={false}>
      <div id="contents">
        <h2><img src={url('/images/menu/img_header.jpg')} alt="メニュー" /></h2>
        <div className="inner">
          <h3 className="st_basic">施設予約状況確認</h3>
          <nav id="nav_menu">
            <ul>
              <li>
                <a {...linkProps('/search/')}>
                  <p className="ic"><img src={url('/images/admin/menu/ic_name_search.jpg')} alt="施設名から検索" /></p>
                  <div className="detail">
                    <p className="name">①施設名から検索</p>
                    <p className="txt">■選択した施設（６箇所まで）の予約状況を表示します。</p>
                  </div>
                </a>
              </li>
              <li>
                <a {...linkProps('/calendar/')}>
                  <p className="ic"><img src={url('/images/admin/menu/ic_calender_search.jpg')} alt="カレンダーから検索" /></p>
                  <div className="detail">
                    <p className="name">②カレンダーから検索</p>
                    <p className="txt">■選択した日にちの利用可能施設を表示します。</p>
                  </div>
                </a>
              </li>
              <li>
                <a {...linkProps('/facility/')}>
                  <p className="ic"><img src={url('/images/admin/menu/ic_availability_search.jpg')} alt="施設名から空き状況検索" /></p>
                  <div className="detail">
                    <p className="name">③施設名から空き状況検索</p>
                    <p className="txt">■選択した施設（１箇所）の空き状況を表示します。</p>
                  </div>
                </a>
              </li>
            </ul>
            <p className="memo">
              ご確認いただける期間は、予約受付可能日＋１ヶ月です。<br />
              ・コングレスセンター、音楽工房ホールを除く研修交流センター ･･･ ６ヶ月先の当日＋１ヶ月<br />
              ・音楽工房ホール ･･･ １年先の当日＋１ヶ月<br />
              ・大ホール、中ホール、展示イベントホール ･･･ １年６ヶ月先の当日＋１ヶ月<br />
              音楽工房ホールを除く研修交流センターの各施設は<a href={url('/admin/?from=search')} target="_blank" rel="noopener">Web予約</a>がご利用いただけます（ご利用前日の21時まで）。<br />
            </p>
          </nav>
        </div>
      </div>
    </Page>
  )
}
