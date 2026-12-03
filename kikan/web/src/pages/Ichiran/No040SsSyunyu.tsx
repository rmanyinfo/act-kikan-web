// No.40 サポートサービス収入確定・支払（現行 基幹システム/Act.SS.SyunyuStart の FormSSSyunyuStart）
//
// 現行のまま再現したもの：
//   ・処理状況：最新収入確定月・確定未処理（最新収入確定月までの処理前の月）・確定取消中の月
//   ・開いたとき・クリアのあと（ClearAll）：状態は全部チェック、対象月は「最新収入確定月の次」の月（クリアボタンは対象月を空にする）
//   ・対象を表示：予約別・提携企業別を読む（どちらかが 0 件なら「該当データがありません。」でクリア）。
//     確定済でない行は薄い黄色、状態の欄は 確定済＝黄緑・確定取消＝黄色。未確定があれば「収入確定されていない予約があります。」
//   ・対象月を変えると一覧は空になる（下の合計はそのまま）
//   ・収入チェック表：出力のあと表示中の予約を処理中にする（出力様式でキャンセルしても処理中にする＝現行どおり）
//   ・収入確定する・確定取消する・収入日計表（利用者別・業者別を続けて出す）
//   ・提携企業別の未払金支払：提携企業を選ぶとその行を緑にして支払金額（預り金の合計）。支払日のある行があれば支払取消だけ押せる
// 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no040.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = '収入確定'
const API = '/ichiran/no040'
const layout = layoutJson as DLayout

interface YRow {
  状態: string
  予約番号: string
  利用終了日: string
  顧客名: string
  サポートサービス料: number
  預り金: number
  手数料: number
  kakflg: number
  ynendo: number
  yrenbn: number
}
type TRow = YRow & { 提携企業名: string; 支払日: string; tkigyo_cd: string }
interface Status {
  saisin: string
  mishori: string[]
  torikesi: string[]
}
interface Opt {
  value: string
  label: string
}
interface Kak {
  k0: boolean
  k1: boolean
  k2: boolean
  k3: boolean
}
interface Dlg {
  message: string
  resolve: (ok: boolean) => void
}

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const comma = (n: number) => n.toLocaleString('ja-JP')
/** yyyymm → yyyy年MM月 */
const nenGetu = (m: string) => `${m.slice(0, 4)}年${m.slice(4, 6)}月`
const ALL: Kak = { k0: true, k1: true, k2: true, k3: true }

/** 一覧の見えている列（現行 CreateDataTableColumns の幅。金額は右寄せ・#,##0。見出しの「預り金」は「預り金（提携企業支払い分)」） */
const YCOLS: { key: string; w: number; money?: boolean; head?: string }[] = [
  { key: '状態', w: 100 }, { key: '予約番号', w: 100 }, { key: '利用終了日', w: 100 }, { key: '顧客名', w: 250 },
  { key: 'サポートサービス料', w: 150, money: true }, { key: '預り金', w: 230, money: true, head: '預り金（提携企業支払い分)' }, { key: '手数料', w: 150, money: true },
]
const TCOLS: { key: string; w: number; money?: boolean; head?: string }[] = [
  { key: '状態', w: 100 }, { key: '予約番号', w: 100 }, { key: '利用終了日', w: 100 }, { key: '提携企業名', w: 250 }, { key: '顧客名', w: 250 },
  { key: 'サポートサービス料', w: 150, money: true }, { key: '預り金', w: 230, money: true, head: '預り金（提携企業支払い分)' }, { key: '手数料', w: 150, money: true },
  { key: '支払日', w: 100 },
]

/** 合計（件数・サービス料・預り金・手数料） */
const sums = (rows: YRow[]) => ({
  kensu: rows.length,
  serv: rows.reduce((a, r) => a + r.サポートサービス料, 0),
  azu: rows.reduce((a, r) => a + r.預り金, 0),
  tesu: rows.reduce((a, r) => a + r.手数料, 0),
})

