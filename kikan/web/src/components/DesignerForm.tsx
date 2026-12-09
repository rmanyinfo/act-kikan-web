// 現行の画面設計（Designer.vb）をそのまま描く共通部品
//
// 置き場所・大きさ・文字・色は layouts/*.json（tools/designer/designer2json.php --layout で Designer.vb から作る）。
// 画面ごとに書くのは、値のつなぎ（field）・ボタンの動き（onButton）・一覧など特別な部品（render）だけ。
//
//   <DesignerForm layout={layout} field={bind} onButton={click} render={{ dgvList: <KanriList … /> }} />
//
// GroupBox・Panel・TabPage の中の部品の座標は、現行と同じく親の左上からの相対。
// 2026-12-02 古屋さん依頼「他の画面も Designer.vb の座標どおりに合わせる」
import { useEffect, useMemo, useRef, useState, type ChangeEvent, type CompositionEvent, type CSSProperties, type KeyboardEvent, type MouseEvent, type ReactNode, type Ref } from 'react'
import { Button } from 'react-bootstrap'
import type { Message } from '../api'
import { focusableElements, moveFocus } from '../lib/useEnterNext'
import { applyLimit } from './inputLimit'
import MessageDialog from './MessageDialog'
import { Pos, PosGroup, ptPx } from './Pos'

export interface DCtl {
  n: string
  t: string
  p?: string
  x?: number
  y?: number
  w?: number
  h?: number
  pt?: number
  b?: boolean
  text?: string
  bc?: string
  fc?: string
  ta?: string
  hide?: boolean
  ro?: boolean
  ml?: boolean
  max?: number
  /** CustomTextBox の MaxByteLength（Shift_JIS のバイト数の上限） */
  mb?: number
  /** CustomTextBox の NumericOnly（'n'）・NumericHyphenOnly（'nh'） */
  num?: string
  dock?: string
  auto?: boolean
  /** BorderStyle（'1'＝FixedSingle、'3d'＝Fixed3D） */
  bs?: string
  /** ComboBox の DropDownList（Windows では灰色のボタンのような見た目）。2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」 */
  dd?: boolean
  /** FlatStyle（'f'＝Flat、'p'＝Popup） */
  fs?: string
  /** CheckBox・RadioButton の Appearance.Button（ボタンのように見える）。2026-12-04 古屋さん依頼「チェックボックスの見た目を現行に合わせる」 */
  ap?: boolean
  /** CheckBox・RadioButton の FlatAppearance.CheckedBackColor（印を付けたときの背景色） */
  cbc?: string
  /** TabIndex（Tab キーで動く順）。2026-12-04 古屋さん依頼「見た目合わせの続き」 */
  ti?: number
  /** TabStop が False（Tab・Enter で止まらない） */
  ts?: boolean
  /** ボタン・チェックボックスの UseVisualStyleBackColor が False（BackColor で塗る）。2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」 */
  nv?: boolean
  /** DateTimePicker の CustomFormat（Format = Custom のとき。無ければ Long） */
  df?: string
  /** 複数行の TextBox の ScrollBars（Vertical・Horizontal・Both） */
  sb?: string
  /** FlatAppearance.BorderColor（Flat の枠の色。無ければ文字の色） */
  fbc?: string
}

export interface DLayout {
  form: { w: number; h: number; pt: number; back: string | null; text: string }
  ctls: DCtl[]
}

/** 入力欄のつなぎ */
export interface FieldBind {
  value?: string
  checked?: boolean
  onChange?: (v: string) => void
  onCheck?: (v: boolean) => void
  /** ComboBox の候補（value は保存する値、label は出す文字） */
  items?: { value: string; label: string }[]
  /** ComboBox の空の行を出さない */
  noBlank?: boolean
  type?: 'text' | 'date' | 'password'
  readOnly?: boolean
  disabled?: boolean
  maxLength?: number
  inputMode?: 'numeric' | 'decimal' | 'text'
  align?: 'left' | 'right' | 'center'
  onKeyDown?: (e: KeyboardEvent<HTMLInputElement>) => void
  /** コンボを押したとき（現行 MouseDown。preventDefault で一覧を開かない）2026-12-04 No.12 の cmbHeya_MouseDown */
  onMouseDown?: (e: MouseEvent<HTMLSelectElement>) => void
  onBlur?: () => void
  inputRef?: Ref<HTMLInputElement>
  placeholder?: string
  style?: CSSProperties
}

