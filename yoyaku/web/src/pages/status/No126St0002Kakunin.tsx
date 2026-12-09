// No.126 ST0002 申込内容の確認（選んだキャンセル・停止の一覧と、ご了承いただく事項）
// 現行：shared/modules/actions/ST0002/default.php、ST0002.tpl、status/js/status.js
//   ・「上記について確認しました。」にチェックすると「申込」が押せる。外すと薄くなるが押せるまま（現行の JS の綴り違いのため）
//   ・「戻る」は ST0001 に、選んだものを持って戻る
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { stripe, type ConfirmRow } from './No125Types'
import { url } from '../../base'

export default function St0002(props: {
  namej: string
  rows: ConfirmRow[]
  agree: boolean
  setAgree: (v: boolean) => void
  enabled: boolean
  busy: boolean
  onBack: () => void
  onNext: () => void
}) {
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/status/img_header.jpg')} alt="予約状況確認" /></h2>
      <div className="inner">
        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          <h3 className="st_basic">予約状況確認・キャンセル申込</h3>
          <div className="con_name">
            <p className="name">{props.namej} 様</p>
            <p className="btn_back"><a onClick={props.onBack}>戻る</a></p>
          </div>
          <p>以下の内容で申込をします。</p>
          <div className="con_form rwd">
            <p className="txt_notice">
              <span>※表を左右にスライドしてご確認ください。</span>
            </p>
            <table id="myTBL" className="tbl_list rwd schedule-in">
              <thead style={{ border: '1px solid #e1e1e1' }}>
                <tr>
                  <th className="colth1">ステータス</th>
                  <th className="colth2">開催日</th>
                  <th className="colth3">曜日</th>
                  <th className="colth4">時間帯</th>
                  <th className="colth5">施設</th>
                  <th className="colth6">部屋</th>
                  <th>申込内容</th>
                </tr>
              </thead>
              <tbody style={{ border: '1px solid #e1e1e1' }}>
                {props.rows.map((r, i) => (
                  <tr key={`${r.key}|${r.kind}`} style={stripe(i)}>
                    <td className="col1">{r.statusName}</td>
                    <td className="col2">{r.date}</td>
                    <td className="col3">{r.week}</td>
                    <td className="col4">{r.apn}</td>
                    <td className="col5">{r.part}</td>
                    <td className="col6">{r.room}</td>
                    <td>{r.kind}</td>
                  </tr>
                ))}
              </tbody>
            </table>
            {/* 現行は <p> の中に <ul> を書いていた。ブラウザは <ul> の前で <p> を閉じ、残りの </p> を空の <p> にする。その形のまま */}
            <p style={{ marginTop: 10 }}>
              キャンセルのお申込みにあたり下記事項についてご了承をいただき、<br />
              「上記について確認しました。」のチェック及び「申込」をクリックしてください。<br /><br />
            </p>
            <ul>
              <li>キャンセル手続完了後は元の予約に戻すことはできません。 <br />誤操作等によりキャンセルを停止する場合は、ステータスが「キャンセル手続中」の間にお申込みください。</li>
              <li>ステータスが「キャンセル済」の予約を復活させる場合は、再度お申込みが必要になります。</li>
              <li>変更、キャンセルは１回までにしてください。</li>
            </ul>
            <p></p>
          </div>
          <div className="check-for">
            <input type="checkbox" name="agree" checked={props.agree} onChange={(e) => props.setAgree(e.target.checked)} />上記について確認しました。
          </div>
          <div id="btn_send">
            <ul>
              <li><input type="button" className="next-btn" value="申込" onClick={props.onNext} disabled={!props.enabled || props.busy} style={{ opacity: props.agree ? 1 : 0.5 }} /></li>
            </ul>
          </div>
        </form>
      </div>
    </div>
  )
}
