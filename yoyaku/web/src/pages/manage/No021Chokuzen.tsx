// No.21 直前割引予約管理（職員用）。URL は /manage/chokuzen/
// 現行：act2026ソース/Web管理バッチ他/直前割引予約管理/actcity（VB.NET の Windows の画面 actcity.exe）
//   LoginForm（ログイン 401×192）→ MainForm（「直前割引予約メニュー」727×554。タブ「空室」「顧客」）
//   ・空室：web_akisuu の 8 日分。午前・午後・夜の空き数を ＋／－ や入力で直して「空室更新」（全部消して入れ直す）。
//           「再読込」、「現在数で更新」（No.91 空き状況更新を動かしてから読み直す。現行は ResInfCnvProc.exe を起動して 10 秒待つ）
//   ・顧客：web_kokyaku を ID・カナ・メールの部分一致で検索し、表の中で直して「顧客更新」（直した行＝薄い赤の行だけ）
// 画面は現行の Windows の画面に似せる（位置・大きさは現行の Designer の値）。MessageBox は同じ題名・文言で出す。
// 動きの詳しいことと、現行と変えた所は docs/web予約/画面/No021_直前割引予約管理.md
// 2026-12-10 ふるやさん「そっちでできるものはやって」（No.21 を Web管理へ移す）
import { useCallback, useEffect, useRef, useState, type CSSProperties, type ReactNode } from 'react'
import { ApiError, apiGet, apiPost } from '../../api'
import { url } from '../../router'

// ───────── 入力の確かめ（現行 ClientDataGrid_CellValueChanged。API の No021ChokuzenService::check と同じ規則） ─────────
const MSG_KANA = '顧客カナは全角カタカナで入力してください。'
const MSG_MAIL = 'メールアドレスを正確に入力してください。'
const MSG_PASS = 'パスワードは半角小文字英数混在で6～10文字か空白を入力してください。'
const W = '\\p{L}\\p{Mn}\\p{Nd}\\p{Pc}' // .NET の \w（日本語の文字も含む）
const MAIL_RE = new RegExp(
  `^(?:"[^"]+?"@|[0-9a-zA-Z](?:\\.(?!\\.)|[-!#$%&'*+/=?^\`{}|~${W}])*(?<=[0-9a-zA-Z])@)` +
    `(?:\\[(?:\\d{1,3}\\.){3}\\d{1,3}\\]|(?:[0-9a-zA-Z][-${W}]*[0-9a-zA-Z]*\\.)+[A-Za-z0-9]{2,24})$`,
  'u',
)

type Col = 'kokcd' | 'kokkj' | 'kokkn' | 'mail1_1' | 'daitel' | 'pass'
function check(col: Col, v: string): string | null {
  if (v === '') return null
  if (col === 'kokkn') return /^[ァ-ー\s　]+$/u.test(v) ? null : MSG_KANA
  if (col === 'mail1_1') return MAIL_RE.test(v) ? null : MSG_MAIL
  if (col === 'pass') {
    if (!/^(?=[0-9]*[a-z]+)(?=[a-z]*[0-9]+)/.test(v)) return MSG_PASS
    return v.length < 6 || v.length > 10 ? MSG_PASS : null
  }
  return null
}

/** 空き数の欄（現行 IsNumeric。DB は整数なので整数だけ。空はよい） */
const isCount = (v: string) => /^\s*[+-]?\d{1,9}\s*$/.test(v)

// ───────── 型 ─────────
interface AkiRow { taiymd: number; acnt: number; pcnt: number; ncnt: number }
interface AkiCell { date: string; ymd: number; a: string; p: string; n: string }
type Kokyaku = Record<Col, string>
interface KRow { v: Kokyaku; state: '' | 'pink' | 'yellow'; err: Partial<Record<Col, string>> }

const COLS: { key: Col; text: string; max: number }[] = [
  { key: 'kokcd', text: 'ID', max: 6 },
  { key: 'kokkj', text: '顧客名漢字', max: 60 },
  { key: 'kokkn', text: '顧客名カナ', max: 40 },
  { key: 'mail1_1', text: 'メールアドレス', max: 60 },
  { key: 'daitel', text: '代表電話番号', max: 13 },
  { key: 'pass', text: 'パスワード', max: 12 },
]

