// No.132 FA0001 施設名から空き状況検索（1 施設の空いている日・区分）。ログイン不要
// 現行：facility/index.php → FA0001/default.php、FA0001.tpl、facility/js/facility.js、css/reservation_rwd.css
//   ・施設は 1 つだけ（1 つ選ぶと残りは押せない）
//   ・「検索期間を指定する」「曜日を指定する」「区分を指定する」にチェックしたときだけ、その条件を送る
//   ・期間の年・月・日：休館日は選べない。音楽工房ホールは 13 か月、コングレス・研修交流センターは 7 か月より先は選べず、
//     先の日を選んでいたら期限の日に寄せる。開始が終了より後なら、終了を開始にそろえる
//   ・検索：施設なし「施設を一つを選択してください。」、曜日・区分を指定にして 1 つも無いと「最低一つの曜日（区分）を指定してください。」
//   ・結果は画面の上に（幅に合わせて 3 列・2 列・1 列。現行の 3 つの表）。無いときは jAlert
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../api'
import { InstList, instKind } from '../components/InstList'
import { useJAlert } from '../components/JAlert'
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { linkProps, url } from '../router'

interface Opt {
  cls: string[]
}
interface Init {
  years: (Opt & { year: number })[]
  months: Record<string, (Opt & { mon: number })[]>
  days: Record<string, (Opt & { day: number })[]>
  endSideDateForCenter: string
  endSideDateForMusicHole: string
}
interface Vacant {
  date: string
  w: number
  holiday: boolean
  a: boolean
  p: boolean
  n: boolean
}
interface Result {
  instName: string
  vacant: Vacant[]
  hasCommNo: boolean
}
type Ymd = [number, number, number]

const WEEKS = [
  ['1', '月'], ['2', '火'], ['3', '水'], ['4', '木'], ['5', '金'], ['6', '土'], ['0', '日'], ['h', '土日祝日'],
] as const
const TIMES = [
  ['A', '午前'], ['P', '午後'], ['N', '夜間'], ['AP', '午前＋午後'], ['PN', '午後＋夜間'], ['Z', '全日'],
] as const
const WEEK_JP = ['日', '月', '火', '水', '木', '金', '土']

const num = (d: Ymd) => d[0] * 10000 + d[1] * 100 + d[2]

/** 現行の結果の 1 枠の文言 */
function label(v: Vacant): string {
  const s = `${v.date.substring(0, 4)}年${v.date.substring(4, 6)}月${v.date.substring(6, 8)}日 ${WEEK_JP[v.w]}${v.holiday ? ' 祝' : ''}`
  if (v.a && v.p && v.n) return `${s} 全日`
  return s + (v.a ? ' 午前' : '') + (v.p ? ' 午後' : '') + (v.n ? ' 夜間' : '')
}

