// No.114〜122 備品入力（RV0003_item）。部屋ごとに 9 種の表（No114BihinForms.ts）を、区分（午前・午後・夜間）の数だけ並べる
// 現行：shared/modules/actions/RV0003/item.php、RV0003_item_*.tpl、reservation/js/reservation_item.js
//   ・チェックを付けると、そのすぐ後ろ（数量・セットの中身など）が出る。外すと隠して、中の値を消す（現行の change のまま）
//   ・有線マイクは「必要」でケーブル、業者発注は「あり」で業者の欄、ワイヤレスマイクの本数でスタンドの欄が出る
//   ・「利用備品全区分共通」を付けている間は、入れた値・チェックを全部の区分にそろえる（このときは外しても値は消さない）
//   ・「詳細の登録を終了する」：現行 itemSubmit と同じ順で確かめ、最初の 1 つを jAlert で出す
//     入場対象 → 利用人数 → 入場料 → レイアウト → 飲食 → 業者発注 → 譜面台 → 移動アンプ … → その他ご要望
//   ・確かめは現行と同じく「チェックのすぐ後ろの値」を見る（ラベルの中のチェックは後ろが無いので、数量を見ない）
//   ・登録した値は、現行と同じく reg_項目名 で持つ（チェックは 'on'。チェックしていないもの・使えないその他ご要望は持たない）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import { Fragment, useMemo, useState, type ReactNode } from 'react'
import { useJAlert } from '../../components/JAlert'
import type { ItemForm as Form, Node } from './No114BihinForms'
import { url } from '../../base'

export type Apn = 'A' | 'P' | 'N'
export type Vals = Record<string, string>

const APN_JP: Record<Apn, string> = { A: '午前', P: '午後', N: '夜間' }
const WEEK = ['日', '月', '火', '水', '木', '金', '土']

/** 現行 $TBL_TARGET などの選択肢 */
const TBL: Record<string, string[]> = {
  tbl_target: ['', '一般公開', '関係者のみ'],
  tbl_is_there: ['', 'あり', 'なし'],
  tbl_media: ['', 'ビデオ', 'DVD'],
  tbl_color: ['', '赤', '緑'],
  tbl_need: ['', '必要', '不要'],
  tbl_cable: ['', '1m', '5m'],
  tbl_table: ['', '卓上', '床'],
  tbl_baggage: ['0', '1', '2', '3'],
}

/** 現行 $TBL_ITEMFORMS_FOR_CENTER（reg_ で持つ項目） */
export const ITEMFORMS = [
  'target', 'attend', 'fee', 'isfcnt', 'fcnt', 'syn', 'per', 'pname', 'dset', 'bamp', 'gamp', 'mamp', 'bampcnt', 'gampcnt', 'mampcnt', 'mixer', 'ismcnt', 'mcnt', 'isetc', 'isetd', 'dvd',
  'etd', 'uppiano', 'food', 'gdpiano', 'layout', 'whitebord', 'bscreen', 'mscreen', 'ispanel', 'panel', 'ispointer', 'pointer', 'comp', 'comp_no', 'project', 'screen',
  'isother', 'other', 'isstc', 'wmic', 'cable', 'iswlmic', 'wlmic', 'stmic1', 'stmic2', 'slide', 'ohp', 'supply', 'isflower', 'fsupply', 'fsupplyintime',
  'fsupplyouttime', 'iseat', 'esupply', 'esupplyintime', 'esupplyouttime', 'issign', 'ssupply', 'ssupplyintime', 'ssupplyouttime', 'isstb', 'isstbwmic',
  'stbwmic', 'isstbwlmic', 'stbwlmic', 'isstbwlmic2', 'isetb', 'etb', 'ohc', 'bigscreen', 'ptable', 'htable', 'ftable', 'mwhitebord', 'memo', 'basschair',
  'basschaircnt', 'whiteboard', 'whiteboardcnt', 'dvdplayer', 'signstand_a3', 'signstand_a3cnt', 'signstand_b4', 'signstand_b4cnt',
  'cellochair', 'cellochaircnt', 'mdcdplayer', 'mdcdplayercnt', 'baggage', 'signstand_l', 'signstand_lcnt', 'memochk',
]

