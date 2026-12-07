// 一覧の共通部品（現行 Act.BaseForm.Kanri の FormKanri＝管理帳票用フォームの一覧部分）
//
// 現行の動きと文言に合わせたもの：
//   ・起動時は0件（WHERE 0 = 1）。「全表示」で全件、簡易絞込で絞った件数を出す
//   ・簡易絞込：対象項目＋値＋「＝ ≒(前方一致) ◎(含む) ≧ ≦」。値の欄で Enter で絞り込む
//       対象項目が空なら「対象項目を選択してください」
//       入れた値は履歴として10件まで残る。Shift+Delete で「リストを削除しますか？」→ 履歴から消す
//   ・列見出しのクリックで並べ替え（昇順 → 降順 → 解除）
//   ・「並替」：最優先・２番目・３番目に優先されるキー（昇順／降順）、実行／解除
//   ・列幅は変えられ、次に開いたときも同じ幅（現行は ini ファイル、Web版はブラウザに保存）
//   ・行番号を出す（DataGridViewAutoNum）、「行：」に件数
//   ・行を選んで Enter／ダブルクリックで詳細（呼ぶ側の onOpen）
//   ・「絞込」：5条件（項目・値・＝ ≒ ◎ ≧ ≦・×＝NOT）を AND／OR でつなぐ。実行／解除（解除は全表示）／クリア。
//       条件はブラウザに保存（現行は ini）。2026-12-04 古屋さん依頼「共通の残り」
// 現行の「列固定」・列の並び替え（ドラッグ）はまだ（docs/取りこぼし一覧.md）。
// 2026-12-01 古屋さん依頼「共通部品②」
import { useEffect, useMemo, useRef, useState, type CSSProperties, type KeyboardEvent, type ReactNode } from 'react'
import { Button } from 'react-bootstrap'
import DesignerForm, { type DLayout } from '../../components/DesignerForm'
import WinDialog from '../../components/WinDialog'
import sortLayout from '../../layouts/narabekae.json'
import shiboriLayout from '../../layouts/shiborikomi.json'
import GridButton from '../../components/GridButton'

export interface KanriColumn {
  /** 行データのキー */
  key: string
  /** 見出し（現行の列名。帳票テンプレートの「**列名」とも同じにする） */
  caption: string
  width?: number
  /** 数値は右寄せ（現行：Int/Float/Decimal/Double の列は右寄せ） */
  align?: 'left' | 'right' | 'center'
  /** ボタンの列（現行 DataGridViewButtonColumn。ボタンの文字）。押すと onCellButton。2026-12-03 No.20 キャンセル待ち照会の「訂正」で追加 */
  button?: string
  /** 表示の書式（例：#,##0）。並べ替え・絞り込みは元の値で。2026-12-03 No.18 見積照会で追加 */
  format?: (v: unknown) => string
  /** 打ち込める列（現行 DataGridView の ReadOnly でない列）。直すと onCellEdit。2026-12-03 No.18 見積照会の備考①で追加 */
  edit?: boolean
  /** 列の背景色（現行 DefaultCellStyle.BackColor） */
  bg?: string
}

export type KanriRow = Record<string, unknown>

type Op = 'eq' | 'zenpo' | 'fukumu' | 'ijo' | 'ika'
interface SortKey {
  key: string
  desc: boolean
}

/** 絞込ダイアログの1行（現行 FormShiborikomi の Field・Value・＝≒◎≧≦・×）。field は見出し（現行も見出しの文字で覚える） */
interface ShiboriRow {
  field: string
  value: string
  op: Op | ''
  not: boolean
}
interface Shibori {
  rows: ShiboriRow[]
  and: boolean
}
const EMPTY_SHIBORI: Shibori = { rows: [0, 1, 2, 3, 4].map(() => ({ field: '', value: '', op: '', not: false })), and: true }

/**
 * 絞込ダイアログの条件で行を判定する（現行 GetShiborikomiText が作る WHERE と同じ意味）。
 * 項目・○・値のどれかが無い行は使わない。使う行が1つも無ければ0件（現行 WHERE 1 <> 1）。
 * 値が無い（NULL）の行は、NOT を付けても当たらない（SQL と同じ）。
 */
function matchShibori(row: KanriRow, s: Shibori, keyOf: (caption: string) => string | undefined): boolean {
  const use = s.rows.filter((r) => r.field !== '' && r.op !== '' && r.value !== '')
  if (use.length === 0) return false
  const test = (r: ShiboriRow) => {
    const k = keyOf(r.field)
    const v = k === undefined ? undefined : row[k]
    if (v === null || v === undefined) return false
    const hit = match(v, r.op as Op, r.value)
    return r.not ? !hit : hit
  }
  return s.and ? use.every(test) : use.some(test)
}

