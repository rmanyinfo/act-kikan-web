// No.110〜124 研修交流センターの申込（ログインが要る）。URL は現行と同じ /reservation/、画面は ?act= で切り替える
// 現行：reservation/index.php → shared/modules/actions/RV0001〜RV0004、reservation/js/reservation.js・reservation_date.js・
//       reservation_confirm.js・reservation_item.js、css/reservation_rwd.css
//   No.110 RV0001 施設選択：年月・部屋（6 か所まで）を選ぶ
//   No.111 RV0002 施設予約のお申込み：部屋ごとの月のカレンダーで、日・区分（午前・午後・夜間）を選ぶ（6 区分まで）
//   No.112 RV0003 ご利用内容詳細設定：区分ごとの来館・本番・退館の時刻、催事名称、詳細設定（備品）、打合せ、ご利用目的、条例、追加メール
//   No.114〜122 RV0003_item 備品入力（No114Rv0003Bihin.tsx・表は No114BihinForms.ts）
//   No.123 RV0004 申込み完了、No.124 RV0004_error 申込みが重なった（古い作りの画面）
// このファイルは「流れ」（どの画面を出すか・API を呼ぶ・入力を持つ・確かめる）だけを持ち、各画面の見た目は画面ごとのファイルにある。
// 現行は画面を進むたびに、それまでの入力を hidden で送り直していた。ここでは画面の中で持ち、読み直したら RV0001 に戻る。
//   RV0002 → RV0001 に戻ると、選んだ日・区分は消える。RV0003 → RV0002 に戻ると、RV0003 の入力と備品は消える（現行のまま）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../../api'
import { useErrorPage } from '../../components/ErrorPage'
import { useJAlert } from '../../components/JAlert'
import { Page } from '../../components/Layout'
import type { NowInfo } from '../../components/NowDate'
import { usePage } from '../../components/usePage'
import { navigate, useLocation } from '../../router'
import { ITEM_FORMS } from './No114BihinForms'
import Rv0001 from './No110Rv0001SisetuSentaku'
import Rv0002 from './No111Rv0002HiKubun'
import Rv0003, { isEmail } from './No112Rv0003Syosai'
import ItemForm from './No114Rv0003Bihin'
import { Rv0004, Rv0004Error } from './No123Rv0004Kanryo'
import { LIMIT, WEEK, bk, isSet, type Apn, type Box, type F3, type Heya, type Init, type Items, type R2, type R3 } from './No110Types'

/** 現行 RV0003_item の「今の日時」：date_format:'%Y年%m月%d日 (%a)　%H:%M'|regex_replace:'/0([0-9])月/':' $1月' */
function nowItem(now: NowInfo) {
  const w = WEEK[now.w]
  return (
    <>
      {`${now.y}年${String(now.m).padStart(2, ' ')}月${String(now.d).padStart(2, '0')}日 (`}
      {now.w === 0 ? <span style={{ color: '#ff0000' }}>{w}</span> : now.w === 6 ? <span style={{ color: '#0000ff' }}>{w}</span> : w}
      {`)　${now.h}:${now.i}`}
    </>
  )
}

function clientNow(): NowInfo {
  const d = new Date()
  return { y: d.getFullYear(), m: d.getMonth() + 1, d: d.getDate(), h: String(d.getHours()).padStart(2, '0'), i: String(d.getMinutes()).padStart(2, '0'), w: d.getDay() }
}