/**
 * 部品の名前から値の名前を探す（現行の名前の付け方：txt＋枠の頭文字＋列名、例 txtUsichkj → sichkj、dtpEntymd → entymd）
 * 見つからなければ undefined
 */
export function keyOf(name: string, values: Record<string, unknown>): string | undefined {
  const rest = name.replace(/^(txt|cmb|dtp|chk|rad|rbt|num|msk)/, '')
  if (rest === name) return undefined
  const lc = (s: string) => s.charAt(0).toLowerCase() + s.slice(1)
  return [lc(rest), rest.slice(1), lc(rest.slice(1)), rest.toLowerCase()].find((k) => k !== '' && k in values)
}

/** 現行の色の名前（Color・SystemColors）→ CSS */
const SYS: Record<string, string> = {
  WindowFrame: '#646464',
  HighlightText: '#FFFFFF',
  Highlight: '#0078D7',
  ControlText: '#000000',
  WindowText: '#000000',
  ActiveCaptionText: '#000000',
  ActiveCaption: '#99B4D1',
  InactiveCaption: '#BFCDDB',
  Control: '#F0F0F0',
  ControlLight: '#E3E3E3',
  ControlLightLight: '#FFFFFF',
  ControlDark: '#A0A0A0',
  ControlDarkDark: '#696969',
  Window: '#FFFFFF',
  HotTrack: '#0066CC',
  Info: '#FFFFE1',
  GradientActiveCaption: '#B9D1EA',
  ButtonFace: '#F0F0F0',
  ButtonHighlight: '#FFFFFF',
  MenuHighlight: '#3399FF',
  GrayText: '#6D6D6D',
  // 2026-12-04 古屋さん依頼「チェックボックスの見た目を現行に合わせる」：足りなかった色（Windows 10/11 の値）
  GradientInactiveCaption: '#D7E4F2',
  ActiveBorder: '#B4B4B4',
  Menu: '#F0F0F0',
}

export function winColor(c?: string | null): string | undefined {
  if (!c) return undefined
  // 2026-12-04 古屋さん依頼「チェックボックスの見た目を現行に合わせる」：Designer は FromArgb(CType(CType(192, Byte), Integer), …) と書くので、CType を外してから読む（前は読めず色が付かなかった）
  const plain = c.replace(/CType\(\s*CType\(\s*(\d+)\s*,\s*Byte\s*\)\s*,\s*Integer\s*\)/g, '$1').replace(/CType\(\s*(\d+)\s*,\s*\w+\s*\)/g, '$1')
  const m = /FromArgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*(\d+)\s*)?\)/.exec(plain)
  if (m) return m[4] !== undefined ? `rgb(${m[2]}, ${m[3]}, ${m[4]})` : `rgb(${m[1]}, ${m[2]}, ${m[3]})`
  return SYS[c] ?? c
}

/**
 * DateTimePicker の見える文字（2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」）
 *   ・Format が Long（Designer に書いていない）：日本の長い日付「yyyy年M月d日」。月・日が 1 桁なら前に空白（現行の画面と同じ「2026年 1月 5日」）
 *   ・Custom：CustomFormat の yyyy・MM・M・dd・d を置き換える
 *   ・CustomFormat が " "（空に見せる）のものは、現行は値を入れるときに Long に戻す（No.9 dtpMoshikomi など）ので、値があれば Long
 */
export function dtpText(value: string, df?: string): string {
  const m = /^(\d{4})-(\d{2})(?:-(\d{2}))?/.exec(value)
  if (!m) return ''
  const [y, mo, d] = [m[1], Number(m[2]), Number(m[3] ?? 1)]
  const sp = (n: number) => (n < 10 ? ` ${n}` : String(n))
  if (df === undefined || df.trim() === '') return `${y}年${sp(mo)}月${sp(d)}日`
  return df.replace(/yyyy|MM|M|dd|d/g, (t) => (t === 'yyyy' ? y : t === 'MM' ? String(mo).padStart(2, '0') : t === 'M' ? String(mo) : t === 'dd' ? String(d).padStart(2, '0') : String(d)))
}

