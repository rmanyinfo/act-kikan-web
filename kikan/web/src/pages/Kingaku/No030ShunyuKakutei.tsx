// No.30 収入確定（現行 Act.Kakutei.ShunyuKakutei の FormShunyuKakutei）
//
// 現行のまま再現したもの：
//   ・処理状況（上）：最新収入確定済日・確定未処理（それより前の未確定の利用終了日）・確定取消中の利用終了日。開いたときの利用終了日は最新収入確定済日
//   ・対象を表示：状態（処理前・処理中・確定取消・確定済）と利用終了日で読む。「未処理と処理中データが混在しています」の確かめ
//     精算請求なし・使用料差額≠0・預り金残高≠0・入金済で未確定・サポートサービス預り金の補正が要る行は薄い赤、それぞれの警告
//   ・内訳情報：公益・収益・軽減負担・合計・財団の件数と金額（現行 SumCalc）
//   ・収入チェック表：表示中の行を出し、処理中にする（出力様式でキャンセルしても処理中にする＝現行どおり）
//   ・収入確定する：表示した利用終了日の分をまとめて確定（未精算が混ざっていてもエラーを出したうえで確定はする＝現行どおり）
//   ・確定取消する：表示中の確定済の行を確定取消に
//   ・収入日計表：表示中の行がすべて確定済のときだけ押せる。帳票のあと CSV（現行は ini のフォルダに保存。Web版はダウンロード）
// 2026-12-04 古屋さん依頼「お金：No.30 収入確定」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no030.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import { useEnterNext } from '../../lib/useEnterNext'

const TITLE = '収入確定'
const API = '/kingaku/no030'
const layout = layoutJson as DLayout

type Row = Record<string, string | number | boolean | null> & { 予約番号: string; 状態: string }
interface Status {
  nkymd: number
  mikakutei: number[]
  torikesi: number[]
}
interface ListRes {
  rows: Row[]
  pink: number[]
  ok: boolean
  messages: Message[]
}
interface Q {
  kak0: boolean
  kak1: boolean
  kak2: boolean
  kak3: boolean
  date: number
}

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const isoToYmd = (s: string) => Number(s.replace(/-/g, '')) || 0
const ymdToIso = (n: number) => {
  const s = String(n).padStart(8, '0')
  return `${s.slice(0, 4)}-${s.slice(4, 6)}-${s.slice(6, 8)}`
}
/** yyyymmdd → yyyy年MM月dd日 */
const nenGappi = (n: number) => {
  const s = String(n).padStart(8, '0')
  return `${s.slice(0, 4)}年${s.slice(4, 6)}月${s.slice(6, 8)}日`
}
const comma = (v: unknown) => (v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString('ja-JP'))
const num = (v: unknown) => Number(v) || 0

/** 一覧の見えている列（現行 CreateDataTableColumns の幅・右寄せ・#,##0） */
const COLS: { key: string; w: number; money?: boolean }[] = [
  { key: '状態', w: 85 }, { key: '顧客種別', w: 110 }, { key: '予約番号', w: 90 }, { key: '利用終了日', w: 120 }, { key: '請求種類', w: 100 },
  { key: '顧客コード', w: 100 }, { key: '顧客名', w: 400 }, { key: '利益', w: 60 },
  { key: '請求済使用料', w: 120, money: true }, { key: '施設使用料', w: 120, money: true }, { key: '雑収入', w: 80, money: true },
  { key: '使用料合計', w: 120, money: true }, { key: '前受金', w: 110, money: true }, { key: '未収金', w: 110, money: true },
  { key: '使用料差額', w: 120, money: true },
]

interface Dlg {
  message: string
  title: string
  resolve: (ok: boolean) => void
}

/** 現行 nikkeiMisyoriCheck：表示中の行がすべて確定済（0 行のときも true） */
const allKakutei = (rows: Row[]) => rows.every((r) => r.状態 === '確定済')

/** yyyymmdd → yyyy-mm-dd（正しくなければ空） */
const isoOfYmd = (v?: string) => (v && /^\d{8}$/.test(v) ? `${v.slice(0, 4)}-${v.slice(4, 6)}-${v.slice(6, 8)}` : '')

