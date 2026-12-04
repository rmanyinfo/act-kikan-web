// No.8 施設予約の子画面「事業計画変更・取消申込書出力」「ご利用変更・取消申込書出力」（現行 FormHenToriMouOut。区切り6c）
//
// ・syori 0：事業計画（現行 btnPrtKeikakuHT）、1：ご利用（現行 btnHTMout）
// ・左「変更前」：これまでに書類を出したときの一覧（候補は 日時＋書式の名前。初めは最後のもの）。読むだけ
//     「変更申」「利変申」のときだけ「印字」の列を出す（現行どおり）
// ・右「変更後」：いまの画面の一覧（サーバーが作る。現行は一度 DB に書いて読み、消していた）
//     印字・印字内容の初めの値は現行 LRGridcheck のとおり。変更前を選び直すと、そのたびに上から直す（元に戻さない＝現行どおり）
//     直せるのは「印字内容」「印字」だけ（現行は全部の列を直せた。確認事項 47）
// ・帳票種別（変更・取消）：開いたとき・クリアのとき、印字の行に「左記取消」でない行があれば「変更」、無ければ「取消」
// ・説明の文：候補を選ぶと後ろに足す（文があれば改行してから）。3 行まで・138 文字まで
// ・印刷：返信期限日が休館日、（ご利用）キャンセル料・確認書・請求書が空ならサーバーが止める。出しても小窓は閉じない（現行どおり）
// ・閉じる：一度でも出したら onClose(true)
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no008_FormHenToriMouOut.json'
import { downloadFile, openPrintPreview } from '../Common/download'

export interface HtmRow {
  eda: string
  sisenm: string
  heyanm: string
  siyou: string
  youbi: string
  jikan: string
  sta: string
  end: string
  can: string
  tor: string
  jkbn: string
  sisecd: string
  heyacd: string
  inji: boolean
  naiyo?: string
}

interface OpenRes {
  items: { ymdhms: string; label: string }[]
  aft: HtmRow[]
  seikyuSG: string
  siharaiSG: string
}

interface Props {
  syori: 0 | 1 | null
  yoyano: string
  sdhms: string
  onClose: (output: boolean) => void
}

const API = '/yoyaku/no008'
const TITLE = ['事業計画変更・取消申込書出力', 'ご利用変更・取消申込書出力']
const FILE = ['事業計画変更取消申込書', 'ご利用変更取消申込書']
/** 現行 FormHenToriMouOut_Load の cmbHTT1（SyoriKBN ごと） */
const HTT1 = [
  ['', '１年６ヶ月前に改めて「ご予約申込書」をお送りいたします。', '１年前に改めて「ご予約申込書」をお送りいたします。', '６ヶ月前に改めて「ご予約申込書」をお送りいたします。', '本書類のご提出をもちまして、正式に取消とさせていただきます。'],
  [
    '',
    '／',
    'お支払いいただいた施設使用料を返還いたします。別紙「返還申込書」へご記入のうえご返信ください。',
    'すでにお支払いいただいた施設使用料は、変更後の使用料に充当します。',
    'すでにお支払いいただいた施設使用料は、　 月　 日ご利用分の使用料（請求番号　　　　　）へ充当します。',
    'お支払いいただいた施設使用料は返還できません。',
    'すでにお支払いいただいた施設使用料は変更後の施設使用料へ充当できません。',
    'ご請求済の使用料は全額お支払いください。',
    'キャンセル料（円）を　　月　　日までに必ずお支払いください。',
  ],
]
/** 現行 Designer.vb の候補 */
const HTT2 = ['', 'ご利用後の使用料に余剰が発生した場合は返還いたします。', 'ご利用後の使用料に余剰が発生した場合は返還できません。', 'ご利用後の使用料に不足が発生した場合は改めてご請求いたします。', '変更後の施設料使用はご利用終了後にご請求いたします。']
const CANCEL = ['', 'なし', 'あり']
const KAKUNIN = ['', '破棄してください', '破棄してください（新たに発行）', '後日発行します（変更確認書）']
const SEIKYU = ['', '未発行', '後日発行します（未発行）', '破棄してください', '破棄してください（新たに発行）', '発行済み', 'お手元の請求書をご利用ください', 'ご利用終了後に発行します']
/** ご利用だけの欄（事業計画では隠す。現行 Load） */
const RIYOU_ONLY = ['lbl01', 'lbl02', 'cmbCancel', 'lbl03', 'cmbKakunin', 'lbl04', 'cmbSeikyu', 'lbl05', 'lblSeikyuSG', 'lbl06', 'lbl07', 'lblSiharaiSG', 'cmbHTT2']
const RDO: Record<string, 'print' | 'excel' | 'pdf'> = { rdoPrinter: 'print', rdoExcel: 'excel', rdoPdf: 'pdf' }