/**
 * 2026-12-04 古屋さん依頼「表示の崩れがある　全体見直して」：ボタンの文字が 100% の表示で 1 行に収まるなら、折り返さない。
 * ブラウザの表示倍率を 90% などにすると、文字の幅が少し広くなり「預り金 あり」が 2 行になっていた（現行は 1 行）。
 * 文字の幅は表示倍率に左右されない canvas で測る。収まらない文字（現行も折り返すもの）と、改行のある文字はそのまま
 */
let measureCtx: CanvasRenderingContext2D | null = null
function keepOneLine(el: HTMLButtonElement | null, caption: string) {
  if (!el) return
  if (caption.includes('\n') || caption === '') {
    el.style.whiteSpace = 'pre-line'
    return
  }
  requestAnimationFrame(() => {
    if (!el.isConnected) return
    measureCtx ??= document.createElement('canvas').getContext('2d')
    if (!measureCtx) return
    const s = getComputedStyle(el)
    measureCtx.font = s.font
    const avail = el.clientWidth - parseFloat(s.paddingLeft) - parseFloat(s.paddingRight)
    el.style.whiteSpace = measureCtx.measureText(caption).width <= avail ? 'pre' : 'pre-line'
  })
}

/** 使えない部品の文字の色（SystemColors.GrayText） */
const GRAY_TEXT = '#6D6D6D'

const ALIGN: Record<string, CSSProperties> = {
  TL: { alignItems: 'flex-start', justifyContent: 'flex-start' },
  TC: { alignItems: 'flex-start', justifyContent: 'center', textAlign: 'center' },
  TR: { alignItems: 'flex-start', justifyContent: 'flex-end', textAlign: 'right' },
  ML: { alignItems: 'center', justifyContent: 'flex-start' },
  MC: { alignItems: 'center', justifyContent: 'center', textAlign: 'center' },
  MR: { alignItems: 'center', justifyContent: 'flex-end', textAlign: 'right' },
  BL: { alignItems: 'flex-end', justifyContent: 'flex-start' },
  BC: { alignItems: 'flex-end', justifyContent: 'center', textAlign: 'center' },
  BR: { alignItems: 'flex-end', justifyContent: 'flex-end', textAlign: 'right' },
}

const lines = (s?: string) =>
  (s ?? '').split('\n').map((t, i, a) => (
    <span key={i}>
      {t}
      {i < a.length - 1 && <br />}
    </span>
  ))

interface Props {
  layout: DLayout
  /** 値のつなぎ（TextBox・ComboBox・DateTimePicker・CheckBox・RadioButton） */
  field?: (c: DCtl) => FieldBind | undefined
  /** ボタンを押したとき */
  onButton?: (name: string) => void
  /** ボタンを押せないとき true */
  disabled?: (name: string) => boolean
  /** 部品ごとに描くもの（一覧・Web 版で足した部品など）。null で描かない */
  render?: Record<string, ReactNode | ((c: DCtl) => ReactNode) | null>
  /** 文字を差し替える（Label・Button・GroupBox） */
  text?: (c: DCtl) => string | undefined
  /** ボタンの見た目を足す（例：押した印 win-on） */
  buttonClass?: (name: string) => string | undefined
  /** 現行で Visible=False だが Web 版で出す（または逆に隠す）部品 */
  show?: Record<string, boolean>
  /** 背景色を変える（現行の画面の BackColor を使わないとき） */
  back?: string
  /** 画面に重ねる Web 版だけの部品 */
  children?: ReactNode
  /** タブを切り替えたとき（TabControl の名前と何枚目か。0 から）。2026-12-03 No.24 で追加：タブで動きが変わる画面用 */
  onTab?: (name: string, index: number) => void
  /**
   * 使えなくする部品の名前（現行の Enabled = False）。GroupBox・Panel・TabPage なら中の部品も全部使えない（文字も灰色）。
   * 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行は枠（grpXXX.Enabled）ごと使えなくする画面が多い
   */
  off?: (name: string) => boolean
}

