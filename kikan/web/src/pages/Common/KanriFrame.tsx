// 管理帳票の画面の枠（現行 Act.BaseForm.Kanri の FormKanri の画面全体）
//
//   上：タイトル（lblTitle）と「行：件数」
//   次の段：画面ごとの条件（PanelOther。呼ぶ側の other）／帳票テンプレートの選択（cmbExcel）・印刷・Excel書出・PDF書出・CSV書出・終了
//   下：一覧（KanriList。交互の行は Linen）
//   ・テンプレートを選び直すと、現行はそのテンプレートの SQL で読み直す（呼ぶ側の onTemplate）
//   ・前に選んだテンプレートを覚える（現行は ini。Web版はブラウザに保存）
//   ・汎用ボタン（全表示・絞込・並替）と簡易絞込は、現行で見えている画面だけ出す（hanyo）
// 2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
import { useEffect, useRef, useState, type ReactNode } from 'react'
import { Button } from 'react-bootstrap'
import KanriList, { type KanriColumn, type KanriRow } from './KanriList'

export type KanriOut = 'print' | 'excel' | 'pdf' | 'csv'

interface Props {
  title: string
  /** 現行のプログラムID（ini の名前）。列幅・テンプレートの記憶に使う */
  programId: string
  templates: string[]
  template: string
  onTemplate: (name: string) => void
  columns: KanriColumn[]
  /** 行（withIndex で __i を付けたもの） */
  rows: KanriRow[]
  /** 画面ごとの条件（現行 PanelOther） */
  other?: ReactNode
  /** 汎用ボタンと簡易絞込を出すか（既定：出さない） */
  hanyo?: boolean
  /** 出力ボタン。rows は画面に出ている順の行 */
  onOutput: (mode: KanriOut, rows: KanriRow[]) => void
  onClose: () => void
  onMessage: (title: string, message: string) => void
  loginName?: string
  /** 出さない出力ボタン（現行で Visible = False のもの）。2026-12-04 No.51・52 で追加 */
  hide?: KanriOut[]
  /** 見出しのクリックで並べ替えない（現行 NotSortable） */
  noSort?: boolean
  /** 終了の前に足すボタン（現行のチェック出力など） */
  extra?: ReactNode
  /** 帳票テンプレートの選択を出さない（現行 cmbExcel.Visible = False。先頭のテンプレートを使う）。2026-12-04 No.54 稼働率集計情報で追加 */
  hideTemplate?: boolean
  /** ボタンの段の下に足す段（現行の pnlOther2 など、画面ごとに Dock = Top で足したパネル）と、その高さ。2026-12-04 No.53 施設使用料集計で追加 */
  below?: ReactNode
  belowHeight?: number
  /**
   * 帳票テンプレートの選択のすぐ右に置くもの（現行で「表示」が PanelReportButtons にある画面：No.45・46・47・59・61）。
   * 渡すと、条件・テンプレートの選択・これの順に左から並べ、出力ボタンは右へ寄せる（現行 PanelReportButtons の cmbExcel・btnDisp・btnPrint の位置）。
   * 2026/12/07 現行アプリとの見比べで追加
   */
  afterTemplate?: ReactNode
  /**
   * 右の出力ボタンの段（現行 PanelReportButtons）を、現行の座標どおりに置くとき（No.51・52：505×56 の中に cmbExcel・CSV書出・チェック出力・終了）。
   * select は帳票テンプレートの選択、out は出力、close は終了。渡すと、ふつうの並び（選択・印刷〜CSV・extra・終了）の代わりにこれを出す。
   * 2026/12/07 現行アプリとの見比べで追加
   */
  reportBox?: { w: number; h: number; render: (parts: { select: ReactNode; out: (m: KanriOut) => void; close: () => void; btn: (label: string, on: () => void, w?: number) => ReactNode }) => ReactNode }
}

