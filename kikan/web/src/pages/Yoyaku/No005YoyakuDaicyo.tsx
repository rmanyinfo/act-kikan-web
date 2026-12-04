// No.5 予約台帳（現行 Act.Yoyaku.YoyakuDaicyo の frmMain「システム台帳」）
//
// 区切り1（表示）で現行のまま再現したもの（解析：docs/解析/No005_予約台帳.md）：
//   ・上の部品は Designer.vb のとおり（layouts/no005.json）。タブの中（日付・施設グループ・部屋・1 日の枠）は現行がプログラムで作る位置・大きさのまま
//   ・催事（同じ予約の時間帯はまとめる）・規制のグレーと略称・段階の色と略称・キャン中・メモの印。中身はサーバー（/api/yoyaku/no005/daicyo）が現行の順で作る
//   ・催事にマウスを置くと予約（薄い黄色）か規制（薄いピンク）の窓、ダブルクリックで施設予約（No.8）を新しいタブで開く
//   ・部屋・施設グループ・曜日・午前/午後/夜間・段階のクリックで選ぶ（空色）。選んだ所は日を動かしても残る。0.25 秒以内の続けてのクリックは無視
//   ・新規予約・メモ・全クリアの押せる／押せない（FuncYoyakuAndMemoButtonSet）、全クリア・閉じるの確認、前月〜翌月・今日・表示更新・ダイレクト表示・記号切替
// 区切り2：メモ（No.6 台帳メモを選んだ所の一覧で開く。「登録/更新」したら読み直して選びを消す）
// 区切り3：新規予約（No005YoyakuAddNew：選んだ所の一覧で登録・結合/分割。登録したあとは読み直して選びを消す）
// 2026-12-04 古屋さん依頼「台帳も作って」（現行どおりそのまま。見た目の改善は入れない）
import { useCallback, useEffect, useRef, useState, type CSSProperties, type ReactNode } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no005.json'
import addLayout from '../../layouts/no005add.json'
import no006Layout from '../../layouts/no006.json'
import No005YoyakuAddNew, { type AddNewItem, type AddNewResult } from './No005YoyakuAddNew'
import No006DaicyoMemo, { type MemoOpen } from './No006DaicyoMemo'

const TITLE = 'システム台帳'
// 現行の大きさ（_CONTROL_BASE_WIDTH・_CONTROL_BASE_HEIGHT・_CONTROL_BASE_GROUP_WIDTH）
const W = 80
const H = 20
const GW = 24
const ONE_WEEK = 7
const TIME_CODE = ['A', 'P', 'N'] as const
const TIME_NAME = ['午前', '午後', '夜間']
// 現行の色
const CREAM = 'rgb(255,255,153)' // 部屋行選択ON
const SKYBLUE = 'rgb(102,204,255)' // 部屋選択ON
const RED = 'rgb(255,40,0)'
const WHITE = '#ffffff' // 段階の文字（現行 Color.Transparent は Windows の描画で白）
const BLUE = 'rgb(0,65,255)'
const LIGHT_GRAY = 'rgb(200,200,203)'
const FONT = '"ＭＳ ゴシック", "MS Gothic", monospace'
const FONT_P = '"ＭＳ Ｐゴシック", "MS PGothic", sans-serif'
const CANCEL_TEXT = 'キャン中'
const CLICK_SPAN = 250
// 催事の枠（idx：0 午前・1 午後・2 夜間・3 午前＋午後・4 午後＋夜間・5 1日）の左と幅
const EV_LEFT = [0, W, W * 2, 0, W, 0]
const EV_WIDTH = [W, W, W, W * 2, W * 2, W * 3]
// メモの印の左（現行 memoLeft：左端・右端・左中・右中）
const MEMO_LEFT = [0, W - H, H, W - H * 2]

interface Room {
  sisecd: string
  heyacd: string
  heyanm: string
}
interface Tab {
  name: string
  groups: { name: string; rooms: Room[] }[]
}
type Tip =
  | { kind: 'y'; yoyano: string; web: string; moyonm: string; kokkj: string; tannm: string }
  | { kind: 'k'; kubunnm: string; no: string; moyonm: string; kokkj: string; kbiko: string }