export default function No040SsSyunyu({ onClose }: { onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const [dlg, setDlg] = useState<Dlg | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string) => setMessages((m) => [...m, { title: TITLE, message }])
  const askP = (message: string) => new Promise<boolean>((resolve) => setDlg({ message, resolve }))

  const [months, setMonths] = useState<string[]>([])
  const [kouza, setKouza] = useState<Opt[]>([])
  const [status, setStatus] = useState<Status | null>(null)
  const [ym, setYm] = useState('')
  const [kak, setKak] = useState<Kak>(ALL)
  const [yrows, setYrows] = useState<YRow[]>([])
  const [trows, setTrows] = useState<TRow[]>([])
  // 下の合計（現行は表示のときに書き、対象月を変えても消えない。クリアで空）
  const [ysum, setYsum] = useState<ReturnType<typeof sums> | null>(null)
  const [tsum, setTsum] = useState<ReturnType<typeof sums> | null>(null)
  // 現行：起動時は 収入チェック表・収入確定する・収入日計表・確定取消する・支払・支払取消 は押せない
  const [canMain, setCanMain] = useState(false)
  const [canPay, setCanPay] = useState(false)
  const [canPayCancel, setCanPayCancel] = useState(false)
  // 提携企業のコンボ（先頭は空）・選んだ提携企業・口座・支払金額・支払日
  const [teikei, setTeikei] = useState<Opt[]>([])
  const [tki, setTki] = useState('')
  const [koza, setKoza] = useState('')
  const [payGk, setPayGk] = useState('')
  const [payDate, setPayDate] = useState(todayIso())
  // 最後に「対象を表示」した条件（確定・取消・支払はこの条件で表示した行が対象）
  const [lastQ, setLastQ] = useState<{ ym: string; kak: Kak } | null>(null)
  const [outFor, setOutFor] = useState<'check' | 'riyou' | 'gyou' | null>(null)
  // クリアで予約別のタブに戻す（DesignerForm を作り直す）
  const [formKey, setFormKey] = useState(0)

  const q = (c: { ym: string; kak: Kak }) => ({
    ym: c.ym, k0: c.kak.k0 ? '1' : '0', k1: c.kak.k1 ? '1' : '0', k2: c.kak.k2 ? '1' : '0', k3: c.kak.k3 ? '1' : '0',
  })

  /** 現行 ClearAll（ボタン・一覧・合計を初めに戻し、処理状況を読み直して、対象月は最新収入確定月の次の月） */
  const clearAll = async (list = months) => {
    setCanMain(false)
    setCanPay(false)
    setCanPayCancel(false)
    setYrows([])
    setTrows([])
    setKak(ALL)
    setTeikei([])
    setTki('')
    setYsum(null)
    setTsum(null)
    setPayGk('')
    const st = await apiGet<Status>(`${API}/status`)
    setStatus(st)
    if (st.saisin !== '') {
      const i = list.indexOf(st.saisin)
      // 現行：SelectedIndex = i + 1（最後の月なら選べず空）
      if (i >= 0) setYm(list[i + 1] ?? '')
    }
  }

  useEffect(() => {
    document.title = 'サポートサービス料 収入確定'
    apiGet<{ months: string[]; kouza: Opt[]; status: Status }>(`${API}/init`)
      .then((r) => {
        setMonths(r.months)
        setKouza(r.kouza)
        setKoza(r.kouza[0]?.value ?? '')
        return clearAll(r.months)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 grid_data_hyouji（一覧・合計・提携企業のコンボ。支払のところは初めに戻す）。false は 0 件 */
  const hyouji = async (c: { ym: string; kak: Kak }) => {
    const r = await apiGet<{ ok: boolean; yoyaku: YRow[]; teikei: TRow[]; messages: Message[] }>(`${API}/list?${new URLSearchParams(q(c)).toString()}`)
    setYrows(r.yoyaku)
    setTrows(r.teikei)
    if (!r.ok) return false
    setYsum(sums(r.yoyaku))
    setTsum(sums(r.teikei))
    // 現行：提携企業名が同じものは 1 つだけ（FindStringExact は大文字・小文字を区別しない）
    const opts: Opt[] = [{ value: '', label: '' }]
    for (const t of r.teikei) {
      if (!opts.some((o) => o.label.toLowerCase() === t.提携企業名.toLowerCase())) opts.push({ value: t.tkigyo_cd, label: t.提携企業名 })
    }
    setTeikei(opts)
    setTki('')
    setKoza(kouza[0]?.value ?? '')
    setPayGk('')
    setPayDate(todayIso())
    setCanPay(false)
    setCanPayCancel(false)
    setMessages((m) => [...m, ...r.messages])
    return true
  }

  /** 確定・取消・支払のあと（現行 grid_data_hyouji(1) → Init_Shorijoukyou。今の対象月・チェックで読む） */
  const reread = async () => {
    try {
      await hyouji({ ym, kak })
      setStatus(await apiGet<Status>(`${API}/status`))
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 Btn_hyouji_Click */
  const display = async () => {
    if (!kak.k0 && !kak.k1 && !kak.k2 && !kak.k3) return say('処理対象を選択してください。')
    if (ym === '') return say('処理対象月を選択してください。')
    const c = { ym, kak }
    setLastQ(c)
    try {
      if (await hyouji(c)) {
        setCanMain(true)
      } else {
        say('該当データがありません。')
        await clearAll()
      }
    } catch (e) {
      fail(e)
    }
  }

  const body = () => ({ ...q(lastQ ?? { ym, kak }), nos: yrows.map((r) => r.予約番号) })
  const shoriYM = () => `${ym.slice(0, 4)}年${ym.slice(4, 6)}月分`

  /** 現行 Btn_check_hyou_Click（OutputCheck → 処理中に → メッセージ → 読み直し） */
  const outCheck = async (mode: OutputMode | null) => {
    const b = { ym, rows: yrows }
    try {
      if (mode === null) {
        const r = await apiSend<{ messages: Message[] }>('POST', `${API}/check`, { ...b, format: 'none' })
        setMessages((m) => [...m, ...r.messages])
      } else {
        if (mode === 'excel') await downloadFile(`${API}/check`, { ...b, format: 'xlsx' }, `チェック表${ym}.xlsx`)
        else await openPrintPreview(`${API}/check`, { ...b, format: 'html' }, true)
        say('収入確定状態を更新しました。')
      }
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 Btn_nikkei_hyou_Click：利用者別 → 業者別（どちらも出力様式を聞く。キャンセルしても次を聞く） */
  const outNikkei = async (sheet: 'riyou' | 'gyou', mode: OutputMode | null) => {
    try {
      if (mode !== null) {
        const b = { ym, rows: sheet === 'riyou' ? yrows : trows, sheet }
        const name = `${sheet === 'riyou' ? '収入日計表（利用者別）' : '収入日計表（業者別）'}${ym}.xlsx`
        if (mode === 'excel') await downloadFile(`${API}/nikkei`, { ...b, format: 'xlsx' }, name)
        else await openPrintPreview(`${API}/nikkei`, { ...b, format: 'html' }, true)
      }
    } catch (e) {
      fail(e)
    }
    if (sheet === 'riyou') setOutFor('gyou')
  }

  /** 現行 btnKakutei_Click */
  const kakutei = async () => {
    if (yrows.length === 0) return say('対象データがありません')
    if (!(await askP(`${shoriYM()}　確定処理を実行します`))) return
    if (!yrows.some((r) => [0, 1, 3].includes(r.kakflg))) return say('確定対象データがありません。')
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/kakutei`, body())
      setMessages((m) => [...m, ...r.messages])
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 Btn_torikesi_Click */
  const torikesi = async () => {
    if (yrows.length === 0) return say('対象データがありません')
    if (!(await askP(`${shoriYM()}　確定済データの取消を実行します`))) return
    if (!yrows.some((r) => r.kakflg === 2)) return say('確定取消対象データがありません。')
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/torikesi`, body())
      setMessages((m) => [...m, ...r.messages])
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  const tkiName = () => teikei.find((o) => o.value === tki)?.label ?? ''

  /** 現行 Cmb_teikei_SelectionChangeCommitted */
  const selectTeikei = (v: string) => {
    setTki(v)
    if (v === '') {
      setPayGk('')
      return
    }
    const mine = trows.filter((r) => r.tkigyo_cd === v)
    setPayGk(comma(mine.reduce((a, r) => a + r.預り金, 0)))
    const paid = mine.some((r) => r.支払日 !== '')
    setCanPayCancel(paid)
    setCanPay(!paid)
  }

  /** 現行 Btn_siharai_Click */
  const siharai = async () => {
    if (tki === '') return
    const name = tkiName()
    if (!(await askP(`${name}　支払処理を実行します`))) return
    if (!trows.some((r) => r.tkigyo_cd === tki)) return say('支払対象データがありません。')
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/siharai`, {
        ...q(lastQ ?? { ym, kak }), nos: trows.map((x) => x.予約番号), tkigyo: tki, name, date: Number(payDate.replace(/-/g, '')), koza: Number(koza),
      })
      setMessages((m) => [...m, ...r.messages])
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 Btn_siharai_torikesi_Click */
  const siharaiTorikesi = async () => {
    if (tki === '') return
    if (!(await askP(`${tkiName()}　支払取消を実行します`))) return
    if (!trows.some((r) => r.tkigyo_cd === tki)) return say('支払取消対象データがありません。')
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/siharaiTorikesi`, { ...q(lastQ ?? { ym, kak }), nos: trows.map((x) => x.予約番号), tkigyo: tki })
      setMessages((m) => [...m, ...r.messages])
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  const disabled = (n: string) => {
    switch (n) {
      case 'Btn_check_hyou':
      case 'Btn_kakutei':
      case 'Btn_nikkei_hyou':
      case 'Btn_torikesi':
        return !canMain
      case 'Btn_siharai':
        return !canPay
      case 'Btn_siharai_torikesi':
        return !canPayCancel
    }
    return false
  }

  const ro = (v: string, align: 'left' | 'right' | 'center' = 'right'): FieldBind => ({ value: v, readOnly: true, align })
  const CHK: Record<string, keyof Kak> = { Chk_shorimae: 'k0', Chk_shorityu: 'k1', Chk_kakusumi: 'k2', Chk_torikesi: 'k3' }
  const field = (c: DCtl): FieldBind | undefined => {
    if (CHK[c.n]) {
      const k = CHK[c.n]
      return { checked: kak[k], onCheck: (v) => setKak((x) => ({ ...x, [k]: v })) }
    }
    const tot = /^(件数|サービス料合計|預り金合計|手数料合計)(_t)?$/.exec(c.n)
    if (tot) {
      const s = tot[2] ? tsum : ysum
      const v = s === null ? '' : comma(tot[1] === '件数' ? s.kensu : tot[1] === 'サービス料合計' ? s.serv : tot[1] === '預り金合計' ? s.azu : s.tesu)
      // 予約別は中央、提携企業別は右寄せ（現行 Designer。CreateDataTableColumns で右寄せにしている）
      return ro(v, 'right')
    }
    switch (c.n) {
      case 'Txt_saisin_kakutei_ym':
        return ro(status && status.saisin ? nenGetu(status.saisin) : '')
      case 'txt_kakutei_mishori':
        // 現行：年月の後ろの改行を全部消してつなげる（幅で折り返して見える）
        return ro((status?.mishori ?? []).map(nenGetu).join(''), 'left')
      case 'txt_kakutei_torikesi':
        return ro((status?.torikesi ?? []).map(nenGetu).join(''), 'left')
      case 'Cmb_taishou_ym':
        return {
          value: ym,
          items: months.map((m) => ({ value: m, label: m })),
          onChange: (v) => {
            // 現行 Cmb_taishou_ym_SelectedIndexChanged：一覧を空にする
            setYm(v)
            setYrows([])
            setTrows([])
          },
        }
      case 'Cmb_teikei':
        return { value: tki, items: teikei, noBlank: true, onChange: selectTeikei }
      case 'Cmb_kouza':
        return { value: koza, items: kouza, noBlank: true, onChange: setKoza }
      case '支払金額':
        return ro(payGk)
      case 'Date_siharaibi':
        return { value: payDate, onChange: (v) => v && setPayDate(v) }
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'Btn_close':
        return onClose()
      case 'Btn_hyouji':
        return void display()
      case 'Btn_check_hyou':
        return setOutFor('check')
      case 'Btn_kakutei':
        return void kakutei()
      case 'Btn_torikesi':
        return void torikesi()
      case 'Btn_nikkei_hyou':
        if (!yrows.some((r) => r.kakflg === 2)) return say('確定データがありません。')
        return setOutFor('riyou')
      case 'Btn_siharai':
        return void siharai()
      case 'Btn_siharai_torikesi':
        return void siharaiTorikesi()
      case 'Btn_clear':
        // 現行 Btn_clear_Click：ClearAll のあと対象月を空にし、予約別のタブにする
        clearAll()
          .then(() => setYm(''))
          .catch(fail)
        setFormKey((k) => k + 1)
        return
    }
  }

  const td = (align: 'left' | 'right', extra: object = {}) => ({
    textAlign: align, whiteSpace: 'nowrap' as const, overflow: 'hidden', textOverflow: 'ellipsis', height: 22, ...extra,
  })
  const stBack = (k: number) => (k === 2 ? 'greenyellow' : k === 3 ? 'yellow' : 'lightyellow')
  const grid = <R extends YRow>(cols: typeof YCOLS, rows: R[], back: (r: R) => string | undefined) => (
    <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto', background: '#ABABAB' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {cols.map((c) => (
              <th key={c.key} style={{ width: c.w, cursor: 'default' }}>
                {c.head ?? c.key}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => {
            const b = back(r)
            return (
              <tr key={i}>
                {cols.map((c) => {
                  const v = (r as unknown as Record<string, string | number>)[c.key]
                  return (
                    <td key={c.key} style={td(c.money ? 'right' : 'left', { background: c.key === '状態' ? stBack(r.kakflg) : b })}>
                      {c.money ? comma(Number(v)) : String(v ?? '')}
                    </td>
                  )
                })}
              </tr>
            )
          })}
        </tbody>
      </table>
    </div>
  )

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        key={formKey}
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        render={{
          // 現行：確定済でない行は薄い黄色
          dgv_yoyaku: grid(YCOLS, yrows, (r) => (r.kakflg !== 2 ? 'lightyellow' : 'white')),
          // 現行：選んだ提携企業の行は緑（MediumSpringGreen）、ほかは確定済でない行が薄い黄色
          dgv_teikei: grid(TCOLS, trows, (r) => (tki !== '' && r.tkigyo_cd === tki ? 'mediumspringgreen' : r.kakflg !== 2 ? 'lightyellow' : 'white')),
        }}
      />
      <OutputSelectDialog
        show={outFor !== null}
        onClose={(mode) => {
          const f = outFor
          setOutFor(null)
          if (f === 'check') void outCheck(mode)
          else if (f === 'riyou' || f === 'gyou') void outNikkei(f, mode)
        }}
      />
      {dlg && (
        <ConfirmDialog
          title={TITLE}
          message={dlg.message}
          onClose={(ok) => {
            setDlg(null)
            dlg.resolve(ok)
          }}
        />
      )}
      <MessageDialog messages={dlg ? [] : messages} onClose={setMessages} />
    </div>
  )
}