interface Props {
  columns: KanriColumn[]
  rows: KanriRow[]
  rowKey: (row: KanriRow) => string
  /** 列幅・履歴などをブラウザに保存するときの名前（現行の ini ファイル名＝プログラムID にあたる） */
  storageKey: string
  /** 行を選んで Enter／ダブルクリックしたとき */
  onOpen?: (row: KanriRow) => void
  /** 画面に出ている行（絞込・並替の後）が変わったとき。帳票出力に使う */
  onViewChange?: (rows: KanriRow[]) => void
  /** 行を選んだとき（クリック・↑↓）。選ばれていない状態に戻ったときは null（2026-12-02 顧客照会で追加） */
  onSelect?: (row: KanriRow | null) => void
  /** 行ごとの背景色など（例：取消済の予約はグレー。2026-12-02 顧客登録の予約履歴で追加） */
  rowStyle?: (row: KanriRow) => CSSProperties | undefined
  /** 簡易絞込・並替のバーを出さない（画面の中の小さい一覧用。既定：出す） */
  hideToolbar?: boolean
  /** 現行どおり、最初は0件で始めるか（既定：true） */
  startEmpty?: boolean
  /** 一覧の上に並べるボタンなど（印刷・Excel書出 など） */
  toolbar?: ReactNode
  /** メッセージを出す（現行の MsgBox） */
  onMessage: (title: string, message: string) => void
  height?: number
  /** 呼ぶ側から選ぶ行（行のキー）。画面を開いたときに請求番号の行を選ぶなど（2026-12-02 No.23 請求情報で追加） */
  selectedKey?: string | null
  /** 交互の行に色を付ける（現行 FormKanri の一覧：AlternatingRowsDefaultCellStyle＝Linen。2026-12-02 見た目を現行に合わせる） */
  alternate?: boolean
  /** ボタンの列を押したとき（現行 CellContentClick）。2026-12-03 No.20 で追加 */
  onCellButton?: (row: KanriRow, key: string) => void
  /** 打ち込める列を直したとき。2026-12-03 No.18 で追加 */
  onCellEdit?: (row: KanriRow, key: string, value: string) => void
  /** 交互の行の背景色（現行 AlternatingRowsDefaultCellStyle.BackColor。列の色より優先＝DataGridView と同じ）。2026-12-03 No.18 で追加 */
  alternateBg?: string
  /** 見出しのクリックで並べ替えない（現行 SortMode = NotSortable）。2026-12-04 No.51・52 で追加 */
  noSort?: boolean
  /** 行番号の列を出さない（現行 RowHeadersVisible = False）。2026-12-04 No.58 補償金請求明細で追加 */
  noRowNum?: boolean
  /**
   * 列の見出しをドラッグして列の順番を入れ替えられる（現行 FormKanri の AllowUserToOrderColumns = True）。
   * 順番は列幅と同じく画面ごとに保存する（現行は ini の ColumnDisplayIndex）。
   * 2026-12-04 古屋さん依頼「取りこぼし一覧の残り：一覧の列の順番の保存」
   */
  orderable?: boolean
  /**
   * 押したセルだけを青くする（現行 SelectionMode が既定の RowHeaderSelect・CellSelect の一覧）。行の見出し（行番号）を押すと行全体。
   * 指定しないと行全体を青くする（現行 FullRowSelect）。
   * 2026-12-04 古屋さん依頼「ボタンと選択の色の差がある」
   */
  cellSelect?: boolean
  /**
   * 見出しを平らな色で描く（現行 EnableHeadersVisualStyles = False と ColumnHeadersDefaultCellStyle）。
   * 例：FormKanri の一覧は茶色（SaddleBrown）・白い文字・9pt・左寄せ。指定しないと Windows の見出し（白）。
   * 2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
   */
  headStyle?: CSSProperties
  /**
   * 列固定（現行 FormKanri の chkKotei・SetKotei）。true にした時の青いセルの列まで（表示の順で左から）を横に動かないようにし、
   * 見出しと列を LightGray（見出しの文字は黒）にする。固定した列は画面ごとに覚える（現行は ini の KoteiIndex。Web版はブラウザ：kanri:<storageKey>:kotei）。
   * 2026-12-04 古屋さん依頼「全体見直して　グリッドや色など」
   */
  kotei?: boolean
}