interface Ev {
  idx: number
  l1: string
  l2: string
  gray: boolean
  mark: string
  tip: Tip | null
  yoyano: string
}
interface MemoInfo {
  updtim: number
  tkbn: string
  updcd: string
  syu1: string
  syu2: string
  syu3: string
}
interface Dankai {
  dankai: string
  kisei: string
  info: number
  canc: boolean
  memo: MemoInfo | null
  marks: string[]
}
interface Cell {
  events: Ev[]
  dankai: Dankai[]
}
interface Daicyo {
  date: string
  tab: number
  tabs: Tab[]
  sisenm: Record<string, string>
  days: { md: string; week: string; color: 'black' | 'blue' | 'red' }[]
  dankaiInfo: { fore: string; back: string; value: string }[]
  cells: (Cell | null)[][]
}
/** 選んだ所（現行 udtUpdateInfoFields） */
interface Upd {
  tab: number
  ymd: string // yyyy-mm-dd
  time: number
  row: number
  sisecd: string
  sisenm: string
  heyacd: string
  heyanm: string
  dankai: string
  kisei: string
  memo: MemoInfo | null
}
/** 1 行（部屋）の置き場所 */
interface RowPos {
  y: number
  room: Room
  group: number
}

const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const addDays = (iso: string, n: number) => {
  const [y, m, d] = iso.split('-').map(Number)
  const t = new Date(y, m - 1, d + n)
  return `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`
}
// 現行 AddMonths（月末は月の最後の日にそろえる）
const addMonths = (iso: string, n: number) => {
  const [y, m, d] = iso.split('-').map(Number)
  const last = new Date(y, m - 1 + n + 1, 0).getDate()
  const t = new Date(y, m - 1 + n, Math.min(d, last))
  return `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`
}
const keyOf = (u: { tab: number; ymd: string; time: number; sisecd: string; heyacd: string }) => `${u.tab}|${u.ymd}|${u.time}|${u.sisecd}|${u.heyacd}`
const nowStamp = () => {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return Number(`${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`)
}

/** 部屋の行の置き場所（現行 FuncContentsListToTabControlSet：グループの間は 10、タブ 2〜4 は部屋コードの頭 2 文字が変わる所に青い線 2） */
function rowsOf(tab: Tab | undefined, page: number): { rows: RowPos[]; lines: number[]; groups: { y: number; h: number }[] } {
  const rows: RowPos[] = []
  const lines: number[] = []
  const groups: { y: number; h: number }[] = []
  let top = 8 + H * 3
  tab?.groups.forEach((g, gi) => {
    if (gi > 0) top += H / 2
    const gTop = top
    let before = ''
    g.rooms.forEach((room) => {
      if (page >= 1 && page <= 3) {
        const cd = room.heyacd.substring(0, 2)
        if (before === '') before = cd
        else if (before !== cd) {
          before = cd
          lines.push(top)
          top += H / 10
        }
      }
      rows.push({ y: top, room, group: gi })
      top += H * 3
    })
    groups.push({ y: gTop, h: top - gTop })
  })
  return { rows, lines, groups }
}

interface Props {
  user: LoginUser | null
  /** 開くタブ（現行の区分 1〜5） */
  kbn: string
  /** 表示する日（yyyy/MM/dd） */
  date: string
  onClose: () => void
}

