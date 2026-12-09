// No.131 CA0001 カレンダーから検索（日にち・区分を選び、使える施設を出す）。ログイン不要
// 現行：calendar/index.php → CA0001/default.php、CA0001.tpl、calendar/js/calendar.js、css/reservation_rwd.css、
//       shared/css/theme.default.min.css（並べ替えの印。現行は jquery.tablesorter）
//   ・年・月・日・区分の選択と、右のカレンダー（19 か月先まで。祝日・休館日の色。休館日は選べない）は連動する
//   ・カレンダーの日を押すと区分の小窓（全日・午前・午後・夜間・午前/午後・午後/夜間）。押すと選択に入る
//   ・検索：結果は画面の上に出す（施設・スクール・シアター・ロの字・m²・料金。見出しを押すと並べ替え、「非表示」でその行を隠す）
//   ・使える施設が無いときは jAlert「申し訳ございません。ご希望の日にちではご利用可能な施設はございません。」
//   ・Web予約できる部屋があれば右に「Web予約」（新しい窓で /admin/?from=search）。「再検索」で下の条件へ
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../api'
import { useJAlert } from '../components/JAlert'
import { Page } from '../components/Layout'
import { NowDate, type NowInfo } from '../components/NowDate'
import { usePage } from '../components/usePage'
import { linkProps, url } from '../router'

interface Day {
  d: number
  w: number
  hide: boolean
  holiday: boolean
  closing: boolean
}
interface Month {
  year: number
  mon: number
  days: Day[]
}
interface Booked {
  cd: string
  inst: string
  name: string
  sisecd: string
  t1: number
  t2: number
  t3: number
  m1: number
  a: number
  p: number
  n: number
  z: number
}
interface Result {
  bookedCd: Booked[]
  hasCommNo: boolean
  apnName: string
  now: NowInfo
}
interface Sel {
  year: number
  mon: number
  day: number
  apn: string
}

const APN = [
  ['Z', '全日'],
  ['A', '午前'],
  ['P', '午後'],
  ['N', '夜間'],
  ['AP', '午前/午後'],
  ['PN', '午後/夜間'],
] as const

const COLS: { key: keyof Booked; label: React.ReactNode }[] = [
  { key: 't1', label: 'スクール' },
  { key: 't2', label: 'シアター' },
  { key: 't3', label: 'ロの字' },
  { key: 'm1', label: <>m<sup>2</sup></> },
  { key: 'a', label: '午前' },
  { key: 'p', label: '午後' },
  { key: 'n', label: '夜間' },
  { key: 'z', label: '全日' },
]

const fmt = (v: number) => v.toLocaleString('en-US')

