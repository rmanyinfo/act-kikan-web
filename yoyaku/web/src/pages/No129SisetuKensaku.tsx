// No.129 SE0001 施設名から検索（年月・施設を選ぶ）と No.130 SE0002 検索結果（予約状況カレンダー）。ログイン不要
// 現行：search/index.php → SE0001/default.php・SE0002/default.php、SE0001.tpl・SE0002.tpl、search/js/search.js、css/reservation_rwd.css
//   SE0001
//   ・年は 3 時間後の月から 19 か月先まで。年を変えると月の選択肢を入れ替える（先頭の月になる）
//   ・施設は 6 か所まで（6 つ選ぶと残りは押せない）。「全てのチェックを外す」
//   ・年月がセンターの期限（今日から 7 か月）・音楽工房ホールの期限（13 か月）を過ぎると、その施設は押せない。
//     期限を過ぎる施設を選んだまま年月を変えると jAlert「ご指定の年月では検索できない施設が選択されております」で元の年月に戻す
//   ・検索：未選択は「少なくとも１つの施設を選択してください。」、7 つ以上は「選択できる施設は6箇所までとなります。」
//   SE0002
//   ・施設ごとに、その月の午前・午後・夜間の 〇（空き）×（予約済）－（確認できる期間の外）
//   ・研修交流センターの部屋は、Web予約できる月なら「Web予約」のバナー（新しい窓で /admin/?from=search）
//   ・「前画面に戻る」で SE0001 に戻る（年月・選んだ施設はそのまま）
//   ・URL は現行と同じ /search/。結果は /search/?act=SE0002（ブラウザの「戻る」で SE0001 に戻る）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
import { Fragment, useEffect, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../api'
import { InstList, instKind } from '../components/InstList'
import { useJAlert } from '../components/JAlert'
import { Page } from '../components/Layout'
import { NowDate, type NowInfo } from '../components/NowDate'
import { usePage } from '../components/usePage'
import { linkProps, navigate, useLocation, url } from '../router'

interface Init {
  years: { year: number; months: number[] }[]
  endSideYmForCenter: number
  endSideYmForMusicHole: number
}

interface Cell {
  label: string
  cls: string
  marks: string[]
}

interface Result {
  sysYear: number
  sysMon: number
  groups: { cong: string; comm: string; hole: string; block: string }
  cals: { cd: string; name: string; url: string; weeks: Cell[][]; banner: boolean }[]
  now: NowInfo
}

const LIMIT = 6

export default function No129SisetuKensaku() {
  const ready = usePage({ title: '①施設名から検索', css: ['reservation_rwd.css'] })
  const { jAlert } = useJAlert()
  const { query } = useLocation()
  const [init, setInit] = useState<Init | null>(null)
  const [ym, setYm] = useState<{ year: number; month: number }>({ year: 0, month: 0 })
  const [checked, setChecked] = useState<string[]>([])
  const [result, setResult] = useState<Result | null>(null)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    apiGet<Init>('/no129/init')
      .then((r) => {
        setInit(r)
        setYm({ year: r.years[0].year, month: r.years[0].months[0] })
      })
      .catch(() => window.alert('通信に失敗しました。'))
  }, [])

  const showResult = query.get('act') === 'SE0002' && result !== null

  const outOfDate = (cd: string, y = ym.year, m = ym.month): boolean => {
    if (!init) return false
    const v = y * 100 + m
    const k = instKind(cd)
    return (k === 'center' && v > init.endSideYmForCenter) || (k === 'music' && v > init.endSideYmForMusicHole)
  }

  // 現行 set_out_of_date：期限を過ぎる施設を選んだままなら、元の年月に戻す
  const changeYm = async (year: number, month: number) => {
    if (checked.some((cd) => outOfDate(cd, year, month))) {
      await jAlert('ご指定の年月では検索できない施設が選択されております', 'Alert')
      return
    }
    setYm({ year, month })
  }

  const search = async () => {
    if (checked.length <= 0) {
      await jAlert('少なくとも１つの施設を選択してください。', 'エラー')
      return
    }
    if (checked.length > LIMIT) {
      await jAlert('選択できる施設は6箇所までとなります。', 'エラー')
      return
    }
    setBusy(true)
    try {
      const r = await apiPost<Result>('/no130/search', { year: ym.year, month: ym.month, instchk: checked })
      setResult(r)
      navigate('/search/?act=SE0002')
    } catch (e) {
      if (e instanceof ApiError && e.messages.length) await jAlert(e.messages[0].message, e.messages[0].title)
      else window.alert('通信に失敗しました。')
    } finally {
      setBusy(false)
    }
  }

  return (
    <Page ready={ready && init !== null} gnav="menu">
      {showResult ? (
        <Se0002 r={result} onBack={() => navigate('/search/')} />
      ) : (
        <div id="contents">
          <h2><img src={url('/images/admin/menu/img_header_name_search.jpg')} alt="①施設名から検索" /></h2>
          <div className="inner">
            <h3 className="st_basic">①施設名から検索</h3>
            <p className="txt_intro">
              ご利用予定の年月を指定し、施設名のチェックボックスにチェックを入れて検索ボタンをクリックしてください。<br />
              各施設のご予約状況が表示されます。<br />
              凡例：　〇 空きあり　　× 予約済　　－ 確認可能期間外<br />
              施設・年月を変更する場合は、前画面に戻って再検索してください。<br />
            </p>
            <form name="fm1" onSubmit={(e) => e.preventDefault()}>
              <div className="con_date">
                <div className="date-box">
                  <select
                    name="year"
                    className="year"
                    value={ym.year}
                    onChange={(e) => {
                      const y = Number(e.target.value)
                      void changeYm(y, init?.years.find((x) => x.year === y)?.months[0] ?? 1)
                    }}
                  >
                    {init?.years.map((y) => <option key={y.year} value={y.year}>{y.year}</option>)}
                  </select>
                  　年
                  <select name="month" className="month" value={ym.month} onChange={(e) => void changeYm(ym.year, Number(e.target.value))}>
                    {init?.years.find((y) => y.year === ym.year)?.months.map((m) => <option key={m} value={m}>{m}</option>)}
                  </select>
                  　月
                </div>
              </div>
              <div className="con_select">
                <p className="txt_red">※選択できる施設は6箇所までとなります。</p>
                <p className="lnk_reset">
                  <a id="allchk" href="#" onClick={(e) => { e.preventDefault(); setChecked([]) }}>全てのチェックを外す</a>
                </p>
                <InstList
                  checked={(cd) => checked.includes(cd)}
                  disabled={(cd) => outOfDate(cd) || (!checked.includes(cd) && checked.length >= LIMIT)}
                  onChange={(cd, on) => setChecked((c) => (on ? [...c, cd] : c.filter((x) => x !== cd)))}
                />
                <div id="btn_send" className="mt" style={{ marginBottom: 15 }}>
                  <ul>
                    <li><a {...linkProps('/menu/')}>前画面に戻る</a></li>
                    <li><input id="search" type="button" value="検索" disabled={busy} onClick={() => void search()} /></li>
                  </ul>
                </div>
              </div>
            </form>
          </div>
        </div>
      )}
    </Page>
  )
}