/** 900 → "9:00"（現行 String.Format("{0:0:00}", …)） */
const hm = (s: string) => {
  const n = parseInt(s, 10)
  return Number.isNaN(n) ? '' : `${Math.trunc(n / 100)}:${String(Math.abs(n % 100)).padStart(2, '0')}`
}

/** キャン中 × 時間帯 → 印字内容（現行 LRGridcheck の表。同じ時間帯どうしは後で「左記取消」） */
function canText(r: HtmRow): string {
  const st = hm(r.sta)
  const en = hm(r.end)
  const t: Record<string, Record<string, string>> = {
    A: { P: '???', N: '???', AP: `13:00～${en}`, PN: '???', Z: `13:00～${en}` },
    P: { A: '???', N: '???', AP: `${st}～${r.jkbn}`, PN: `18:00～${en}`, Z: '???' },
    N: { A: '???', P: '???', AP: '???', PN: `${st}～17:00`, Z: `${st}～17:00` },
    AN: { A: '???', P: '???', N: '???', AP: '???', PN: '???', Z: '13:00～17:00' },
    AP: { A: '???', P: '???', N: '???', PN: '???', Z: `18:00～${en}` },
    PN: { A: '???', P: '???', N: '???', AP: '???', Z: `9:00～${r.jkbn}` },
    Z: { A: '???', P: '???', N: '???', AP: '???', PN: '???' },
  }
  const row = t[r.can]
  if (!row) return '???????'
  // 同じ時間帯（A×A など）は現行ではコメントにしてあり、印字内容を変えない（このあと「左記取消」になる）
  if (r.jikan === r.can) return r.naiyo ?? ''
  return row[r.jikan] ?? '?????'
}

/**
 * 印字・印字内容の初めの値（現行 LRGridcheck）。行は並びの位置（i 番目どうし）で比べる。印字内容は元に戻さない
 */
export function lrGridCheck(aft: HtmRow[], bef: HtmRow[]): HtmRow[] {
  return aft.map((a0, i) => {
    const a = { ...a0 }
    const b = bef[i]
    if (b) {
      if (a.tor === '2') {
        if (b.tor === '2') {
          a.inji = false
        } else {
          a.naiyo = '左記取消'
          a.inji = b.jikan !== b.can
        }
      } else {
        a.inji = true
        if (a.can !== '') {
          a.naiyo = canText(a)
          if (a.jikan === a.can) {
            a.naiyo = '左記取消'
            if (b.jikan === b.can) a.inji = false
          }
          if (b.tor === '2') a.inji = false
        }
      }
    } else {
      a.inji = a.tor !== '2'
    }
    return a
  })
}

/** 帳票種別（現行 GamenSet） */
const syubetuOf = (aft: HtmRow[]) => (aft.some((a) => a.inji && (a.naiyo ?? '') !== '左記取消') ? '変更' : '取消')

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const plus7 = () => {
  const d = new Date()
  d.setDate(d.getDate() + 7)
  return iso(d)
}

/**
 * 説明の行数（現行は画面の幅で折り返した行を数えていた：幅 738 ピクセルに全角 45 文字ほど）。
 * Web版は 1 行を全角 45 文字（半角 90）として数える
 */
function lineCount(s: string): number {
  return s.split('\n').reduce((n, l) => {
    let w = 0
    for (const ch of l) w += /[ -~｡-ﾟ]/.test(ch) ? 1 : 2
    return n + Math.max(1, Math.ceil(w / 90))
  }, 0)
}

