// No.110 RV0001 施設選択（研修交流センターの年月・部屋を選ぶ）
// 現行：shared/modules/actions/RV0001/default.php、RV0001.tpl、reservation/js/reservation.js
//   ・年を変えると月の選択肢を入れ替える。部屋は 6 か所まで（6 つ選ぶと残りは押せない）。「全てのチェックを外す」
//   ・「選択した施設のお申込み」の確かめ（未選択・7 つ以上）は親（No110Moushikomi）で行う
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import { LIMIT, type Init } from './No110Types'
import { url } from '../../base'


const ROOMS_KAIGI: [string, string, string, string][] = [
  ['s401', '21-4001', 'room_401', '401会議室'], ['s402', '21-4002', 'room_402', '402会議室'], ['s403', '21-4003', 'room_403', '403会議室'],
  ['s404', '21-4004', 'room_404', '404会議室'], ['s405', '21-4005', 'room_405', '405会議室'], ['s501', '21-5001', 'room_501', '501会議室'],
  ['s51', '21-5002', 'room_51', '51研修交流室'], ['s52', '21-5003', 'room_52', '52研修交流室'], ['s61', '21-6001', 'room_61', '61研修交流室'],
  ['s62', '21-6002', 'room_62', '62研修交流室'],
]
const ROOMS_MUSIC: [string, string, string, string][] = ['2003', '2004', '2005', '2006', '2007', '3001', '3002', '3003', '3004', '3005', '3006', '3007', '3008'].map(
  (h) => [`s${h[0]}${h[3]}`, `21-${h}`, `room_${h[0]}${h[3]}`, `${h[0]}${h[3]}音楽セミナー室`],
)

export default function Rv0001(props: {
  init: Init
  ym: { year: number; month: number }
  setYm: (v: { year: number; month: number }) => void
  instchk: string[]
  setInstchk: (f: (c: string[]) => string[]) => void
  busy: boolean
  onNext: () => void
}) {
  const { init, ym, instchk } = props
  const list = (rooms: [string, string, string, string][]) => (
    <ul>
      {rooms.map(([id, cd, url, label]) => (
        <li key={cd}>
          <input type="checkbox" name="instchk[]" id={id} value={cd} className="chkbox" checked={instchk.includes(cd)}
            disabled={!instchk.includes(cd) && instchk.length >= LIMIT}
            onChange={(e) => props.setInstchk((c) => (e.target.checked ? [...c, cd] : c.filter((x) => x !== cd)))} />{' '}
          <a href={`/wp/${url}`} target="_blank" rel="noopener">{label}</a>
        </li>
      ))}
    </ul>
  )
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/reservation/img_header.jpg')} alt="施設選択" /></h2>
      <div className="inner">
        <h3 className="st_basic">施設選択</h3>
        <p className="txt_intro">
          お申込みされる年月を指定し、施設名のチェックボックスにチェックを入れ、「選択した施設のお申込み」ボタンを押して下さい。<br />
          各施設の詳細情報がご覧になりたい場合は、施設名をクリックすると詳細ページが表示されます。<br />
          月をまたぐお申込みについては、各月毎にお申込みいただくか、お電話にてお申込み願います。<br />
          <span>(電話番号 053-451-1111 受付時間 9:00～21:00)</span>
        </p>
        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          <div className="con_date">
            <div className="date-box">
              <select name="year" className="year" value={ym.year}
                onChange={(e) => {
                  // 現行：年を変えると、月の選択肢をその年のものに入れ替える（先頭の月になる）
                  const y = Number(e.target.value)
                  props.setYm({ year: y, month: init.years.find((x) => x.year === y)?.months[0] ?? 1 })
                }}>
                {init.years.map((y) => <option key={y.year} value={y.year}>{y.year}</option>)}
              </select>　年
              <select name="month" className="month" value={ym.month} onChange={(e) => props.setYm({ year: ym.year, month: Number(e.target.value) })}>
                {init.years.find((y) => y.year === ym.year)?.months.map((m) => <option key={m} value={m}>{m}</option>)}
              </select>　月
            </div>
          </div>
          <div className="con_select">
            <p className="txt_red">※選択できる施設は6箇所までとなります。</p>
            <p className="lnk_reset">
              <a id="allchk" href="#" onClick={(e) => { e.preventDefault(); props.setInstchk(() => []) }}>全てのチェックを外す</a>
            </p>
            <h3>研修交流センター</h3>
            <h4>■会議室・研修交流室</h4>
            {list(ROOMS_KAIGI)}
            <h4>■音楽工房</h4>
            {list(ROOMS_MUSIC)}
            <input id="search" type="button" className="btn_red" value="選択した施設のお申込み" disabled={props.busy} onClick={props.onNext} />
          </div>
        </form>
      </div>
    </div>
  )
}
