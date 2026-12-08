// No.125〜127 予約状況確認・キャンセル申込（ログインが要る）。URL は現行と同じ /status/、画面は ?act= で切り替える
// 現行：status/index.php → shared/modules/actions/ST0001〜ST0003、status/js/status.js、css/status_rwd.css
//   No.125 ST0001 一覧：キャンセル・停止を選ぶ
//   No.126 ST0002 確認：選んだものと、ご了承いただく事項
//   No.127 ST0003 完了
// このファイルは「流れ」（どの画面を出すか・API を呼ぶ・選んだものを持つ）だけを持ち、各画面の見た目は画面ごとのファイルにある。
// 読み直したら ST0001 に戻る。ST0002 → ST0001 に戻ると、選んだものは残る。ただし予約確定（c）の「キャンセル」は外れる
// （現行 ST0001 は、受付手続中（0）の「キャンセル」とキャンセル手続中（2）の「停止」だけを戻していた）。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../../api'
import { useErrorPage } from '../../components/ErrorPage'
import { useJAlert } from '../../components/JAlert'
import { Page } from '../../components/Layout'
import { usePage } from '../../components/usePage'
import { navigate, useLocation } from '../../router'
import type { ConfirmRow, ListRow, StSel } from './No125Types'
import St0001 from './No125St0001Ichiran'
import St0002 from './No126St0002Kakunin'
import St0003 from './No127St0003Kanryo'

const NONE: StSel = { assign: [], stop: [] }

export default function No125JyokyoKakunin() {
  const { query } = useLocation()
  const act = query.get('act') ?? ''
  const { jAlert } = useJAlert()
  const showErrorPage = useErrorPage()

  const [namej, setNamej] = useState<string | null>(null)
  const [rows, setRows] = useState<ListRow[] | null>(null)
  const [sel, setSel] = useState<StSel>(NONE)
  /** ST0002 から戻ったときに戻す選択（一覧を読んだあとで、ステータスを見て戻す） */
  const [restore, setRestore] = useState<StSel | null>(null)
  /** ST0001 の「申込」が押せるか（一度押せるようになったら、その画面の間は押せるまま） */
  const [enabled1, setEnabled1] = useState(false)
  const [conf, setConf] = useState<{ rows: ConfirmRow[]; tkn: string } | null>(null)
  const [agree, setAgree] = useState(false)
  const [enabled2, setEnabled2] = useState(false)
  const [busy, setBusy] = useState(false)

  const view = act === 'ST0002' && conf ? 'ST0002' : act === 'ST0003' ? 'ST0003' : 'ST0001'
  useEffect(() => {
    if (act !== '' && view === 'ST0001') navigate('/status/', true)
  }, [act, view])

  // ログインしていなければトップへ（現行 redirectPage("../")）
  useEffect(() => {
    let alive = true
    apiGet<{ loggedIn: boolean; namej?: string }>('/no102/me')
      .then((r) => {
        if (!alive) return
        if (!r.loggedIn) navigate('/', true)
        else setNamej(r.namej ?? '')
      })
      .catch(() => alive && navigate('/', true))
    return () => {
      alive = false
    }
  }, [])
  // ST0001 を出すたびに一覧を読み直す
  // 読み終わるまでは一覧を出さない（現行は画面ごと読み直すので、読む前の一覧は押せない）。
  // 前の一覧を出したままにすると、ST0003 から戻ってすぐ「キャンセル」を押したあとに読み終わり、
  // 選んだものが消えて「申込」が押せなくなっていた（12/8 直し）
  useEffect(() => {
    if (namej === null || view !== 'ST0001') return
    setRows(null)
    let alive = true
    apiGet<{ rows: ListRow[] }>('/no125/list')
      .then((r) => {
        if (!alive) return
        setRows(r.rows)
        const st = new Map(r.rows.map((x) => [x.key, x.status]))
        const back = restore ?? NONE
        const s: StSel = {
          assign: back.assign.filter((k) => st.get(k) === '0'),
          stop: back.stop.filter((k) => st.get(k) === '2'),
        }
        setSel(s)
        setEnabled1(s.assign.length + s.stop.length > 0)
        setRestore(null)
      })
      .catch(() => alive && navigate('/', true))
    return () => {
      alive = false
    }
    // restore は戻るときにだけ入れ、読んだら消す
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [namej, view])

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

  const toSt0002 = async () => {
    // 現行 status.js chkSubmit
    if (sel.assign.length + sel.stop.length === 0) return jAlert('少なくとも一つは選択してください。。', 'エラー')
    setBusy(true)
    try {
      const r = await apiPost<{ rows: ConfirmRow[]; tkn: string }>('/no126/init', sel)
      setConf(r)
      setAgree(false)
      setEnabled2(false)
      navigate('/status/?act=ST0002')
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  const regist = async () => {
    if (!conf) return
    setBusy(true)
    try {
      await apiPost<{ result: string }>('/no127/regist', { tkn: conf.tkn, ...sel })
      setConf(null)
      setSel(NONE)
      navigate('/status/?act=ST0003', true)
    } catch (e) {
      await fail(e)
    } finally {
      setBusy(false)
    }
  }

  const title = view === 'ST0003' ? 'キャンセル受付完了/キャンセル受付取消完了' : '予約状況確認・キャンセル申込'
  return (
    <Shell ok={namej !== null && (view !== 'ST0001' || rows !== null)} title={title}>
      {view === 'ST0001' && rows && (
        <St0001 namej={namej ?? ''} rows={rows} sel={sel} enabled={enabled1} onNext={toSt0002}
          setSel={(s) => {
            setSel(s)
            if (s.assign.length + s.stop.length > 0) setEnabled1(true)
          }} />
      )}
      {view === 'ST0002' && conf && (
        <St0002 namej={namej ?? ''} rows={conf.rows} agree={agree} enabled={enabled2} busy={busy} onNext={regist}
          setAgree={(v) => {
            setAgree(v)
            if (v) setEnabled2(true)
          }}
          onBack={() => {
            setRestore(sel)
            setConf(null)
            navigate('/status/')
          }} />
      )}
      {view === 'ST0003' && <St0003 />}
    </Shell>
  )
}

/** 画面の題名・個別の css（status_rwd.css）を合わせ、css を読み終わるまで画面を隠す */
function Shell({ ok, title, children }: { ok: boolean; title: string; children: React.ReactNode }) {
  const ready = usePage({ title, css: ['status_rwd.css'] })
  return <Page ready={ready && ok}>{children}</Page>
}
