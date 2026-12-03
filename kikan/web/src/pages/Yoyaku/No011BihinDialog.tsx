// No.11 予約詳細の子画面「設備／備品予約一覧」（現行 FormSubBihin）
//
// ・開くとサーバーで予約詳細を「備品使用中」にする（ほかの端末で使用中なら「強制的に画面を開きますか？」を聞く）
// ・数を入れると、その行の数量計・実数量・料金を出す（現行 RowGokeiCalc）。使用料合計は再計算・全クリア・時間外クリア・減免率の変更で出す（現行どおり）
// ・使用場所・設備区分・「入力データのみ表示」で絞り込む（現行 ShiborikomiShori）
// ・登録で設備備品を書き直して閉じる（料金はサーバーで計算し直す）。戻るは「保存しないで画面を閉じます」を聞いてから、備品使用中をはずして閉じる
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）設備備品」
//
// 備品移動（現行 FormSubBihinIdou）も同じ画面で出す（idou を渡す）。2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）備品移動」
// ・施設・部屋・使用日・時間帯を変えて登録したとき、変えたあとの予約で備品を入れ直す。使用中は付けない（現行どおり）
// ・登録は予約詳細の登録といっしょにサーバーで行う（現行 UpdateYoyakuSyosaiMainWithBihin）。戻るは何も保存しない
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no011_FormSubBihin.json'
// 備品移動のレイアウト（設備備品と同じ並び。隠れた TEST ラベルだけ多い）
import idouLayout from '../../layouts/no011_FormSubBihinIdou.json'

const TITLE = '備品予約'
const API = '/yoyaku/no011/bihin'

interface Row {
  key: string
  basho: string
  bihkbnnm: string
  bihinm: string
  hheyanm: string
  kikanm: string
  tanka: number
  zaiko: number
  ssicd1: string
  bihkbn: number
  /** 越前・午前・午後・夜間・越後 */
  q: string[]
  sukei: string
  jitusu: string
  gokeir: string
  /** セットで内訳マスタが無い（入力できない） */
  ro: boolean
}
export interface BihinData {
  rows: Row[]
  /** 実数量に数える時間帯（現行 KAKIN_CHK_SEC） */
  kakin: boolean[]
  /** 入力できる時間帯（現行 SIYOU_CHK_SEC） */
  edit: boolean[]
  uketuk: string
  saisyu: string
  genmcd: string
  genmri: number
  total: string
}
type Data = BihinData
export interface BihinConfirm {
  id: string
  title: string
  message: string
  yesNo: boolean
  defaultCancel: boolean
  proceedOnCancel?: boolean
}
type Confirm = BihinConfirm
/** 登録で送る値 */
export interface BihinBody {
  q: Record<string, string[]>
  dirty: string[]
  all: boolean
  keisan: boolean
  uketuk: string
  saisyu: string
  genmcd: string
  genmri: number
}
/** 備品移動のときの読み込み・登録（予約詳細の画面が送る） */
export interface BihinIdou {
  load: () => Promise<BihinData | { messages: Message[] }>
  save: (b: BihinBody, answers: Record<string, boolean>) => Promise<{ ok: true } | { confirm: Confirm } | { messages: Message[] }>
}
type Code = { cd: string; nm: string }

interface Props {
  yoyano: string
  eda: number
  /** 担当者の候補（No.11 のコンボと同じ m_code OPECD） */
  tanto: Code[]
  /** 減免理由の候補（m_code GENMCD） */
  genmen: Code[]
  /** 備品移動のとき */
  idou?: BihinIdou
  onClose: (saved: boolean) => void
}

/** 使用場所の絞込（現行 VA_DAIH など。rbtSonota はそれ以外） */
const BASHO: Record<string, string | null> = { rbtAll: null, rbtDaih: '02', rbtChuh: '01', rbtTenji: '11', rbtCong: '03', rbtKensyu: '21', rbtSonota: 'etc' }
/** 設備区分の絞込（備品KBN） */
const SKBN: Record<string, number | null> = { rbtSAll: null, rbtSBut: 3, rbtSSyo: 2, rbtSOnk: 1, rbtSEis: 4, rbtSSon: 5, rbtSRih: 6 }