/**
 * shori：現行の起動の引数（入金日指定・入金確定日。どちらも利用終了日にする。No.49 収入日計表チェックの「収入確定」から開くとき）
 * 2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」で足した
 */
export default function No030ShunyuKakutei({ onClose, shori: shoriArg }: { onClose: () => void; shori?: string }) {
  const [messages, setMessages] = useState<Message[]>([])
  const [dlg, setDlg] = useState<Dlg | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])
  const askP = (message: string) => new Promise<boolean>((resolve) => setDlg({ message, title: TITLE, resolve }))

  const [status, setStatus] = useState<Status | null>(null)
  const [kak, setKak] = useState({ kak0: true, kak1: true, kak2: true, kak3: true })
  const [shori, setShori] = useState(isoOfYmd(shoriArg) || todayIso())
  const [rows, setRows] = useState<Row[]>([])
  const [pink, setPink] = useState<Set<number>>(new Set())
  const [cur, setCur] = useState<number | null>(null)
  // 現行：起動時は 収入確定する・確定取消する・収入日計表 は押せない
  const [canKak, setCanKak] = useState(false)
  const [canCancel, setCanCancel] = useState(false)
  const [canNikkei, setCanNikkei] = useState(false)
  // 現行 strWhere・mstrDate（最後に「対象を表示」した条件と利用終了日）
  const [lastQ, setLastQ] = useState<Q | null>(null)
  const [outFor, setOutFor] = useState<'check' | 'nikkei' | null>(null)

  /** 現行 RightUpDisp（keep：利用終了日をそのままにする） */
  const loadStatus = async (keep: boolean) => {
    const st = await apiGet<Status>(`${API}/init`)
    setStatus(st)
    if (!keep) setShori(st.nkymd ? ymdToIso(st.nkymd) : todayIso())
    return st
  }

  useEffect(() => {
    document.title = TITLE
    // 現行 DefDisp：起動の引数があれば、最新収入確定済日のあとで引数の日にする（2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」）
    loadStatus(isoOfYmd(shoriArg) !== '').catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const list = async (q: Q, konzai: boolean) => {
    const p = new URLSearchParams({
      kak0: q.kak0 ? '1' : '0', kak1: q.kak1 ? '1' : '0', kak2: q.kak2 ? '1' : '0', kak3: q.kak3 ? '1' : '0',
      date: String(q.date), konzai: konzai ? '1' : '0',
    }).toString()
    const r = await apiGet<ListRes>(`${API}/list?${p}`)
    setRows(r.rows)
    setPink(new Set(r.pink))
    setCur(null)
    setMessages((m) => [...m, ...r.messages])
    return r
  }

  /** 現行 ReadShori だけ（確定・取消・チェック表のあと）。確定取消する は確定済の行があるときだけ（現行 SumCalc） */
  const reread = async () => {
    if (lastQ === null) {
      // Web版：クリアのあと（現行は条件なしで全部読む）は 0 件にする
      setRows([])
      setPink(new Set())
      say('指定された基準日のデータが存在しません')
      setCanCancel(false)
      return [] as Row[]
    }
    const r = await list(lastQ, false)
    setCanCancel(r.rows.some((x) => x.状態 === '確定済'))
    return r.rows
  }

  /** 現行 btnRead_Click */
  const read = async () => {
    if (!kak.kak0 && !kak.kak1 && !kak.kak2 && !kak.kak3) return say('状態チェックボックスは必ず1箇所はチェックしてください')
    const q = { ...kak, date: isoToYmd(shori) }
    setLastQ(q)
    try {
      const r = await list(q, true)
      setCanKak(r.ok)
      setCanCancel(r.ok)
      setCanNikkei(allKakutei(r.rows))
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnShunyuCheckReport_Click → PrintCheckReport → 処理中にする → ReadShori */
  const outCheck = async (mode: OutputMode | null) => {
    try {
      if (mode === null) await apiSend('POST', `${API}/check`, { rows, format: 'none' })
      else if (mode === 'excel') await downloadFile(`${API}/check`, { rows, format: 'xlsx' }, '使用料収入チェック表.xlsx')
      else await openPrintPreview(`${API}/check`, { rows, format: 'html' }, true)
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnKakutei_Click */
  const kakutei = async () => {
    if (rows.length === 0) return say('対象データがありません')
    if (allKakutei(rows)) return say('対象データがありません')
    if (lastQ === null) return say('基準日を指定して呼出を実行してください')
    if (!(await askP(`${nenGappi(lastQ.date)}分　確定処理を実行します`))) return
    try {
      const st = await apiSend<Status>('POST', `${API}/kakutei`, { date: lastQ.date, sai: rows.some((r) => String(r['確定処理フラグ']) === '3') })
      const rs = await reread()
      setStatus(st)
      setCanNikkei(allKakutei(rs))
      say('収入確定が完了しました')
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnCancel_Click */
  const torikesi = async () => {
    if (lastQ === null) return say('基準日を指定して呼出を実行してください')
    if (!(await askP(`${nenGappi(lastQ.date)}分　確定済データの取消を実行します`))) return
    try {
      const st = await apiSend<Status>('POST', `${API}/torikesi`, { nos: rows.map((r) => r.予約番号) })
      const rs = await reread()
      setStatus(st)
      // 現行 RightUpDisp：利用終了日は最新収入確定済日になる（確定のときと違い、元に戻さない）
      setShori(st.nkymd ? ymdToIso(st.nkymd) : todayIso())
      setCanNikkei(allKakutei(rs))
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnShunyuNikkeiReport_Click（PrintNikkei の中で CSV も書く） */
  const outNikkei = async (mode: OutputMode) => {
    const body = { rows, shori: isoToYmd(shori) }
    try {
      if (mode === 'excel') await downloadFile(`${API}/nikkei`, { ...body, format: 'xlsx' }, '収入日計表.xlsx')
      else await openPrintPreview(`${API}/nikkei`, { ...body, format: 'html' }, true)
      await downloadFile(`${API}/csv`, body, 'syunyu.csv')
      say('出力しました。')
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnCLR_Click（一覧を空に → DefDisp → 利用終了日は今日。ボタンの押せる・押せないはそのまま） */
  const clear = () => {
    setRows([])
    setPink(new Set())
    setCur(null)
    setLastQ(null)
    setKak({ kak0: true, kak1: true, kak2: true, kak3: true })
    loadStatus(true).catch(fail)
    setShori(todayIso())
  }

  // ---------- 内訳情報（現行 SumCalc） ----------
  type S = { kensu: number; siyo: number; zatu: number; gokei: number; mae: number; misyu: number }
  const z = (): S => ({ kensu: 0, siyo: 0, zatu: 0, gokei: 0, mae: 0, misyu: 0 })
  const K = z()
  const Sy = z()
  const KG = z()
  const ZD = z()
  const addTo = (t: S, r: Row, siyo: string, gokei: string, misyu: string) => {
    t.kensu++
    t.mae += num(r['前受金'])
    t.misyu += num(r[misyu])
    t.siyo += num(r[siyo])
    t.zatu += num(r['雑収入'])
    t.gokei += num(r[gokei])
  }
  for (const r of rows) {
    if (r['利益'] === '公') {
      if (r['請求種類'] === 'S') addTo(r['顧客種別'] === '財団のみ' ? ZD : K, r, '市負担抜き施設使用料', '市負担抜き使用料合計', '市負担抜き未収金')
    } else if (r['利益'] === '収') addTo(Sy, r, '施設使用料', '使用料合計', '未収金')
    const sf = num(r['市負担金額'])
    if (sf !== 0) {
      KG.kensu++
      KG.misyu += sf
      KG.siyo += sf
      KG.gokei += sf
    }
  }
  // 合計は 公益＋収益＋軽減負担（[2017.11.07][No857]。財団は入れない）
  const GK: S = {
    kensu: K.kensu + Sy.kensu + KG.kensu, siyo: K.siyo + Sy.siyo + KG.siyo, zatu: K.zatu + Sy.zatu + KG.zatu,
    gokei: K.gokei + Sy.gokei + KG.gokei, mae: K.mae + Sy.mae + KG.mae, misyu: K.misyu + Sy.misyu + KG.misyu,
  }
  const SUMS: Record<string, S> = { K, S: Sy, KG, ZD, GK }
  // 現行：表示したあとは 0 も出す（クリアのあとは空）
  const shown = lastQ !== null

  const disabled = (n: string) => {
    switch (n) {
      case 'btnKakutei':
        return !canKak
      case 'btnCancel':
        return !canCancel
      case 'btnShunyuNikkeiReport':
        return !canNikkei
    }
    return false
  }

  const ro = (v: string, align: 'left' | 'right' = 'right'): FieldBind => ({ value: v, readOnly: true, align })
  const field = (c: DCtl): FieldBind | undefined => {
    const m = /^txt(K|S|KG|ZD|GK)(kensu|siyo|zatu|gokei|mae|misyu)$/.exec(c.n)
    if (m) return ro(shown ? comma(SUMS[m[1]][m[2] as keyof S]) : '')
    if (/^chkKAK[0-3]$/.test(c.n)) {
      const k = `kak${c.n.slice(-1)}` as keyof typeof kak
      return { checked: kak[k], onCheck: (v) => setKak((x) => ({ ...x, [k]: v })) }
    }
    switch (c.n) {
      case 'txtNKymd':
        return ro(status && status.nkymd ? nenGappi(status.nkymd) : '', 'left')
      case 'txtKMymd':
        return ro((status?.mikakutei ?? []).map(nenGappi).join('\n'), 'left')
      case 'txtKTymd':
        return ro((status?.torikesi ?? []).map(nenGappi).join('\n'), 'left')
      case 'lblKdate':
        // 現行 dtpShoriDate_ValueChanged：利用終了日を「yyyy年MM月dd日」で出す
        return ro(nenGappi(isoToYmd(shori)), 'left')
      case 'dtpShoriDate':
        return { value: shori, type: 'date', onChange: (v) => v && setShori(v) }
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnRead':
        return void read()
      case 'btnShunyuCheckReport':
        if (rows.length === 0) {
          // 現行：「対象データがありません」のあと、読み直す
          say('対象データがありません')
          return void reread().catch(fail)
        }
        return setOutFor('check')
      case 'btnKakutei':
        return void kakutei()
      case 'btnCancel':
        return void torikesi()
      case 'btnShunyuNikkeiReport':
        if (rows.length === 0) return say('確定済のデータが存在しません')
        return setOutFor('nikkei')
      case 'btnCLR':
        return clear()
    }
  }

  const td = (align: 'left' | 'right', extra: object = {}) => ({
    textAlign: align, whiteSpace: 'nowrap' as const, overflow: 'hidden', textOverflow: 'ellipsis', height: 30, ...extra,
  })

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        render={{
          dgvkakutei: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {COLS.map((c) => (
                      <th key={c.key} style={{ width: c.w, cursor: 'default' }}>
                        {c.key}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r, i) => {
                    // 現行：警告の行は薄い赤。状態の欄は 確定済＝黄緑・確定取消＝黄色
                    const back = pink.has(i) ? { background: 'lightpink' } : {}
                    // 現行：今の行（選んだ行）は Style.BackColor より選んだ色（青）が勝つ
                    const stBack = cur === i ? undefined : r.状態 === '確定済' ? 'greenyellow' : r.状態 === '確定取消' ? 'yellow' : undefined
                    return (
                      <tr key={i} className={cur === i ? 'selected' : undefined} onClick={() => setCur(i)}>
                        {COLS.map((c) => (
                          <td key={c.key} style={td(c.money ? 'right' : 'left', c.key === '状態' && stBack ? { background: stBack } : back)}>
                            {c.money ? comma(r[c.key]) : String(r[c.key] ?? '')}
                          </td>
                        ))}
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          ),
        }}
      />
      <OutputSelectDialog
        show={outFor !== null}
        onClose={(mode) => {
          const f = outFor
          setOutFor(null)
          if (f === 'check') void outCheck(mode)
          else if (f === 'nikkei' && mode) void outNikkei(mode)
        }}
      />
      {dlg && (
        <ConfirmDialog
          title={dlg.title}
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