/** 現行 $TBL_ITEMFORMS_CHK_FOR_CENTER（どれかに値があれば「設定済」） */
export const ITEMFORMS_CHK = [
  'target', 'attend', 'fee', 'isfcnt', 'syn', 'per', 'pname', 'dset', 'bamp', 'gamp', 'mamp', 'mixer', 'ismcnt', 'isetc', 'isetd',
  'uppiano', 'food', 'gdpiano', 'layout', 'whitebord', 'bscreen', 'mscreen', 'ispanel', 'ispointer', 'comp', 'comp_no', 'project', 'screen', 'isother',
  'isstc', 'iswlmic', 'slide', 'ohp', 'isflower', 'iseat', 'issign', 'isstb', 'isstbwmic', 'isstbwlmic', 'isstbwlmic2', 'isetb',
  'ohc', 'bigscreen', 'ptable', 'htable', 'ftable', 'mwhitebord', 'baggage', 'signstand_l', 'signstand_lcnt', 'memochk',
]

/** チェックで「すぐ後ろ」を出し入れするもの（現行 reservation_item.js の change の対象） */
const TOGGLE = new Set([
  'isfcnt', 'isetd', 'ispanel', 'ispointer', 'project', 'isother', 'iswlmic', 'comp_sp', 'isflower', 'iseat', 'issign', 'isstbwmic', 'isstbwlmic', 'ohc',
  'mamp', 'gamp', 'bamp', 'basschair', 'signstand_a3', 'signstand_b4', 'signstand_l', 'cellochair', 'mdcdplayer',
  'whiteboard', 'isstb', 'isstc', 'isetb', 'isetc_sp',
])

type El = [string, Record<string, string>, ...Node[]]
const isEl = (n: Node): n is El => typeof n !== 'string'
const cls = (n: El): string[] => (n[1].class ?? '').split(/\s+/).filter(Boolean)
const kids = (n: El): Node[] => n.slice(2) as Node[]
const isField = (n: El) => n[0] === 'select' || n[0] === 'textarea' || (n[0] === 'input' && n[1].type !== 'checkbox')

/** 木の中の、要素とそのすぐ後ろの要素（jQuery の next()） */
function walk(nodes: Node[], f: (n: El, next: El | undefined, next2: El | undefined) => void) {
  const els = nodes.filter(isEl)
  els.forEach((n, i) => {
    f(n, els[i + 1], els[i + 2])
    walk(kids(n), f)
  })
}

function descendants(n: El | undefined, f: (d: El) => void) {
  if (!n) return
  for (const c of kids(n)) {
    if (isEl(c)) {
      f(c)
      descendants(c, f)
    }
  }
}

function options(sel: El): string[] {
  const out: string[] = []
  for (const o of kids(sel)) {
    if (!isEl(o) || o[0] !== 'option') continue
    if (o[1]['data-tbl']) out.push(...(TBL[o[1]['data-tbl']] ?? []))
    else if (o[1]['data-range']) {
      const [a, b] = o[1]['data-range'].split('-').map(Number)
      for (let i = a; i <= b; i++) out.push(String(i))
    } else out.push(o[1].value ?? '')
  }
  return out
}

/** 現行 isNumeric（数字でなければ true） */
const notNumeric = (v: string) => Number.isNaN(parseInt(v, 10)) || Number.isNaN(Number(v))

/** 戻ってきたときの値（現行のテンプレートが reg_○○ から入れていた値） */
export function initialVals(form: Form, saved: Vals | undefined): Vals {
  const v: Vals = {}
  const s = saved ?? {}
  walk(form.rows, (n) => {
    const name = n[1].name
    if (!name) return
    if (n[0] === 'input' && n[1].type === 'checkbox') v[name] = s[n[1]['data-ck'] ?? name] ? 'on' : ''
    else if (n[0] === 'input' && n[1].type === 'hidden') v[name] = n[1].value ?? ''
    else if (n[0] === 'select') {
      const ops = options(n)
      const x = s[name] ?? ''
      v[name] = ops.includes(x) ? x : ops[0] ?? ''
    } else v[name] = s[name] ?? ''
  })
  return v
}