const EMPTY_AKI: AkiCell[] = Array.from({ length: 8 }, () => ({ date: '', ymd: 0, a: '', p: '', n: '' }))

function toCells(rows: AkiRow[]): AkiCell[] {
  return EMPTY_AKI.map((e, i) => {
    const r = rows[i]
    if (!r) return e
    const s = String(r.taiymd)
    return { date: `${s.substring(0, 4)}年${Number(s.substring(4, 6))}月${Number(s.substring(6, 8))}日`, ymd: r.taiymd, a: String(r.acnt), p: String(r.pcnt), n: String(r.ncnt) }
  })
}

// ───────── MessageBox（現行 MessageBox.Show。題名・文言・OK／キャンセル） ─────────
interface Msg { title: string; text: string; cancel: boolean; resolve: (ok: boolean) => void }

function useMsgBox() {
  const [q, setQ] = useState<Msg[]>([])
  const show = useCallback((text: string, title = '', cancel = false) =>
    new Promise<boolean>((resolve) => setQ((a) => [...a, { title, text, cancel, resolve }])), [])
  const close = (ok: boolean) => {
    const m = q[0]
    setQ((a) => a.slice(1))
    m?.resolve(ok)
  }
  const box = q[0] ? (
    <div className="c21-modal">
      <div className="c21-win" style={{ minWidth: 300, maxWidth: 560 }} role="dialog">
        <div className="c21-title">{q[0].title || ' '}</div>
        <div style={{ padding: '22px 24px 18px', whiteSpace: 'pre-wrap', background: '#fff' }}>{q[0].text}</div>
        <div style={{ padding: '10px 12px', textAlign: 'right' }}>
          <button type="button" className="c21-btn" style={{ width: 88 }} autoFocus onClick={() => close(true)}>OK</button>
          {q[0].cancel && <button type="button" className="c21-btn" style={{ width: 88, marginLeft: 8 }} onClick={() => close(false)}>キャンセル</button>}
        </div>
      </div>
    </div>
  ) : null
  return { show, box }
}

// ───────── 画面 ─────────
export default function No021Chokuzen() {
  const [mode, setMode] = useState<'login' | 'main' | 'end'>('login')
  const { show, box } = useMsgBox()
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = '直前割引予約管理システム'
  }, [])

  /** API のエラーを MessageBox で出す。ログインが切れていたらログインに戻す */
  const fail = useCallback(async (e: unknown) => {
    if (e instanceof ApiError && e.messages.length) {
      for (const m of e.messages) await show(m.message, m.title)
      if (e.messages[0].message === 'ログインしてください。') setMode('login')
      return
    }
    await show(e instanceof ApiError && e.errorPage ? e.errorPage : '通信に失敗しました。', '例外エラー')
  }, [show])

  /** 待っている間は砂時計（現行 Cursors.WaitCursor） */
  const run = useCallback(async <T,>(fn: () => Promise<T>): Promise<T | undefined> => {
    setBusy(true)
    try {
      return await fn()
    } catch (e) {
      setBusy(false)
      await fail(e)
      return undefined
    } finally {
      setBusy(false)
    }
  }, [fail])

  return (
    <div className="c21" style={{ cursor: busy ? 'wait' : undefined }}>
      <style>{CSS}</style>
      {mode === 'login' && <Login show={show} onOk={() => setMode('main')} onCancel={() => setMode('end')} />}
      {mode === 'main' && <Main show={show} run={run} onEnd={() => setMode('end')} />}
      {mode === 'end' && (
        <div style={{ padding: 40 }}>
          終了しました。このタブを閉じてください。
          <div style={{ marginTop: 16 }}><button type="button" className="c21-btn" style={{ width: 120 }} onClick={() => setMode('login')}>もう一度開く</button></div>
        </div>
      )}
      {box}
    </div>
  )
}

type Show = (text: string, title?: string, cancel?: boolean) => Promise<boolean>
type Run = <T>(fn: () => Promise<T>) => Promise<T | undefined>

/** 現行の Windows の窓（題名の帯と中身） */
function Win({ title, w, h, children }: { title: string; w: number; h: number; children: ReactNode }) {
  return (
    <div className="c21-win" style={{ width: w + 2 }}>
      <div className="c21-title">{title}</div>
      <div style={{ position: 'relative', width: w, height: h, background: '#f0f0f0' }}>{children}</div>
    </div>
  )
}