/** No.130 SE0002 選択施設の予約状況カレンダー */
function Se0002({ r, onBack }: { r: Result; onBack: () => void }) {
  const jump = (e: React.MouseEvent, n: number) => {
    e.preventDefault()
    const el = document.getElementById(`lnk_item${n}`)
    if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY - 30, behavior: 'smooth' })
  }
  return (
    <div id="contents">
      <h2><img src={url('/images/admin/menu/img_header_name_search.jpg')} alt="予約状況カレンダー" /></h2>
      <div className="inner">
        <h3 className="st_basic">施設名から検索結果</h3>
        <p className="txt_intro">
          選択された施設・年月の予約状況は以下の通りです。<br />
          凡例：　〇 空きあり　　× 予約済　　－ 確認可能期間外<br />
          施設・年月を変更する場合は、前画面に戻って再検索してください。
        </p>
        <div className="box_condition">
          <h3>【選択施設】</h3>
          <ul id="group-list">
            <li id="room-group01"><span>■コングレスセンター・・・</span> {r.groups.cong}</li>
            <li id="room-group02"><span>■研修交流センター・・・</span> {r.groups.comm}</li>
            <li id="room-group03"><span>■ホール・・・</span> {r.groups.hole} </li>
            <li id="room-group04"><span>■展示イベントホール・・・</span> {r.groups.block} </li>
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
                              <ul key={di}>
                                <li>午前</li>
                                <li>午後</li>
                                <li>夜間</li>
                              </ul>
                            ))}
                          </div>
                          <div className="box_check">
                            {w.map((d, di) => (
                              <div key={di}>
                                <ul>
                                  {d.marks.map((m, mi) => <li key={mi}>{m}</li>)}
                                </ul>
                              </div>
                            ))}
                          </div>
                        </div>
                      </Fragment>
                    ))}
                  </div>
                  <div id="btn_send" className="mt" style={{ marginBottom: 15 }}>
                    <ul>
                      <li><input id="back" type="button" className="back-btn" value="前画面に戻る" onClick={onBack} /></li>
                      {c.banner && (
                        <li style={{ width: '40%' }}>
                          <a href={url('/admin/?from=search')} style={{ padding: 0 }} target="_blank" rel="noopener">
                            <img style={{ verticalAlign: 'middle' }} src={url('/images/admin/reservation/img_banner.jpg')} />
                          </a>
                        </li>
                      )}
                    </ul>
                  </div>
                  {r.cals.length > 1 && (
                    <ul className="nav_list">
                      {no > 1 && (
                        <li className="prev"><a href={`#lnk_item${no - 1}`} onClick={(e) => jump(e, no - 1)}><i className="fa fa-chevron-up" aria-hidden="true"></i></a></li>
                      )}
                      {no < r.cals.length && (
                        <li className="next"><a href={`#lnk_item${no + 1}`} onClick={(e) => jump(e, no + 1)}><i className="fa fa-chevron-down" aria-hidden="true"></i></a></li>
                      )}
                    </ul>
                  )}
                </div>
              )
            })}
          </form>
        </div>
      </div>
    </div>
  )
}