export default function No110Moushikomi() {
  const { query } = useLocation()
  const act = query.get('act') ?? ''
  const { jAlert } = useJAlert()
  const showErrorPage = useErrorPage()

  const [ok, setOk] = useState(false)
  const [init, setInit] = useState<Init | null>(null)
  const [ym, setYm] = useState({ year: 0, month: 0 })
  const [instchk, setInstchk] = useState<string[]>([])
  const [r2, setR2] = useState<R2 | null>(null)
  const [heya, setHeya] = useState<Heya>({})
  const [r3, setR3] = useState<R3 | null>(null)
  const [f3, setF3] = useState<F3 | null>(null)
  const [items, setItems] = useState<Items>({})
  const [itemAt, setItemAt] = useState<{ taiymd: string; cd: string } | null>(null)
  const [busy, setBusy] = useState(false)

  // ログインしていなければトップへ（現行 redirectPage("../")）
  useEffect(() => {
    let alive = true
    apiGet<{ loggedIn: boolean }>('/no102/me')
      .then((r) => {
        if (!alive) return
        if (!r.loggedIn) {
          navigate('/', true)
          return
        }
        setOk(true)
        return apiGet<Init>('/no110/init').then((x) => {
          if (!alive) return
          setInit(x)
          setYm({ year: x.years[0].year, month: x.years[0].months[0] })
        })
      })
      .catch(() => alive && navigate('/', true))
    return () => {
      alive = false
    }
  }, [])

  // 読み直しなどで、その画面の材料が無ければ RV0001 へ
  const view =
    act === 'RV0002' && r2 ? 'RV0002'
      : act === 'RV0003' && r3 && f3 ? 'RV0003'
        : act === 'RV0003_item' && r3 && itemAt ? 'RV0003_item'
          : act === 'RV0004' ? 'RV0004'
            : act === 'RV0004_error' ? 'RV0004_error'
              : 'RV0001'
  useEffect(() => {
    if (act !== '' && view === 'RV0001') navigate('/reservation/', true)
  }, [act, view])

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

  // RV0001 →（RV0003 から戻るときも）RV0002
  const toRv0002 = async (year: number, month: number, cds: string[], keepHeya: boolean) => {
    setBusy(true)
    try {
      const r = await apiPost<R2>('/no111/search', { year, month, instchk: cds })
      setR2(r)
      if (!keepHeya) setHeya({})
      setR3(null)
      setF3(null)
      setItems({})
      navigate('/reservation/?act=RV0002')
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  const toRv0003 = async () => {
    setBusy(true)
    try {
      const body: Record<string, Record<string, Record<string, number>>> = {}
      for (const [d, cds] of Object.entries(heya)) for (const [cd, apns] of Object.entries(cds)) for (const a of apns) ((body[d] ??= {})[cd] ??= {})[a] = 1
      const r = await apiPost<R3>('/no112/init', { heya: body })
      const f: F3 = { comming: {}, start: {}, end: {}, leave: {}, leaveDis: {}, isdsp: {}, ename: {}, isenamedsp: {}, do_not_need: '', action_name: '', do_follow: false, email2: '' }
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
      setR3(r)
      setF3(f)
      setItems({})
      navigate('/reservation/?act=RV0003')
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  const regist = async () => {
    if (!r3 || !f3 || !r2) return
    setBusy(true)
    try {
      const body: Record<string, unknown> = {
        tkn: r3.tkn, sysYear: r2.sysYear, sysMon: r2.sysMon,
        action_name: f3.action_name, do_not_need: f3.do_not_need, email2: f3.email2,
      }
      if (f3.do_follow) body.do_follow = 'on'
      const put = (key: string, b: Box, v: string) => {
        const o = ((body[key] ??= {}) as Record<string, Record<string, Record<string, string>>>)
        ;((o[b.taiymd] ??= {})[b.cd] ??= {})[b.apn] = v
      }
      for (const b of r3.boxes) {
        const k = bk(b)
        put('heya', b, b.apn)
        put('comming', b, f3.comming[k])
        put('start', b, f3.start[k])
        put('end', b, f3.end[k])
        // 現行：使えない（disabled の）退館時間・選ばれていない退館時間は送られない
        if (!f3.leaveDis[k] && f3.leave[k] !== '') put('leave', b, f3.leave[k])
        if (f3.isdsp[k]) put('isdsp', b, 'on')
        put('ename', b, f3.ename[k] ?? '')
        if (f3.isenamedsp[k]) put('isenamedsp', b, 'on')
      }
      for (const [d, cds] of Object.entries(items)) {
        for (const [cd, apns] of Object.entries(cds)) {
          for (const [a, vals] of Object.entries(apns)) {
            for (const [name, v] of Object.entries(vals)) put('reg_' + name, { taiymd: d, cd, apn: a as Apn } as Box, v)
          }
        }
      }
      const r = await apiPost<{ result: 'ok' | 'error' }>('/no123/regist', body)
      if (r.result === 'ok') {
        setR2(null)
        setR3(null)
        setF3(null)
        setItems({})
        setHeya({})
        navigate('/reservation/?act=RV0004', true)
      } else {
        navigate('/reservation/?act=RV0004_error', true)
      }
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  if (view === 'RV0004_error') return <Rv0004Error />
  return (
    <Shell ok={ok && init !== null} title={view === 'RV0004' ? '施設予約完了' : view === 'RV0003' || view === 'RV0003_item' ? '施設予約詳細設定' : view === 'RV0002' ? '予約状況カレンダー' : '施設選択'}>
      {view === 'RV0001' && init && (
        <Rv0001 init={init} ym={ym} setYm={setYm} instchk={instchk} setInstchk={setInstchk} busy={busy}
          onNext={async () => {
            if (instchk.length <= 0) return jAlert('少なくとも１つの施設を選択してください。', 'エラー')
            if (instchk.length > LIMIT) return jAlert('選択できる施設は6箇所までとなります。', 'エラー')
            await toRv0002(ym.year, ym.month, instchk, false)
          }} />
      )}
      {view === 'RV0002' && r2 && (
        <Rv0002 r={r2} heya={heya} setHeya={setHeya} busy={busy}
          onBack={() => {
            setHeya({})
            navigate('/reservation/')
          }}
          onNext={async () => {
            const n = Object.values(heya).reduce((s, x) => s + Object.values(x).reduce((t, a) => t + a.length, 0), 0)
            if (n <= 0) return jAlert('お申込みされる施設・日の時間帯をチェックしてください。', 'エラー')
            if (n > LIMIT) return jAlert('申込みされる施設・日の時間帯のチェックは6箇所までとなります。', 'エラー')
            await toRv0003()
          }} />
      )}
      {view === 'RV0003' && r3 && f3 && (
        <Rv0003 r={r3} f={f3} setF={setF3} items={items} busy={busy}
          onItem={(taiymd, cd) => {
            setItemAt({ taiymd, cd })
            navigate('/reservation/?act=RV0003_item')
          }}
          onBack={() => r2 && void toRv0002(Number(r2.sysYear), Number(r2.sysMon), instchk, true)}
          onSubmit={async () => {
            // 現行 compSubmit：jAlert を続けて出すと最後のものだけが見える。その順に並べ直したもの
            const boxes = r3.boxes.map(bk)
            let last: string | null = null
            for (const k of boxes) if (f3.isdsp[k] && !(f3.ename[k] ?? '')) { last = '利用時間を掲示する場合は、催事名称は必須です。'; break }
            for (const k of boxes) if (f3.isenamedsp[k] && !(f3.ename[k] ?? '')) { last = '部屋看板を掲示する場合は、催事名称は必須です。'; break }
            if (f3.action_name === '') return jAlert('利用目的は選択必須です。', 'エラー')
            if (!f3.do_follow) return jAlert('「浜松市暴力団排除条例を遵守します」にチェックがない場合はお貸出できません。', 'エラー')
            if (f3.do_not_need === '') return jAlert('直前の打合せの必要・不要は必須です。', 'エラー')
            if (r3.boxes.some((b) => !isSet(items, b.taiymd, b.cd))) last = '詳細設定の「設定」ボタンを押して必要情報を入力しください。'
            if (last) return jAlert(last, 'エラー')
            if (f3.email2.length && !isEmail(f3.email2)) return jAlert('追加メールアドレスが正しくありません。', 'エラー')
            await regist()
          }} />
      )}
      {view === 'RV0003_item' && r3 && itemAt && (
        <ItemForm
          key={`${itemAt.taiymd}|${itemAt.cd}`}
          taiymd={itemAt.taiymd}
          cd={itemAt.cd}
          name={r3.boxes.find((b) => b.cd === itemAt.cd)?.name ?? ''}
          apns={heya[itemAt.taiymd]?.[itemAt.cd] ?? []}
          form={ITEM_FORMS[r3.itemDsp[itemAt.cd]]}
          saved={items[itemAt.taiymd]?.[itemAt.cd] ?? {}}
          now={nowItem(clientNow())}
          onDone={(v) => {
            setItems((x) => ({ ...x, [itemAt.taiymd]: { ...(x[itemAt.taiymd] ?? {}), [itemAt.cd]: v } }))
            navigate('/reservation/?act=RV0003')
          }}
        />
      )}
      {view === 'RV0004' && <Rv0004 />}
    </Shell>
  )
}

/** 画面の題名・個別の css（reservation_rwd.css）を合わせ、css を読み終わるまで画面を隠す */
function Shell({ ok, title, children }: { ok: boolean; title: string; children: React.ReactNode }) {
  const ready = usePage({ title, css: ['reservation_rwd.css'] })
  return <Page ready={ready && ok}>{children}</Page>
}