export default function KanriFrame(p: Props) {
  const view = useRef<KanriRow[]>([])
  const [count, setCount] = useState(0)
  const key = `kanri:${p.programId}:template`
  // 列固定（現行 chkKotei。Appearance = Button の CheckBox）。開いたときは覚えている固定のまま（KanriList と同じ保存先）
  const [kotei, setKotei] = useState(() => {
    try {
      return Number(JSON.parse(localStorage.getItem(`kanri:${p.programId}:kotei`) ?? '-1')) >= 0
    } catch {
      return false
    }
  })

  // 現行：前回のテンプレートがあればそれ、無ければ一つ目
  useEffect(() => {
    if (p.templates.length === 0) return
    const last = localStorage.getItem(key)
    const pick = last && p.templates.includes(last) ? last : p.templates[0]
    if (pick !== p.template) p.onTemplate(pick)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [p.templates])

  // 帳票テンプレートの選択（現行 cmbExcel）。reportBox の画面では現行の座標の所に置く
  const templateSelect = (
    <select
      className="win-input"
      style={{ width: 156, height: 22, display: p.hideTemplate ? 'none' : undefined }}
      value={p.template}
      aria-label="帳票テンプレート"
      onChange={(e) => {
        localStorage.setItem(key, e.target.value)
        p.onTemplate(e.target.value)
      }}
    >
      {p.templates.map((t) => (
        <option key={t} value={t}>
          {t}
        </option>
      ))}
          </select>
  )

  const btn = (label: string, on: () => void) => (
    <Button size="sm" variant="light" className="border" style={{ width: 75, height: 22, padding: 0 }} onClick={on}>
      {label}
    </Button>
  )

  return (
    <div className="d-flex flex-column" style={{ height: '100vh' }}>
      <div className="d-flex align-items-center" style={{ height: 35, background: '#b4b4b4', padding: '0 12px' }}>
        <span style={{ fontSize: 16, fontWeight: 'bold' }}>{p.title}</span>
        <span className="flex-grow-1" />
        <span style={{ fontSize: 12 }}>行：{count}</span>
      </div>
      <div className="d-flex align-items-center gap-2" style={{ minHeight: 31, padding: '2px 6px', flexWrap: 'wrap' }}>
        {/* 列固定（現行 PanelKotei の chkKotei：左端・51×22）。2026-12-04 古屋さん依頼「全体見直して　グリッドや色など」 */}
        <button
          type="button"
          className="win-btn"
          aria-pressed={kotei}
          style={{ width: 51, height: 22, padding: 0, fontSize: 12, borderRadius: 0, ...(kotei ? { background: 'var(--win-btn-down)', borderColor: 'var(--win-btn-down-border)' } : {}) }}
          onClick={() => setKotei((v) => !v)}
        >
          列固定
        </button>
        <div className={`d-flex align-items-center gap-2${p.afterTemplate ? '' : ' flex-grow-1'}`} style={{ fontSize: 12 }}>
          {p.other}
        </div>
        {p.reportBox && (
          <div style={{ position: 'relative', width: p.reportBox.w, height: p.reportBox.h, flexShrink: 0, fontSize: 12 }}>
            {p.reportBox.render({ select: templateSelect, out: (m) => p.onOutput(m, view.current), close: p.onClose, btn: (label, on, w) => (
              <Button size="sm" variant="light" className="border" style={{ width: w ?? 75, height: 22, padding: 0 }} onClick={on}>
                {label}
              </Button>
            ) })}
          </div>
        )}
        {!p.reportBox && templateSelect}
        {p.afterTemplate && (
          <>
            {p.afterTemplate}
            <span className="flex-grow-1" />
          </>
        )}
        {!p.reportBox && (
          <>
            {!p.hide?.includes('print') && btn('印刷', () => p.onOutput('print', view.current))}
            {!p.hide?.includes('excel') && btn('Excel書出', () => p.onOutput('excel', view.current))}
            {!p.hide?.includes('pdf') && btn('PDF書出', () => p.onOutput('pdf', view.current))}
            {!p.hide?.includes('csv') && btn('CSV書出', () => p.onOutput('csv', view.current))}
            {p.extra}
            {btn('終了', p.onClose)}
          </>
        )}
      </div>
      {p.below && <div style={{ height: p.belowHeight ?? 0, position: 'relative', flexShrink: 0, overflowX: 'auto', overflowY: 'hidden' }}>{p.below}</div>}
      {/* 一覧は「管理帳票」のタブの中（現行 MainTabControl の TabPage1。Text は各画面で「管理帳票」） */}
      <div className="flex-grow-1 d-flex flex-column" style={{ minHeight: 0, padding: '0 4px' }}>
        <div className="d-flex" style={{ flexShrink: 0 }}>
          <span className="win-tab-header active" style={{ display: 'inline-flex', alignItems: 'center', cursor: 'default' }}>
            管理帳票
          </span>
        </div>
        <div className="win-tab-page" style={{ flexGrow: 1, minHeight: 0, padding: 3, background: '#fff', marginTop: -1 }}>
        <KanriList
          kotei={kotei}
          columns={p.columns}
          rows={p.rows}
          rowKey={(r) => String(r.__i)}
          storageKey={p.programId}
          startEmpty={false}
          hideToolbar={!p.hanyo}
          alternate
          orderable
          // 現行 FormKanri の MainDataGrid：見出しは茶色・白い文字・9pt・左寄せ（EnableHeadersVisualStyles = False）。
          // 選び方は既定（RowHeaderSelect）＝押したセルだけ青い。行番号を押すと行全体。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
          headStyle={{ background: '#8b4513', color: '#fff', fontSize: '9pt', textAlign: 'left' }}
          cellSelect
          noSort={p.noSort}
          height={Math.max(200, window.innerHeight - 160 - (p.below ? (p.belowHeight ?? 0) : 0))}
          onViewChange={(v) => {
            view.current = v
            setCount(v.length)
          }}
          onMessage={p.onMessage}
        />
        </div>
      </div>
      <div className="win-status border">
        <span className="win-status-item">{p.title}</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{p.loginName ?? ''}</span>
      </div>
    </div>
  )
}

/** 行に通し番号（__i）を付ける（同じキーの行があっても一覧で区別できるように） */
export const withIndex = (rows: KanriRow[]): KanriRow[] => rows.map((r, i) => ({ ...r, __i: i }))

/** API の列（SQL の列。num は数の列） */
export interface KanriCol {
  name: string
  num: boolean
}

const comma = (v: unknown) => (typeof v === 'number' ? v.toLocaleString('ja-JP') : v == null ? '' : String(v))

/**
 * API の列から一覧の列を作る（数の列は右寄せ）。commaCols は「#,0」の書式（現行 DefaultCellStyle.Format = "#,0"）
 * 2026-12-04 No.45～52：画面ごとに列を書かないため
 */
export const toColumns = (cols: KanriCol[] | undefined, commaCols: string[] = []): KanriColumn[] =>
  (cols ?? []).map((c) => ({
    key: c.name,
    caption: c.name,
    width: 100,
    align: c.num || commaCols.includes(c.name) ? 'right' : 'left',
    ...(commaCols.includes(c.name) ? { format: comma } : {}),
  }))
