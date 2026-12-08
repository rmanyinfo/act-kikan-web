// No.103〜108 直前割引予約（31〜35音楽セミナー室。ログインが要る）。URL は現行と同じ /discount/、画面は ?act= で切り替える
// 現行：discount/index.php → shared/modules/actions/DC0001・DC0003、discount/js/discount.js・discount_confirm.js・discount_item.js、
//       css/discount_rwd.css
//   No.103 DC0001 希望日・時間帯選択：空き室数の表で、日・区分（午前・午後・夜間）を選ぶ（3 区分まで）
//   No.104 DC0001_detail ご利用内容詳細設定：区分ごとの来館・利用・退館の時刻、催事名称、ピアノ、詳細設定（備品）、ご利用目的、追加メール
//   No.105 DC0001_item 備品入力（全部の区分を 1 つの画面で）
//   No.107 DC0003 申請完了、No.108 DC0003_error 申込みが重なった（空きが無くなっていた）
//   No.106 DC0002 申請確認は、今の画面の流れからは呼ばれないので作らない
// このファイルは「流れ」（どの画面を出すか・API を呼ぶ・入力を持つ・確かめる）だけを持ち、各画面の見た目は画面ごとのファイルにある。
// 現行は画面を進むたびに、それまでの入力を hidden で送り直していた。ここでは画面の中で持ち、読み直したら DC0001 に戻る。
//   DC0001_detail → DC0001 に戻ると、選んだ日・区分は残り、詳細の入力と備品は消える（現行のまま）
//   DC0001_item → DC0001_detail に戻ると、ご利用目的は先頭（音楽活動）に戻る（現行のまま）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../../api'
import { useErrorPage } from '../../components/ErrorPage'
import { useJAlert } from '../../components/JAlert'
import { Page } from '../../components/Layout'
import type { NowInfo } from '../../components/NowDate'
import { usePage } from '../../components/usePage'
import { navigate, useLocation } from '../../router'
import { isEmail } from '../reservation/No112Rv0003Syosai'
import Dc0001 from './No103Dc0001HiKubun'
import { bk, type F4, type Init, type Item, type R4, type Sel } from './No103Types'
import Dc0001Detail from './No104Dc0001Syosai'
import Dc0001Item from './No105Dc0001Bihin'
import { Dc0003, Dc0003Error, Dc0003Msg } from './No107Dc0003Kanryo'

function clientNow(): NowInfo {
  const d = new Date()
  return { y: d.getFullYear(), m: d.getMonth() + 1, d: d.getDate(), h: String(d.getHours()).padStart(2, '0'), i: String(d.getMinutes()).padStart(2, '0'), w: d.getDay() }
}

type Result = { result: 'ok' | 'error' | 'msg'; emsg: string[]; msg: string }

