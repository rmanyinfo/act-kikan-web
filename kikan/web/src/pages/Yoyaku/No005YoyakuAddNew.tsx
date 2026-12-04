// No.5 予約台帳の「新規予約」（現行 Act.Yoyaku.YoyakuDaicyo の frmYoyakuAddNew「新規予約　確認」）
//
// 現行のまま再現したもの（解析：docs/解析/No005_予約台帳.md 3-1）：
//   ・部品の位置は Designer.vb のとおり（layouts/no005add.json）。一覧の列（選択・使用施設・使用部屋・使用日・曜日・時間帯１・時間帯２・結果）と幅
//   ・一覧の作り（FuncYoyakuInfoListSort・FuncYoyakuInfoListSame）：台帳で選んだ所を 日・施設・部屋・部屋行 の順に並べ、同じ部屋の時間帯をまとめる。
//     午前のあとに夜間（午後なし）が続くときは午前だけの行と夜間の行に分ける。行の色は交互に Honeydew と白
//   ・選択の列のクリックで ON/OFF、見出し「選択」のクリックで 1 行目の逆に全部をそろえる（dgvList_CellContentClick）
//   ・結合/分割（btnJoinSplit_Click）：選んだ行が 0 件はメッセージ、1 件は分割（YoyakuSplit）、2 件以上は結合（YoyakuJoin）。最後に部屋コードの順に並べ直す
//   ・登録（btnRegist_Click）：予約種別（予約・点検・弾込）で、採番 → 予約共通 → 1 行ずつ登録（サーバー /api/yoyaku/no005/touroku）。
//     結果の列に OK（ライム）・NG（赤）。登録・キャンセルはそのあと押せない。1 件でもできたら予約番号を出し、施設予約を押せる
//   ・閉じる・キャンセル・施設予約で台帳に戻る。登録したあとは台帳を読み直す（現行 yoyakuResult が OK・PART_OK・NG）
// Web で変えたもの：施設予約は別の exe ではなく新しいタブで No.8 を開く（台帳のダブルクリックと同じ）
// 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約）
import { useState, type CSSProperties } from 'react'
import { ApiError, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no005add.json'

/** 台帳で選んだ所（現行 udtYoyakuInfoFields） */
export interface AddNewItem {
  ymd: string // yyyy-mm-dd
  time: number // 0 午前・1 午後・2 夜間
  row: number // 部屋行
  sisecd: string
  sisenm: string
  heyacd: string
  heyanm: string
}
/** 現行 enmYoyakuResult */
export type AddNewResult = 'NON' | 'OK' | 'PART_OK' | 'NG' | 'CANCEL'

interface Row {
  chk: boolean
  sisenm: string
  heyanm: string
  date: string // yyyy/MM/dd（現行 ToShortDateString）
  week: string // 現行 dddd
  t1: string
  t2: string
  result: string
  sisecd: string
  heyacd: string
  back: string
}

const TITLE = '予約台帳'
const HONEYDEW = '#F0FFF0'
const WEEK = ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日']
// 時間帯のまとめ（bit：1 午前・2 午後・4 夜間）→ 時間帯１・時間帯２（現行 FuncDataDridViewValueSet）
const BIT_TIME: Record<number, [string, string]> = { 1: ['A', ''], 2: ['P', ''], 3: ['A', 'P'], 4: ['N', ''], 5: ['A', 'N'], 6: ['P', 'N'], 7: ['Z', ''] }
// 列（現行 Designer.vb の幅。施設コード・部屋コードは見えない列）
const COLS: { key: keyof Row; head: string; w: number; align: CSSProperties['textAlign'] }[] = [
  { key: 'chk', head: '選択', w: 40, align: 'center' },
  { key: 'sisenm', head: '使用施設', w: 300, align: 'left' },
  { key: 'heyanm', head: '使用部屋', w: 300, align: 'left' },
  { key: 'date', head: '使用日', w: 100, align: 'center' },
  { key: 'week', head: '曜日', w: 60, align: 'center' },
  { key: 't1', head: '時間帯１', w: 70, align: 'center' },
  { key: 't2', head: '時間帯２', w: 70, align: 'center' },
  { key: 'result', head: '結果', w: 60, align: 'center' },
]

const slash = (iso: string) => iso.replace(/-/g, '/')
const weekOf = (date: string) => {
  const [y, m, d] = date.split('/').map(Number)
  return WEEK[new Date(y, m - 1, d).getDay()]
}

/** 一覧の行を作る（現行 FuncYoyakuInfoListSort・FuncYoyakuInfoListSame・FuncBackColorGet） */
export function buildRows(items: AddNewItem[]): Row[] {
  const D = '~'
  const sorted = items.map((u) => [slash(u.ymd), u.sisecd, u.heyacd, String(u.row).padStart(2, '0'), u.sisenm, u.heyanm, String(u.time)].join(D)).sort()
  // 並べたあとの順：日・部屋行・施設・施設名・部屋・部屋名・時間帯
  const keys = sorted.map((s) => {
    const sp = s.split(D)
    return [sp[0], String(Number(sp[3])), sp[1], sp[4], sp[2], sp[5], sp[6]].join(D)
  })
  const fields = (src: string, bit: number) => {
    const sp = src.split(D)
    return { date: sp[0], sisecd: sp[2], sisenm: sp[3], heyacd: sp[4], heyanm: sp[5], bit }
  }
  const out: ReturnType<typeof fields>[] = []
  let before = ''
  let work = ''
  let tB = -1
  let bit = 0
  for (const s of keys) {
    const pos = s.lastIndexOf(D)
    work = s.substring(0, pos)
    const tr = Number(s.substring(pos + 1))
    if (work === before) {
      if (tB === 0 && tr === 2) {
        // 午前のあとに夜間：午前だけの行を出し、夜間から数え直す
        out.push(fields(before, 1))
        bit = 4
      } else bit += 1 << tr
      before = work
      tB = tr
    } else {
      if (before !== '') out.push(fields(before, bit))
      bit = 1 << tr
      before = work
      tB = tr
    }
  }
  if (keys.length > 0) out.push(fields(work, bit))
  return out.map((f, i) => {
    const [t1, t2] = BIT_TIME[f.bit] ?? ['', '']
    return { chk: false, sisenm: f.sisenm, heyanm: f.heyanm, date: f.date, week: weekOf(f.date), t1, t2, result: '', sisecd: f.sisecd, heyacd: f.heyacd, back: i % 2 === 0 ? HONEYDEW : '#fff' }
  })
}

/** 部屋コードの順に並べ直す（現行 dgvList.Sort(Columns(9))） */
const sortHeya = (rows: Row[]) => [...rows].sort((a, b) => (a.heyacd < b.heyacd ? -1 : a.heyacd > b.heyacd ? 1 : 0))
const newRow = (r: Omit<Row, 'chk' | 'result' | 'back'>): Row => ({ ...r, chk: false, result: '', back: '#fff' })

interface Props {
  user: LoginUser | null
  items: AddNewItem[]
  onClose: (result: AddNewResult) => void
}

export default function No005YoyakuAddNew({ user, items, onClose }: Props) {
  const [rows, setRows] = useState<Row[]>(() => buildRows(items))
  const [kind, setKind] = useState<'1' | '9' | 'H'>('1') // 予約種別（現行 rbtYoyaku・rbtTenkn・rbtHikikm）
  const [current, setCurrent] = useState<number | null>(null)
  const [count, setCount] = useState(`1/${rows.length}`) // 現行 lblCount
  const [resultBack, setResultBack] = useState<Record<number, string>>({})
  const [registered, setRegistered] = useState(false) // 登録・キャンセルを押せなくする
  const [busy, setBusy] = useState(false)
  const [yoyano, setYoyano] = useState('')
  const [result, setResult] = useState<AddNewResult>('NON')
  const [sort, setSort] = useState<{ col: number; asc: boolean } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])
  const fail = (e: unknown) => {
    if (e instanceof ApiError) setMessages((m) => [...m, ...e.messages])
    else say(String(e))
  }

  // ── 結合（現行 YoyakuJoin）
  const join = async () => {
    const checked = rows.map((r, i) => ({ r, i })).filter((x) => x.r.chk)
    // 現行：30 件目まで数えたところで止める
    if (checked.length >= 30) return say('30件を越える結合部屋は分割部屋マスタに対応しておりません。')
    const f = checked[0].r
    for (const { r } of checked) {
      if (r.sisecd !== f.sisecd || r.date !== f.date) return say('他部屋結合は同施設、同日でなければ設定できません。')
    }
    let same = true
    let times = ''
    for (const { r } of checked) {
      if (r.heyacd !== f.heyacd) {
        if (r.t1 !== f.t1 || r.t2 !== f.t2) return say('他部屋結合は同時間帯でなければ設定できません。')
        same = false
      }
      times += (r.t1 + r.t2).trim()
    }
    let add: Row
    if (same) {
      // 同じ部屋：時間帯をまとめる
      const hen = (times.includes('A') ? 'A' : '') + (times.includes('P') ? 'P' : '') + (times.includes('N') ? 'N' : '')
      const t = ({ A: ['A', ''], P: ['P', ''], N: ['N', ''], AP: ['A', 'P'], AN: ['A', 'N'], PN: ['P', 'N'], APN: ['Z', ''] } as Record<string, [string, string]>)[hen] ?? ['', '']
      add = newRow({ sisenm: f.sisenm, heyanm: f.heyanm, date: f.date, week: f.week, t1: t[0], t2: t[1], sisecd: f.sisecd, heyacd: f.heyacd })
    } else {
      // 他の部屋：分割部屋 1〜30 がこの並びの結合部屋
      try {
        setBusy(true)
        const res = await apiSend<{ room: { heyacd: string; heyanm: string } }>('POST', '/yoyaku/no005/ketugo', { sisecd: f.sisecd, heyacds: checked.map((x) => x.r.heyacd) })
        add = newRow({ sisenm: f.sisenm, heyanm: res.room.heyanm, date: f.date, week: f.week, t1: f.t1, t2: f.t2, sisecd: f.sisecd, heyacd: res.room.heyacd })
      } catch (e) {
        return fail(e)
      } finally {
        setBusy(false)
      }
    }
    setRows((cur) => sortHeya([...cur.filter((r) => !r.chk), add]))
    setResultBack({})
    setCurrent(null)
  }

  // ── 分割（現行 YoyakuSplit：選んだ最初の 1 行）
  const split = async () => {
    const idx = rows.findIndex((r) => r.chk)
    const r = rows[idx]
    let adds: Row[]
    if (r.t2 === '') {
      if (r.t1 !== 'Z') {
        // 1 時間帯：分割部屋に分ける
        try {
          setBusy(true)
          const res = await apiSend<{ rooms: { heyacd: string; heyanm: string }[] }>('POST', '/yoyaku/no005/bunkatu', { sisecd: r.sisecd, heyacd: r.heyacd })
          adds = res.rooms.map((x) => newRow({ sisenm: r.sisenm, heyanm: x.heyanm, date: r.date, week: r.week, t1: r.t1, t2: r.t2, sisecd: r.sisecd, heyacd: x.heyacd }))
        } catch (e) {
          return fail(e)
        } finally {
          setBusy(false)
        }
      } else {
        // 1 日：午前・午後・夜間に分ける
        adds = ['A', 'P', 'N'].map((t) => newRow({ sisenm: r.sisenm, heyanm: r.heyanm, date: r.date, week: r.week, t1: t, t2: '', sisecd: r.sisecd, heyacd: r.heyacd }))
      }
    } else {
      // 2 時間帯：時間帯１と時間帯２に分ける
      adds = [r.t1, r.t2].map((t) => newRow({ sisenm: r.sisenm, heyanm: r.heyanm, date: r.date, week: r.week, t1: t, t2: '', sisecd: r.sisecd, heyacd: r.heyacd }))
    }
    setRows((cur) => sortHeya([...cur.filter((_, i) => i !== idx), ...adds]))
    setResultBack({})
    setCurrent(null)
  }

  // ── 登録（現行 btnRegist_Click）
  const regist = async () => {
    setRegistered(true)
    setBusy(true)
    try {
      const res = await apiSend<{ yoyano: string; results: string[]; result: AddNewResult; messages: Message[] }>('POST', '/yoyaku/no005/touroku', {
        kind,
        rows: rows.map((r) => ({ sisecd: r.sisecd, heyacd: r.heyacd, ymd: r.date.replace(/\//g, '-'), time1: r.t1, time2: r.t2 })),
      })
      setRows((cur) => cur.map((r, i) => ({ ...r, result: res.results[i] ?? '' })))
      setResultBack(Object.fromEntries(res.results.map((x, i) => [i, x === 'OK' ? 'lime' : 'red'])))
      setYoyano(res.yoyano)
      setResult(res.result)
      setMessages((m) => [...m, ...res.messages])
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnRegist':
        return void regist()
      case 'btnCancel':
        return onClose('CANCEL')
      case 'btnClose':
        return onClose(result)
      case 'btnShistsuYoyaku':
        // 現行：施設予約（別の exe）を予約番号で開いて閉じる。Web は新しいタブで No.8
        window.open(`${window.location.pathname}#/yoyaku/no008?yoyano=${encodeURIComponent(yoyano.trim())}`, '_blank')
        return onClose(result)
      case 'btnJoinSplit': {
        const n2 = rows.filter((r) => r.chk).length
        if (n2 === 0) return say('結合分割する予約を選択してください', 'Act.Yoyaku.YoyakuDaicyo')
        return void (n2 === 1 ? split() : join())
      }
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    const k = ({ rbtYoyaku: '1', rbtTenkn: '9', rbtHikikm: 'H' } as Record<string, '1' | '9' | 'H'>)[c.n]
    if (k) return { checked: kind === k, onCheck: (v) => v && setKind(k) }
    return undefined
  }

  // 見出しのクリック（選択：1 行目の逆に全部そろえる。ほかの列：並べ替え。結果の列は並べ替えない）
  const clickHead = (ci: number) => {
    if (busy) return
    if (ci === 0) {
      if (rows.length === 0) return
      const on = !rows[0].chk
      return setRows((cur) => cur.map((r) => ({ ...r, chk: on })))
    }
    if (ci >= 7) return
    const asc = sort?.col === ci ? !sort.asc : true
    const key = COLS[ci].key
    setSort({ col: ci, asc })
    setRows((cur) => [...cur].sort((a, b) => (String(a[key]) < String(b[key]) ? -1 : String(a[key]) > String(b[key]) ? 1 : 0) * (asc ? 1 : -1)))
    setResultBack({})
    setCurrent(null)
  }

  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto', pointerEvents: busy ? 'none' : undefined }}>
      <table style={{ tableLayout: 'fixed', width: COLS.reduce((s, c) => s + c.w, 0) }}>
        <thead>
          <tr>
            {COLS.map((c, ci) => (
              <th key={c.key} style={{ width: c.w, textAlign: 'left', cursor: 'default' }} onClick={() => clickHead(ci)}>
                {c.head}
                {sort?.col === ci ? (sort.asc ? ' ▲' : ' ▼') : ''}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => {
            const on = current === i
            return (
              <tr
                key={i}
                style={{ background: on ? '#0078d7' : r.back, color: on ? '#fff' : undefined }}
                onClick={() => {
                  // 現行 dgvList_CellEnter：今の行／行数
                  setCurrent(i)
                  setCount(`${i + 1}/${rows.length}`)
                }}
              >
                {COLS.map((c) => (
                  <td
                    key={c.key}
                    style={{ textAlign: c.align, overflow: 'hidden', whiteSpace: 'nowrap', background: c.key === 'result' && resultBack[i] ? resultBack[i] : undefined, color: c.key === 'result' && resultBack[i] ? '#000' : undefined }}
                  >
                    {c.key === 'chk' ? (
                      <input
                        type="checkbox"
                        className="win-grid-chk"
                        checked={r.chk}
                        onChange={() => setRows((cur) => cur.map((x, xi) => (xi === i ? { ...x, chk: !x.chk } : x)))}
                        style={{ margin: 0, verticalAlign: 'middle' }}
                      />
                    ) : (
                      String(r[c.key])
                    )}
                  </td>
                ))}
              </tr>
            )
          })}
        </tbody>
      </table>
    </div>
  )

  return (
    <div style={{ position: 'relative' }}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        text={(c) => (c.n === 'lblTantonm' ? (user?.loginName ?? '') : c.n === 'lblYoyano' ? yoyano : undefined)}
        disabled={(n) => {
          if (busy) return n !== 'btnClose'
          if (n === 'btnRegist' || n === 'btnCancel') return registered
          if (n === 'btnShistsuYoyaku') return yoyano === ''
          return false
        }}
        render={{
          dgvList: grid,
          stsInfo: (
            <div className="win-status" style={{ width: '100%', height: '100%' }}>
              <span className="win-status-item" style={{ width: 877 }} />
              <span className="win-status-item" style={{ width: 150 }}>
                {count}
              </span>
            </div>
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