export default function DesignerForm({ layout, field, onButton, disabled, render, text, buttonClass, show, back, children, onTab, off }: Props) {
  const [tabs, setTabs] = useState<Record<string, number>>({})
  // 入力制限（現行 CustomTextBox。2026-12-04 古屋さん依頼「共通の残り」）
  const [limitMsg, setLimitMsg] = useState<Message[]>([])
  const pasted = useRef<string | undefined>(undefined)
  const composing = useRef<{ n: string; prev: string } | undefined>(undefined)
  const kids = (parent?: string) => layout.ctls.filter((c) => (c.p ?? undefined) === parent)
  // 2026-12-04 古屋さん依頼「見た目合わせの続き」：Tab・Enter で動く順は現行の TabIndex の順（親の TabIndex → 子の TabIndex）。
  // 部品は重なりの順に描くので、順番は data-tk で渡して moveFocus が並べ替える
  const tks = useMemo(() => {
    const by = new Map(layout.ctls.map((c) => [c.n, c]))
    const memo = new Map<string, string>()
    const tkOf = (c: DCtl, depth = 0): string => {
      const hit = memo.get(c.n)
      if (hit !== undefined) return hit
      const own = String(c.ti ?? 99999).padStart(5, '0')
      const parent = c.p && depth < 20 ? by.get(c.p) : undefined
      const v = parent ? `${tkOf(parent, depth + 1)}.${own}` : own
      memo.set(c.n, v)
      return v
    }
    return new Map(layout.ctls.map((c) => [c.n, tkOf(c)]))
  }, [layout])
  const rootRef = useRef<HTMLDivElement>(null)
  // 現行は画面を開くと TabIndex がいちばん小さい部品に入る。画面（呼ぶ側）が自分で入れたときはそちらのまま
  useEffect(() => {
    const root = rootRef.current
    const a = document.activeElement
    if (!root || (a && a !== document.body && !root.contains(a))) return
    if (a && root.contains(a)) return
    focusableElements(root)[0]?.focus({ preventScroll: true })
  }, [])

  // dim＝親の枠が使えない（現行は子の部品も使えない・文字は灰色）
  const draw = (c: DCtl, dim = false): ReactNode => {
    const visible = show?.[c.n] ?? !c.hide
    if (!visible) return null
    const d = dim || !!off?.(c.n)
    const sub = (k: DCtl) => draw(k, d)
    const r = render?.[c.n]
    if (r === null) return null
    const box = { x: c.x ?? 0, y: c.y ?? 0, w: c.w, h: c.h, tk: tks.get(c.n), noTab: c.ts === false }
    const font: CSSProperties = { fontSize: c.pt ? ptPx(c.pt) : undefined, fontWeight: c.b ? 'bold' : undefined, color: d ? GRAY_TEXT : winColor(c.fc) }
    if (r !== undefined) {
      return (
        <Pos key={c.n} {...box} style={font}>
          {typeof r === 'function' ? r(c) : r}
        </Pos>
      )
    }
    const caption = text?.(c) ?? c.text ?? ''
    const f = field?.(c)
    switch (c.t) {
      case 'Label':
        // 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：Label は親の色で塗る（現行の Label は透明でない）。重なった部品を隠す（No.8「アラート ：」の「：」は lblAlert に隠れる）
        return (
          <Pos key={c.n} {...box} noFill className="label" style={{ ...font, background: winColor(c.bc) ?? 'inherit', display: 'flex', ...(c.ta ? ALIGN[c.ta] : {}), whiteSpace: c.auto ? 'nowrap' : 'normal', border: c.bs ? (c.bs === '3d' ? '2px inset #a0a0a0' : '1px solid #000') : undefined }}>
            <span>{lines(caption)}</span>
          </Pos>
        )
      case 'Button': {
        // 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：UseVisualStyleBackColor が True の標準のボタンは、
        // BackColor（Menu など）を書いてあっても Windows の標準の色（ほぼ白）で描かれる。BackColor で塗るのは nv（False）か Flat・Popup のときだけ
        const paint = !!c.bc && (!!c.nv || c.fs === 'f' || c.fs === 'p')
        const bc = (paint && c.bc === 'WindowFrame' ? 'win-dark' : '') + (c.fs === 'f' && c.fbc ? ' win-flat-fixed' : '') + (c.fs === 'f' ? ' win-flat' : c.fs === 'p' ? ' win-popup' : '')
        const style: CSSProperties = paint && c.bc !== 'WindowFrame' && c.bc !== 'Control' ? { background: winColor(c.bc) } : {}
        return (
          <Pos key={c.n} {...box} style={font}>
            <Button
              variant="light"
              className={`${bc} ${buttonClass?.(c.n) ?? ''}`}
              // Flat の枠は FlatAppearance.BorderColor、無ければ文字の色（--win-flat-border・win-flat-fixed は win-theme.css）
              style={{ ...style, color: winColor(c.fc), whiteSpace: 'pre-line', ...(c.fs === 'f' ? ({ '--win-flat-border': winColor(c.fbc ?? c.fc) ?? '#000' } as CSSProperties) : {}) }}
              disabled={d || (disabled?.(c.n) ?? !onButton)}
              data-name={c.n}
              ref={(el: HTMLButtonElement | null) => keepOneLine(el, caption)}
              onClick={() => onButton?.(c.n)}
            >
              {caption}
            </Button>
          </Pos>
        )
      }
      case 'TextBox':
      case 'NumericUpDown': {
        // 現行 CustomTextBox の入力制限（mb・num）。日本語入力の途中は調べず、確定したときに調べる
        const lim = c.t === 'TextBox' && f?.onChange && (c.mb || c.num) ? { mb: c.mb, num: c.num } : undefined
        const put = (prev: string, v: string, isPaste: boolean) => {
          if (!lim) return f?.onChange?.(v)
          const r = applyLimit(prev, v, lim, isPaste)
          if (r.message) setLimitMsg([{ title: '入力制限', message: r.message }])
          if (r.value !== null) f?.onChange?.(r.value)
          else if (prev !== (f?.value ?? '')) f?.onChange?.(prev)
        }
        const onText = (e: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
          if (composing.current?.n === c.n) return f?.onChange?.(e.target.value)
          const isPaste = pasted.current === c.n
          pasted.current = undefined
          put(f?.value ?? '', e.target.value, isPaste)
        }
        const limitEvents = lim
          ? {
              onPaste: () => {
                pasted.current = c.n
              },
              onCompositionStart: () => {
                composing.current = { n: c.n, prev: f?.value ?? '' }
              },
              onCompositionEnd: (e: CompositionEvent<HTMLInputElement | HTMLTextAreaElement>) => {
                const prev = composing.current?.prev ?? ''
                composing.current = undefined
                put(prev, e.currentTarget.value, false)
              },
            }
          : {}
        const common = {
          className: c.t === 'NumericUpDown' ? 'win-input win-num' : 'win-input',
          // 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：画面がつないでいない欄は Designer の Text を出す（No.8 の「キャン中」）
          value: f ? (f.value ?? '') : (c.text ?? ''),
          readOnly: f?.readOnly ?? (c.ro || !f?.onChange),
          disabled: d || f?.disabled,
          maxLength: f?.maxLength ?? c.max,
          'aria-label': c.n,
          // 2026-12-04 古屋さん依頼「見た目合わせの続き」：画面で寄せを決めていない欄は、Designer の TextAlign（右寄せ・中央）どおりにする
          // ForeColor（No.8 の予約段階はピンク）：前は入力欄の CSS の黒で消えていた。使えないときは灰色（CSS）のまま
          // ScrollBars が無い複数行の欄は、スクロールバーを出さない（現行どおり）
          style: {
            textAlign: f?.align ?? (c.ta?.endsWith('R') ? 'right' : c.ta?.endsWith('C') ? 'center' : undefined),
            background: winColor(c.bc),
            color: d || f?.disabled ? undefined : winColor(c.fc),
            fontWeight: c.b ? ('bold' as const) : undefined,
            ...(c.ml ? { overflowY: c.sb === 'Vertical' || c.sb === 'Both' ? ('scroll' as const) : ('hidden' as const), overflowX: c.sb === 'Horizontal' || c.sb === 'Both' ? ('scroll' as const) : ('hidden' as const), resize: 'none' as const } : {}),
            ...f?.style,
          },
        }
        return (
          <Pos key={c.n} {...box} style={font}>
            {c.ml ? (
              <textarea {...common} {...limitEvents} onChange={onText} onBlur={f?.onBlur} />
            ) : (
              <input
                {...common}
                ref={f?.inputRef}
                type={f?.type === 'password' ? 'password' : 'text'}
                inputMode={f?.inputMode}
                placeholder={f?.placeholder}
                {...limitEvents}
                onChange={onText}
                onKeyDown={f?.onKeyDown}
                onBlur={f?.onBlur}
                autoComplete={f?.type === 'password' ? 'new-password' : 'off'}
              />
            )}
            {c.t === 'NumericUpDown' && (
              // 2026-12-04 古屋さん依頼「表示の崩れがある　全体見直して」：NumericUpDown は枠（#ABADB3）と右の上下の矢印（スピン）を出す。
              // 使えないときは灰色。矢印は現行の既定（Minimum 0・Maximum 100・Increment 1）で 1 ずつ変える
              <span className={`win-spin${common.disabled || common.readOnly ? ' off' : ''}`} aria-hidden>
                {([1, -1] as const).map((s) => (
                  <span
                    key={s}
                    className={s > 0 ? 'up' : 'down'}
                    onMouseDown={(e) => {
                      e.preventDefault()
                      if (common.disabled || common.readOnly) return
                      const v = Math.min(100, Math.max(0, (Number(f?.value ?? 0) || 0) + s))
                      f?.onChange?.(String(v))
                    }}
                  />
                ))}
              </span>
            )}
          </Pos>
        )
      }
      case 'ComboBox':
        return (
          <Pos key={c.n} {...box} style={font}>
            <select className={c.dd ? 'win-input win-ddl' : 'win-input'} value={f?.value ?? ''} disabled={d || (f?.disabled ?? !f?.onChange)} onChange={(e) => f?.onChange?.(e.target.value)} onBlur={f?.onBlur} onMouseDown={f?.onMouseDown} aria-label={c.n} style={f?.style}>
              {!f?.noBlank && <option value="" />}
              {(f?.items ?? []).map((it) => (
                <option key={it.value} value={it.value}>
                  {it.label}
                </option>
              ))}
            </select>
          </Pos>
        )
      case 'DateTimePicker':
        return (
          <Pos key={c.n} {...box} style={font}>
            {/* onBlur は 2026-12-04 No.39 で追加（現行 dtp…_Leave の範囲チェック） */}
            {/* 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：見える文字は現行の DateTimePicker の書式（Long は「2026年12月 4日」、
                Custom は CustomFormat）。入力・カレンダーはブラウザの日付の欄のまま（文字だけ透明にして上に重ねる） */}
            <input type="date" max="9999-12-31" className="win-input win-dtp" value={f?.value ?? ''} disabled={d || (f?.disabled ?? !f?.onChange)} onChange={(e) => f?.onChange?.(e.target.value)} onBlur={f?.onBlur} aria-label={c.n} style={f?.style} />
            <span className="win-dtp-text" aria-hidden="true" style={{ color: d || (f?.disabled ?? !f?.onChange) ? GRAY_TEXT : undefined }}>
              {dtpText(f?.value ?? '', c.df)}
            </span>
          </Pos>
        )
      case 'CheckBox':
      case 'RadioButton': {
        if (c.ap) {
          // 現行 Appearance.Button：ボタンのように見え、印を付けると押した見た目（Flat は FlatAppearance.CheckedBackColor の色）
          const on = f?.checked ?? false
          const no = d || (f?.disabled ?? !f?.onCheck)
          const flat = c.fs === 'f'
          // 2026-12-09 太田さんの動作検証（予約詳細のキャン中「ON と OFF の配色が逆」）：画面が色を決めたとき（現行で BackColor を変えていたとき）は
          // その色を使う（前は印を付けると灰色で塗りつぶしていた）。Flat の枠は、現行と同じく枠の色の指定が無ければ文字の色（キャン中は赤い枠になる）
          const bg = (f?.style?.background as string | undefined) ?? (on ? (c.cbc ? winColor(c.cbc) : flat ? '#E3E3E3' : 'var(--win-btn-down)') : c.bc && (c.nv || flat) ? winColor(c.bc) : flat ? 'var(--win-control)' : 'var(--win-btn)')
          const flatBorder = c.fbc ? winColor(c.fbc) : ((f?.style?.color as string | undefined) ?? winColor(c.fc) ?? '#000')
          return (
            <Pos key={c.n} {...box} noFill style={{ ...font, ...f?.style }}>
              <label className={`win-chkbtn${flat ? ' win-flat' : ''}${on ? ' win-checked' : ''}${no ? ' win-off' : ''}`} style={{ background: bg, ...ALIGN[c.ta ?? 'ML'], ...(flat ? ({ '--win-flat-border': flatBorder } as CSSProperties) : {}) }}>
                <input type={c.t === 'CheckBox' ? 'checkbox' : 'radio'} checked={on} disabled={no} onChange={(e) => f?.onCheck?.(e.target.checked)} aria-label={c.n} />
                <span>{lines(caption)}</span>
              </label>
            </Pos>
          )
        }
        return (
          <Pos key={c.n} {...box} noFill style={{ ...font, display: 'flex', alignItems: 'center', background: winColor(c.bc), ...f?.style }}>
            <label className={c.fs === 'f' ? 'win-radio win-flat' : 'win-radio'} style={{ fontSize: 'inherit' }}>
              <input
                type={c.t === 'CheckBox' ? 'checkbox' : 'radio'}
                checked={f?.checked ?? false}
                disabled={d || (f?.disabled ?? !f?.onCheck)}
                onChange={(e) => f?.onCheck?.(e.target.checked)}
              />
              {lines(caption)}
            </label>
          </Pos>
        )
      }
      case 'GroupBox':
        return (
          // 2026/12/07 現行アプリとの見比べ（No.39 の「使用日 ：」が枠の左に出ていた）：WinForms は枠の外にはみ出した部品を切って出さない。同じに切る
          <PosGroup key={c.n} {...box} box={c.n} text={caption} style={{ ...font, ...(c.bc ? { background: winColor(c.bc) } : {}), overflow: 'hidden' }}>
            {kids(c.n).map(sub)}
          </PosGroup>
        )
      case 'Panel':
        return (
          <Pos key={c.n} {...box} box={c.n} noFill style={{ background: winColor(c.bc), border: c.bs ? (c.bs === '3d' ? '2px inset #a0a0a0' : '1px solid #000') : undefined, overflow: 'hidden' }}>
            {kids(c.n).map(sub)}
          </Pos>
        )
      case 'TabControl': {
        // layouts の並びは Controls.Add の逆（先に足した部品ほど後ろ）なので、タブの順（Controls.Add の順）に戻す。2026-12-03 No.24 で直した
        // 2026-12-04 古屋さん依頼「現行のは11　11に合わせて」：BackColor の無いページ（UseVisualStyleBackColor）は Windows 11 が描く #F9F9F9
        const pages = kids(c.n).filter((k) => k.t === 'TabPage').reverse()
        const active = tabs[c.n] ?? 0
        return (
          <Pos key={c.n} {...box} noFill className="win-tabs" style={font}>
            <div className="win-tab-headers">
              {pages.map((pg, i) => (
                <button key={pg.n} type="button" className={`win-tab-header ${i === active ? 'active' : ''}`} onClick={() => {
                    setTabs((t) => ({ ...t, [c.n]: i }))
                    onTab?.(c.n, i)
                  }}>
                  {text?.(pg) ?? pg.text}
                </button>
              ))}
            </div>
            {pages[active] && (
              <div className="win-tab-page abs" style={{ left: 0, top: 20, right: 0, bottom: 0, background: winColor(pages[active].bc) ?? '#f9f9f9' }}>
                {kids(pages[active].n).map(sub)}
              </div>
            )}
          </Pos>
        )
      }
      case 'ProgressBar':
        return (
          <Pos key={c.n} {...box}>
            <progress style={{ width: '100%', height: '100%' }} value={Number(f?.value ?? 0)} max={100} />
          </Pos>
        )
      case 'DataGridView':
        // 一覧は render で渡す。渡さないときは灰色の場所だけ（DataGridView の行の無い所と同じ色）
        return <Pos key={c.n} {...box} noFill style={{ background: '#ABABAB', border: '1px solid #828790' }} />
      default:
        return null
    }
  }

  return (
    <div
      ref={rootRef}
      onKeyDown={(e) => {
        // Tab・Shift+Tab は現行の TabIndex の順（端では反対側へ回る。現行のフォームと同じ）
        const root = rootRef.current
        if (e.key !== 'Tab' || e.ctrlKey || e.altKey || e.metaKey || !root || !root.contains(e.target as Node)) return
        e.preventDefault()
        moveFocus(root, e.target as HTMLElement, !e.shiftKey)
      }}
      className="win-canvas" style={{ width: layout.form.w, height: layout.form.h, background: back ?? winColor(layout.form.back) ?? '#F0F0F0', fontSize: ptPx(layout.form.pt) }}>
      {kids(undefined).map((k) => draw(k))}
      {children}
      <MessageDialog messages={limitMsg} onClose={setLimitMsg} />
    </div>
  )
}