export default function No103Waribiki() {
  const { query } = useLocation()
  const act = query.get('act') ?? ''
  const { jAlert } = useJAlert()
  const showErrorPage = useErrorPage()

  const [ok, setOk] = useState(false)
  const [init, setInit] = useState<Init | null>(null)
  const [sel, setSel] = useState<Sel>({})
  const [msg, setMsg] = useState('')
  const [r4, setR4] = useState<R4 | null>(null)
  const [f4, setF4] = useState<F4 | null>(null)
  const [items, setItems] = useState<Record<string, Item> | null>(null)
  const [doneMsg, setDoneMsg] = useState('')
  const [busy, setBusy] = useState(false)

  // 読み直しなどで、その画面の材料が無ければ DC0001 へ
  const view =
    act === 'DC0001_detail' && r4 && f4 ? 'DC0001_detail'
      : act === 'DC0001_item' && r4 ? 'DC0001_item'
        : act === 'DC0003' ? 'DC0003'
          : act === 'DC0003_error' ? 'DC0003_error'
            : 'DC0001'
  useEffect(() => {
    if (act !== '' && view === 'DC0001') navigate('/discount/', true)
  }, [act, view])

  // ログインしていなければトップへ（現行 redirectPage("../")）
  useEffect(() => {
    let alive = true
    apiGet<{ loggedIn: boolean }>('/no102/me')
      .then((r) => {
        if (!alive) return
        if (!r.loggedIn) navigate('/', true)
        else setOk(true)
      })
      .catch(() => alive && navigate('/', true))
    return () => {
      alive = false
    }
  }, [])
  // DC0001 を出すたびに空き室数を読み直す（現行は画面を開くたびに読んでいた）
  useEffect(() => {
    if (!ok || view !== 'DC0001') return
    let alive = true
    apiGet<Init>('/no103/init')
      .then((x) => alive && setInit(x))
      .catch(() => alive && navigate('/', true))
    return () => {
      alive = false
    }
  }, [ok, view])

  const fail = async (e: unknown) => {
    if (e instanceof ApiError) {
      if (e.errorPage) {
        showErrorPage(e.errorPage)
        return
      }
      if (e.messages.length) {
        if (e.messages[0].message === 'ログインしてください。') {
          navigate('/', true)
          return
        }
        await jAlert(e.messages[0].message, e.messages[0].title)
        return
      }
    }
    window.alert('通信に失敗しました。')
  }

  const toDetail = async () => {
    if (!init) return
    setBusy(true)
    try {
      const r = await apiPost<R4>('/no104/init', { taiymd: init.rows.map((x) => x.taiymd), sel })
      if (r.msg) {
        // 現行：区分が 1 つも無ければ DC0001 に戻して文言を出す
        setMsg(r.msg)
        return
      }
      const f: F4 = { comming: {}, start: {}, end: {}, leave: {}, leaveDis: {}, isdsp: {}, ename: {}, isenamedsp: {}, piano: {}, action_name: String(r.actions[0]?.key ?? ''), email2: '' }
      for (const b of r.boxes) {
        const o = r.options[b.opt]
        const k = bk(b)
        f.comming[k] = String(o.comming[0]?.[0] ?? '')
        f.start[k] = String(o.start[0]?.[0] ?? '')
        // 現行：終了・退館は区分の終わり（END_TIME_A・P・N）。選択肢に無ければ先頭
        const def = o.end.some((x) => x[0] === b.endDef) ? String(b.endDef) : String(o.end[0]?.[0] ?? '')
        f.end[k] = def
        f.leave[k] = def
        f.leaveDis[k] = false
      }
      setMsg('')
      setR4(r)
      setF4(f)
      setItems(null)
      navigate('/discount/?act=DC0001_detail')
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  const regist = async () => {
    if (!r4 || !f4 || !items || !init) return
    setBusy(true)
    try {
      const body: Record<string, unknown> = { tkn: r4.tkn, taiymd: init.rows.map((x) => x.taiymd), action_name: f4.action_name, email2: f4.email2 }
      // 現行の名前のまま：acnt[日]・comming[日][区分]・reg_target[日][区分] …
      const put = (key: string, ymd: string, apn: string | null, v: string) => {
        const o = (body[key] ??= {}) as Record<string, unknown>
        if (apn === null) o[ymd] = v
        else ((o[ymd] ??= {}) as Record<string, string>)[apn] = v
      }
      for (const [ymd, apns] of Object.entries(sel)) for (const a of apns) put(`${a.toLowerCase()}cnt`, ymd, null, 'on')
      for (const b of r4.boxes) {
        const k = bk(b)
        put('comming', b.taiymd, b.apn, f4.comming[k])
        put('start', b.taiymd, b.apn, f4.start[k])
        put('end', b.taiymd, b.apn, f4.end[k])
        // 現行：使えない（disabled の）退館時間・選ばれていない退館時間は送られない
        if (!f4.leaveDis[k] && f4.leave[k] !== '') put('leave', b.taiymd, b.apn, f4.leave[k])
        if (f4.isdsp[k]) put('isdsp', b.taiymd, b.apn, 'on')
        put('ename', b.taiymd, b.apn, f4.ename[k] ?? '')
        if (f4.isenamedsp[k]) put('isenamedsp', b.taiymd, b.apn, 'on')
        if (f4.piano[k]) put('piano', b.taiymd, b.apn, 'on')
        const it = items[k]
        if (!it) continue
        for (const name of ['target', 'attend', 'fee', 'layout', 'food', 'baggage', 'fcnt', 'cellochaircnt', 'basschaircnt'] as const) put(`reg_${name}`, b.taiymd, b.apn, it[name])
        for (const name of ['isfcnt', 'syn', 'cellochair', 'basschair', 'memochk'] as const) if (it[name]) put(`reg_${name}`, b.taiymd, b.apn, 'on')
        if (it.memochk) put('reg_memo', b.taiymd, b.apn, it.memo)
      }
      const r = await apiPost<Result>('/no107/regist', body)
      if (r.result === 'error') {
        navigate('/discount/?act=DC0003_error', true)
        return
      }
      setSel({})
      setR4(null)
      setF4(null)
      setItems(null)
      setDoneMsg(r.result === 'msg' ? r.msg : '')
      navigate('/discount/?act=DC0003', true)
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  const title = view === 'DC0003' || view === 'DC0003_error' ? '直前割引予約申請完了' : view === 'DC0001' ? '直前割引予約のお申込み' : '直前割引詳細設定'
  return (
    <Shell ok={ok && (view !== 'DC0001' || init !== null)} title={title}>
      {view === 'DC0001' && init && (
        <Dc0001 init={init} sel={sel} setSel={setSel} msg={msg}
          onNext={async () => {
            // 現行 discount.js chkSubmit
            if (!Object.values(sel).some((a) => a.length > 0)) return jAlert('区分の予約がございません。', 'エラー')
            await toDetail()
          }} />
      )}
      {view === 'DC0001_detail' && r4 && f4 && (
        <Dc0001Detail r={r4} f={f4} setF={setF4} done={items !== null} busy={busy}
          onItem={() => navigate('/discount/?act=DC0001_item')}
          onBack={() => {
            setR4(null)
            setF4(null)
            setItems(null)
            navigate('/discount/')
          }}
          onSubmit={async () => {
            // 現行 discount_confirm.js compSubmit：jAlert を続けて出すと最後のものだけが見える。その順に並べ直したもの
            if (items === null) return jAlert('詳細設定の「設定」ボタンを押して必要情報を入力しください。', 'エラー')
            const keys = r4.boxes.map(bk)
            let last: string | null = null
            if (keys.some((k) => f4.isdsp[k] && !(f4.ename[k] ?? ''))) last = '利用時間を掲示する場合は、催事名称は必須です。'
            if (keys.some((k) => f4.isenamedsp[k] && !(f4.ename[k] ?? ''))) last = '部屋看板を掲示する場合は、催事名称は必須です。'
            if (last) return jAlert(last, 'エラー')
            if (f4.email2.length && !isEmail(f4.email2)) return jAlert('追加メールアドレスが正しくありません。', 'エラー')
            await regist()
          }} />
      )}
      {view === 'DC0001_item' && r4 && (
        <Dc0001Item boxes={r4.boxes} saved={items} now={clientNow()}
          onDone={(v) => {
            setItems(v)
            if (f4) setF4({ ...f4, action_name: String(r4.actions[0]?.key ?? '') })
            navigate('/discount/?act=DC0001_detail')
          }} />
      )}
      {view === 'DC0003' && (doneMsg ? <Dc0003Msg msg={doneMsg} /> : <Dc0003 />)}
      {view === 'DC0003_error' && <Dc0003Error />}
    </Shell>
  )
}

/** 画面の題名・個別の css（discount_rwd.css）を合わせ、css を読み終わるまで画面を隠す */
function Shell({ ok, title, children }: { ok: boolean; title: string; children: React.ReactNode }) {
  const ready = usePage({ title, css: ['discount_rwd.css'] })
  return <Page ready={ready && ok}>{children}</Page>
}
