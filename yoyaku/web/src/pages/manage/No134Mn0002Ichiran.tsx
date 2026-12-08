// No.134 MN0002 予約一覧（Web申込の検索）・受付休止
// 現行：shared/modules/actions/MN0002/default.php、MN0002.tpl、manage/js/manage.js（lockSubmit）
//   ・開いたときは条件なしで全部（申込番号の新しい順）。「検索」は入力を確かめて（validationEngine）から読み直す
//   ・開催日は日付の選択（datepicker）。申込番号・顧客CD は整数、開催日は日付の形か確かめる（欄を離れたときと「検索」のとき）
//   ・「受付休止」「受付休止解除」は確かめてから、下の案内の URL と一緒に書き、いまの欄の条件で読み直す（現行の goScreen は確かめをしない）
//   ・受付休止中は「休止中」が点滅する。表は 1 行おきに色（cngrow）。直前割引はステータスが青
//   ・「編集」で処理選択へ。「戻る」はログイン画面へ（現行 ../manage/）
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useCallback, useEffect, useRef, useState } from 'react'
import { ApiError, apiPost } from '../../api'
import { DatePicker } from '../../components/DatePicker'
import { useErrorPage } from '../../components/ErrorPage'
import { useJAlert } from '../../components/JAlert'
import { usePage } from '../../components/usePage'
import { RULES, ValidationPrompt, validate, type Rule } from '../../components/ValidationPrompt'
import { linkProps, navigate } from '../../router'
import { MnFrame, toLogin } from './No133Kanri'
import { hms6, type MnRow } from './No133Types'

type Field = 'wentfrom' | 'wentto' | 'kokcd' | 'staymdfrom' | 'staymdto'
type Cond = Record<Field | 'ustatus', string>
const EMPTY: Cond = { wentfrom: '', wentto: '', kokcd: '', staymdfrom: '', staymdto: '', ustatus: '' }
/** 現行の class="validate[custom[integer]]"・"validate[custom[date]]" */
const FIELD_RULES: Record<Field, Rule[]> = {
  wentfrom: [RULES.integer], wentto: [RULES.integer], kokcd: [RULES.integer], staymdfrom: [RULES.date], staymdto: [RULES.date],
}
const ORDER: Field[] = ['wentfrom', 'wentto', 'kokcd', 'staymdfrom', 'staymdto']

interface ListRes {
  rows: MnRow[]
  islocklogin: boolean
  guidelink: string
  statuses: { value: string; label: string }[]
}