export default function No131CalendarKensaku() {
  const ready = usePage({ title: '②カレンダーから検索', css: ['reservation_rwd.css'] })
  const { jAlert } = useJAlert()
  const [months, setMonths] = useState<Month[] | null>(null)
  const [sel, setSel] = useState<Sel>({ year: 0, mon: 0, day: 0, apn: 'Z' })
  const [calKey, setCalKey] = useState('') // 表示中のカレンダー（年-月）
  const [popup, setPopup] = useState('') // 区分の小窓を出している日（年-月-日）
  const [result, setResult] = useState<{ r: Result; sel: Sel } | null>(null)
  const [sort, setSort] = useState<{ key: keyof Booked; asc: boolean } | null>(null)
  const [hidden, setHidden] = useState<string[]>([])
  const [anchor, setAnchor] = useState(true)
  const formRef = useRef<HTMLFormElement>(null)

  const monthOf = (y: number, m: number) => months?.find((x) => x.year === y && x.mon === m)
  const dayOptions = (y: number, m: number) => (monthOf(y, m)?.days ?? []).filter((d) => !d.hide)

  /** 現行の set_month_day_option／set_day_option／switchCalendar：選択をそろえ、カレンダーと小窓を合わせる */
  const apply = (y: number, m: number, d: number, apn: string, list = months) => {
    const ms = (list ?? []).filter((x) => x.year === y)
    const mon = ms.find((x) => x.mon === m) ? m : (ms[0]?.mon ?? m)
    const opts = ((list ?? []).find((x) => x.year === y && x.mon === mon)?.days ?? []).filter((x) => !x.hide)
    const enabled = opts.filter((x) => !x.closing)
    let day = d
    if (!opts.some((x) => x.d === d && !x.closing)) {
      const last = opts[opts.length - 1]?.d ?? 0
      day = d > last && enabled.length ? enabled[enabled.length - 1].d : (enabled[0]?.d ?? 0)
    }
    setSel({ year: y, mon, day, apn })
    setCalKey(`${y}-${mon}`)
    setPopup(`${y}-${mon}-${day}`)
  }

  useEffect(() => {
    apiGet<{ months: Month[] }>('/no131/init')
      .then((r) => {
        setMonths(r.months)
        const f = r.months[0]
        apply(f.year, f.mon, 0, 'Z', r.months)
      })
      .catch(() => window.alert('通信に失敗しました。'))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 現行：スクロールして検索の条件が見えたら「再検索」を隠す
  useEffect(() => {
    const on = () => {
      const f = formRef.current
      if (!f) return
      setAnchor(f.getBoundingClientRect().top - window.innerHeight >= 0)
    }
    window.addEventListener('scroll', on)
    on()
    return () => window.removeEventListener('scroll', on)
  }, [result])

  const search = async () => {
    try {
      const r = await apiPost<Result>('/no131/search', { from: 'calendar', from_year: sel.year, from_month: sel.mon, from_day: sel.day, apn: sel.apn })
      setResult({ r, sel })
      setSort(null)
      setHidden([])
      window.scrollTo(0, 0)
      if (r.bookedCd.length === 0) await jAlert('申し訳ございません。ご希望の日にちではご利用可能な施設はございません。', 'エラー')
    } catch (e) {
      if (e instanceof ApiError && e.messages.length) await jAlert(e.messages[0].message, e.messages[0].title)
      else window.alert('通信に失敗しました。')
    }
  }

  const rows = (() => {
    const list = [...(result?.r.bookedCd ?? [])]
    if (sort) list.sort((x, y) => ((x[sort.key] as number) - (y[sort.key] as number)) * (sort.asc ? 1 : -1))
    return list
  })()

  const yen = (b: Booked, v: number) => (v ? `¥${fmt(v)}${['01', '02', '11'].includes(b.sisecd) ? '~' : ''}` : '-')
  const cell = (b: Booked, k: keyof Booked): string => {
    const v = b[k] as number
    if (k === 't1' || k === 't2' || k === 't3') return v ? `${fmt(v)}名` : '-'
    if (k === 'm1') return v ? `${fmt(v)}m²` : '-'
    return yen(b, v)
  }

  const headClass = (k: keyof Booked) =>
    'tablesorter-header ' + (sort?.key === k ? (sort.asc ? 'tablesorter-headerAsc' : 'tablesorter-headerDesc') : 'tablesorter-headerUnSorted')

  return (
    <Page ready={ready && months !== null} gnav="menu">
      <div id="contents">
        <h2><img src={url('/images/admin/menu/img_header_calendar_search.jpg')} alt="②カレンダーから検索" /></h2>
        <div className="inner">
          {result && result.r.bookedCd.length > 0 && (
            <>
              {result.r.hasCommNo && (
                <a href={url('/admin/?from=search')} className="right-side-anchor-for-web" target="_blank" rel="noopener">Web予約</a>
              )}
              <a
                href="#search_form"
                className="right-side-anchor"
                style={{ display: anchor ? undefined : 'none' }}
                onClick={(e) => {
                  e.preventDefault()
                  formRef.current?.scrollIntoView()
                }}
              >
                再検索
              </a>
              ご指定の年月日及び区分でご利用いただける施設は以下の通りです。<br />
              年月日及び区分を変更する場合は、ページ下部で（再検索ボタンでジャンプできます）変更して再検索してください。<br />
              <span
                style={{
                  backgroundImage: 'url(data:image/gif;base64,R0lGODlhFQAJAIAAACMtMP///yH5BAEAAAEALAAAAAAVAAkAAAIXjI+AywnaYnhUMoqt3gZXPmVg94yJVQAAOw==)',
                  backgroundPosition: 'center left',
                  backgroundRepeat: 'no-repeat',
                }}
              >
                &nbsp;&nbsp;&nbsp;&nbsp;
              </span>
              　：検索結果表示並び替え　<br />
              「非表示」ボタンを押すと、その施設は非表示となります(再表示したい場合は検索しなおしてください)。<br />
              <br />
              ご希望日：{result.sel.year}年{result.sel.mon}月{result.sel.day}日　{result.r.apnName}　　　<br />
              <br />
              <NowDate now={result.r.now} />
              <table id="calendar-table" className="calendar-bookedCd tablesorter tablesorter-default">
                <thead>
                  <tr className="tablesorter-headerRow">
                    <th className="tablesorter-header sorter-false"><div className="tablesorter-header-inner">施設名</div></th>
                    {COLS.map((c) => (
                      <th
                        key={c.key}
                        className={headClass(c.key)}
                        style={{ cursor: 'pointer' }}
                        onClick={() => setSort((s) => ({ key: c.key, asc: s?.key === c.key ? !s.asc : true }))}
                      >
                        <div className="tablesorter-header-inner">{c.label}</div>
                      </th>
                    ))}
                    <th className="tablesorter-header sorter-false"><div className="tablesorter-header-inner">表示</div></th>
                  </tr>
                </thead>
                <tbody>
                  {rows.map((b) => (
                    <tr key={b.cd} style={{ display: hidden.includes(b.cd) ? 'none' : undefined }}>
                      <td className="tb-head">{b.inst}<br />{b.name}</td>
                      {COLS.map((c) => <td key={c.key}>{cell(b, c.key)}</td>)}
                      <td className="remove">
                        <button style={{ fontSize: 11, width: 50, padding: 5 }} onClick={() => setHidden((h) => [...h, b.cd])}>非表示</button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </>
          )}

          <h3 className="st_basic" style={{ padding: '5px 10px 5px 20px', lineHeight: '21px' }}>②カレンダーから検索</h3>
          <p className="txt_intro">
            ご希望の日にち及び区分を入力して検索ボタンをクリックしてください。<br />
            カレンダーより選択することも可能です。<br />
            ご希望の日にち及び区分でご利用可能な施設が表示されます。
          </p>

          <form name="fm1" id="search_form" ref={formRef} onSubmit={(e) => e.preventDefault()}>
            <div className="con_select" style={{ display: 'flow-root' }}>
              <h3>【選択日・区分】</h3>
              <div className="con_date_calendar">
                <div className="date-box-white">
                  <select id="from_year" name="from_year" className="year" value={sel.year} onChange={(e) => apply(Number(e.target.value), sel.mon, sel.day, sel.apn)}>
                    {[...new Set((months ?? []).map((m) => m.year))].map((y) => <option key={y} value={y}>{y}</option>)}
                  </select>
                  　年
                  <select id="from_month" name="from_month" className="month" value={sel.mon} onChange={(e) => apply(sel.year, Number(e.target.value), sel.day, sel.apn)}>
                    {(months ?? []).filter((m) => m.year === sel.year).map((m) => <option key={m.mon} value={m.mon}>{m.mon}</option>)}
                  </select>
                  　月
                  <select id="from_day" name="from_day" value={sel.day} onChange={(e) => apply(sel.year, sel.mon, Number(e.target.value), sel.apn)}>
                    {dayOptions(sel.year, sel.mon).map((d) => <option key={d.d} value={d.d} disabled={d.closing}>{d.d}</option>)}
                  </select>
                  　日
                  <select id="apn" name="apn" value={sel.apn} onChange={(e) => apply(sel.year, sel.mon, sel.day, e.target.value)}>
                    {APN.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                  </select>
                </div>
              </div>
              <div className="con_date_calendar">
                <div className="date-box-right">
                  {(months ?? []).map((m, mi) => (
                    <CalTable
                      key={`${m.year}-${m.mon}`}
                      m={m}
                      first={mi === 0}
                      last={mi === (months?.length ?? 0) - 1}
                      shown={calKey === `${m.year}-${m.mon}`}
                      sel={sel}
                      popup={popup}
                      onPrev={() => months && setCalKey(`${months[mi - 1].year}-${months[mi - 1].mon}`)}
                      onNext={() => months && setCalKey(`${months[mi + 1].year}-${months[mi + 1].mon}`)}
                      onDay={(d) => setPopup(`${m.year}-${m.mon}-${d}`)}
                      onApn={(d, apn) => apply(m.year, m.mon, d, apn)}
                    />
                  ))}
                  <p>
                    <span style={{ color: '#ffbdb2' }}>■</span>&nbsp;&nbsp;祝日&nbsp;&nbsp;<span style={{ color: '#9eb3d6' }}>■</span>&nbsp;&nbsp;休館日
                  </p>
                </div>
              </div>
            </div>
            <div id="btn_send">
              <ul>
                <li><a {...linkProps('/menu/')}>前画面に戻る</a></li>
                <li><input id="search" type="button" className="btn_red" value="検索" onClick={() => void search()} /></li>
              </ul>
            </div>
          </form>
        </div>
      </div>
    </Page>
  )
}

/** カレンダー 1 か月分（現行 CA0001.tpl の table#cal_年_月） */
function CalTable(p: {
  m: Month
  first: boolean
  last: boolean
  shown: boolean
  sel: Sel
  popup: string
  onPrev: () => void
  onNext: () => void
  onDay: (d: number) => void
  onApn: (d: number, apn: string) => void
}) {
  const { m, sel } = p
  // 週ごとに分ける（1 週目は 1 日の曜日の分だけ空きの枠）
  const weeks: (Day | null)[][] = []
  let cur: (Day | null)[] = []
  m.days.forEach((d, i) => {
    if (i === 0) for (let k = 0; k < d.w; k++) cur.push(null)
    else if (d.w === 0) {
      weeks.push(cur)
      cur = []
    }
    cur.push(d)
  })
  if (cur.length) weeks.push(cur)

  const isSel = (d: number) => sel.year === m.year && sel.mon === m.mon && sel.day === d
  const apnCell = (d: number, apn: string, label: string, colSpan: number) => (
    <td
      id={`cal_${m.year}_${m.mon}_${d}_${apn}`}
      colSpan={colSpan}
      className={isSel(d) && sel.apn === apn ? 'choice' : undefined}
      onClick={() => p.onApn(d, apn)}
    >
      {label}
    </td>
  )

  return (
    <table id={`cal_${m.year}_${m.mon}`} style={{ display: p.shown ? undefined : 'none' }}>
      <tbody>
        <tr>
          {p.first ? <th className="mark"></th> : <th className="arrow" onClick={p.onPrev}>&lt;</th>}
          <th colSpan={5}>{m.year}年{m.mon}月</th>
          {p.last ? <th></th> : <th className="arrow" onClick={p.onNext}>&gt;</th>}
        </tr>
        <tr>
          <th className="mark">S</th><th>M</th><th>T</th><th>W</th><th>T</th><th>F</th><th>S</th>
        </tr>
        {weeks.map((w, wi) => (
          <tr key={wi}>
            {w.map((d, di) => {
              if (d === null) return <td key={di} className="hide"></td>
              const cls = [
                d.w === 0 ? 'mark' : '',
                d.holiday ? 'holiday' : '',
                d.closing ? 'closing' : d.hide ? 'hide' : 'show',
                isSel(d.d) ? 'choice' : '',
              ].filter(Boolean).join(' ')
              const clickable = !d.closing && !d.hide
              return (
                <td key={di} id={`cal_${m.year}_${m.mon}_${d.d}`} className={cls} onClick={clickable ? () => p.onDay(d.d) : undefined}>
                  {d.d}
                  {clickable && (
                    <div className="apn" style={{ position: 'absolute', display: p.popup === `${m.year}-${m.mon}-${d.d}` ? undefined : 'none' }}>
                      <table style={{ boxShadow: '0 0 0 2px #999' }}>
                        <tbody>
                          <tr>{apnCell(d.d, 'Z', '全日', 6)}</tr>
                          <tr>
                            {apnCell(d.d, 'A', '午前', 2)}
                            {apnCell(d.d, 'P', '午後', 2)}
                            {apnCell(d.d, 'N', '夜間', 2)}
                          </tr>
                          <tr>
                            {apnCell(d.d, 'AP', '午前/午後', 3)}
                            {apnCell(d.d, 'PN', '午後/夜間', 3)}
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  )}
                </td>
              )
            })}
          </tr>
        ))}
      </tbody>
    </table>
  )
}