/** 登録するときに送る値（現行の form の送信と同じ：チェックしていないもの・使えないものは送らない） */
function posted(form: Form, vals: Vals): Vals {
  const out: Vals = {}
  walk(form.rows, (n) => {
    const name = n[1].name
    if (!name || !ITEMFORMS.includes(name)) return
    if (n[0] === 'input' && n[1].type === 'checkbox') {
      if (vals[name] === 'on') out[name] = 'on'
    } else if (n[0] === 'textarea' && n[1]['data-dis']) {
      if (vals[n[1]['data-dis']] === 'on') out[name] = vals[name] ?? ''
    } else out[name] = vals[name] ?? ''
  })
  return out
}

export function dateHead(taiymd: string): ReactNode {
  const y = taiymd.slice(0, 4)
  const m = taiymd.slice(4, 6)
  const d = taiymd.slice(6, 8)
  const w = new Date(Number(y), Number(m) - 1, Number(d)).getDay()
  // 現行 date_format:'%Y年%m月%d日(%a)'|regex_replace:'/0([0-9])月/':' $1月'
  const mm = m.startsWith('0') ? ` ${m[1]}` : m
  return (
    <>
      {`${y}年${mm}月${d}日(`}
      {/* 現行は <font color="#ff0000">日</font>・<font color="#0000ff">土</font> */}
      {w === 0 ? <span style={{ color: '#ff0000' }}>日</span> : w === 6 ? <span style={{ color: '#0000ff' }}>土</span> : WEEK[w]}
      {')'}
    </>
  )
}