const at = (x: number, y: number, w: number, h: number, more?: CSSProperties): CSSProperties => ({ position: 'absolute', left: x, top: y, width: w, height: h, ...more })

// ───────── ログイン（現行 LoginForm） ─────────
function Login({ show, onOk, onCancel }: { show: Show; onOk: () => void; onCancel: () => void }) {
  const [mid, setMid] = useState('')
  const [pass, setPass] = useState('')
  const midRef = useRef<HTMLInputElement>(null)
  const passRef = useRef<HTMLInputElement>(null)
  const busy = useRef(false)

  useEffect(() => midRef.current?.focus(), [])

  const login = async () => {
    if (busy.current) return
    busy.current = true
    try {
      await apiPost('/no021/auth', { mid, pass })
      onOk()
    } catch (e) {
      if (e instanceof ApiError && e.messages.length) {
        await show(e.messages[0].message, e.messages[0].title)
        // 現行はパスワードが空のときだけパスワードの欄へ動かしていた
        if (e.messages[0].message.startsWith('「パスワード」')) passRef.current?.focus()
      } else {
        await show('通信に失敗しました。', '例外エラー')
      }
    } finally {
      busy.current = false
    }
  }

  return (
    <div className="c21-center">
      <Win title="直前割引予約管理システム" w={401} h={192}>
        <div style={at(0, 0, 165, 193, { overflow: 'hidden' })}>
          <img src={url('/images/manage/chokuzen_login.png')} alt="" style={{ display: 'block' }} />
        </div>
        <label style={at(172, 24, 220, 23)} htmlFor="c21-mid">オペレーターID(<u>U</u>)</label>
        <input id="c21-mid" ref={midRef} style={at(174, 44, 220, 19)} value={mid} accessKey="u"
          onChange={(e) => setMid(e.target.value)}
          onKeyDown={(e) => { if (e.key === 'Enter' && !e.ctrlKey) passRef.current?.focus() }} />
        <label style={at(172, 81, 220, 23)} htmlFor="c21-pass">パスワード(<u>P</u>)</label>
        <input id="c21-pass" ref={passRef} type="password" style={at(174, 101, 220, 19)} value={pass} accessKey="p"
          onChange={(e) => setPass(e.target.value)}
          onKeyDown={(e) => { if (e.key === 'Enter' && !e.ctrlKey) void login() }} />
        <button type="button" className="c21-btn" style={at(197, 161, 94, 23)} accessKey="o" onClick={() => void login()}>OK(<u>O</u>)</button>
        <button type="button" className="c21-btn" style={at(300, 161, 94, 23)} accessKey="c" onClick={onCancel}>キャンセル(<u>C</u>)</button>
      </Win>
    </div>
  )
}

// ───────── メニュー（現行 MainForm） ─────────
function Main({ show, run, onEnd }: { show: Show; run: Run; onEnd: () => void }) {
  const [tab, setTab] = useState<'aki' | 'kok'>('aki')
  const exit = async () => {
    if (await show('終了しますか？', '終了確認', true)) onEnd()
  }
  return (
    <div className="c21-center">
      <Win title="直前割引予約メニュー" w={727} h={554}>
        <div style={at(12, 21, 280, 24, { fontFamily: '"ＭＳ 明朝", "MS Mincho", serif', fontSize: 24, fontWeight: 'bold', whiteSpace: 'nowrap' })}>直前割引予約メニュー</div>
        <button type="button" className="c21-btn" style={at(561, 18, 154, 40)} onClick={() => void exit()}>終了</button>
        <div style={at(16, 64, 698, 478)}>
          <div className="c21-tabs">
            <button type="button" className={tab === 'aki' ? 'on' : ''} onClick={() => setTab('aki')}>空室</button>
            <button type="button" className={tab === 'kok' ? 'on' : ''} onClick={() => setTab('kok')}>顧客</button>
          </div>
          <div className="c21-page">
            {/* タブを替えても中身は残す（現行の TabPage と同じ） */}
            <div style={{ display: tab === 'aki' ? 'block' : 'none' }}><Akisitu show={show} run={run} /></div>
            <div style={{ display: tab === 'kok' ? 'block' : 'none' }}><Kokyaku show={show} run={run} /></div>
          </div>
        </div>
      </Win>
    </div>
  )
}