const OPS: { op: Op; label: string }[] = [
  { op: 'eq', label: '＝' },
  { op: 'zenpo', label: '≒' },
  { op: 'fukumu', label: '◎' },
  { op: 'ijo', label: '≧' },
  { op: 'ika', label: '≦' },
]

/**
 * 1行の高さ（px）。件数が多い一覧（顧客照会は条件なしで約3.7万行）でも重くならないよう、
 * 見えている範囲の行だけを描く（現行の DataGridView も同じく見えている所だけ描いている）。
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
const ROW_H = 21
/** 見えている範囲の前後に余分に描く行数 */
const OVERSCAN = 20

function load<T>(key: string, fallback: T): T {
  try {
    const s = localStorage.getItem(key)
    return s ? (JSON.parse(s) as T) : fallback
  } catch {
    return fallback
  }
}

function save(key: string, value: unknown) {
  localStorage.setItem(key, JSON.stringify(value))
}

function compare(a: unknown, b: unknown): number {
  if (a === b) return 0
  if (a === null || a === undefined || a === '') return -1
  if (b === null || b === undefined || b === '') return 1
  if (typeof a === 'number' && typeof b === 'number') return a - b
  return String(a).localeCompare(String(b), 'ja')
}

/** 簡易絞込の判定（現行は SQL の WHERE。同じ意味になるよう画面で判定する） */
function match(v: unknown, op: Op, text: string): boolean {
  const s = v === null || v === undefined ? '' : String(v)
  switch (op) {
    case 'eq':
      return s === text
    case 'zenpo':
      return s.startsWith(text)
    case 'fukumu':
      return s.includes(text)
    case 'ijo':
      return typeof v === 'number' && !Number.isNaN(Number(text)) ? v >= Number(text) : s >= text
    case 'ika':
      return typeof v === 'number' && !Number.isNaN(Number(text)) ? v <= Number(text) : s <= text
  }
}