export default function ItemForm(props: {
  taiymd: string
  cd: string
  name: string
  apns: Apn[]
  form: Form
  saved: Record<string, Vals | undefined>
  now: ReactNode
  onDone: (vals: Record<string, Vals>) => void
}) {
  const { form, apns } = props
  const { jAlert } = useJAlert()
  const [common, setCommon] = useState(false)
  const [vals, setVals] = useState<Record<string, Vals>>(() =>
    Object.fromEntries(apns.map((a) => [a, initialVals(form, props.saved[a])])),
  )

  // 項目名 → その要素・すぐ後ろの要素（チェックで出し入れするもの・確かめで見るもの）
  const info = useMemo(() => {
    const byName = new Map<string, { node: El; next?: El; next2?: El }>()
    walk(form.rows, (n, next, next2) => {
      if (n[1].name && !byName.has(n[1].name)) byName.set(n[1].name, { node: n, next, next2 })
    })
    return byName
  }, [form])

  /** 隠すときに消す（現行のまま：次がセレクトならそれを、中の文字の欄を。セットのものは中のセレクト・チェックも） */
  const clearInside = (v: Vals, n: El | undefined, what: { select?: boolean; text?: boolean; check?: boolean; self?: boolean }) => {
    if (!n) return
    if (what.self && n[0] === 'select' && n[1].name) v[n[1].name] = ''
    descendants(n, (d) => {
      const nm = d[1].name
      if (!nm) return
      if (what.select && d[0] === 'select') v[nm] = ''
      if (what.text && d[0] === 'input' && d[1].type === 'text') v[nm] = ''
      if (what.check && d[0] === 'input' && d[1].type === 'checkbox') v[nm] = ''
    })
  }

  const change = (apn: Apn, node: El, value: string) => {
    const name = node[1].name
    setVals((prev) => {
      const next: Record<string, Vals> = {}
      for (const a of apns) next[a] = { ...prev[a] }
      if (common) {
        for (const a of apns) next[a][name] = value
        return next
      }
      const v = next[apn]
      v[name] = value
      const c = cls(node)
      const it = info.get(name)
      if (node[1].type === 'checkbox' && value === '') {
        if (c.some((x) => ['isstb', 'isstc', 'isetb'].includes(x))) clearInside(v, it?.next, { select: true, check: true })
        else if (c.includes('isetc_sp')) clearInside(v, it?.next, { select: true })
        else if (c.includes('whiteboard')) {
          /* 現行は span に val("") をしていて、数量は消えない */
        } else if (c.some((x) => TOGGLE.has(x))) clearInside(v, it?.next, { self: true, text: true })
      }
      if (c.includes('wmic') && value !== '必要') clearInside(v, it?.next, { select: true })
      if (c.includes('supply') && value !== 'あり') clearInside(v, it?.next, { select: true, text: true, check: true })
      if (c.includes('wlmic')) {
        descendants(it?.next, (d) => {
          const stm = cls(d)
          if ((value !== '1' && value !== '2' && stm.includes('stm1')) || (value !== '2' && stm.includes('stm2'))) clearInside(v, d, { select: true })
        })
      }
      return next
    })
  }

  // ───── 確かめ（現行 itemSubmit） ─────
  const submit = async () => {
    const val = (apn: Apn, name: string) => vals[apn][name] ?? ''
    /** jQuery の $(chk).next().val()：後ろが無ければ undefined、項目でなければ ''（現行 jQuery 1.8 の val） */
    const nextVal = (apn: Apn, c: string): string | undefined => {
      let found: El | undefined
      let nxt: El | undefined
      walk(form.rows, (n, next) => {
        if (!found && cls(n).includes(c)) {
          found = n
          nxt = next
        }
      })
      if (!found || !nxt) return undefined
      return isField(nxt) && nxt[1].name ? val(apn, nxt[1].name) : ''
    }
    const checked = (apn: Apn, c: string) => {
      let nm: string | undefined
      walk(form.rows, (n) => {
        if (!nm && n[1].type === 'checkbox' && cls(n).includes(c)) nm = n[1].name
      })
      return nm !== undefined && val(apn, nm) === 'on'
    }
    const has = (c: string) => {
      let f = false
      walk(form.rows, (n) => {
        if (cls(n).includes(c)) f = true
      })
      return f
    }
    const nameOf = (c: string) => {
      let nm = ''
      walk(form.rows, (n) => {
        if (!nm && cls(n).includes(c) && n[1].name) nm = n[1].name
      })
      return nm
    }

    const check = (): string | null => {
      if (has('target')) for (const a of apns) if (val(a, 'target') === '') return '入場対象を選択してください。'
      for (const [c, jp] of [['attend', '利用人数'], ['fee', '入場料']] as const) {
        if (!has(c)) continue
        for (const a of apns) {
          if (val(a, c) === '') return `${jp}を入力してください。`
          if (notNumeric(val(a, c))) return `${jp}を半角数字で入力してください。`
        }
      }
      if (has('layout')) for (const a of apns) if (val(a, 'layout') === '') return 'レイアウト変更の有無を選択してください。'
      if (nameOf('food')) for (const a of apns) if (val(a, 'food') === '') return '飲食の有無を選択してください。'
      if (has('supply')) {
        for (const a of apns) {
          const s = val(a, 'supply')
          if (s === '') return '業者発注の有無を選択してください。'
          if (s === 'あり') {
            let any = false
            let err = false
            walk([info.get('supply')?.next ?? ''], (n, next) => {
              if (n[1].type === 'checkbox' && n[1].name && val(a, n[1].name) === 'on') {
                any = true
                descendants(next, (d) => {
                  if (d[0] === 'input' && d[1].type === 'text' && d[1].name && val(a, d[1].name) === '') err = true
                })
              }
            })
            if (!any) return 'いずれかの業者を選択してください。'
            if (err) return '業者名・搬入時間・搬出時間を入力してください。'
          }
        }
      }
      const simple = (c: string, msg: string) => {
        for (const a of apns) if (checked(a, c) && nextVal(a, c) === '') return msg
        return null
      }
      const order: [string, string][] = [
        ['isfcnt', 'ご利用になる譜面台の数量を入力してください。'],
        ['mamp', 'ご利用になる移動アンプの数量を入力してください。'],
        ['gamp', 'ご利用になるギターアンプの数量を入力してください。'],
        ['bamp', 'ご利用になるベースアンプの数量を入力してください。'],
      ]
      for (const [c, m] of order) {
        const e = simple(c, m)
        if (e) return e
      }
      for (const a of apns) {
        if (!checked(a, 'isstb')) continue
        if (checked(a, 'isstbwmic') && nextVal(a, 'isstbwmic') === '') return '追加有線マイクの本数を選択してください。'
        if (checked(a, 'isstbwlmic') && nextVal(a, 'isstbwlmic') === '') return 'ワイヤレスマイク（ハンド型）の本数を選択してください。'
      }
      for (const a of apns) {
        if (!checked(a, 'isstc')) continue
        if (has('wmic') && val(a, 'wmic') === '') return '音響設備セットCでご利用になる有線マイクの要不要を選択してください。'
        if (has('wmic') && val(a, 'wmic') === '必要' && has('cable') && val(a, 'cable') === '') return 'マイクケーブルの長さを選択してください。'
        if (checked(a, 'iswlmic')) {
          const w = val(a, 'wlmic')
          if (w === '') return 'ワイヤレスマイクの本数を選択してください。'
          if ((w === '1' || w === '2') && val(a, 'stmic1') === '') return 'マイクスタンド(1本目)の種類を選択してください。'
          if (w === '2' && val(a, 'stmic2') === '') return 'マイクスタンド(2本目)の種類を選択してください。'
        }
      }
      for (const a of apns) if (checked(a, 'isetc_sp') && has('dvd') && val(a, 'dvd') === '') return '映像設備セットCでご利用になるDVDプレーヤーの要不要を選択してください。'
      const order2: [string, string][] = [
        ['isetd', '映像設備セットDでご利用になる映像再生装置を選択してください。'],
        ['ispanel', 'ご利用になる展示パネルの数量を選択してください。'],
        ['ispointer', 'ご利用になるレーザーポインターの色を選択してください。'],
        ['isother', 'その他のお持込機材を入力してください。'],
        ['per', 'ご利用になる各種打楽器の名称を入力してください。'],
        ['ismcnt', 'ご利用になるマイクロホンの数量を入力してください。'],
        ['basschair', 'ご利用になるバスいすの数量を入力してください。'],
      ]
      for (const [c, m] of order2) {
        const e = simple(c, m)
        if (e) return e
      }
      // 追加ホワイトボード：現行は next().children(0).val()（span の中の数量）
      for (const a of apns) if (checked(a, 'whiteboard') && val(a, 'whiteboardcnt') === '') return 'ご利用になる追加ホワイトボードの数量を入力してください。'
      const order3: [string, string][] = [
        ['signstand_a3', 'ご利用になるサインスタンド（Ａ３）の数量を入力してください。'],
        ['signstand_b4', 'ご利用になるサインスタンド（B４）の数量を入力してください。'],
        ['signstand_l', 'ご利用になるサインスタンド（L字）の数量を入力してください。'],
        ['cellochair', 'ご利用になるチェロいすの数量を入力してください。'],
        ['mdcdplayer', 'ご利用になるMDCDプレーヤーの数量を入力してください。'],
      ]
      for (const [c, m] of order3) {
        const e = simple(c, m)
        if (e) return e
      }
      for (const a of apns) if (checked(a, 'memochk') && val(a, 'memo') === '') return '「その他ご要望」をご入力ください。'
      return null
    }

    const err = check()
    if (err) {
      await jAlert(err, 'エラー')
      return
    }
    props.onDone(Object.fromEntries(apns.map((a) => [a, posted(form, vals[a])])))
  }

  // ───── 描く ─────
  const shown = (apn: Apn, n: El, prev?: El, prev2?: El): boolean => {
    const v = vals[apn]
    if (prev && prev[0] === 'input' && prev[1].type === 'checkbox' && cls(prev).some((c) => TOGGLE.has(c))) return v[prev[1].name] === 'on'
    if (prev2 && prev2[0] === 'input' && cls(prev2).includes('isetb')) return v[prev2[1].name] === 'on'
    if (prev && prev[0] === 'select' && cls(prev).includes('wmic')) return v.wmic === '必要'
    if (prev && prev[0] === 'select' && cls(prev).includes('supply')) return v.supply === 'あり'
    const c = cls(n)
    if (c.includes('stm1')) return v.wlmic === '1' || v.wlmic === '2'
    if (c.includes('stm2')) return v.wlmic === '2'
    if (n[1]['data-hide']) return !!v[n[1]['data-hide']]
    return true
  }

  const styleOf = (s: string | undefined, hide: boolean): React.CSSProperties | undefined => {
    const out: Record<string, string> = {}
    for (const part of (s ?? '').split(';')) {
      const i = part.indexOf(':')
      if (i < 0) continue
      const k = part.slice(0, i).trim().replace(/-([a-z])/g, (_, x: string) => x.toUpperCase())
      out[k] = part.slice(i + 1).trim()
    }
    if (hide) out.display = 'none'
    return Object.keys(out).length ? (out as React.CSSProperties) : undefined
  }

  const render = (apn: Apn, nodes: Node[]): ReactNode[] => {
    const out: ReactNode[] = []
    let prev: El | undefined
    let prev2: El | undefined
    nodes.forEach((n, i) => {
      if (!isEl(n)) {
        out.push(n)
        return
      }
      const [tag, a] = n
      const hide = !shown(apn, n, prev, prev2)
      const key = i
      const v = vals[apn]
      const nm = a.name
      if (tag === 'input') {
        if (a.type === 'checkbox') {
          out.push(
            <input key={key} type="checkbox" className={a.class} name={nm} style={styleOf(a.style, hide)} checked={v[nm] === 'on'}
              onChange={(e) => change(apn, n, e.target.checked ? 'on' : '')} />,
          )
        } else if (a.type === 'hidden') {
          out.push(<input key={key} type="hidden" name={nm} value={a.value ?? ''} />)
        } else {
          out.push(
            <input key={key} type="text" className={a.class} name={nm} size={a.size ? Number(a.size) : undefined}
              maxLength={a.maxlength ? Number(a.maxlength) : undefined} placeholder={a.placeholder} style={styleOf(a.style, hide)}
              value={v[nm] ?? ''} onChange={(e) => change(apn, n, e.target.value)} />,
          )
        }
      } else if (tag === 'select') {
        const ops: { value: string; label: string }[] = []
        for (const o of kids(n)) {
          if (!isEl(o) || o[0] !== 'option') continue
          if (o[1]['data-tbl']) for (const x of TBL[o[1]['data-tbl']] ?? []) ops.push({ value: x, label: x })
          else if (o[1]['data-range']) {
            const [s, e] = o[1]['data-range'].split('-').map(Number)
            for (let k = s; k <= e; k++) ops.push({ value: String(k), label: `${k}${o[1]['data-unit'] ?? ''}` })
          } else ops.push({ value: o[1].value ?? '', label: kids(o).filter((x) => typeof x === 'string').join('') })
        }
        out.push(
          <select key={key} className={a.class} name={nm} disabled={a.disabled !== undefined} style={styleOf(a.style, hide)}
            value={nm ? v[nm] ?? '' : ops[0]?.value} onChange={(e) => nm && change(apn, n, e.target.value)}>
            {ops.map((o, k) => <option key={k} value={o.value}>{o.label}</option>)}
          </select>,
        )
      } else if (tag === 'textarea') {
        const dis = a['data-dis'] ? v[a['data-dis']] !== 'on' : false
        out.push(
          <textarea key={key} className={a.class} name={nm} rows={a.rows ? Number(a.rows) : undefined} maxLength={a.maxlength ? Number(a.maxlength) : undefined}
            placeholder={a.placeholder} style={styleOf(a.style, hide)} disabled={dis} value={v[nm] ?? ''}
            onChange={(e) => change(apn, n, e.target.value)} />,
        )
      } else if (tag === 'br') {
        out.push(<br key={key} />)
      } else {
        const Tag = tag as 'div'
        out.push(
          <Tag key={key} className={a.class} style={styleOf(a.style, hide)}>
            {render(apn, kids(n))}
          </Tag>,
        )
      }
      prev2 = prev
      prev = n
    })
    return out
  }

  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_header_item.jpg')} alt="確認画面" /></h2>
      <div className="inner">
        <h3 className="st_basic">ご利用内容詳細設定</h3>
        <p className="txt_intro">
          {form.intro.map((t, i) => <Fragment key={i}>{t}<br /></Fragment>)}
        </p>
        <p className="chk_kubun">
          {props.now}
          <span><label><input type="checkbox" name="common" checked={common} onChange={(e) => setCommon(e.target.checked)} /> 利用備品全区分共通</label></span>
        </p>
        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          {apns.map((apn) => (
            <table className="detail-item" key={apn}>
              <tbody>
                <tr>
                  <th>
                    {dateHead(props.taiymd)}　{APN_JP[apn]} {props.name}
                  </th>
                </tr>
                {render(apn, form.rows)}
              </tbody>
            </table>
          ))}
          <p className="txt_notice">
            {form.notice.map((t, i) => <Fragment key={i}>{i > 0 && <br />}{t}</Fragment>)}
          </p>
          <div id="btn_send">
            <ul>
              <li>
                <input id="regist" type="button" className="next-btn" value="詳細の登録を終了する" onClick={() => void submit()} />
              </li>
            </ul>
          </div>
        </form>
      </div>
    </div>
  )
}
