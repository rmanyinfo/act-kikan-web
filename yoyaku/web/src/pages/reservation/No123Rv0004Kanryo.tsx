// No.123 RV0004 申込み完了 と No.124 RV0004_error 申込みが重なった
// 現行：shared/modules/actions/RV0004/default.php、RV0004.tpl、RV0004_error.tpl
//   ・RV0004_error は古い作り（style.css・discount_completion.css）の画面。理由（どの日・区分か）は現行どおり出さない
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import { OldPage } from '../../components/ErrorPage'
import { usePage } from '../../components/usePage'
import { navigate, url } from '../../router'


export function Rv0004() {
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/reservation/img_header_completion.jpg')} alt="予約完了" /></h2>
      <div className="inner">
        <h3 className="st_basic">Web予約申込みメールを受信しました。</h3>
        <p className="txt_thanks">
          お申込みありがとうございました。<br />
          お申込みいただきました内容の確認メールを送信いたしました。<br />
          確認メールが届かない場合は、申込みが完了していない可能性がございます。<br />
          お手数ですが、お電話で（053） 451-1111までご連絡ください。<br />
          なお、お申込みいただいた内容を審査させていただき、ご利用内容が確定した後に受付完了のお知らせをメールいたします。<br />
          <span>（現在は、ご予約が確定しておりません。ご注意ください。）</span><br />
          ご予約が重複している場合もございます。<br />
          ご予約をお受けできない場合はお電話にてご連絡いたします。<br />
          ご予約が確定した場合はメールにてご連絡いたします。
        </p>
        <div id="btn_send">
          <ul>
            <li><a href={url('/admin/')} onClick={(e) => { e.preventDefault(); navigate('/admin/') }}>メニューへ戻る</a></li>
          </ul>
        </div>
      </div>
    </div>
  )
}

// ───────────────────────── No.124 RV0004_error 申込みが重なった ─────────────────────────
// 現行 RV0004_error.tpl：古い作り（style.css・discount_completion.css）。理由（どの日・区分か）は出していなかった

export function Rv0004Error() {
  const ready = usePage({ title: '施設予約完了', base: 'old', css: ['discount_completion.css'] })
  return (
    <OldPage ready={ready} nav confirmLogout mainImg={{ src: url('/images/admin/discount/img_error_header.jpg'), alt: '予約申請完了' }}>
      <h2 className="style1">恐れ入りますがご利用区分の確認をお願いします。</h2>
      <p className="thanks">
        操作中にご希望の区分のお申込みが重複してしまい、お客様のお申込みは承ることができませんでした。<br />
        （複数区分ご希望の場合は、部分的な重複の可能性もございます。）<br /><br />
        ご利用可能区分をご確認のうえ、再度お申込みください。<br />
      </p>
      <div className="space30px"></div>
      <div className="btn-area">
        <input type="button" className="next-btn" value="OK" onClick={() => navigate('/reservation/')} />
        <input type="button" className="next-btn" value="申込みをやめる" onClick={() => navigate('/admin/')} />
      </div>
      <div className="space30px"></div>
      <div className="space50px"></div>
    </OldPage>
  )
}