export default function KanriList({
  columns,
  rows,
  rowKey,
  storageKey,
  onOpen,
  onViewChange,
  onSelect,
  rowStyle,
  hideToolbar = false,
  startEmpty = true,
  toolbar,
  onMessage,
  height = 480,
  selectedKey,
  alternate = false,
  onCellButton,
  onCellEdit,
  alternateBg,
  noSort = false,
  noRowNum = false,
  orderable = false,
  cellSelect = false,
  headStyle,
  kotei,
}: Props) {
  const sk = (name: string) => `kanri:${storageKey}:${name}`

  const [showAll, setShowAll] = useState(!startEmpty)
  const [filter, setFilter] = useState<{ key: string; op: Op; text: string } | null>(null)
  const [field, setField] = useState<string>(() => load(sk('field'), ''))
  const [op, setOp] = useState<Op>('eq')
  const [value, setValue] = useState('')
  const [history, setHistory] = useState<string[]>(() => load(sk('history'), []))
  const [sort, setSort] = useState<SortKey[]>([])
  const [widths, setWidths] = useState<Record<string, number>>(() => load(sk('widths'), {}))
  // 列の順番（列の key の並び。保存したあとで増えた列は後ろに足す）
  const [order, setOrder] = useState<string[]>(() => (orderable ? load(sk('order'), []) : []))
  const dragKey = useRef<string | null>(null)
  const cols = useMemo(() => {
    if (!orderable || order.length === 0) return columns
    const pos = (k: string) => {
      const i = order.indexOf(k)
      return i < 0 ? order.length : i
    }
    return columns.map((c, i) => ({ c, i })).sort((a, b) => pos(a.c.key) - pos(b.c.key) || a.i - b.i).map((x) => x.c)
  }, [columns, order, orderable])
  const [selected, setSelected] = useState<string | null>(null)
  // 青いセルの列（cellSelect のとき。'*' は行全体＝行の見出しを押したとき。null は先頭の列＝現行 CurrentCell(0, 行)）
  const [selCol, setSelCol] = useState<string | null>(null)
  // 固定した列（表示の順の位置。-1 は固定なし）
  const [koteiIdx, setKoteiIdx] = useState<number>(() => load(sk('kotei'), -1))
  const koteiFirst = useRef(true)
  const [showSortDlg, setShowSortDlg] = useState(false)
  // 絞込ダイアログ（現行 FormShiborikomi）。shibori は実行した条件（簡易絞込・全表示・解除で消す）
  const [showShiboriDlg, setShowShiboriDlg] = useState(false)
  const [shibori, setShibori] = useState<Shibori | null>(null)
  const [scrollTop, setScrollTop] = useState(0)
  const gridRef = useRef<HTMLDivElement>(null)

  const view = useMemo(() => {
    let r = showAll || filter || shibori ? rows : []
    if (filter) r = r.filter((row) => match(row[filter.key], filter.op, filter.text))
    if (shibori) {
      const keyOf = (caption: string) => columns.find((c) => c.caption === caption)?.key
      r = r.filter((row) => matchShibori(row, shibori, keyOf))
    }
    if (sort.length) {
      r = [...r].sort((a, b) => {
        for (const s of sort) {
          const c = compare(a[s.key], b[s.key])
          if (c !== 0) return s.desc ? -c : c
        }
        return 0
      })
    }
    return r
  }, [rows, showAll, filter, shibori, sort, columns])

  useEffect(() => {
    onViewChange?.(view)
  }, [view, onViewChange])

  // 一覧が入れ替わったら、選んでいた行と表示位置を戻す
  useEffect(() => {
    setSelected(null)
    onSelect?.(null)
    setScrollTop(0)
    if (gridRef.current) gridRef.current.scrollTop = 0
  }, [rows]) // eslint-disable-line react-hooks/exhaustive-deps

  // 呼ぶ側から選ぶ行（onSelect は呼ばない）。2026-12-02 No.23 請求情報で追加
  useEffect(() => {
    if (selectedKey !== undefined) setSelected(selectedKey)
  }, [selectedKey, rows])

  // 見えている範囲の行（前後に OVERSCAN 行ずつ余分に）
  const first = Math.max(0, Math.floor(scrollTop / ROW_H) - OVERSCAN)
  const last = Math.min(view.length, Math.ceil((scrollTop + height) / ROW_H) + OVERSCAN)

  const choose = (r: KanriRow) => {
    setSelected(rowKey(r))
    onSelect?.(r)
  }

  useEffect(() => save(sk('widths'), widths), [widths]) // eslint-disable-line react-hooks/exhaustive-deps

  // 列固定（現行 chkKotei_CheckedChanged：入れたら CurrentCell の列まで固定、外したら解除）。開いたときは覚えている位置のまま
  useEffect(() => {
    if (kotei === undefined) return
    if (koteiFirst.current) {
      koteiFirst.current = false
      return
    }
    const ci = selCol && selCol !== '*' ? cols.findIndex((c) => c.key === selCol) : 0
    const idx = kotei ? Math.max(0, ci) : -1
    setKoteiIdx(idx)
    save(sk('kotei'), idx)
  }, [kotei]) // eslint-disable-line react-hooks/exhaustive-deps

  // 固定した列の左の位置（行番号の列は DataGridView と同じでいつも横に動かない）
  const ROWNUM_W = noRowNum ? 0 : 41
  const stickyLeft: number[] = []
  {
    let x = ROWNUM_W
    cols.forEach((c, i) => {
      stickyLeft[i] = x
      x += widths[c.key] ?? c.width ?? 100
    })
  }
  const frozen = (i: number) => kotei === true && koteiIdx >= 0 && i <= koteiIdx
  const KOTEI_BG = '#d3d3d3' // 現行 Color.LightGray

  // 列の見出しを別の列の見出しに落としたら、その列の前（右へ動かすときは後ろ）に入れる（DataGridView と同じ）
  const dropColumn = (target: string) => {
    const from = dragKey.current
    dragKey.current = null
    if (!from || from === target) return
    const keys = cols.map((c) => c.key)
    const fi = keys.indexOf(from)
    const ti = keys.indexOf(target)
    keys.splice(fi, 1)
    keys.splice(ti, 0, from)
    setOrder(keys)
    save(sk('order'), keys)
  }

  // 簡易絞込（値の欄で Enter）
  const onValueKey = (e: KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Enter') {
      e.preventDefault()
      e.stopPropagation()
      if (!field) {
        onMessage('', '対象項目を選択してください')
        return
      }
      if (!value) return
      setFilter({ key: field, op, text: value })
      setShibori(null)
      setShowAll(false)
      save(sk('field'), field)
      // 履歴：同じ値は先頭へ移し、10件まで
      const next = [value, ...history.filter((h) => h !== value)].slice(0, 10)
      setHistory(next)
      save(sk('history'), next)
    }
    if (e.key === 'Delete' && e.shiftKey && history.includes(value)) {
      e.preventDefault()
      if (window.confirm('リストを削除しますか？')) {
        const next = history.filter((h) => h !== value)
        setHistory(next)
        save(sk('history'), next)
        setValue('')
      }
    }
  }

  // 列見出しクリック：昇順 → 降順 → 解除（現行の DataGridView と同じ順）
  const onHeaderClick = (key: string) => {
    if (noSort) return
    const cur = sort.length === 1 && sort[0].key === key ? sort[0] : null
    if (!cur) setSort([{ key, desc: false }])
    else if (!cur.desc) setSort([{ key, desc: true }])
    else setSort([])
  }

  // 列幅の変更（見出しの右端をドラッグ）
  const startResize = (key: string, startX: number, startW: number) => {
    const move = (ev: MouseEvent) => setWidths((w) => ({ ...w, [key]: Math.max(30, startW + ev.clientX - startX) }))
    const up = () => {
      window.removeEventListener('mousemove', move)
      window.removeEventListener('mouseup', up)
    }
    window.addEventListener('mousemove', move)
    window.addEventListener('mouseup', up)
  }

  // 行の選択（↑↓）と Enter で詳細
  const onGridKey = (e: KeyboardEvent<HTMLDivElement>) => {
    if (view.length === 0) return
    const i = selected === null ? -1 : view.findIndex((r) => rowKey(r) === selected)
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault()
      const n = e.key === 'ArrowDown' ? Math.min(view.length - 1, i + 1) : Math.max(0, i - 1)
      choose(view[n])
      // 選んだ行が見える位置までスクロールする（描いていない行もあるので、位置は計算で出す）
      const g = gridRef.current
      if (g) {
        const head = (g.querySelector('thead') as HTMLElement | null)?.offsetHeight ?? 0
        const top = n * ROW_H
        if (top < g.scrollTop) g.scrollTop = top
        else if (top + ROW_H > g.scrollTop + g.clientHeight - head) g.scrollTop = top + ROW_H - g.clientHeight + head
      }
    } else if (e.key === 'Enter' && i >= 0 && onOpen) {
      e.preventDefault()
      e.stopPropagation()
      onOpen(view[i])
    }
  }

  const sortMark = (key: string) => {
    const s = sort.find((x) => x.key === key)
    return s ? (s.desc ? ' ▼' : ' ▲') : ''
  }

  return (
    <div className="kanri-list">
      <div className="kanri-toolbar" style={hideToolbar ? { display: 'none' } : undefined}>
        <Button size="sm" variant="light" className="border" onClick={() => { setShowAll(true); setFilter(null); setShibori(null) }}>
          全表示
        </Button>
        <Button size="sm" variant="light" className="border" onClick={() => setShowShiboriDlg(true)}>
          絞込
        </Button>
        <Button size="sm" variant="light" className="border" onClick={() => setShowSortDlg(true)}>
          並替
        </Button>
        <select className="win-input" value={field} onChange={(e) => setField(e.target.value)} style={{ height: 24 }} aria-label="対象項目">
          <option value=""></option>
          {columns.map((c, ci) => (
            <option key={`${c.key}_${ci}`} value={c.key}>
              {c.caption}
            </option>
          ))}
        </select>
        {OPS.map((o) => (
          <label key={o.op} className="win-radio">
            <input type="radio" name={`${storageKey}-op`} checked={op === o.op} onChange={() => setOp(o.op)} />
            {o.label}
          </label>
        ))}
        <input
          className="win-input"
          style={{ width: 160, height: 24 }}
          value={value}
          list={`${storageKey}-history`}
          onChange={(e) => setValue(e.target.value)}
          onKeyDown={onValueKey}
          data-enter="self"
          aria-label="絞込の値"
        />
        <datalist id={`${storageKey}-history`}>
          {history.map((h) => (
            <option key={h} value={h} />
          ))}
        </datalist>
        <span className="ms-2">行：{view.length}</span>
        <span className="flex-grow-1" />
        {toolbar}
      </div>

      <div
        className="kanri-grid"
        ref={gridRef}
        tabIndex={0}
        onKeyDown={onGridKey}
        onScroll={(e) => setScrollTop(e.currentTarget.scrollTop)}
        style={{ maxHeight: height }}
        data-enter="self"
      >
        <table style={{ tableLayout: 'fixed' }} className={headStyle ? 'kanri-head-flat' : undefined}>
          <thead>
            <tr>
              {!noRowNum && <th className="kanri-rownum" style={{ ...headStyle, position: 'sticky', left: 0, zIndex: 3 }} />}
              {cols.map((c, ci) => {
                const w = widths[c.key] ?? c.width ?? 100
                return (
                  <th
                    key={`${c.key}_${ci}`}
                    style={{
                      width: w,
                      minWidth: w,
                      maxWidth: w,
                      ...headStyle,
                      ...(frozen(ci) ? { position: 'sticky', left: stickyLeft[ci], zIndex: 3, background: KOTEI_BG, color: '#000' } : {}),
                    }}
                    onClick={() => onHeaderClick(c.key)}
                    draggable={orderable}
                    onDragStart={(e) => {
                      dragKey.current = c.key
                      e.dataTransfer.effectAllowed = 'move'
                    }}
                    onDragOver={(e) => orderable && dragKey.current && e.preventDefault()}
                    onDrop={(e) => {
                      e.preventDefault()
                      dropColumn(c.key)
                    }}
                  >
                    {/* 2026/12/08 確認事項 112：見出しは収まらないと折り返す（2 行まで。win-theme.css の .kanri-cap） */}
                    <span className="kanri-cap">
                      {c.caption}
                      {sortMark(c.key)}
                    </span>
                    <span
                      className="kanri-resize"
                      onClick={(e) => e.stopPropagation()}
                      onMouseDown={(e) => {
                        e.preventDefault()
                        e.stopPropagation()
                        startResize(c.key, e.clientX, w)
                      }}
                    />
                  </th>
                )
              })}
            </tr>
          </thead>
          <tbody>
            {first > 0 && (
              <tr className="kanri-spacer" style={{ height: first * ROW_H }}>
                <td colSpan={cols.length + 1} />
              </tr>
            )}
            {view.slice(first, last).map((r, j) => {
              const i = first + j
              const k = rowKey(r)
              return (
                <tr
                  // 2026-12-04：行のキーが同じ行（No.53 の 計・公益・収益 など）でも警告が出ないよう、何行目かを足す
                  key={`${k}_${i}`}
                  data-row={i}
                  style={{ height: ROW_H, ...rowStyle?.(r) }}
                  className={[selected === k && (!cellSelect || selCol === '*') ? 'selected' : '', alternate && i % 2 === 1 ? 'alt-row' : ''].join(' ').trim() || undefined}
                  onClick={() => choose(r)}
                  onDoubleClick={() => onOpen?.(r)}
                >
                  {!noRowNum && (
                    // 今の行には ▶（現行 DataGridView の行見出し）。数字は右寄せ（DataGridViewAutoNum）
                    <td className="kanri-rownum" style={{ position: 'sticky', left: 0, zIndex: 1 }} onClick={() => cellSelect && setSelCol('*')}>
                      {selected === k && <span className="kanri-rowmark">▶</span>}
                      {i + 1}
                    </td>
                  )}
                  {cols.map((c, ci) => (
                    <td
                      key={`${c.key}_${ci}`}
                      className={cellSelect && selected === k && (selCol === c.key || (selCol === null && ci === 0)) ? 'selected-cell' : undefined}
                      onClick={() => cellSelect && setSelCol(c.key)}
                      style={{
                        textAlign: c.button ? 'center' : (c.align ?? (typeof r[c.key] === 'number' ? 'right' : 'left')),
                        padding: c.button || c.edit ? 0 : undefined,
                        background: alternateBg && i % 2 === 1 ? alternateBg : c.bg,
                        // 固定した列：現行は列の地を LightGray に（交互の行は AlternatingRowsDefaultCellStyle の Linen が勝つ）。横に動かない
                        ...(frozen(ci)
                          ? {
                              position: 'sticky',
                              left: stickyLeft[ci],
                              zIndex: 1,
                              ...(selected === k && (!cellSelect || selCol === '*') ? {} : { background: alternate && i % 2 === 1 ? '#faf0e6' : KOTEI_BG }),
                            }
                          : {}),
                      }}
                    >
                      {c.edit ? (
                        <input
                          className="kanri-celledit"
                          aria-label={`${c.key}${i + 1}`}
                          value={r[c.key] === null || r[c.key] === undefined ? '' : String(r[c.key])}
                          onChange={(e) => onCellEdit?.(r, c.key, e.target.value)}
                          onKeyDown={(e) => {
                            // 現行 dgvMeisai_CellKeyDown：Enter・Tab で下の行の同じ列へ
                            if (e.key === 'Enter') {
                              e.preventDefault()
                              const next = (e.currentTarget.closest('tbody')?.querySelector(`input[aria-label="${c.key}${i + 2}"]`) ?? null) as HTMLInputElement | null
                              next?.focus()
                            }
                          }}
                          style={{ width: '100%', height: ROW_H - 2, border: 0, padding: '0 2px', font: 'inherit', background: 'transparent' }}
                        />
                      ) : c.button ? (
                        <GridButton onClick={() => onCellButton?.(r, c.key)}>
                          {c.button}
                        </GridButton>
                      ) : r[c.key] === null || r[c.key] === undefined ? (
                        ''
                      ) : c.format ? (
                        c.format(r[c.key])
                      ) : (
                        String(r[c.key])
                      )}
                    </td>
                  ))}
                </tr>
              )
            })}
            {last < view.length && (
              <tr className="kanri-spacer" style={{ height: (view.length - last) * ROW_H }}>
                <td colSpan={cols.length + 1} />
              </tr>
            )}
          </tbody>
        </table>
      </div>

      <ShiboriDialog
        show={showShiboriDlg}
        columns={columns}
        storeKey={sk('shibori')}
        onMessage={onMessage}
        onClose={(next) => {
          setShowShiboriDlg(false)
          if (next === undefined) return
          setFilter(null)
          if (next === null) {
            // 解除＝全表示（現行 btnKaijo_Click：SetShiborikomiText("")・SetZen(True)）
            setShibori(null)
            setShowAll(true)
          } else {
            setShibori(next)
            setShowAll(false)
          }
        }}
      />

      <SortDialog
        show={showSortDlg}
        columns={columns}
        current={sort}
        onClose={(next) => {
          setShowSortDlg(false)
          if (next) setSort(next)
        }}
      />
    </div>
  )
}