export default function No008HenToriDialog({ syori, yoyano, sdhms, onClose }: Props) {
  const [items, setItems] = useState<OpenRes['items']>([])
  const [sel, setSel] = useState('')
  const [bef, setBef] = useState<HtmRow[]>([])
  const [aft, setAft] = useState<HtmRow[]>([])
  const [amt, setAmt] = useState({ seikyuSG: 'なし', siharaiSG: 'なし' })
  const [cancel, setCancel] = useState('')
  const [kakunin, setKakunin] = useState('')
  const [seikyu, setSeikyu] = useState('')
  const [htt, setHtt] = useState('')
  const [h1, setH1] = useState('0')
  const [h2, setH2] = useState('0')
  const [kigen, setKigen] = useState(plus7())
  const [mode, setMode] = useState<'print' | 'excel' | 'pdf'>('print')
  const [syubetu, setSyubetu] = useState('取消')
  const [output, setOutput] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: '変更取消', message: String(e) }])

  const readBef = (ymdhms: string): Promise<HtmRow[]> =>
    ymdhms === '' ? Promise.resolve([]) : apiGet<{ rows: HtmRow[] }>(`${API}/htm/bef?yoyano=${encodeURIComponent(yoyano)}&ymdhms=${ymdhms}`).then((r) => r.rows)

  // 開いたとき（現行 Load：InitComboBox → RGridset → LRGridcheck → ClearAll）
  useEffect(() => {
    if (syori === null) return
    setOutput(false)
    setItems([])
    setBef([])
    setAft([])
    apiSend<OpenRes>('POST', `${API}/htm/open`, { yoyano, sdhms })
      .then(async (r) => {
        const last = r.items.length > 0 ? r.items[r.items.length - 1].ymdhms : ''
        const b = await readBef(last)
        const a = lrGridCheck(r.aft, b)
        setItems(r.items)
        setSel(last)
        setBef(b)
        setAft(a)
        setAmt({ seikyuSG: r.seikyuSG, siharaiSG: r.siharaiSG })
        clearAll(a)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [syori, yoyano])

  /** クリア（現行 ClearAll → GamenSet） */
  const clearAll = (a: HtmRow[]) => {
    setCancel('')
    setKakunin('')
    setSeikyu('')
    setHtt('')
    setH1('0')
    setH2('0')
    setKigen(plus7())
    setMode('print')
    setSyubetu(syubetuOf(a))
  }

  /** 変更前を選び直す（現行 cmbsyosaiBEF_SelectedIndexChanged → LRGridcheck） */
  const changeBef = (v: string) => {
    setSel(v)
    readBef(v)
      .then((b) => {
        setBef(b)
        setAft((a) => lrGridCheck(a, b))
      })
      .catch(fail)
  }

  /** 候補を選ぶと説明の後ろに足す（現行 cmbHTT1・cmbHTT2_SelectedIndexChanged。4 行以上になるなら足さない） */
  const addHtt = (s: string) => {
    const next = (htt.trim() !== '' ? `${htt}\n` : htt) + s
    if (lineCount(next) <= 3 && next.length <= 138) setHtt(next)
  }

  const print = async () => {
    if (syori === null || busy) return
    setBusy(true)
    const body = {
      syori,
      yoyano,
      ymdhms: sel === '' ? null : sel,
      aft: aft.map((a) => ({ ...a, naiyo: a.naiyo ?? '' })),
      syubetu,
      cancel,
      kakunin,
      seikyu,
      htt,
      kigen: kigen.split('-').join(''),
    }
    try {
      if (mode === 'excel') await downloadFile(`${API}/print/htm`, { ...body, format: 'xlsx' }, `${FILE[syori]}.xlsx`)
      else await openPrintPreview(`${API}/print/htm`, { ...body, format: 'html' }, true)
      setOutput(true)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  const setRow = (i: number, p: Partial<HtmRow>) => setAft((a) => a.map((r, j) => (j === i ? { ...r, ...p } : r)))
  const befInji = /(変更申|利変申)$/.test(items.find((it) => it.ymdhms === sel)?.label ?? '')

  const COLS: [keyof HtmRow, string, number, 'center' | 'right' | 'left'][] = [
    ['eda', '枝番', 40, 'left'],
    ['sisenm', '使用施設', 180, 'left'],
    ['heyanm', '使用部屋', 250, 'left'],
    ['siyou', '使用日', 100, 'center'],
    ['youbi', '曜日', 30, 'center'],
    ['jikan', '時間帯', 30, 'center'],
    ['sta', '開始時刻', 45, 'right'],
    ['end', '終了時刻', 45, 'right'],
    ['can', 'キャン中', 30, 'center'],
  ]
  const gray = (r: HtmRow) => (r.tor === '2' ? { background: 'rgb(175,175,175)' } : undefined)
  const grid = (rows: HtmRow[], after: boolean) => (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {COLS.map(([k, h, w]) => (
              <th key={k} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
            {after && <th style={{ width: 250, cursor: 'default' }}>印字内容</th>}
            {(after || befInji) && <th style={{ width: 30, cursor: 'default' }}>印字</th>}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => (
            <tr key={i} style={gray(r)}>
              {COLS.map(([k, , , a]) => (
                <td key={k} style={{ textAlign: a, ...gray(r) }}>
                  {String(r[k] ?? '')}
                </td>
              ))}
              {after && (
                <td style={{ padding: 0, ...gray(r) }}>
                  <input className="win-input" style={{ width: '100%', border: 0, background: 'transparent' }} value={r.naiyo ?? ''} maxLength={100} aria-label={`印字内容${i + 1}`} onChange={(e) => setRow(i, { naiyo: e.target.value })} />
                </td>
              )}
              {(after || befInji) && (
                <td style={{ textAlign: 'center', ...gray(r) }}>
                  <input type="checkbox" className="win-grid-chk" checked={r.inji} disabled={!after} aria-label={`印字${i + 1}`} onChange={(e) => setRow(i, { inji: e.target.checked })} />
                </td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  const opts = (a: string[]) => a.map((s) => ({ value: s, label: s }))
  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n in RDO) return { checked: mode === RDO[c.n], onCheck: () => setMode(RDO[c.n]) }
    switch (c.n) {
      case 'cmbsyosaiBEF':
        return { value: sel, items: items.map((it) => ({ value: it.ymdhms, label: it.label })), noBlank: items.length > 0, onChange: changeBef }
      case 'cmbSyubetu':
        return { value: syubetu, items: opts(['変更', '取消']), noBlank: true, onChange: setSyubetu }
      case 'cmbCancel':
        return { value: cancel, items: opts(CANCEL), noBlank: true, onChange: setCancel }
      case 'cmbKakunin':
        return { value: kakunin, items: opts(KAKUNIN), noBlank: true, onChange: setKakunin }
      case 'cmbSeikyu':
        return { value: seikyu, items: opts(SEIKYU), noBlank: true, onChange: setSeikyu }
      case 'cmbHTT1':
        return {
          value: h1,
          items: HTT1[syori ?? 0].map((s, i) => ({ value: String(i), label: s })),
          noBlank: true,
          onChange: (v) => {
            if (v === h1) return
            setH1(v)
            addHtt(HTT1[syori ?? 0][Number(v)])
          },
        }
      case 'cmbHTT2':
        return {
          value: h2,
          items: HTT2.map((s, i) => ({ value: String(i), label: s })),
          noBlank: true,
          onChange: (v) => {
            if (v === h2) return
            setH2(v)
            addHtt(HTT2[Number(v)])
          },
        }
      case 'txtHTT':
        return {
          value: htt,
          maxLength: 138,
          onChange: (v) => {
            // 4 行以上になる入力は受け付けない（現行 txtHTT_TextChanged）
            if (lineCount(v) <= 3) setHtt(v)
          },
        }
      case 'dtpHKigenDate':
        return { value: kigen, onChange: setKigen }
      default:
        return undefined
    }
  }

  const lay = layout as DLayout
  const title = syori === null ? '' : TITLE[syori]
  const show: Record<string, boolean> = {}
  for (const n of RIYOU_ONLY) show[n] = syori === 1

  return (
    <WinDialog show={syori !== null} layout={lay} title={title}>
      <DesignerForm
        layout={lay}
        field={field}
        show={show}
        text={(c) => (c.n === 'lblTitle' ? title : c.n === 'lblSeikyuSG' ? amt.seikyuSG : c.n === 'lblSiharaiSG' ? amt.siharaiSG : undefined)}
        render={{ dgvSyosaiBEF: grid(bef, false), dgvSyosaiAFT: grid(aft, true) }}
        disabled={(n) => busy && n === 'btnPrint'}
        onButton={(n) => {
          if (n === 'btnClose') return onClose(output)
          if (n === 'btnClearAll') return clearAll(aft)
          if (n === 'btnPrint') return void print()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}
