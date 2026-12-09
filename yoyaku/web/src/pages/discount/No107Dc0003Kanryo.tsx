// No.107 DC0003 申請完了 と No.108 DC0003_error 申込みが重なった
// 現行：shared/modules/actions/DC0003/default.php、DC0003.tpl、DC0003_error.tpl
//   ・DC0003.tpl は、区分が 1 つも無いとき（msg）は「申請が出来ませんでした。」を出す
//   ・DC0003_error は空きが無くなっていたとき。理由（どの日・区分か）は現行どおり出さない
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { linkProps, navigate, url } from '../../router'

export function Dc0003() {
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_header_completion.jpg')} alt="予約申請完了" /></h2>
      <div className="inner">
        <h3 className="st_basic">Web予約申込みメールを受信しました。</h3>
        <p className="txt_thanks">
          お申込みありがとうございました。<br />
          お申込みいただきました内容の確認メールを送信いたしました。<br />
          確認メールが届かない場合は、申込みが完了していない可能性がございます。<br />
          お手数ですが、お電話で（053） 451-1111までご連絡ください。<br />
          なお、お申込みいただいた内容を審査させていただき、ご利用内容が確定した<br />
          後に受付完了のお知らせをメールいたします。<br />
          <span className="red">（現在は、ご予約が確定しておりません。ご注意ください。）</span><br />
          ご予約が重複している場合もございます。<br />
          ご予約をお受けできない場合はお電話にてご連絡いたします。<br />
          ご予約が確定して場合はメールにてご連絡いたします。<br />
        </p>
        <div id="btn_send">
          <ul>
            <li><a {...linkProps('/discount/')}>戻る</a></li>
          </ul>
        </div>
      </div>
    </div>
  )
}

/** DC0003.tpl の $emsg・$msg があるとき（今は区分が 1 つも無いときの msg だけ） */
export function Dc0003Msg({ msg }: { msg: string }) {
  return (
    <div id="contents">
      <h2 className="style1">申請が出来ませんでした。</h2>
      <table className="completion"><tbody></tbody></table>
      {msg}
      <div id="btn_send">
        <ul>
          <li><a {...linkProps('/discount/')}>戻る</a></li>
        </ul>
      </div>
    </div>
  )
}

export function Dc0003Error() {
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_error_header.jpg')} alt="予約申請完了" /></h2>
      <div className="inner">
        <h3 className="st_basic">恐れ入りますがご利用区分の確認をお願いします。</h3>
        <p className="txt_thanks">
          操作中にご希望の区分のお申込みが重複してしまい、お客様のお申込みは承ることができませんでした。<br />
          （複数区分ご希望の場合は、部分的な重複の可能性もございます。）<br />
          ご利用可能区分をご確認のうえ、再度お申込みください。
        </p>
        <div className="link-area">
          <ul>
            <li><input type="button" className="next-btn" value="OK" onClick={() => navigate('/discount/')} /></li>
            <li><input type="button" className="next-btn" value="申込みをやめる" onClick={() => navigate('/admin/')} /></li>
          </ul>
        </div>
      </div>
    </div>
  )
}