/** 並替（現行 FormNarabekae） */
function SortDialog({
  show,
  columns,
  current,
  onClose,
}: {
  show: boolean
  columns: KanriColumn[]
  current: SortKey[]
  onClose: (next: SortKey[] | null) => void
}) {
  const [keys, setKeys] = useState<SortKey[]>([])
  useEffect(() => {
    if (show) setKeys([0, 1, 2].map((i) => current[i] ?? { key: '', desc: false }))
  }, [show, current])

  // 配置・文字は現行 FormNarabekae.Designer.vb どおり（layouts/narabekae.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  // 「実行」「解除」は現行ではボタンの見た目のラジオボタン。押したら閉じる（「実行後にパネルを閉じる」は Web 版ではいつも閉じる）
  const items = columns.map((c) => ({ value: c.key, label: c.caption }))
  return (
    <WinDialog show={show} layout={sortLayout as DLayout} onHide={() => onClose(null)}>
      <DesignerForm
        layout={sortLayout as DLayout}
        field={(c) => {
          const m = /^(Field|Asc|Desc)(\d)$/.exec(c.n)
          if (!m) return c.n === 'chkClose' ? { checked: true, disabled: true } : undefined
          const i = Number(m[2]) - 1
          const k = keys[i] ?? { key: '', desc: false }
          const set = (patch: Partial<SortKey>) => setKeys(keys.map((x, j) => (j === i ? { ...x, ...patch } : x)))
          if (m[1] === 'Field') return { value: k.key, items, onChange: (v) => set({ key: v }) }
          return { checked: m[1] === 'Desc' ? k.desc : !k.desc, onCheck: () => set({ desc: m[1] === 'Desc' }) }
        }}
        render={{
          btnJikko: (
            <Button size="sm" variant="light" onClick={() => onClose(keys.filter((k) => k.key !== ''))}>
              実行
            </Button>
          ),
          btnKaijo: (
            <Button size="sm" variant="light" onClick={() => onClose([])}>
              解除
            </Button>
          ),
        }}
      />
    </WinDialog>
  )
}
/**
 * 絞込（現行 FormShiborikomi）。配置・文字は FormShiborikomi.Designer.vb どおり（layouts/shiborikomi.json）。
 *  - 項目は一覧の見出しから選ぶ。値・○（＝≒◎≧≦。1つだけ押せる）・×（NOT）・AND／OR
 *  - 実行：項目の無い○の行は「n番目の対象項目を選択してください」、一覧に無い項目は「項目「…」はグリッドに存在しません」
 *  - 解除：全表示にする。クリア：値・○・× を消す（項目は残す）
 *  - 条件は閉じるときにブラウザに保存し、次に開いたときに戻す（現行は ini）
 *  - 現行は一覧の横に出しっぱなしにできる小さい画面。Web版はダイアログで、実行・解除で閉じる（「実行後にパネルを閉じる」はいつも閉じる）
 * onClose：undefined＝閉じただけ、null＝解除、Shibori＝実行
 * 2026-12-04 古屋さん依頼「No.4 メニュー・共通の残り（No.65/67/68/69/70）」
 */
