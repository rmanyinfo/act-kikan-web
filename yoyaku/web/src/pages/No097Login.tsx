// No.97 LI0001 ログイン
// 現行：login/index.php → shared/modules/actions/LI0001/default.php・logout.php、テンプレート LI0001.tpl、
//       webmaster/js/login.js（loadlogin）。見た目は css/login_rwd.css。
//   ・tbl_manage の islocklogin が true なら、ログインボタンの代わりに受付休止の案内（リンクは guidelink）
//   ・?act=LI0001_logout で開くと、ログアウトして見出しに「（※ログアウトしました。）」を出す
//   ・ログインボタン：AD0001_auth で照合し、OK（"3"）ならメニュー（/admin/）へ。違えば jAlert(文言, "エラー")
//   ・Enter では送らない（現行はフォームに送信ボタンが無く、入力欄が 2 つあるので Enter で送られなかった）
//   ・スマホ用の「お申込みからご利用までの流れ」は、押すと開き、ほかは閉じる（現行の jQuery の slideUp/slideDown）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../api'
import { useJAlert } from '../components/JAlert'
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { navigate, useLocation, url } from '../router'

interface Init {
  islocklogin: boolean
  guidelink: string
}

const FLOW_START = [
  { cls: 'start top', label: 'ID・パスワードがある' },
  { cls: 'start', label: 'IDがある、パスワードがない' },
  { cls: 'start', label: 'ID・パスワードがない' },
]

