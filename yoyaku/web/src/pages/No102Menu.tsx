// No.102 AD0001 メニュー（ログインした利用者のメニュー）
// 現行：admin/index.php → shared/modules/actions/AD0001/default.php、テンプレート AD0001.tpl、css/menu_rwd.css
//   ・ログインしていなければトップ（/）へ。?from= が付いていればログイン画面（/login/）へ（現行の redirectPage）
//   ・メニューは 直前割引予約（/discount/）・研修交流センター（/reservation/）・予約状況確認（/status/）の 3 つ
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
import { useEffect, useState } from 'react'
import { apiGet } from '../api'
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { linkProps, navigate, useLocation, url } from '../router'

export default function No102Menu() {
  const ready = usePage({ title: 'メニュー', css: ['menu_rwd.css'] })
  const { query } = useLocation()
  const from = query.get('from')
  const [ok, setOk] = useState(false)

  useEffect(() => {
    let alive = true
    apiGet<{ loggedIn: boolean }>('/no102/me')
      .then((r) => {
        if (!alive) return
        if (r.loggedIn) setOk(true)
        else navigate(from ? '/login/' : '/', true)
      })
      .catch(() => alive && navigate(from ? '/login/' : '/', true))
    return () => {
      alive = false
    }
  }, [from])

  return (
    <Page ready={ready && ok}>
      <div id="contents">
        <h2><img src={url('/images/admin/menu/img_header.jpg')} alt="メニュー" /></h2>
        <div className="inner">
          <h3 className="st_basic">メニュー</h3>
          <nav id="nav_menu">
            <div id="con_conf2">
              <p className="text">
                <span style={{ color: '#FF4000' }}>{/* 現行は <font color="#FF4000"> */}<b>
                  2027年1月から2029年4月までの間は、展示イベントホール改修工事に伴い、研修交流センター内で工事騒音が聞こえる場合があります。あらかじめご了承のうえ、お申し込みください。</b></span><br />
              </p>
            </div>

            <ul>
              <li>
                <a {...linkProps('/discount/')}>
                  <p className="ic"><img src={url('/images/admin/menu/btn_discount.jpg')} alt="直前割引予約のお申込み" /></p>
                  <div className="detail">
                    <p className="name">直前割引予約のお申込み</p>
                    <p className="txt">
                      直前割引対象施設の予約をお申込みいただけます。<br />
                      <span>音楽活動でのご利用に限ります。</span><br />
                      （対象施設：研修交流センター３１～３５音楽セミナー室）
                    </p>
                  </div>
                </a>
              </li>
              <li>
                <a {...linkProps('/reservation/')}>
                  <p className="ic"><img src={url('/images/admin/menu/btn_reserve.jpg')} alt="研修交流センターのお申込み" /></p>
                  <div className="detail">
                    <p className="name">研修交流センターのお申込み</p>
                    <p className="txt">
                      音楽工房ホールを除く施設の予約をお申込みいただけます。<br />
                      （ご利用１週間前の３１～３５音楽セミナー室は直前割引予約からお申込みください。）
                    </p>
                  </div>
                </a>
              </li>
              <li>
                <a {...linkProps('/status/')}>
                  <p className="ic"><img src={url('/images/admin/menu/btn_check.jpg')} alt="予約状況確認" /></p>
                  <div className="detail">
                    <p className="name">予約状況確認／キャンセルのお申込み</p>
                    <p className="txt">
                      予約状況の確認（過去2年以内）ができます。<br />
                      ご利用日の2週間前までのWeb予約のキャンセルができます。
                    </p>
                  </div>
                </a>
              </li>
            </ul>
          </nav>
        </div>
      </div>
    </Page>
  )
}
