// 現行の画面設計（Designer.vb の Location・Size）どおりに部品を置くための共通部品
//
//   <WinCanvas w={1584} h={861} back="#D2B48C" pt={11.25}>   … Me.ClientSize・BackColor・Font
//     <Pos x={1387} y={13} w={88} h={47}><Button …>クリア</Button></Pos>   … Location・Size
//     <PosLabel x={24} y={107} pt={12}>コード種別：</PosLabel>
//   </WinCanvas>
//
// Pos の中の Button・input・select・一覧は、枠いっぱいに広がる（win-theme.css の .pos.fill）。
// 文字の大きさは pt（Designer の Font のポイント）で書き、ptPx で px に直す（96dpi：1pt＝4/3px）。
// 2026-12-02 古屋さん依頼「グリッドやボタンの見た目が現行と違う。合わせる」
import type { CSSProperties, ReactNode } from 'react'

/** Designer の Font のポイントを px に（96dpi） */
export const ptPx = (pt: number) => Math.round((pt * 96) / 72)

/** よく使う色（現行の Color・SystemColors） */
export const WinColor = {
  tan: '#D2B48C',
  orangeRed: '#FF4500',
  windowFrame: '#646464',
  control: '#F0F0F0',
  controlLightLight: '#FFFFFF',
  linen: '#FAF0E6',
  lime: '#00FF00',
  activeCaption: '#99B4D1',
  hotTrack: '#0066CC',
} as const

interface CanvasProps {
  w: number
  h: number
  back?: string
  pt?: number
  className?: string
  style?: CSSProperties
  children: ReactNode
}

/** 画面のクライアント領域（Me.ClientSize） */
export function WinCanvas({ w, h, back, pt = 9, className, style, children }: CanvasProps) {
  return (
    <div className={`win-canvas ${className ?? ''}`} style={{ width: w, height: h, background: back, fontSize: ptPx(pt), ...style }}>
      {children}
    </div>
  )
}

interface PosProps {
  x: number
  y: number
  w?: number
  h?: number
  pt?: number
  bold?: boolean
  color?: string
  /** 中の部品を枠いっぱいに広げない */
  noFill?: boolean
  className?: string
  style?: CSSProperties
  children?: ReactNode
  /** Tab キーで動く順（現行の TabIndex を親から並べた文字。useEnterNext の moveFocus がこの順に動く）。2026-12-04 古屋さん依頼「見た目合わせの続き」 */
  tk?: string
  /** 現行の TabStop = False（Tab・Enter で止まらない） */
  noTab?: boolean
  /** 入れ物（GroupBox・Panel）の名前。地を押したときにどの入れ物か分かるように（2026-12-04 No.11 gamen_click） */
  box?: string
}

/** Location・Size どおりの場所 */
export function Pos({ x, y, w, h, pt, bold, color, noFill, className, style, children, tk, noTab, box }: PosProps) {
  return (
    <div
      data-tk={tk}
      data-box={box}
      data-notab={noTab ? '' : undefined}
      className={`pos ${noFill ? '' : 'fill'} ${className ?? ''}`}
      style={{ left: x, top: y, width: w, height: h, fontSize: pt ? ptPx(pt) : undefined, fontWeight: bold ? 'bold' : undefined, color, ...style }}
    >
      {children}
    </div>
  )
}

/**
 * GroupBox（枠と題名）。中の部品の座標は、現行と同じく GroupBox の左上からの相対で書く。
 * 枠の線は題名の文字の高さの半分だけ下から引く（WinForms の GroupBox と同じ）。
 */
export function PosGroup({ text, ...p }: PosProps & { text?: string }) {
  return (
    <Pos {...p} noFill className={`win-groupbox ${p.className ?? ''}`} style={{ background: 'inherit', ...p.style }}>
      <div className="win-groupbox-frame" />
      {text ? <span className="win-groupbox-text">{text}</span> : null}
      {p.children}
    </Pos>
  )
}

/** Panel（枠なしの入れ物。中の座標は Panel の左上からの相対） */
export function PosPanel(p: PosProps) {
  return <Pos {...p} noFill />
}

/** Label（AutoSize のときは w・h を省く） */
export function PosLabel(props: PosProps & { htmlFor?: string }) {
  const { htmlFor, children, ...rest } = props
  return (
    <Pos {...rest} noFill className={`label ${props.className ?? ''}`}>
      {htmlFor ? <label htmlFor={htmlFor}>{children}</label> : children}
    </Pos>
  )
}
