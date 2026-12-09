// No.111 RV0002 施設予約のお申込み（部屋ごとの月のカレンダーで、日・区分を選ぶ）
// 現行：shared/modules/actions/RV0002/default.php、RV0002.tpl、reservation/js/reservation_date.js
//   ・申し込める枠はチェックボックス、埋まっていれば ×、期間の外は -（API が決める）
//   ・チェックは全部で 6 つまで（6 つ選ぶと残りは押せない）
//   ・現行の「続き部屋」の処理は研修交流センターの部屋に無いので入れていない
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import { Fragment } from 'react'
import { NowDate } from '../../components/NowDate'
import { navigate, url } from '../../router'
import { LIMIT, type Apn, type Heya, type R2 } from './No110Types'


export default function Rv0002(props: { r: R2; heya: Heya; setHeya: (f: (h: Heya) => Heya) => void; busy: boolean; onBack: () => void; onNext: () => void }) {
  const { r, heya } = props
  const count = Object.values(heya).reduce((s, x) => s + Object.values(x).reduce((t, a) => t + a.length, 0), 0)
  const toggle = (date: string, cd: string, apn: Apn, on: boolean) =>
    props.setHeya((h) => {
      const cur = h[date]?.[cd] ?? []
      const next = on ? (['A', 'P', 'N'] as Apn[]).filter((x) => x === apn || cur.includes(x)) : cur.filter((x) => x !== apn)
      const day = { ...(h[date] ?? {}) }
      if (next.length) day[cd] = next
      else delete day[cd]
      const out = { ...h }
      if (Object.keys(day).length) out[date] = day
      else delete out[date]
      return out
    })
  const jump = (e: React.MouseEvent, n: number) => {
    e.preventDefault()
    const el = document.getElementById(`lnk_item${n}`)
    if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY, behavior: 'smooth' })
  }
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/reservation/img_header_result.jpg')} alt="予約状況カレンダー" /></h2>
      <div className="inner">
        <h3 className="st_basic">施設予約のお申込み</h3>
        <p className="txt_intro">
          ご利用希望日・時間帯をお選びください。<br />
          <span>
            ※Web申込はご利用前日の21時まで受付可能です。<br />
            ※ご利用当日はお電話でお申し込みください。（電話番号 053-451-1111 受付時間 9:00～21:00）<br />
            ※一度の申込で6区分選択が可能です。
          </span>
        </p>
        <div className="box_condition">
          <h3>【選択施設】</h3>
          <ul id="group-list">
            <li id="room-group02"><span>■研修交流センター・・・</span>{r.comm}</li>
          </ul>
        </div>
        <div className="con_form">
          <form name="fm1" onSubmit={(e) => e.preventDefault()}>
            <NowDate now={r.now} />
            <h3 id="st_day">{r.sysYear}年{r.sysMon}月</h3>
            {r.cals.map((c, idx) => {
              const no = idx + 1
              return (
                <div className="con_wrapper stickem-container" id={`lnk_item${no}`} key={c.cd}>
                  <h4 className="st_name stickem"><a href={c.url} target="_blank" rel="noopener">{c.name}</a></h4>
                  <div className="con_inner">
                    {c.weeks.map((w, wi) => (
                      <Fragment key={wi}>
                        <div className="box_header">
                          {w.map((d, di) => <div key={di} className={d.cls || undefined}>{d.label}</div>)}
                        </div>
                        <div className="box_body">
                          <div className="box_timearea">
                            {w.map((_, di) => (
                              <ul key={di}><li>午前</li><li>午後</li><li>夜間</li></ul>
                            ))}
                          </div>
                          <div className="box_check">
                            {w.map((d, di) => (
                              <div key={di}>
                                <ul>
                                  {d.slots.map((s, si) => {
                                    const apn = (['A', 'P', 'N'] as Apn[])[si]
                                    if (s !== 'chk' || !d.date) return <li key={si}>{s}</li>
                                    const on = (heya[d.date]?.[c.cd] ?? []).includes(apn)
                                    const date = d.date
                                    return (
                                      <li key={si}>
                                        <input type="checkbox" name={`heya[${date}][${c.cd}][${apn}]`} value={apn} checked={on}
                                          disabled={!on && count >= LIMIT} onChange={(e) => toggle(date, c.cd, apn, e.target.checked)} />
                                      </li>
                                    )
                                  })}
                                </ul>
                              </div>
                            ))}
                          </div>
                        </div>
                      </Fragment>
                    ))}
                  </div>
                  <ul className="nav_list">
                    {no > 1 && (
                      <li className="prev"><a href={`#lnk_item${no - 1}`} onClick={(e) => jump(e, no - 1)}><i className="fa fa-chevron-up" aria-hidden="true"></i></a></li>
                    )}
                    {no !== r.cals.length && (
                      <li className="next"><a href={`#lnk_item${no + 1}`} onClick={(e) => jump(e, no + 1)}><i className="fa fa-chevron-down" aria-hidden="true"></i></a></li>
                    )}
                  </ul>
                </div>
              )
            })}
            <div id="btn_send" className="mt">
              <ul>
                <li><input type="button" className="next-btn" value="申込をやめる" onClick={() => navigate('/admin/')} /></li>
                <li><input id="back" type="button" className="back-btn" value="前画面に戻る" onClick={props.onBack} /></li>
                <li><input id="regist" type="button" className="next-btn" value="詳細設定画面に進む" disabled={props.busy} onClick={props.onNext} /></li>
              </ul>
            </div>
          </form>
        </div>
      </div>
    </div>
  )
}
