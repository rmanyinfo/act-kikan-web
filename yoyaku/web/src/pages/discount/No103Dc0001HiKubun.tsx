// No.103 DC0001 希望日・時間帯選択（31〜35音楽セミナー室の空き室数の表から、日・区分を選ぶ）
// 現行：shared/modules/actions/DC0001/default.php、DC0001.tpl、discount/js/discount.js
//   ・先頭の 8 日を出す。今日と、21 時を過ぎた明日は全部 ×。空き室数 0 の区分も ×
//   ・3 つ選ぶと残りは押せない。「詳細設定画面に進む」の確かめ（未選択）は親（No103Waribiki）で行う
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { NowDate } from '../../components/NowDate'
import { navigate, url } from '../../router'
import { APNS, LIMIT, WEEK, type Apn, type Init, type Row, type Sel } from './No103Types'

/** 現行 date_format:'%m月%d日 (%a)'|regex_replace:'/0([0-9])月/':' $1月'（祝日は曜日を赤、それ以外は日曜赤・土曜青） */
function DayCell({ r }: { r: Row }) {
  const md = `${String(r.m).padStart(2, '0')}月${String(r.d).padStart(2, '0')}日`.replace(/0([0-9])月/, ' $1月')
  const w = WEEK[r.w]
  const color = r.holyday || r.w === 0 ? '#ff0000' : r.w === 6 ? '#0000ff' : ''
  return <>{md} ({color ? <span style={{ color }}>{w}</span> : w})</>
}

export default function Dc0001(props: {
  init: Init
  sel: Sel
  setSel: (f: (s: Sel) => Sel) => void
  msg: string
  onNext: () => void
}) {
  const { init, sel } = props
  const count = Object.values(sel).reduce((n, a) => n + a.length, 0)
  const toggle = (ymd: string, apn: Apn, on: boolean) =>
    props.setSel((s) => {
      const cur = (s[ymd] ?? []).filter((x) => x !== apn)
      // A・P・N の並びを保つ
      const next = on ? APNS.filter((x) => x === apn || cur.includes(x)) : cur
      return { ...s, [ymd]: next }
    })
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_header.jpg')} alt="直前割引予約のお申込み" /></h2>
      <div className="inner">
        <h3 className="st_basic">３１～３５音楽セミナー室</h3>
        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          <p>ご利用希望日・時間帯をお選びください。</p>
          <ul className="notes">
            <li>※Web申込はご利用前日の21時まで受付可能です。</li>
            <li>※ご利用当日はお電話でお申し込みください。<br />　（電話番号 053-451-1111　受付時間 9:00～21:00）</li>
            <li>※Web申込ではお部屋の選択はできません。</li>
            <li>※一度の申込で３区分選択が可能です。</li>
          </ul>
          {props.msg && <ul className="notes"><li>{props.msg}</li></ul>}

          <div className="con_form">
            <NowDate now={init.now} zeroDay />
            <table className="tbl_list schedule">
              <thead>
                <tr>
                  <th>施設<br />利用日</th>
                  <th>午前<br />9:00 - 12:30</th>
                  <th>午後<br />13:00 - 17:00</th>
                  <th>夜間<br />18:00 - 22:00</th>
                </tr>
              </thead>
              <tbody>
                {init.rows.length <= 0 && (
                  <tr><td colSpan={4}>只今、情報がありません</td></tr>
                )}
                {init.rows.map((r) => (
                  <tr key={r.taiymd}>
                    <td className="col1"><DayCell r={r} /></td>
                    {APNS.map((a) => {
                      if (r.closed || !r.can[a]) return <td key={a}><span>×</span></td>
                      const on = (sel[r.taiymd] ?? []).includes(a)
                      return (
                        <td key={a}>
                          <input type="checkbox" name={`${a.toLowerCase()}cnt[${r.taiymd}]`} className="chkbox" checked={on}
                            disabled={!on && count >= LIMIT} onChange={(e) => toggle(r.taiymd, a, e.target.checked)} />
                        </td>
                      )
                    })}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div id="btn_send">
            <ul>
              <li><input type="button" className="next-btn" value="申込をやめる" onClick={() => navigate('/admin/')} /></li>
              <li><input type="button" className="next-btn" value="詳細設定画面に進む" onClick={props.onNext} /></li>
            </ul>
          </div>
        </form>
      </div>
    </div>
  )
}
