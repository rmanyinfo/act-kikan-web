// No.127 ST0003 キャンセル受付完了／キャンセル受付取消完了
// 現行：shared/modules/actions/ST0003/default.php、ST0003.tpl
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { linkProps, url } from '../../router'

export default function St0003() {
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/status/img_header.jpg')} alt="予約状況確認" /></h2>
      <div className="inner">
        <h3 className="st_basic">ご連絡を承りました。</h3>
        <p style={{ marginTop: 10 }}>
          お申込みいただきました内容の確認メールを、ご登録のメールアドレスに送信いたしました。<br />
          なお、内容を確認させていただき手続きが完了した後に、キャンセルの場合は「キャンセルの受付について」、停止の場合は「キャンセル停止の受付について」のお知らせメールを送信いたします。<br />
          確認メールまたはお知らせメールが届かない場合は、お手数ですが、お電話で（053）451-1111までご連絡ください。<br /><br />
        </p>
        <div id="btn_send">
          <ul>
            <li><a className="next-btn" {...linkProps('/status/')}>予約状況確認へ戻る</a></li>
          </ul>
        </div>
      </div>
    </div>
  )
}