// ───────── 空室タブ ─────────
function Akisitu({ show, run }: { show: Show; run: Run }) {
  const [cells, setCells] = useState<AkiCell[]>(EMPTY_AKI)
  const refs = useRef<Record<string, HTMLInputElement | null>>({})

  /** 現行 Reload_Sub（web_akisuu を日付順に 8 日分。無い行は空にして入力できなくする） */
  const load = useCallback(async () => {
    const r = await run(() => apiGet<{ rows: AkiRow[] }>('/no021/akisuu'))
    if (r) setCells(toCells(r.rows))
    return r !== undefined
  }, [run])

  useEffect(() => { void load() }, [load])

  const set = (i: number, k: 'a' | 'p' | 'n', v: string) => setCells((c) => c.map((x, j) => (j === i ? { ...x, [k]: v } : x)))
  /** ＋／－（数字のときだけ。－は 0 より下にしない） */
  const step = (i: number, k: 'a' | 'p' | 'n', d: number) => {
    const v = cells[i][k]
    if (!isCount(v)) return
    const n = parseInt(v, 10)
    if (d < 0 && !(n > 0)) return
    set(i, k, String(n + d))
  }

  const reload = async () => {
    if (!(await show('空室の情報を再読込みしますか？', '空室読込', true))) return
    await load()
    await show('空室の再読込みを完了しました。', '空室再読込完了')
  }

  const update = async () => {
    if (!(await show('空室の情報を更新しますか？', '空室更新', true))) return
    const names: [k: 'a' | 'p' | 'n', jikan: string][] = [['a', '午前9:00～12:30'], ['p', '午後13:00～17:00'], ['n', '午後18:00～22:00']]
    for (let i = 0; i < cells.length && cells[i].date !== ''; i++) {
      for (const [k, jikan] of names) {
        const v = cells[i][k]
        if (!(v === '' || isCount(v))) {
          refs.current[`${k}${i}`]?.focus()
          await show(`${cells[i].date}の${jikan}の時間帯の空数は数値で入力してください。`, '空室入力エラー')
          refs.current[`${k}${i}`]?.focus()
          return
        }
      }
    }
    // 空欄は 0 にして入れる（現行は画面の欄も 0 にしていた）
    const filled = cells.map((c) => (c.date === '' ? c : { ...c, a: c.a === '' ? '0' : c.a, p: c.p === '' ? '0' : c.p, n: c.n === '' ? '0' : c.n }))
    setCells(filled)
    const rows = filled.filter((c) => c.date !== '').map((c) => ({ taiymd: c.ymd, acnt: c.a, pcnt: c.p, ncnt: c.n }))
    const r = await run(() => apiPost('/no021/akisuu', { rows }))
    if (r !== undefined) await show('空室の更新を完了しました。', '空室更新完了')
  }

  /** 現在数で更新（現行は確かめずに exe を起動し、10 秒待って読み直す。完了のメッセージは無い） */
  const genzai = async () => {
    await run(() => apiPost('/no021/genzai'))
    await load()
  }

  const head = ['施設利用日', '午前　9:00～12:30', '午後　13:00～17:00', '午後　18:00～22:00']
  return (
    <div style={{ position: 'relative', width: 690, height: 452 }}>
      <button type="button" className="c21-btn" style={at(6, 6, 62, 44)} onClick={() => void reload()}>再読込</button>
      <button type="button" className="c21-btn" style={at(440, 6, 103, 44)} onClick={() => void genzai()}>現在数で更新</button>
      <button type="button" className="c21-btn" style={at(581, 6, 103, 44)} onClick={() => void update()}>空室更新</button>
      <table className="c21-aki" style={at(6, 56, 678, 390)}>
        <tbody>
          <tr style={{ height: '12%' }}>{head.map((h) => <td key={h} className="hd">{h}</td>)}</tr>
          {cells.map((c, i) => (
            <tr key={i} style={{ height: '11%' }}>
              <td className="hd">{c.date}</td>
              {(['a', 'p', 'n'] as const).map((k) => (
                <td key={k}>
                  <div className="c21-cnt">
                    <button type="button" className="c21-btn" onClick={() => step(i, k, -1)}>-</button>
                    <input ref={(el) => { refs.current[`${k}${i}`] = el }} value={c[k]} disabled={c.date === ''}
                      onChange={(e) => set(i, k, e.target.value)} />
                    <button type="button" className="c21-btn" onClick={() => step(i, k, 1)}>＋</button>
                  </div>
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

// ───────── 顧客タブ ─────────
function Kokyaku({ show, run }: { show: Show; run: Run }) {
  const [id, setId] = useState('')
  const [kana, setKana] = useState('')
  const [mail, setMail] = useState('')
  const [rows, setRows] = useState<KRow[]>([])
  const editStart = useRef('')

  const search = async () => {
    if (!(await show('顧客情報を検索しますか？', '顧客情報検索', true))) return
    const r = await run(() => apiPost<{ rows: Kokyaku[] }>('/no021/kokyaku/search', { id, kana, mail }))
    if (r) setRows(r.rows.map((v) => ({ v, state: '', err: {} })))
  }

  /** 欄を直し終えたとき（現行 CellValueChanged）。直した欄を確かめ、行を薄い赤（よい）か黄色（間違い）にする */
  const commit = (i: number, col: Col, val: string) => {
    if (val === editStart.current) return
    setRows((rs) => rs.map((r, j) => {
      if (j !== i) return r
      const err = { ...r.err }
      const e = check(col, val)
      if (e) err[col] = e
      else delete err[col]
      // 現行は「最後に直した欄」だけで色を決めていた。Web版は、行のどこかに間違いが残っていれば黄色にする（間違いを書かないように）
      return { ...r, err, state: Object.keys(err).length ? 'yellow' : 'pink' }
    }))
  }

  const update = async () => {
    if (!(await show('顧客の情報を更新しますか？', '顧客更新', true))) return
    const pink = rows.filter((r) => r.state === 'pink').map((r) => r.v)
    if (pink.length) {
      const r = await run(() => apiPost('/no021/kokyaku/update', { rows: pink }))
      if (r === undefined) return
      setRows((rs) => rs.map((x) => (x.state === 'pink' ? { ...x, state: '' } : x)))
    }
    await show('顧客情報の更新を完了しました。', '顧客情報更新完了')
  }

  return (
    <div style={{ position: 'relative', width: 690, height: 452 }}>
      <label style={at(6, 12, 25, 16, { textAlign: 'center' })}>ID</label>
      <input className="c21-big" style={at(33, 8, 95, 23)} value={id} onChange={(e) => setId(e.target.value)} />
      <label style={at(134, 12, 110, 16)}>顧客名称（カナ）</label>
      <input className="c21-big" style={at(246, 8, 267, 23)} value={kana} onChange={(e) => setKana(e.target.value)} />
      <label style={at(6, 41, 90, 16)}>メールアドレス</label>
      <input className="c21-big" style={at(97, 37, 416, 23)} value={mail} onChange={(e) => setMail(e.target.value)} />
      <button type="button" className="c21-btn" style={at(521, 8, 64, 52)} onClick={() => void search()}>検索</button>
      <button type="button" className="c21-btn" style={at(620, 8, 64, 52)} onClick={() => void update()}>顧客<br />更新</button>
      <div className="c21-grid" style={at(10, 71, 674, 375)}>
        <table>
          <thead>
            <tr><th className="rh" />{COLS.map((c) => <th key={c.key}>{c.text}</th>)}</tr>
          </thead>
          <tbody>
            {rows.map((r, i) => (
              <tr key={r.v.kokcd + '-' + i} className={r.state}>
                <th className="rh" />
                {COLS.map((c) => (
                  <td key={c.key} className={c.key === 'kokcd' ? 'ro' : ''} title={r.err[c.key] ?? undefined}>
                    {r.err[c.key] && <span className="c21-err">!</span>}
                    {c.key === 'kokcd' ? (
                      <span>{r.v.kokcd}</span>
                    ) : (
                      <input value={r.v[c.key]} maxLength={c.max}
                        onFocus={(e) => { editStart.current = e.target.value }}
                        onChange={(e) => { const v = e.target.value; setRows((rs) => rs.map((x, j) => (j === i ? { ...x, v: { ...x.v, [c.key]: v } } : x))) }}
                        onBlur={(e) => commit(i, c.key, e.target.value)}
                        onKeyDown={(e) => { if (e.key === 'Enter') (e.target as HTMLInputElement).blur() }} />
                    )}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}

// 現行の Windows の画面に似せた見た目（MS UI Gothic 9pt・灰色の地・枠）
const CSS = `
.c21 { font-family: "MS UI Gothic", "Meiryo UI", sans-serif; font-size: 12px; color: #000; min-height: 100vh; background: #fff; }
.c21 u { text-decoration: underline; }
.c21-center { display: flex; justify-content: center; padding-top: 24px; }
.c21-win { border: 1px solid #7a7a7a; background: #f0f0f0; box-shadow: 0 4px 16px rgba(0,0,0,.25); }
.c21-title { height: 30px; line-height: 30px; padding: 0 10px; background: #fff; border-bottom: 1px solid #e5e5e5; font-family: "Yu Gothic UI", "Meiryo UI", sans-serif; }
.c21-btn { font: inherit; background: #e1e1e1; border: 1px solid #adadad; padding: 0; cursor: pointer; }
.c21-btn:hover { background: #e5f1fb; border-color: #0078d7; }
.c21-btn:disabled { color: #a0a0a0; }
.c21 input { font: inherit; border: 1px solid #7a7a7a; padding: 1px 2px; box-sizing: border-box; background: #fff; }
.c21 input:disabled { background: #f0f0f0; border-color: #ccc; }
.c21-big { font-size: 16px !important; }
.c21-modal { position: fixed; inset: 0; background: rgba(255,255,255,.01); display: flex; align-items: center; justify-content: center; z-index: 100; }
.c21-tabs { height: 22px; display: flex; gap: 0; }
.c21-tabs button { font: inherit; border: 1px solid #adadad; border-bottom: none; background: #f0f0f0; padding: 0 12px; margin-top: 2px; cursor: pointer; }
.c21-tabs button.on { background: #fff; margin-top: 0; position: relative; top: 1px; }
.c21-page { border: 1px solid #adadad; background: #fff; width: 694px; height: 454px; padding: 0; overflow: hidden; }
.c21-aki { border-collapse: collapse; table-layout: fixed; background: transparent; }
.c21-aki td { border: 1px solid #a0a0a0; width: 25%; text-align: center; font-size: 15px; padding: 0; }
.c21-aki td.hd { background: whitesmoke; }
.c21-cnt { position: relative; width: 162px; height: 35px; margin: 0 auto; }
.c21-cnt button { position: absolute; top: 6px; width: 28px; height: 23px; }
.c21-cnt button:first-child { left: 19px; }
.c21-cnt button:last-child { left: 115px; }
.c21-cnt input { position: absolute; left: 53px; top: 6px; width: 56px; height: 23px; text-align: center; font-size: 16px; }
.c21-grid { border: 1px solid #828790; background: #ababab; overflow: auto; }
.c21-grid table { border-collapse: collapse; background: #fff; }
.c21-grid th { background: #f0f0f0; border: 1px solid #c0c0c0; font-weight: normal; padding: 3px 4px; min-width: 100px; white-space: nowrap; text-align: left; }
.c21-grid th.rh { min-width: 0; width: 40px; padding: 0; }
.c21-grid td { border: 1px solid #c0c0c0; padding: 0; position: relative; height: 22px; width: 100px; }
.c21-grid td span { display: block; padding: 0 3px; white-space: nowrap; }
.c21-grid td.ro { background: whitesmoke; }
.c21-grid td input { border: none; width: 100%; min-width: 100px; height: 21px; background: transparent; }
.c21-grid tr.pink td:not(.ro) { background: lightpink; }
.c21-grid tr.yellow td:not(.ro) { background: yellow; }
.c21-err { position: absolute !important; right: 2px; top: 3px; width: 14px; height: 14px; line-height: 14px; padding: 0 !important; border-radius: 50%; background: #e00; color: #fff; text-align: center; font-weight: bold; font-size: 11px; pointer-events: none; }
`