function ShiboriDialog({
  show,
  columns,
  storeKey,
  onMessage,
  onClose,
}: {
  show: boolean
  columns: KanriColumn[]
  storeKey: string
  onMessage: (title: string, message: string) => void
  onClose: (next: Shibori | null | undefined) => void
}) {
  const [s, setS] = useState<Shibori>(() => load(storeKey, EMPTY_SHIBORI))
  const captions = columns.filter((c) => !c.button).map((c) => c.caption)
  const items = captions.map((c) => ({ value: c, label: c }))
  const OPN: Record<string, Op> = { Equal: 'eq', Zenpo: 'zenpo', Fukumu: 'fukumu', Ijo: 'ijo', Ika: 'ika' }
  const setRow = (i: number, patch: Partial<ShiboriRow>) => setS((cur) => ({ ...cur, rows: cur.rows.map((r, j) => (j === i ? { ...r, ...patch } : r)) }))

  const close = (next: Shibori | null | undefined, cur: Shibori = s) => {
    save(storeKey, cur)
    onClose(next)
  }

  const jikko = () => {
    // 現行 ShiborikomiCheck
    const msg1 = s.rows.map((r, i) => (r.op !== '' && r.field === '' ? `${i + 1}番目の対象項目を選択してください` : '')).filter((m) => m !== '')
    if (msg1.length) {
      onMessage('', msg1.join('\n'))
      return
    }
    const bad = s.rows.map((r) => r.op !== '' && r.field !== '' && !captions.includes(r.field))
    if (bad.some((b) => b)) {
      const next = { ...s, rows: s.rows.map((r, i) => (bad[i] ? { ...r, op: '' as const, not: false } : r)) }
      setS(next)
      onMessage('', s.rows.filter((_, i) => bad[i]).map((r) => `項目「${r.field}」はグリッドに存在しません`).join('\n'))
      return
    }
    close(s)
  }

  // 押すと色が変わるボタン（現行 Appearance = Button のチェックボックス。押したときの色は ControlDarkDark）
  const toggle = (label: string, on: boolean, onClick: () => void, color?: string) => (
    <Button size="sm" variant="light" className="border p-0" style={{ width: '100%', height: '100%', fontSize: 'inherit', background: on ? '#696969' : undefined, color: on ? '#fff' : color }} onClick={onClick}>
      {label}
    </Button>
  )

  const render: Record<string, ReactNode> = {
    btnJikko: (
      <Button size="sm" variant="light" onClick={jikko}>
        実行
      </Button>
    ),
    btnKaijo: (
      <Button size="sm" variant="light" onClick={() => close(null)}>
        解除
      </Button>
    ),
    btnClear: (
      <Button size="sm" variant="light" className="border" onClick={() => setS((cur) => ({ ...cur, rows: cur.rows.map((r) => ({ ...r, value: '', op: '', not: false })) }))}>
        クリア
      </Button>
    ),
  }
  for (let i = 0; i < 5; i++) {
    const r = s.rows[i]
    for (const [name, op] of Object.entries(OPN)) {
      const label = { eq: '＝', zenpo: '≒', fukumu: '◎', ijo: '≧', ika: '≦' }[op]
      render[`${name}${i + 1}`] = toggle(label, r.op === op, () => setRow(i, { op: r.op === op ? '' : op }), '#99B4D1')
    }
    render[`Not${i + 1}`] = toggle('×', r.not, () => setRow(i, { not: !r.not }), 'HotPink')
  }

  return (
    <WinDialog show={show} layout={shiboriLayout as DLayout} onHide={() => close(undefined)}>
      <DesignerForm
        layout={shiboriLayout as DLayout}
        field={(c) => {
          const m = /^(Field|Value)(\d)$/.exec(c.n)
          if (m) {
            const i = Number(m[2]) - 1
            const r = s.rows[i]
            if (m[1] === 'Field') return { value: r.field, items: r.field !== '' && !captions.includes(r.field) ? [{ value: r.field, label: r.field }, ...items] : items, onChange: (v) => setRow(i, { field: v }) }
            return { value: r.value, onChange: (v) => setRow(i, { value: v }) }
          }
          if (c.n === 'radAnd' || c.n === 'radOr') return { checked: (c.n === 'radAnd') === s.and, onCheck: () => setS((cur) => ({ ...cur, and: c.n === 'radAnd' })) }
          if (c.n === 'chkClose') return { checked: true, disabled: true }
          return undefined
        }}
        render={render}
      />
    </WinDialog>
  )
}