export default function No005YoyakuDaicyo({ user, kbn, date, onClose }: Props) {
  const first = /^\d{4}\/\d{2}\/\d{2}$/.test(date) ? date.replace(/\//g, '-') : todayIso()
  const [day, setDay] = useState(first)
  const [page, setPage] = useState(() => Math.max(0, Math.min(4, (Number(kbn) || 1) - 1)))
  const [radio, setRadio] = useState(page)
  const [data, setData] = useState<Daicyo | null>(null)
  const [loading, setLoading] = useState(false)
  const [mark, setMark] = useState(false) // 記号切替
  const [rowSel, setRowSel] = useState<Record<number, boolean[]>>({}) // 現行 _heyaSelectBit（タブごと）
  const [grpSel, setGrpSel] = useState<Record<number, boolean[]>>({})
  const [sel, setSel] = useState<Map<string, Upd>>(new Map()) // 現行 _updateInfoList
  const [tip, setTip] = useState<{ x: number; y: number; tip: Tip } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ message: string; defaultCancel: boolean; ok: () => void } | null>(null)
  const [memoOpen, setMemoOpen] = useState<MemoOpen | null>(null)
  const memoUpdated = useRef(false)
  const [addOpen, setAddOpen] = useState<AddNewItem[] | null>(null)
  const clickTime = useRef(0)
  const seq = useRef(0)

  const say = (message: string) => setMessages((m) => [...m, { title: TITLE, message }])
  const fail = (e: unknown) => {
    if (e instanceof ApiError) setMessages((m) => [...m, ...e.messages])
    else say(String(e))
  }

  // 読み込み（現行 FuncDaicyoRead・FuncDaicyoRead2・tabShisetsu_SelectedIndexChanged・btnDispReflesh_Click）
  const load = useCallback(async (d: string, p: number) => {
    const n = ++seq.current
    setLoading(true)
    try {
      const r = await apiGet<Daicyo>(`/yoyaku/no005/daicyo?${new URLSearchParams({ date: d, tab: String(p) }).toString()}`)
      if (n !== seq.current) return
      setData(r)
    } catch (e) {
      if (n === seq.current) fail(e)
    } finally {
      if (n === seq.current) setLoading(false)
    }
  }, [])

  // 2026-12-04 古屋さん依頼「通しの再確認」：ブラウザのタブの名前を現行のフォームの名前（システム台帳）に（メニューの名前のままだった）
  useEffect(() => {
    document.title = TITLE
  }, [])

  useEffect(() => {
    void load(day, page)
  }, [day, page, load])

  const tab = data?.tabs[page]
  const { rows, lines, groups } = rowsOf(tab, page)
  const rowOn = (i: number) => rowSel[page]?.[i] ?? false
  const grpOn = (g: number) => grpSel[page]?.[g] ?? false

  // ── 選ぶ（現行 FuncUpdateInfoListUpdate：同じ所があれば外し、無ければ足す）
  const toggleCells = (targets: { row: number; week: number; time: number }[]) => {
    if (!data) return
    setSel((cur) => {
      const next = new Map(cur)
      for (const t of targets) {
        const rp = rows[t.row]
        if (!rp) continue
        const ymd = addDays(data.date, t.week)
        const dk = data.cells[t.row]?.[t.week]?.dankai[t.time]
        const u: Upd = {
          tab: page,
          ymd,
          time: t.time,
          row: t.row,
          sisecd: rp.room.sisecd,
          sisenm: data.sisenm[rp.room.sisecd] ?? tab?.name ?? '',
          heyacd: rp.room.heyacd,
          heyanm: rp.room.heyanm,
          dankai: dk?.dankai ?? '',
          kisei: dk?.kisei ?? '',
          memo: dk?.memo ?? null,
        }
        const k = keyOf(u)
        if (next.has(k)) next.delete(k)
        else next.set(k, u)
      }
      return next
    })
  }
  const guard = () => {
    const now = Date.now()
    if (now - clickTime.current < CLICK_SPAN) return false
    clickTime.current = now
    return true
  }
  // 部屋（現行 lblHeya_Click：そのグループが選ばれているときは何もしない）
  const clickRoom = (i: number) => {
    const g = rows[i]?.group ?? -1
    if (grpOn(g)) return
    setRowSel((s) => {
      const a = [...(s[page] ?? [])]
      a[i] = !a[i]
      return { ...s, [page]: a }
    })
  }
  // 施設グループ（現行 lblSise_Click：グループの部屋を全部 同じにする）
  const clickGroup = (g: number) => {
    const on = !grpOn(g)
    setGrpSel((s) => {
      const a = [...(s[page] ?? [])]
      a[g] = on
      return { ...s, [page]: a }
    })
    setRowSel((s) => {
      const a = [...(s[page] ?? [])]
      rows.forEach((r, i) => {
        if (r.group === g) a[i] = on
      })
      return { ...s, [page]: a }
    })
  }
  // 曜日・時間帯（現行 lblWeek_Click：選んだ行、無ければ全部の行）
  const clickWeek = (week: number, time: number | null) => {
    if (!guard()) return
    const any = rows.some((_, i) => rowOn(i))
    const t: { row: number; week: number; time: number }[] = []
    rows.forEach((_, i) => {
      if (any && !rowOn(i)) return
      for (const tm of time === null ? [0, 1, 2] : [time]) t.push({ row: i, week, time: tm })
    })
    toggleCells(t)
  }
  const clickDankai = (row: number, week: number, time: number) => {
    if (!guard()) return
    toggleCells([{ row, week, time }])
  }

  // ── ボタンの押せる／押せない（現行 FuncYoyakuAndMemoButtonSet）
  const list = [...sel.values()]
  let canYoyaku = list.length > 0
  let canMemo = list.length > 0
  let ref: MemoInfo | null = null
  for (const u of list) {
    if (u.dankai !== '' || (Number(u.kisei) || 0) > 0) canYoyaku = false
    if (u.memo) {
      if (ref === null || ref.updtim === 0) ref = u.memo
      else if (u.memo.updtim !== ref.updtim || u.memo.updcd !== ref.updcd || u.memo.syu1 !== ref.syu1 || u.memo.syu2 !== ref.syu2 || u.memo.syu3 !== ref.syu3) canMemo = false
    }
  }

  // 読み直して選びを消す（現行：メモ・新規予約・全クリアのあと。部屋の行の選びは残る）
  const reloadClear = () => {
    setSel(new Map())
    void load(day, page)
  }

  const onButton = (n: string) => {
    setTip(null)
    switch (n) {
      case 'btnClose':
        return setConfirm({ message: `「${TITLE}」を終了します。\n\nよろしいですか？`, defaultCancel: false, ok: onClose })
      case 'btnToday':
        return setDay(todayIso())
      case 'btnBeforeDay':
        return setDay((d) => addDays(d, -1))
      case 'btnAfterDay':
        return setDay((d) => addDays(d, 1))
      case 'btnBeforeWeek':
        return setDay((d) => addDays(d, -7))
      case 'btnAfterWeek':
        return setDay((d) => addDays(d, 7))
      case 'btnBeforeMonth':
        return setDay((d) => addMonths(d, -1))
      case 'btnAfterMonth':
        return setDay((d) => addMonths(d, 1))
      case 'btnDispReflesh':
        return void load(day, page)
      case 'btnAllClear':
        return setConfirm({
          message: '選択した区分を、クリアします。\n\nよろしいですか？',
          defaultCancel: true,
          ok: () => {
            reloadClear()
            say('選択した区分を、クリアしました。')
          },
        })
      case 'btnMemo': {
        // 現行 btnMemo_Click：選んだ所の一覧で台帳メモ（複数・個別）を開く。一括の更新者は 現行どおり 今・ログイン名・ログイン ID
        memoUpdated.current = false
        return setMemoOpen({
          list: list.map((u) => ({ taiymd: Number(u.ymd.replace(/-/g, '')), tkbn: TIME_CODE[u.time], sisecd: u.sisecd, heyacd: u.heyacd })),
          fuku: true,
          bulk: false,
          mupd: { updtim: nowStamp(), updcd: user?.loginName ?? '', updnm: user?.loginId ?? '' },
          cond: { chkT: false, st: '', ed: '', A: false, P: false, N: false, sisecd: '', heyacd: '' },
        })
      }
      case 'btnYoyaku':
        // 現行 btnYoyaku_Click：選んだ所の一覧で新規予約（frmYoyakuAddNew）を開く
        return setAddOpen(list.map((u) => ({ ymd: u.ymd, time: u.time, row: u.row, sisecd: u.sisecd, sisenm: u.sisenm, heyacd: u.heyacd, heyanm: u.heyanm })))
    }
  }
  // 現行：新規予約の結果が OK・PART_OK・NG のときだけ読み直して選びを消す（キャンセル・何もせず閉じたときはそのまま）
  const closeAdd = (r: AddNewResult) => {
    setAddOpen(null)
    if (r === 'OK' || r === 'PART_OK' || r === 'NG') reloadClear()
  }
  const closeMemo = () => {
    setMemoOpen(null)
    if (memoUpdated.current) reloadClear()
  }

  const field = (c: DCtl): FieldBind | undefined => {
    const m = /^rbt([1-5])$/.exec(c.n)
    if (m) return { checked: radio === Number(m[1]) - 1, onCheck: (v) => v && setRadio(Number(m[1]) - 1) }
    if (c.n === 'dtpDate')
      // 現行 dtpDate_CloseUp → tabCHK：ラジオのタブ・選んだ日で読み直す
      return {
        value: day,
        onChange: (v) => {
          if (!v) return
          setDay(v)
          setPage(radio)
        },
      }
    if (c.n === 'chkMarkChange') return { checked: mark, onCheck: setMark }
    return undefined
  }

  // ── タブの中
  const lbl = (x: number, y: number, w: number, h: number, style?: CSSProperties): CSSProperties => ({
    position: 'absolute',
    left: x,
    top: y,
    width: w,
    height: h,
    border: '1px solid #000',
    boxSizing: 'border-box',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    fontFamily: FONT,
    fontSize: 13,
    overflow: 'hidden',
    whiteSpace: 'nowrap',
    userSelect: 'none',
    ...style,
  })
  const markStyle = (x: number, y: number): CSSProperties => ({
    ...lbl(x, y, H, H),
    border: `1px solid ${RED}`,
    color: RED,
    background: mark ? 'transparent' : '#fff',
  })

  const showTip = (e: React.MouseEvent, t: Tip | null) => {
    if (!t) return setTip(null)
    setTip({ x: e.clientX + 5, y: e.clientY + 5, tip: t })
  }

  const renderCell = (ri: number, week: number): ReactNode => {
    const rp = rows[ri]
    const c = data?.cells[ri]?.[week] ?? null
    const rowBack = rowOn(ri) ? CREAM : 'transparent'
    return (
      <div key={week} style={{ position: 'absolute', left: 8 + W * 2 + GW + W * 3 * week, top: rp.y, width: W * 3, height: H * 3, border: '1px solid #000', boxSizing: 'border-box', background: rowBack }}>
        {c?.events.map((ev) => (
          <div
            key={ev.idx}
            style={{ ...lbl(EV_LEFT[ev.idx] - 1, -1, EV_WIDTH[ev.idx], H * 2, { background: ev.gray ? LIGHT_GRAY : 'transparent', flexDirection: 'column', lineHeight: '15px' }) }}
            onMouseEnter={(e) => showTip(e, ev.tip)}
            onMouseMove={(e) => ev.tip && setTip({ x: e.clientX + 5, y: e.clientY + 5, tip: ev.tip })}
            onMouseLeave={() => setTip(null)}
            onDoubleClick={() => {
              // 現行 lblEvents_MouseDoubleClick：施設予約を別に開く
              if (Number(ev.yoyano) > 100000) window.open(`${window.location.pathname}#/yoyaku/no008?yoyano=${encodeURIComponent(ev.yoyano)}`, '_blank')
            }}
          >
            <span style={{ maxWidth: EV_WIDTH[ev.idx] - 10, overflow: 'hidden' }}>{ev.l1}</span>
            <span style={{ maxWidth: EV_WIDTH[ev.idx] - 10, overflow: 'hidden' }}>{ev.l2}</span>
            {ev.mark !== '' && <div style={markStyle(0, H - 2)}>{ev.mark}</div>}
          </div>
        ))}
        {[0, 1, 2].map((t) => {
          const d = c?.dankai[t]
          const info = data?.dankaiInfo[d?.info ?? 0]
          const on = data ? sel.has(keyOf({ tab: page, ymd: addDays(data.date, week), time: t, sisecd: rp.room.sisecd, heyacd: rp.room.heyacd })) : false
          const back = on ? SKYBLUE : info?.back ?? 'transparent'
          // 2026-12-04 古屋さん依頼「予約台帳の本とかが見えない」：現行の文字色 Color.Transparent は、Windows の描画では透明にならず白になる。
          // ブラウザの transparent は本当に透明で「本」などが見えなかったので、白にする
          const fore = d?.canc ? RED : info?.fore === 'transparent' ? (rowOn(ri) ? CREAM : WHITE) : info?.fore ?? '#000'
          return (
            <div key={t} style={lbl(W * t - 1, H * 2 - 1, W, H, { background: back, color: fore, cursor: 'default' })} onClick={() => clickDankai(ri, week, t)}>
              {d ? (d.canc ? CANCEL_TEXT : info?.value ?? '') : ''}
              {d?.marks.map((m, i) => (m !== '' ? <div key={i} style={markStyle(MEMO_LEFT[i] - 1, -1)}>{m}</div> : null))}
            </div>
          )
        })}
      </div>
    )
  }

  const pageBody = (
    <div style={{ position: 'absolute', inset: 0, overflow: 'auto' }}>
      {/* 左上：タブの名前（現行 FuncTabLabelControlDisp） */}
      <div style={lbl(8, 8, W * 2 + GW, H * 3, { background: '#F0F0F0', fontFamily: FONT_P, fontWeight: 'bold', whiteSpace: 'normal', textAlign: 'center' })}>{tab?.name ?? ''}</div>
      {/* 7 日の見出し（現行 FuncDateLabelControlListSet・FuncOneWeekLabelControlDisp） */}
      {data?.days.map((d, w) => {
        const x = 8 + W * 2 + GW + W * 3 * w
        const color = d.color === 'blue' ? BLUE : d.color === 'red' ? RED : '#000'
        return (
          <div key={w}>
            <div style={lbl(x, 8, W * 3, H, { color })}>{d.md}</div>
            <div style={lbl(x, 8 + H, W * 3, H, { color, cursor: 'pointer' })} onClick={() => clickWeek(w, null)}>
              {d.week}
            </div>
            {TIME_NAME.map((t, ti) => (
              <div key={t} style={lbl(x + W * ti, 8 + H * 2, W, H, { color, cursor: 'pointer' })} onClick={() => clickWeek(w, ti)}>
                {t}
              </div>
            ))}
          </div>
        )
      })}
      {/* 施設グループ（現行 FuncSiseLabelControlSet：「ー」を「｜」にして縦に出す） */}
      {tab?.groups.map((g, gi) => (
        <div
          key={gi}
          style={lbl(8, groups[gi]?.y ?? 0, GW, groups[gi]?.h ?? 0, { whiteSpace: 'normal', wordBreak: 'break-all', textAlign: 'center', lineHeight: '14px', fontWeight: grpOn(gi) ? 'bold' : undefined, cursor: 'pointer' })}
          onClick={() => clickGroup(gi)}
        >
          {g.name.replace(/ー/g, '｜')}
        </div>
      ))}
      {/* 部屋コードの頭 2 文字が変わる所の青い線 */}
      {lines.map((y, i) => (
        <div key={i} style={{ position: 'absolute', left: 8 + GW, top: y, width: W * 2 + W * 3 * 7, height: H / 10, background: BLUE }} />
      ))}
      {rows.map((r, i) => (
        <div key={`${r.room.sisecd}-${r.room.heyacd}`}>
          <div style={lbl(8 + GW, r.y, W * 2, H * 3, { fontWeight: rowOn(i) ? 'bold' : undefined, whiteSpace: 'normal', textAlign: 'center', cursor: 'pointer' })} onClick={() => clickRoom(i)}>
            {r.room.heyanm}
          </div>
          {Array.from({ length: ONE_WEEK }, (_, w) => renderCell(i, w))}
        </div>
      ))}
    </div>
  )

  const tabControl = (
    <div style={{ position: 'absolute', inset: 0 }}>
      <div className="win-tab-headers" style={{ fontSize: 16 }}>
        {data?.tabs.map((t, i) => (
          <button
            key={i}
            type="button"
            className={`win-tab-header ${i === page ? 'active' : ''}`}
            style={{ fontSize: 16, height: i === page ? 26 : 24 }}
            onClick={() => {
              // 現行 tabShisetsu_SelectedIndexChanged：ラジオも合わせて読み直す
              setRadio(i)
              setPage(i)
            }}
          >
            {t.name}
          </button>
        ))}
      </div>
      <div className="win-tab-page" style={{ position: 'absolute', left: 0, top: 26, right: 0, bottom: 0, background: '#fff' }}>
        {pageBody}
      </div>
    </div>
  )

  return (
    <div className="p-0" style={{ position: 'relative' }}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={(n) => {
          if (loading) return true
          if (n === 'btnYoyaku') return !canYoyaku
          if (n === 'btnMemo') return !canMemo
          if (n === 'btnAllClear') return list.length === 0
          return false
        }}
        show={{ pnlDataRead: loading }}
        render={{
          tabShisetsu: tabControl,
          ststStatus: (
            <div className="win-status" style={{ width: '100%', height: '100%' }}>
              <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
              <span className="win-status-spring" />
              <span className="win-status-item">オペレーター名：{user?.loginName ?? ''}</span>
            </div>
          ),
        }}
      />
      {/* 催事の窓（現行 frmEventInfo） */}
      {tip && (
        <div
          style={{
            position: 'fixed',
            left: tip.x,
            top: tip.y,
            minWidth: 300,
            background: 'darkgray',
            padding: 1,
            zIndex: 2000,
            pointerEvents: 'none',
          }}
        >
          <div style={{ background: tip.tip.kind === 'y' ? 'lightyellow' : 'lavenderblush', padding: '8px 8px 6px 8px', fontSize: 15, lineHeight: '24px', whiteSpace: 'nowrap' }}>
            {(tip.tip.kind === 'y'
              ? [
                  ['予約番号', tip.tip.yoyano],
                  ['Web申込番号', tip.tip.web],
                  ['催物名', tip.tip.moyonm],
                  ['顧客名', tip.tip.kokkj],
                  ['担当者名', tip.tip.tannm],
                ]
              : [
                  ['規制区分', tip.tip.kubunnm],
                  ['予約番号', tip.tip.no],
                  ['催事名', tip.tip.moyonm],
                  ['顧客名', tip.tip.kokkj],
                  ['規制備考', tip.tip.kbiko],
                ]
            ).map(([k, v]) => (
              <div key={k} style={{ display: 'flex' }}>
                <span style={{ width: 104, flex: 'none' }}>{k}</span>
                <span>：{v}</span>
              </div>
            ))}
          </div>
        </div>
      )}
      {memoOpen !== null && (
        <WinDialog show layout={no006Layout as DLayout} onHide={closeMemo}>
          <No006DaicyoMemo open={memoOpen} onClose={closeMemo} onUpdated={() => (memoUpdated.current = true)} />
        </WinDialog>
      )}
      {addOpen !== null && (
        <WinDialog show layout={addLayout as DLayout}>
          <No005YoyakuAddNew user={user} items={addOpen} onClose={closeAdd} />
        </WinDialog>
      )}
      <ConfirmDialog
        title={TITLE}
        message={confirm?.message ?? null}
        defaultCancel={confirm?.defaultCancel}
        okText="はい"
        cancelText="いいえ"
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          if (ok) c?.ok()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
