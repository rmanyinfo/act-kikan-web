// No.125 ST0001 予約状況確認・キャンセル申込（利用者の申込の一覧。キャンセル・停止を選ぶ）
// 現行：shared/modules/actions/ST0001/default.php、ST0001.tpl、status/js/status.js
//   ・「キャンセル」は受付手続中・予約確定で開催日が 2 週間より先のもの、「停止」はキャンセル手続中のものに出る（押すたびに on・off）
//   ・「申込」は、初めは押せず薄い。1 つでも on にすると押せて濃くなる。全部 off に戻すと薄くなるが、押せるまま（現行の JS の
//     disabled の綴り違いのため）。押せるときに 1 つも選んでいなければ「少なくとも一つは選択してください。。」
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { navigate, url } from '../../router'
import { stripe, type ListRow, type StSel } from './No125Types'

export default function St0001(props: {
  namej: string
  rows: ListRow[]
  sel: StSel
  setSel: (s: StSel) => void
  enabled: boolean
  onNext: () => void
}) {
  const { sel } = props
  const any = sel.assign.length + sel.stop.length > 0
  const toggle = (kind: 'assign' | 'stop', key: string) => {
    const cur = sel[kind]
    props.setSel({ ...sel, [kind]: cur.includes(key) ? cur.filter((x) => x !== key) : [...cur, key] })
  }
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/status/img_header.jpg')} alt="予約状況確認" /></h2>
      <div className="inner">
        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          <h3 className="st_basic">予約状況確認・キャンセル申込</h3>
          <div className="con_name">
            <p className="name">{props.namej} 様</p>
            <p className="btn_back"><a href={url('/admin/')} onClick={(e) => { e.preventDefault(); navigate('/admin/') }}>戻る</a></p>
          </div>
          <div>
            <div className="con_form rwd">
              <p style={{ marginLeft: 20, fontSize: '1.2em', fontWeight: 'bold' }}>ステータスの推移より現在の状況をご確認ください。</p>
              <img src={url('/images/admin/status/img_transition.jpg')} alt="ステータスの推移" style={{ padding: 20 }} />
              <div className="header-line">
                <u>キャンセルする場合</u><br />
                「キャンセル」ボタンが表示されている予約はキャンセルができます。<br />
                「キャンセル」を選択（複数選択可）してから「申込」をクリックしてください。<br />
                ※ 誤操作等によりキャンセルを停止する場合は「停止」を選択してから「申込」をクリックしてください。<br />
              </div>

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
                    <th className="colth7">キャンセル</th>
                  </tr>
                </thead>
                <tbody style={{ border: '1px solid #e1e1e1' }}>
                  {props.rows.map((r, i) => (
                    <tr key={r.key} style={stripe(i)}>
                      <td className="col1">{r.statusName}</td>
                      <td className="col2">{r.date}</td>
                      <td className="col3">{r.week}</td>
                      <td className="col4">{r.apn}</td>
                      <td className="col5">{r.part}</td>
                      <td className="col6">{r.room}</td>
                      <td className="col7">
                        {r.btn === 'assign' && (
                          <div className={`btn_cancel_${sel.assign.includes(r.key) ? 'on' : 'off'}`} onClick={() => toggle('assign', r.key)}>キャンセル</div>
                        )}
                        {r.btn === 'stop' && (
                          <div className={`btn_cancel_${sel.stop.includes(r.key) ? 'on' : 'off'}`} onClick={() => toggle('stop', r.key)}>停止</div>
                        )}
                        {r.btn === '' && r.status !== '0' && r.status !== 'c' && '-'}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div id="btn_send">
              <ul>
                <li><input type="button" className="next-btn" value="申込" onClick={props.onNext} disabled={!props.enabled} style={{ opacity: any ? 1 : 0.5 }} /></li>
              </ul>
            </div>
          </div>
        </form>
      </div>
    </div>
  )
}