export default function Mn0002() {
  const ready = usePage({
    fullTitle: 'Web予約管理システム｜予約一覧',
    base: 'old',
    css: ['manage.css', '/shared/css/validationEngine.jquery.css', '/shared/css/base/jquery.ui.all.css'],
  })
  const { jAlert, jConfirm } = useJAlert()
  const showErrorPage = useErrorPage()
  const [cond, setCond] = useState<Cond>(EMPTY)
  const [data, setData] = useState<ListRes | null>(null)
  const [guidelink, setGuidelink] = useState('')
  const [errs, setErrs] = useState<Partial<Record<Field, string | null>>>({})
  const [pick, setPick] = useState<'staymdfrom' | 'staymdto' | null>(null)
  const refs = {
    wentfrom: useRef<HTMLInputElement>(null), wentto: useRef<HTMLInputElement>(null), kokcd: useRef<HTMLInputElement>(null),
    staymdfrom: useRef<HTMLInputElement>(null), staymdto: useRef<HTMLInputElement>(null),
  }

  const fail = useCallback(async (e: unknown) => {
    if (e instanceof ApiError) {
      if (e.errorPage) return showErrorPage(e.errorPage)
      if (e.messages[0]?.message === 'ログインしてください。') return toLogin()
      if (e.messages.length) return jAlert(e.messages[0].message, e.messages[0].title)
    }
    window.alert('通信に失敗しました。')
  }, [jAlert, showErrorPage])

  const load = useCallback(async (c: Cond) => {
    try {
      const r = await apiPost<ListRes>('/no134/list', c)
      setData(r)
      setGuidelink(r.guidelink)
    } catch (e) {
      await fail(e)
    }
  }, [fail])

  // 開いたとき：条件なし（現行は POST が無いので WHERE なし）
  useEffect(() => {
    void load(EMPTY)
  }, [load])

  const check = (f: Field, v: string) => setErrs((x) => ({ ...x, [f]: validate(v, FIELD_RULES[f]) }))

  const search = async (e: React.FormEvent) => {
    e.preventDefault()
    // 現行 validationEngine：全部の欄を確かめ、だめなら吹き出しを出して最初の欄まで上に動かす
    const next: Partial<Record<Field, string | null>> = {}
    for (const f of ORDER) next[f] = validate(cond[f], FIELD_RULES[f])
    setErrs(next)
    const first = ORDER.find((f) => next[f])
    if (first) {
      const r = refs[first].current?.getBoundingClientRect()
      if (r) window.scrollTo({ top: Math.max(0, r.top + window.scrollY - 40) })
      return
    }
    await load(cond)
  }

  const lockSubmit = async (islock: boolean) => {
    const ok = islock
      ? await jConfirm('受付休止してよろしいですか？', '受付休止確認')
      : await jConfirm('受付休止解除してよろしいですか？', '受付休止解除確認')
    if (!ok) return
    try {
      await apiPost('/no134/lock', { islock: islock ? '1' : '0', guidelink })
    } catch (e) {
      return fail(e)
    }
    await load(cond)
  }

  const input = (f: Field, size: number, maxLength: number, id: string) => (
    <>
      <ValidationPrompt text={errs[f] ?? null} forRef={refs[f]} onClose={() => setErrs((x) => ({ ...x, [f]: null }))} />
      <input
        ref={refs[f]} type="text" size={size} name={f} id={id} maxLength={maxLength} value={cond[f]} className="text-input"
        onChange={(e) => setCond({ ...cond, [f]: e.target.value })}
        onFocus={() => (f === 'staymdfrom' || f === 'staymdto') && setPick(f)}
        onBlur={(e) => check(f, e.target.value)}
      />
    </>
  )

  return (
    <MnFrame ready={ready && data !== null} wide logoClass="header-logo">
      <style>{'@keyframes mnLockBlink{0%{opacity:1}50%{opacity:0}100%{opacity:1}}'}</style>
      <h2 className="style1">予約一覧</h2>
      <form name="fm1" onSubmit={search}>
        <div style={{ float: 'left', width: 906 }}>
          <div style={{ float: 'left' }}>
            <table className="search-list">
              <tbody>
                <tr>
                  <th>申込番号</th>
                  <td>
                    {input('wentfrom', 18, 14, 'went')}
                    {' ～ '}
                    {input('wentto', 18, 14, 'went')}
                  </td>
                  <th>顧客CD</th>
                  <td>{input('kokcd', 12, 6, 'kokcd')}</td>
                </tr>
                <tr>
                  <th>開催日</th>
                  <td>
                    {input('staymdfrom', 18, 12, 'staymdfrom')}
                    {' ～  '}
                    {input('staymdto', 18, 12, 'staymdto')}
                  </td>
                  <th>ステータス</th>
                  <td>
                    <select name="ustatus" value={cond.ustatus} onChange={(e) => setCond({ ...cond, ustatus: e.target.value })}>
                      {(data?.statuses ?? []).map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
                    </select>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div className="btn-con-search" style={{ float: 'left' }}>
            <input type="submit" id="search_btn" value="検索" />
          </div>
          <div className="btn-con">
            <dl>
              <dd style={{ textAlign: 'center', color: '#FF4000', fontWeight: 'bold' }}>
                {data?.islocklogin && (
                  <span id="locklogin" style={{ animation: 'mnLockBlink 1s linear infinite' }}>休止中<br /><br /></span>
                )}
                <a {...linkProps('/manage/')}>戻る</a>
              </dd>
            </dl>
          </div>
          <div style={{ marginTop: 30, float: 'right', fontWeight: 700 }}>
            <p>通常予約</p>
            <p style={{ color: '#0000ff' }}>直前割引</p>
          </div>
        </div>

        <div style={{ clear: 'both' }} />

        <table className="schedule">
          <thead>
            <tr>
              <th className="colth1">　</th>
              <th className="colth2">申込番号</th>
              <th className="colth2-1">連番</th>
              <th className="colth3">顧客CD</th>
              <th className="colth4">ステータス</th>
              <th className="colth5">開催日</th>
              <th className="colth6">曜日</th>
              <th className="colth7">時間帯</th>
              <th className="colth8">施設</th>
              <th className="colth9">部屋</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td colSpan={10}>
                <div className="roll-area">
                  <table id="myTBL" width={910} className="schedule-in">
                    <tbody>
                      {(data?.rows ?? []).map((r, i) => (
                        // 現行 cngrow：この表の行の 2・4・6 … 行目に色
                        <tr key={`${r.wentymd}-${r.wenthms}-${r.wno}`} style={i % 2 === 1 ? { backgroundColor: '#FAEDDE' } : undefined}>
                          <td className="col1">
                            <div className="btn-con-select"><dl><dd>
                              <a href="#" onClick={(e) => {
                                e.preventDefault()
                                navigate(`/manage/?act=MN0002_select&wentymd=${r.wentymd}&wenthms=${r.wenthms}&wno=${r.wno}`)
                              }}>編集</a>
                            </dd></dl></div>
                          </td>
                          <td className="col2">{r.wentymd}<br />{hms6(r.wenthms)}</td>
                          <td className="col2-1">{r.wno}</td>
                          <td className="col3">{r.kokcd}</td>
                          <td className="col4" style={r.waribiki ? { color: '#0000ff' } : undefined}>{r.statusName}</td>
                          <td className="col5">{r.date}</td>
                          <td className="col6">{r.week}</td>
                          <td className="col7">{r.apn}</td>
                          <td className="col8">{r.part}</td>
                          <td className="col9">{r.room}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <div style={{ float: 'left' }}>
          <div className="btn-con">
            <dl>
              {data?.islocklogin ? (
                <dd><a href="#" onClick={(e) => { e.preventDefault(); void lockSubmit(false) }}>受付休止解除</a></dd>
              ) : (
                <dd><a href="#" onClick={(e) => { e.preventDefault(); void lockSubmit(true) }}>受付休止</a></dd>
              )}
            </dl>
          </div>
        </div>
        &nbsp;&nbsp;&nbsp;&nbsp;<input name="guidelink" type="text" size={100} maxLength={255} value={guidelink} onChange={(e) => setGuidelink(e.target.value)} />
        <div className="space50px" />
      </form>
      {(['staymdfrom', 'staymdto'] as const).map((f) => (
        <DatePicker key={f} anchor={refs[f]} value={cond[f]} open={pick === f}
          onClose={() => setPick((p) => (p === f ? null : p))}
          onSelect={(v) => {
            setCond((c) => ({ ...c, [f]: v }))
            setErrs((x) => ({ ...x, [f]: null }))
            setPick(null)
          }} />
      ))}
    </MnFrame>
  )
}