export default function No097Login() {
  const ready = usePage({ title: 'ログイン', css: ['login_rwd.css'], bodyId: 'login' })
  const { jAlert } = useJAlert()
  const { query } = useLocation()
  const isLogout = query.get('act') === 'LI0001_logout'

  const [init, setInit] = useState<Init | null>(null)
  const [msg, setMsg] = useState('')
  const [uid, setUid] = useState('')
  const [password, setPassword] = useState('')
  // 開いている「流れ」（最初は 1 つ目だけ開いている）。touched は一度でも押したか（押すまでは現行の初期表示のまま）
  const [open, setOpen] = useState(0)
  const [touched, setTouched] = useState(false)

  useEffect(() => {
    let alive = true
    const load = isLogout ? apiPost<Init>('/no097/logout') : apiGet<Init>('/no097/init')
    load
      .then((r) => {
        if (!alive) return
        setInit(r)
        setMsg(isLogout ? 'ログアウトしました。' : '')
      })
      .catch(() => alive && setInit({ islocklogin: false, guidelink: '' }))
    return () => {
      alive = false
    }
  }, [isLogout])

  // 現行 login.js の loadlogin
  const loadlogin = async () => {
    try {
      await apiPost('/no102/auth', { uid, password })
      navigate('/admin/')
    } catch (e) {
      if (e instanceof ApiError && e.messages.length) await jAlert(e.messages[0].message, e.messages[0].title)
      else window.alert('通信に失敗しました。')
    }
  }

  const toggle = (i: number) => {
    setTouched(true)
    setOpen((o) => (o === i ? -1 : i))
  }
  const listStyle = (i: number) => ({ display: open === i ? (touched ? 'block' : undefined) : 'none' })

  return (
    <Page ready={ready && init !== null}>
      <div id="contents">
        <h2><img src={url('/images/login/img_contact_hedder.jpg')} alt="ログイン" /></h2>

        <div className="inner">
          {/* PC */}
          <p className="img_flow"><img src={url('/images/login/note_02.gif')} alt="お申込みからご利用までの流れ" /></p>

          {/* SP */}
          <div className="box_flow-sp">
            <h3 className="st_basic">お申込みからご利用までの流れ</h3>
            <FlowHead i={0} open={open} touched={touched} onClick={toggle} />
            <ul className="list_flow" style={listStyle(0)}>
              <li>
                <p className="no">STEP1</p>
                <p>予約お申込み画面より、ご利用希望日などを指定の上、申込みします。<span>※この時点ではまだ予約が完了しておりません。</span></p>
              </li>
              <li>
                <p className="no">STEP2</p>
                <p>Web予約申込システムより申込受付メールを送信します。</p>
              </li>
              <li>
                <p className="no">STEP3</p>
                <p>ご利用可否審査後、予約確定メールを送信します。<span>※予約が確定します。</span></p>
              </li>
            </ul>
          </div>

          {[1, 2].map((i) => (
            <div key={i} className={i === 2 ? 'box_flow-sp btm' : 'box_flow-sp'}>
              <FlowHead i={i} open={open} touched={touched} onClick={toggle} />
              <ul className="list_flow" style={listStyle(i)}>
                <li className="blue">
                  <p className="no">STEP1</p>
                  <p>アクトシティへ浜松へお問合せください。</p>
                </li>
                <li>
                  <p className="no">STEP2</p>
                  <p>予約お申込み画面より、ご利用希望日などを指定の上、申込みします。<span>※この時点ではまだ予約が完了しておりません。</span></p>
                </li>
                <li>
                  <p className="no">STEP3</p>
                  <p>Web予約申込システムより申込受付メールを送信します。</p>
                </li>
                <li>
                  <p className="no">STEP4</p>
                  <p>ご利用可否審査後、予約確定メールを送信します。<span>※予約が確定します。</span></p>
                </li>
              </ul>
            </div>
          ))}

          <div id="con_conf">
            <p className="text">
              Web予約は音楽工房ホールを除く研修交流センターのご予約にご利用いただけます。<br />
              <span style={{ color: '#FF4000' }}>{/* 現行は <font color="#FF4000"> */}<b>
                2027年1月から2029年4月までの間は、展示イベントホール改修工事に伴い、研修交流センター内で工事騒音が聞こえる場合があります。あらかじめご了承のうえ、お申し込みください。</b></span><br /><br />
            </p>
          </div>

          <div id="con_note">
            <h3>注意事項</h3>
            <p className="text">
              Web予約申込には、事前にID（お客様番号）・パスワードの登録が必要になります。<br />
              IDをお持ちでない場合は、お電話又はご来館にて施設ご利用のお申込みをいただき、施設ご利用の際に窓口にてパスワードをご登録ください。<br />
              パスワードを紛失された場合でもこちらからお答えすることはできません。
            </p>
          </div>

          <div id="con_login">
            <h3 className="st_basic blue">ログイン{msg && `（※${msg}）`}</h3>
            <p>IDとパスワードを入力して下さい。</p>
            <form name="login" onSubmit={(e) => e.preventDefault()}>
              <table className="login-list">
                <tbody>
                  <tr>
                    <th>ID</th>
                    <td><input type="text" name="uid" id="uid" maxLength={6} value={uid} onChange={(e) => setUid(e.target.value)} /></td>
                  </tr>
                  <tr>
                    <th>パスワード</th>
                    <td><input type="password" name="password" id="password" maxLength={12} value={password} onChange={(e) => setPassword(e.target.value)} /></td>
                  </tr>
                </tbody>
              </table>
              <div className="btn-area">
                {init?.islocklogin ? (
                  <p>
                    アクトシティ浜松をご利用いただきありがとうございます。<br />
                    現在、Web予約の受付を休止させていただいております。<br />
                    復旧後、改めてお申込みいただきますようお願い申し上げます。<br />
                    詳細は<a href={init.guidelink}>こちら</a>をご覧ください。<br />
                  </p>
                ) : (
                  <input type="button" onClick={loadlogin} className="next-btn" value="ログイン" />
                )}
              </div>
            </form>
          </div>

          <div id="con_loginhelp">
            <dl>
              <dt>パスワードを<span>お忘れの方</span>はこちらから</dt>
              <dd><a href="#" onClick={(e) => { e.preventDefault(); window.open(url('/reminder/'), '') }} className="click1">CLICK</a></dd>
            </dl>
            <dl>
              <dt>パスワードを<span>変更したい方</span>はこちらから</dt>
              <dd><a href="#" onClick={(e) => { e.preventDefault(); window.open(url('/change_password/'), '') }} className="click2">CLICK</a></dd>
            </dl>
          </div>
        </div>
      </div>
    </Page>
  )
}

function FlowHead({ i, open, touched, onClick }: { i: number; open: number; touched: boolean; onClick: (i: number) => void }) {
  const isOpen = open === i
  // 現行は、押して開いたものにだけ class="open" を足していた（最初から開いている 1 つ目には付いていない）
  return (
    <p className={FLOW_START[i].cls + (isOpen && touched ? ' open' : '')} onClick={() => onClick(i)}>
      {FLOW_START[i].label}<i className={isOpen ? 'fa fa-minus-square' : 'fa fa-plus-square'} />
    </p>
  )
}