/** VB の CInt（.5 は偶数へ） */
const cint = (x: number): number => {
  const f = Math.floor(x)
  const d = x - f
  if (Math.abs(d - 0.5) < 1e-9) return f % 2 === 0 ? f : f + 1
  return Math.round(x)
}
/** 現行の書式 "#,###"（0 は空） */
const fmt = (n: number): string => (n === 0 ? '' : n.toLocaleString('ja-JP'))
const toInt = (s: string): number => (/^\d+$/.test(s.trim()) ? parseInt(s.trim(), 10) : 0)
const num = (s: string): number => toInt(s.replace(/,/g, ''))

export default function No011BihinDialog({ yoyano, eda, tanto, genmen, idou, onClose }: Props) {
  const [d, setD] = useState<Data | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const [busy, setBusy] = useState(false)
  const [confirm, setConfirm] = useState<(Confirm & { then: (ok: boolean) => void }) | null>(null)
  const [draft, setDraft] = useState<Record<string, string>>({})
  const [genmriDraft, setGenmriDraft] = useState<string | null>(null)
  const [basho, setBasho] = useState('rbtAll')
  const [skbn, setSkbn] = useState('rbtSAll')
  const [inputOnly, setInputOnly] = useState(false)
  // 数量計・実数量を出し直した行（サーバーで計算し直す行）と、全部の行を出し直したか・再計算を押したか（現行 S_KEISAN）
  const dirty = useRef<Set<string>>(new Set())
  const all = useRef(false)
  const keisan = useRef(false)
  const dRef = useRef<Data | null>(null)
  dRef.current = d

  const q = `yoyano=${encodeURIComponent(yoyano)}&eda=${eda}`
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const open = (force: boolean) => {
    setBusy(true)
    ;(idou ? idou.load() : apiSend<Data | { confirm: Confirm }>('POST', `${API}/open?${q}`, { force }))
      .then((r) => {
        if ('messages' in r) {
          setMessages(r.messages.length > 0 ? r.messages : [{ title: TITLE, message: '備品移動の画面を開けませんでした。' }])
          return
        }
        if ('confirm' in r) {
          setConfirm({ ...r.confirm, then: (ok) => (ok ? open(true) : onClose(false)) })
          return
        }
        // 受付担当は開いた人（担当者の一覧に無ければ空）
        setD({ ...r, uketuk: tanto.some((t) => t.cd === r.uketuk) ? r.uketuk : '' })
      })
      .catch(fail)
      .finally(() => setBusy(false))
  }

  useEffect(() => {
    open(false)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 行の計算（現行 RowGokeiCalc と CellValidated の「0 は空」） */
  const rowCalc = (r: Row, x: Data): Row => {
    const n = r.q.map(toInt)
    const sukei = n.reduce((a, b) => a + b, 0)
    const jitusu = n.reduce((a, b, i) => a + (x.kakin[i] ? b : 0), 0)
    const gokei = cint((r.tanka * jitusu * (100 - x.genmri)) / 100)
    return { ...r, q: r.q.map((v) => (v.trim() === '0' ? '' : v.trim())), sukei: sukei === 0 ? '' : String(sukei), jitusu: sukei === 0 ? '' : fmt(jitusu), gokeir: sukei === 0 ? '' : fmt(gokei) }
  }
  /** 全部の行の計算と使用料合計（現行 SaikeisanShori） */
  const saikeisan = (x: Data): Data => {
    all.current = true
    let total = 0
    const rows = x.rows.map((r) => {
      const c = rowCalc(r, x)
      const g = cint((r.tanka * num(c.jitusu) * (100 - x.genmri)) / 100)
      total += g
      // 現行は "#,##0"（0 は「0」）
      return { ...c, gokeir: c.sukei === '' ? '' : g.toLocaleString('ja-JP') }
    })
    return { ...x, rows, total: total.toLocaleString('ja-JP') }
  }
  /** 料金と使用料合計（現行 AllGokeiCalc：出ている実数量で計算し直す） */
  const allGokei = (x: Data): Data => {
    let total = 0
    const rows = x.rows.map((r) => {
      const g = cint((r.tanka * num(r.jitusu) * (100 - x.genmri)) / 100)
      total += g
      return { ...r, gokeir: r.q.every((v) => toInt(v) === 0) ? '' : fmt(g) }
    })
    return { ...x, rows, total: total.toLocaleString('ja-JP') }
  }

  /** 数のセルを抜けたとき（現行 CellValidating → CellValueChanged） */
  const commit = (i: number, j: number) => {
    const key = `${i}:${j}`
    const v = draft[key]
    const x = dRef.current
    if (v === undefined || !x) return
    if (v.trim() !== '' && !/^\d+$/.test(v.trim())) {
      setMessages([{ title: TITLE, message: '数値が正しくありません。' }])
      return
    }
    setDraft(({ [key]: _, ...rest }) => rest)
    const r0 = x.rows[i]
    if ((r0.q[j] ?? '') === v.trim()) return
    const r = { ...r0, q: r0.q.map((y, k) => (k === j ? v.trim() : y)) }
    dirty.current.add(r.key)
    setD({ ...x, rows: x.rows.map((y, k) => (k === i ? rowCalc(r, x) : y)) })
  }

  /** 減免率を抜けたとき（現行 numGenmri_Validating・Validated） */
  const commitGenmri = () => {
    const x = dRef.current
    if (genmriDraft === null || !x) return
    const t = genmriDraft.trim()
    setGenmriDraft(null)
    const v = t === '' ? 0 : /^\d+$/.test(t) ? Math.min(100, parseInt(t, 10)) : x.genmri
    if (v > 0 && x.genmcd === '') {
      setMessages([{ title: TITLE, message: '減免理由を選択してください。' }])
      setD({ ...x, genmri: 0 })
      return
    }
    setD(allGokei({ ...x, genmri: v }))
  }

  const touroku = (answers: Record<string, boolean>) => {
    const x = dRef.current
    if (!x) return
    if (Object.keys(draft).length > 0) return setMessages([{ title: TITLE, message: '数値が正しくありません。' }])
    setBusy(true)
    const body: BihinBody = {
      q: Object.fromEntries(x.rows.map((r) => [r.key, r.q])),
      dirty: [...dirty.current],
      all: all.current,
      keisan: keisan.current,
      uketuk: x.uketuk,
      saisyu: x.saisyu,
      genmcd: x.genmcd,
      genmri: x.genmri,
    }
    ;(idou ? idou.save(body, answers) : apiSend<{ ok: true } | { confirm: Confirm }>('POST', `${API}/touroku?${q}`, { ...body, answers }))
      .then((r) => {
        if ('confirm' in r) {
          const c = r.confirm
          setConfirm({ ...c, then: (ok) => (ok || c.proceedOnCancel) && touroku({ ...answers, [c.id]: ok }) })
          return
        }
        if ('messages' in r) {
          setMessages(r.messages)
          return
        }
        onClose(true)
      })
      .catch(fail)
      .finally(() => setBusy(false))
  }

  const close = () =>
    setConfirm({
      id: 'close',
      title: TITLE,
      message: '保存しないで画面を閉じます',
      yesNo: false,
      defaultCancel: true,
      then: (ok) => {
        if (!ok) return
        // 備品移動は使用中を付けていないので、そのまま閉じる（何も保存しない）
        if (idou) return onClose(false)
        // 閉じたら備品使用中をはずす（現行 FormClosed）
        apiSend('POST', `${API}/close?${q}`, {})
          .catch(() => undefined)
          .finally(() => onClose(false))
      },
    })

  const onButton = (n: string) => {
    if (n === 'btnClose') return close()
    if (!d) return
    if (n === 'btnAllClear') {
      // 全クリア（現行 AllTimeClear）
      setDraft({})
      return setD(saikeisan({ ...d, rows: d.rows.map((r) => ({ ...r, q: ['', '', '', '', ''] })) }))
    }
    if (n === 'btnOutTimeClear') {
      // 時間外クリア（現行 OutTimeClear：入力できない時間帯の数を消す）
      setDraft({})
      return setD(saikeisan({ ...d, rows: d.rows.map((r) => ({ ...r, q: r.q.map((v, j) => (d.edit[j] ? v : '')) })) }))
    }
    if (n === 'btnCalc') {
      keisan.current = true
      return setD(saikeisan(d))
    }
    if (n === 'btnTouroku') return touroku({})
  }

  const tantoItems = tanto.map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
  const genmenItems = genmen.map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n in BASHO) return { checked: basho === c.n, onCheck: (v) => v && setBasho(c.n) }
    if (c.n in SKBN) return { checked: skbn === c.n, onCheck: (v) => v && setSkbn(c.n) }
    if (c.n === 'chkInputDsp') return { checked: inputOnly, onCheck: setInputOnly }
    if (!d) return c.t === 'TextBox' || c.t === 'NumericUpDown' ? { value: '', readOnly: true } : undefined
    switch (c.n) {
      case 'txtAll':
        return { value: d.total, readOnly: true, align: 'right' }
      case 'cmbUketuk':
      case 'cmbSaisyu': {
        const k = c.n === 'cmbUketuk' ? 'uketuk' : 'saisyu'
        return { value: tantoItems.some((t) => t.value === d[k]) ? d[k] : '', items: tantoItems, disabled: busy, onChange: (v) => setD({ ...d, [k]: v }) }
      }
      case 'cmbGenmcd':
        return { value: genmenItems.some((t) => t.value === d.genmcd) ? d.genmcd : '', items: genmenItems, disabled: busy, onChange: (v) => setD({ ...d, genmcd: v }) }
      case 'numGenmri':
        return {
          value: genmriDraft ?? String(d.genmri),
          align: 'right',
          inputMode: 'numeric',
          maxLength: 3,
          disabled: busy,
          onChange: setGenmriDraft,
          onBlur: commitGenmri,
        }
    }
    return undefined
  }

  /** 絞込（現行 ShiborikomiShori） */
  const shown = (d?.rows ?? [])
    .map((r, i) => ({ r, i }))
    .filter(({ r }) => {
      const b = BASHO[basho]
      if (b === 'etc' ? ['02', '01', '11', '03', '21'].includes(r.ssicd1) : b !== null && r.ssicd1 !== b) return false
      if (basho === 'rbtAll' && r.ssicd1 === '') return false
      const s = SKBN[skbn]
      if (s !== null && r.bihkbn !== s) return false
      return !inputOnly || r.sukei !== ''
    })

  const GRAY = { background: '#D3D3D3' }
  const COLS: [string, number][] = [
    ['使用場所', 120],
    ['備品区分', 90],
    ['備品名', 140],
    ['保管場所名', 140],
    ['規格名', 90],
    ['単価', 75],
    ['現在庫', 75],
    ['越前', 45],
    ['午前', 45],
    ['午後', 45],
    ['夜間', 45],
    ['越後', 45],
    ['数量計', 75],
    ['実数量', 75],
    ['料金', 80],
  ]
  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {COLS.map(([h, w]) => (
              <th key={h} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {shown.map(({ r, i }) => (
            <tr key={r.key} style={r.ro ? GRAY : undefined}>
              <td style={GRAY}>{r.basho}</td>
              <td style={GRAY}>{r.bihkbnnm}</td>
              <td style={GRAY} title={r.ro ? '備品セット内訳マスタがありません' : undefined}>
                {r.ro ? '⚠ ' : ''}
                {r.bihinm}
              </td>
              <td style={GRAY}>{r.hheyanm}</td>
              <td style={GRAY}>{r.kikanm}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.tanka.toLocaleString('ja-JP')}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.zaiko.toLocaleString('ja-JP')}</td>
              {r.q.map((v, j) => {
                const key = `${i}:${j}`
                const can = !!d?.edit[j] && !r.ro
                return (
                  <td key={j} style={can ? undefined : GRAY}>
                    <input
                      className="border-0 w-100 text-end"
                      style={{ background: 'transparent' }}
                      value={draft[key] ?? v}
                      readOnly={!can}
                      disabled={busy}
                      inputMode="numeric"
                      onChange={(e) => {
                        const t = e.target.value
                        setDraft((x) => ({ ...x, [key]: t }))
                      }}
                      onBlur={() => commit(i, j)}
                    />
                  </td>
                )
              })}
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.sukei === '' ? '' : num(r.sukei).toLocaleString('ja-JP')}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.jitusu}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.gokeir}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  const lay = (idou ? idouLayout : layout) as DLayout
  return (
    <WinDialog show layout={lay}>
      <DesignerForm layout={lay} field={field} onButton={onButton} disabled={(n) => n !== 'btnClose' && (busy || !d)} render={{ dgvBihin: grid }} />
      <ConfirmDialog
        title={confirm?.title ?? TITLE}
        message={confirm?.message ?? null}
        okText={confirm?.yesNo ? 'はい' : 'OK'}
        cancelText={confirm?.yesNo ? 'いいえ' : 'キャンセル'}
        defaultCancel={confirm?.defaultCancel ?? true}
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          c?.then(ok)
        }}
      />
      <MessageDialog
        messages={messages}
        onClose={(m) => {
          setMessages(m)
          // 開けなかったとき（読めない・書き込み停止など）は閉じる
          if (m.length === 0 && !dRef.current && !confirm) onClose(false)
        }}
      />
    </WinDialog>
  )
}
