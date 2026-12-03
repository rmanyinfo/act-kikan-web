// No.11 予約詳細（現行 Act.Yoyaku.ShisetuYoyakuSyosai の FormShisetuYoyakuSyosai）
//
// 区切り2（表示）で現行のまま再現したもの：
//   ・No.8 の予約詳細の一覧の「詳細」から開く（現行と同じく、予約番号・枝番・収入確定済・担当者・ほかの人が編集中かを渡す）
//   ・予約詳細の全部の欄、金額の合算、軽減率、減免の印、キャン中（A・P・N）、メモの色、他部屋規制の色、諸室・備品・雑収入の一覧
//   ・押せる・押せないとメッセージ（取消済・収入確定済・編集中・確認書 2019/09/30 以前）は現行 Load の順のとおり（API が組み立てる）
// まだのもの（押すと「準備中」）：登録・取消（区切り3）、諸室・備品・雑収入の入力や印刷などの子画面（区切り5・6）
// 値は表示だけ（書き込みの区切りまでは変えられない）。
// 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
import { useEffect, useMemo, useState } from 'react'
import { ApiError, apiGet, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no011.json'

const TITLE = '予約詳細'
const API = '/yoyaku/no011'

interface Code {
  cd: string
  nm: string
}
interface Combos {
  tanto: Code[]
  genmen: Code[]
  mokuteki: Code[]
  reisyb: Code[]
  shisetu: Code[]
}
interface Syosai {
  yoyano: string
  eda: number
  tx: Record<string, string>
  sel: Record<string, string>
  chk: Record<string, boolean>
  en: Record<string, boolean>
  ryoh: string
  genTeki: string
  kgrShow: boolean
  memo: [boolean, boolean, boolean]
  tkiseiBack: string
  touColor: boolean
  cancelmati: boolean
  editable: boolean
  syositu: { heyanm: string; sta: string; end: string; ryo: string }[]
  bihin: { basyo: string; kbn: string; nm: string; tanka: string; q: number[]; ryo: string }[]
  zatu: { nm: string; tanka: string; q: number[]; ryo: string }[]
  heya: Code[]
  messages: Message[]
}

type Item = { value: string; label: string }
const cdnm = (cs: Code[] | undefined): Item[] => (cs ?? []).map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
/** 決まった並びのコンボ（現行 SetComboBoxData。先頭の空は 0） */
const fixed = (...labels: string[]): Item[] => labels.map((l, i) => ({ value: String(i + 1), label: l }))
const FIXED: Record<string, Item[]> = {
  cmbGaisen: [{ value: '0', label: '0 : 使用不可' }, { value: '1', label: '1 : 使用可' }, { value: '2', label: '2 : 外線無' }],
  cmbSiyouh1: ['A', 'P', 'N', 'Z'].map((x) => ({ value: x, label: x })),
  cmbSiyouh2: ['A', 'P', 'N'].map((x) => ({ value: x, label: x })),
  cmbHsyu1: fixed('施設使用料', '諸室使用料', '備品使用料', '雑収入'),
  cmbHsyu2: fixed('施設使用料', '諸室使用料', '備品使用料', '雑収入'),
  cmbSaidisp: fixed('なし', 'あり'),
  cmbTimedisp: fixed('なし', 'あり'),
  cmbRayout: fixed('スクール', 'シアター', 'スクール+シアター', 'ロの字', 'コの字', '平土間', 'その他'),
  cmbBihinsiyo: fixed('無料備品のみ', 'なし', 'あり'),
  cmbEizosiji: fixed('PC音あり', 'PC音なし', 'DVD音あり', 'DVD音なし'),
  cmbCablesiji: fixed('D-Sub', 'HDMI', 'D-Sub+HDMI', 'その他', '持込み'),
  cmbMochisiji: fixed('なし', 'あり'),
  cmbEatsiji: fixed('あり', 'なし'),
  cmbBuppsiji: fixed('あり', 'なし'),
  cmbNimosiji: fixed('あり', 'なし'),
}
/** 先頭の空の値が 0 のコンボ（現行 DictionaryEntry("", 0)） */
const BLANK0 = ['cmbHsyu1', 'cmbHsyu2', 'cmbSaidisp', 'cmbTimedisp', 'cmbRayout', 'cmbBihinsiyo', 'cmbEizosiji', 'cmbCablesiji', 'cmbMochisiji', 'cmbEatsiji', 'cmbBuppsiji', 'cmbNimosiji']

interface Props {
  yoyano: string
  eda: number
  /** 収入確定済（No.8 の予約共通の kakflg = 2） */
  kakutei: boolean
  /** ほかの人が編集中（No.8 の「編集中：名前」が出ているとき） */
  disp: boolean
  /** No.8 の担当者のコンボの表示（現行 cmbTanto1.Text・cmbTanto2.Text） */
  tanto1: string
  tanto2: string
  onClose: () => void
}

export default function No011ShisetuYoyakuSyosai({ yoyano, eda, kakutei, disp, tanto1, tanto2, onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [d, setD] = useState<Syosai | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const notYet = (t: string) => setMessages([{ title: TITLE, message: `「${t}」は準備中です。` }])

  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
    apiGet<Syosai>(`${API}/syosai?yoyano=${encodeURIComponent(yoyano)}&eda=${eda}&kakutei=${kakutei ? 1 : 0}&disp=${disp ? 1 : 0}`)
      .then((r) => {
        setD(r)
        if (r.messages.length > 0) setMessages(r.messages)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 部品の親（GroupBox・Panel）をたどる。親が押せなければ中も押せない（現行の Enabled と同じ）
  const parent = useMemo(() => new Map((layout as DLayout).ctls.map((c) => [c.n, c.p])), [])
  const enabled = (n: string): boolean => {
    if (!d) return false
    for (let x: string | undefined = n; x; x = parent.get(x)) if (d.en[x] === false) return false
    return true
  }

  const items = (n: string): Item[] => {
    switch (n) {
      case 'cmbTanto1':
      case 'cmbTanto2':
        return cdnm(combos?.tanto)
      case 'cmbGenmcd':
        return cdnm(combos?.genmen)
      case 'cmbSisecd':
        return cdnm(combos?.shisetu)
      case 'cmbHeyacd':
        return cdnm(d?.heya)
      case 'cmbMokucd1':
      case 'cmbMokucd2':
        return cdnm(combos?.mokuteki)
      case 'cmbReisyb1':
      case 'cmbReisyb2':
        return cdnm(combos?.reisyb)
    }
    return FIXED[n] ?? []
  }
  /** 候補に無い値は空（現行 SelectedValue に無い値を入れたときと同じ） */
  const selValue = (n: string): string => {
    const v = d?.sel[n] ?? ''
    if (BLANK0.includes(n) && v === '0') return ''
    return items(n).some((it) => it.value === v) ? v : ''
  }

  const field = (c: DCtl): FieldBind | undefined => {
    if (!d) return c.t === 'TextBox' ? { value: '', readOnly: true } : undefined
    const dis = !enabled(c.n)
    switch (c.t) {
      case 'TextBox': {
        const v = c.n === 'txtTanto1' ? tanto1 : c.n === 'txtTanto2' ? tanto2 : (d.tx[c.n] ?? c.text ?? '')
        const align = c.ta?.endsWith('R') ? 'right' : c.ta?.endsWith('C') ? 'center' : undefined
        return { value: v, readOnly: true, disabled: dis, align }
      }
      case 'NumericUpDown':
        return { value: d.sel[c.n] ?? '0', readOnly: true, disabled: dis, align: 'right' }
      case 'ComboBox':
        return { value: selValue(c.n), items: items(c.n), disabled: true, style: dis ? undefined : { background: '#fff', color: '#000' } }
      case 'DateTimePicker':
        return { value: d.sel[c.n] ?? '', disabled: true, style: dis ? undefined : { background: '#fff', color: '#000' } }
      case 'CheckBox':
      case 'RadioButton': {
        const checked = d.chk[c.n] ?? false
        // キャン中 A・P・N：印があれば薄い黄色に赤字、無ければ灰色（現行 LemonChiffon・LightGray）
        if (c.n === 'chkCanA' || c.n === 'chkCanP' || c.n === 'chkCanN')
          return { checked, disabled: true, style: checked ? { background: '#FFFACD', color: 'red' } : { background: '#D3D3D3', color: 'black' } }
        if (c.n === 'chkCAN') return { checked: false, disabled: true, style: d.chk.chkCanA || d.chk.chkCanP || d.chk.chkCanN ? { color: 'red' } : undefined }
        return { checked, disabled: true, style: dis ? { opacity: 0.6 } : undefined }
      }
    }
    return undefined
  }

  const text = (c: DCtl): string | undefined => {
    if (c.n === 'lblRyoh') return d?.ryoh ?? ''
    if (c.n === 'lblGenTeki') return d?.genTeki ?? ''
    return undefined
  }

  const disabled = (n: string) => (n === 'btnClose' ? false : !enabled(n))
  const buttonClass = (n: string): string | undefined => {
    if (!d) return undefined
    if (n === 'btnMemA' || n === 'btnMemP' || n === 'btnMemN') return d.memo['APN'.indexOf(n.slice(-1))] ? 'win-fc-fuchsia' : 'win-fc-hot'
    if (n === 'btnTKisei') return d.tkiseiBack === 'GradientInactiveCaption' ? 'win-bc-inactive' : d.tkiseiBack === 'ControlLightLight' ? 'win-bc-lightlight' : 'win-bc-light'
    if (n === 'btnTouroku' && d.touColor) return 'win-fc-fuchsia'
    return undefined
  }
  const onButton = (n: string) => {
    if (n === 'btnClose') return onClose()
    const c = (layout as DLayout).ctls.find((x) => x.n === n)
    return notYet(String(c?.text ?? n).replace(/\s+/g, ''))
  }

  const grid = (cols: [string, number, 'left' | 'right'][], rows: string[][]) => (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {cols.map(([h, w]) => (
              <th key={h} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => (
            <tr key={i}>
              {r.map((x, j) => (
                <td key={j} style={{ textAlign: cols[j][2] }}>
                  {x}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
  const Q: [string, number, 'right'][] = [['越前', 35, 'right'], ['午前', 35, 'right'], ['午後', 35, 'right'], ['夜間', 35, 'right'], ['越後', 35, 'right']]
  const q = (xs: number[]) => xs.map((x) => String(x))

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        buttonClass={buttonClass}
        text={text}
        show={{
          lblGenTeki: !!d && d.genTeki !== '',
          txtKGR: !!d?.kgrShow,
          lblKGR1: !!d?.kgrShow,
          lblKGR2: !!d?.kgrShow,
        }}
        render={{
          dgvSyoshitu: grid(
            [['部屋名', 350, 'left'], ['開始', 70, 'right'], ['終了', 70, 'right'], ['料金', 100, 'right']],
            (d?.syositu ?? []).map((r) => [r.heyanm, r.sta, r.end, r.ryo]),
          ),
          dgvBihin: grid(
            [['使用場所', 80, 'left'], ['備品区分', 80, 'left'], ['備品名', 120, 'left'], ['単価', 65, 'right'], ...Q, ['料金', 70, 'right']],
            (d?.bihin ?? []).map((r) => [r.basyo, r.kbn, r.nm, r.tanka, ...q(r.q), r.ryo]),
          ),
          dgvZatu: grid([['雑収入名', 250, 'left'], ['単価', 70, 'right'], ...Q, ['料金', 100, 'right']], (d?.zatu ?? []).map((r) => [r.nm, r.tanka, ...q(r.q), r.ryo])),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