export default function No132AkiJokyoKensaku() {
  const ready = usePage({ title: '③施設名から空き状況検索', css: ['reservation_rwd.css'] })
  const { jAlert } = useJAlert()
  const [init, setInit] = useState<Init | null>(null)
  const [inst, setInst] = useState('')
  const [isTerm, setIsTerm] = useState(false)
  const [from, setFrom] = useState<Ymd>([0, 0, 0])
  const [to, setTo] = useState<Ymd>([0, 0, 0])
  const [isWeek, setIsWeek] = useState(false)
  const [week, setWeek] = useState<string[]>([])
  const [isTime, setIsTime] = useState(false)
  const [time, setTime] = useState<string[]>([])
  const [result, setResult] = useState<Result | null>(null)
  const [anchor, setAnchor] = useState(true)
  const formRef = useRef<HTMLFormElement>(null)

  useEffect(() => {
    apiGet<Init>('/no132/init')
      .then((r) => {
        setInit(r)
        const y = r.years[0].year
        const m = r.months[y][0].mon
        const d = r.days[`${y}_${m}`][0]?.day ?? 1
        setFrom([y, m, d])
        setTo([y, m, d])
      })
      .catch(() => window.alert('通信に失敗しました。'))
  }, [])

  useEffect(() => {
    const on = () => {
      const f = formRef.current
      if (f) setAnchor(f.getBoundingClientRect().top - window.innerHeight >= 0)
    }
    window.addEventListener('scroll', on)
    on()
    return () => window.removeEventListener('scroll', on)
  }, [result])

  /** その施設で選べない印（現行：休館日はいつも、音楽工房ホールは outDateForMusicHole、センターは outDateForCenter） */
  const off = (cls: string[], cd = inst) => {
    if (cls.includes('closingDay')) return true
    const k = cd ? instKind(cd) : 'none'
    return (k === 'music' && cls.includes('outDateForMusicHole')) || (k === 'center' && cls.includes('outDateForCenter'))
  }

  /** 選択肢にある年月日にそろえる（現行 set_month_day_option・set_day_option） */
  const fit = (d: Ymd): Ymd => {
    if (!init) return d
    const ms = init.months[d[0]] ?? []
    const m = ms.some((x) => x.mon === d[1]) ? d[1] : (ms[0]?.mon ?? d[1])
    const ds = init.days[`${d[0]}_${m}`] ?? []
    const last = ds[ds.length - 1]?.day ?? 0
    const day = ds.some((x) => x.day === d[2]) ? d[2] : d[2] > last ? last : (ds[0]?.day ?? d[2])
    return [d[0], m, day]
  }

  /** 施設の期限より先なら期限の日に寄せる（現行 set_day_option_on_facility） */
  const clamp = (d: Ymd, cd: string): Ymd => {
    if (!init || !cd) return d
    const k = instKind(cd)
    const end = k === 'music' ? init.endSideDateForMusicHole : k === 'center' ? init.endSideDateForCenter : ''
    if (end && num(d) > Number(end)) return [Number(end.substring(0, 4)), Number(end.substring(4, 6)), Number(end.substring(6, 8))]
    return d
  }

  /** 期間をそろえる。開始が終了より後なら終了を開始に（現行 set_last_day_option） */
  const setTerm = (f: Ymd, t: Ymd, cd = inst) => {
    const nf = clamp(fit(f), cd)
    let nt = clamp(fit(t), cd)
    if (num(nf) > num(nt)) nt = nf
    setFrom(nf)
    setTo(nt)
  }

  const changeInst = (cd: string, on: boolean) => {
    const v = on ? cd : ''
    setInst(v)
    if (on) setTerm(from, to, v)
  }

  const search = async () => {
    if (!inst) {
      await jAlert('施設を一つを選択してください。', 'エラー')
      return
    }
    if (isWeek && week.length <= 0) {
      await jAlert('最低一つの曜日を指定してください。', 'エラー')
      return
    }
    if (isTime && time.length <= 0) {
      await jAlert('最低一つの区分を指定してください。', 'エラー')
      return
    }
    try {
      const body: Record<string, unknown> = { from: 'facility', instchk: inst }
      if (isTerm) {
        Object.assign(body, {
          is_term: true, from_year: from[0], from_month: from[1], from_day: from[2], to_year: to[0], to_month: to[1], to_day: to[2],
        })
      }
      if (isWeek) Object.assign(body, { is_week: true, week })
      if (isTime) Object.assign(body, { is_time: true, time })
      const r = await apiPost<Result>('/no132/search', body)
      setResult(r)
      window.scrollTo(0, 0)
      if (r.vacant.length === 0) await jAlert('申し訳ございません。ご指定の条件ではご利用いただける年月日及び区分はございません。', 'エラー')
    } catch (e) {
      if (e instanceof ApiError && e.messages.length) await jAlert(e.messages[0].message, e.messages[0].title)
      else window.alert('通信に失敗しました。')
    }
  }

  const shown = (result?.vacant ?? []).filter((v) => v.a || v.p || v.n)
  const chunk = (n: number) => {
    const rows: Vacant[][] = []
    for (let i = 0; i < shown.length; i += n) rows.push(shown.slice(i, i + n))
    return rows
  }

  const dateSelects = (id: 'from' | 'to', d: Ymd, set: (d: Ymd) => void) => (
    <div className="date-box-white">
      <select id={`${id}_year`} className="year" disabled={!isTerm} value={d[0]} onChange={(e) => set([Number(e.target.value), d[1], d[2]])}>
        {init?.years.map((y) => <option key={y.year} value={y.year} disabled={off(y.cls)}>{y.year}</option>)}
      </select>
      　年
      <select id={`${id}_month`} className="month" disabled={!isTerm} value={d[1]} onChange={(e) => set([d[0], Number(e.target.value), d[2]])}>
        {(init?.months[d[0]] ?? []).map((m) => <option key={m.mon} value={m.mon} disabled={off(m.cls)}>{m.mon}</option>)}
      </select>
      　月
      <select id={`${id}_day`} disabled={!isTerm} value={d[2]} onChange={(e) => set([d[0], d[1], Number(e.target.value)])}>
        {(init?.days[`${d[0]}_${d[1]}`] ?? []).map((x) => <option key={x.day} value={x.day} disabled={off(x.cls)}>{x.day}</option>)}
      </select>
      　日
    </div>
  )

  return (
    <Page ready={ready && init !== null} gnav="menu">
      <div id="contents">
        <h2><img src={url('/images/admin/menu/img_header_availability_search.jpg')} alt="③施設名から空き状況検索" /></h2>
        <div className="inner">
          {result && result.vacant.length > 0 && (
            <>
              <p>
                {result.hasCommNo && (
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
                ご利用いただける年月日及び区分は以下の通りです。<br />
                なお、日によっては条件付きの場合がありますので、お申込みの際はお電話にてご確認ください
                <span style={{ fontSize: 13 }}>（TEL.053-451-1111）</span><br />
                施設や期間等を変更する場合は、ページ下部で（再検索ボタンでジャンプできます）指定を変更して再検索願います。<br />
                <br />
                ご指定の施設：{result.instName}
              </p>
              {([['disp-from-713', 3], ['disp-from-427', 2], ['disp-from-250', 1]] as const).map(([cls, n]) => (
                <table key={cls} className={`vacant-table ${cls}`}>
                  <tbody>
                    {chunk(n).map((row, ri) => (
                      <tr key={ri}>
                        {row.map((v) => <td key={v.date}>{label(v)}</td>)}
                      </tr>
                    ))}
                  </tbody>
                </table>
              ))}
            </>
          )}

          <h3 className="st_basic" style={{ padding: '5px 10px 5px 20px', lineHeight: '21px' }}>③施設名から空き状況検索</h3>
          <p className="txt_intro">
            ご利用予定の年月を指定してください。施設は1施設のみ指定が可能です。<br />
            期間、曜日、区分を指定することも可能です。検索範囲は予約受付可能日＋１ヶ月です。<br />
            ご利用予定の施設の利用可能日が表示されます。<br />
            各施設の詳細情報をご覧になりたい場合は、施設名をクリックすると詳細ページが表示されます。<br />
          </p>

          <form name="fm1" id="search_form" ref={formRef} onSubmit={(e) => e.preventDefault()}>
            <div className="con_select">
              <InstList
                checked={(cd) => inst === cd}
                disabled={(cd) => inst !== '' && inst !== cd}
                onChange={changeInst}
              />
            </div>
            <div className="con_select">
              <h3>
                検索期間を指定する{'  '}
                <input type="checkbox" id="term" className="on_off_chkbox" checked={isTerm} onChange={(e) => setIsTerm(e.target.checked)} />
              </h3>
              <div className="con_date_facility">{dateSelects('from', from, (d) => setTerm(d, to))}</div>
              <div className="con_date_facility">
                <div className="date-box-white">〜</div>
              </div>
              <div className="con_date_facility">{dateSelects('to', to, (d) => setTerm(from, d))}</div>
              <h3>
                曜日を指定する{'  '}
                <input type="checkbox" id="week" className="on_off_chkbox" checked={isWeek} onChange={(e) => setIsWeek(e.target.checked)} />
              </h3>
              <ul>
                {WEEKS.map(([v, l]) => (
                  <li key={v}>
                    <input
                      type="checkbox"
                      id={`week_${v}`}
                      className="week_chkbox"
                      disabled={!isWeek}
                      checked={week.includes(v)}
                      onChange={(e) => setWeek((w) => (e.target.checked ? [...w, v] : w.filter((x) => x !== v)))}
                    />{' '}
                    {l}
                  </li>
                ))}
              </ul>
              <h3>
                区分を指定する{'  '}
                <input type="checkbox" id="time" className="on_off_chkbox" checked={isTime} onChange={(e) => setIsTime(e.target.checked)} />
              </h3>
              <ul>
                {TIMES.map(([v, l]) => (
                  <li key={v}>
                    <input
                      type="checkbox"
                      id={`time_${v}`}
                      className="time_chkbox"
                      disabled={!isTime}
                      checked={time.includes(v)}
                      onChange={(e) => setTime((t) => (e.target.checked ? [...t, v] : t.filter((x) => x !== v)))}
                    />
                    &nbsp;{l}&emsp;
                  </li>
                ))}
              </ul>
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
