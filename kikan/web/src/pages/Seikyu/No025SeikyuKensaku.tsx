// No.25 請求データ検索（現行 Act.Seikyu.SeikyuKensaku の FormSeikyuKensaku）
//
// 現行のまま再現したもの：
//   ・検索条件：請求番号（予約番号 7 桁＋枝番。「範囲指定」で ～ の欄が出る。始めの番号の欄を出ると終わりにも写す）・顧客名称（漢字かカナを含む）・
//     ダミー予約除く（初めはチェック）・請求金額（初めは「範囲指定」で 1 以上。「0円」「還付請求」ボタン）・催物名称・
//     請求日・納期日・利用終了日（「指定する」で日付が使える。始めの日を出たら終わりを下回らないように）
//   ・検索：該当なしは「該当データがありません」。条件なしだと全部（17 万行ほど）
//   ・絞り込み（請求種類・状態・請求書発行）は読んだ一覧をその場で絞る。現行のまま：種類は「３割」（全角）で出るが絞り込みは
//     「3割」（半角）で比べるため、３割・７割を選ぶと 0 行になる（確認事項 60）
//   ・行を選ぶと「料金情報」：No.23 請求情報をその請求で開く（新しいタブ）。No.23 から開いたときは、その請求を No.23 に返して閉じる
//   ・クリア：条件を初めに戻す（現行のまま：利用終了日の「指定する」と請求書発行は戻さない）
// 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
import { useEffect, useMemo, useRef, useState } from 'react'
import { ApiError, apiGet, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no025.json'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = '請求データ検索'
const API = '/seikyu/no025'
const layout = layoutJson as DLayout

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const isoToYmd = (s: string) => Number(s.replace(/-/g, '')) || 0
/** 現行の書式「####/##/##」（数の日付を yyyy/MM/dd に。空は空） */
export const ymdFmt = (v: unknown) => {
  if (v === null || v === undefined || v === '') return ''
  const s = String(Number(v))
  if (s === '0') return '//'
  return s.length > 4 ? `${s.slice(0, -4)}/${s.slice(-4, -2)}/${s.slice(-2)}` : `//${s}`
}
const comma = (v: unknown) => (v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString('ja-JP'))

/** 現行 FormSeikyuKensaku_Load の列（予約番号・コキャクメイショウ・催物名称は隠す） */
const COLUMNS: KanriColumn[] = [
  { key: '請求番号', caption: '請求番号', width: 100 },
  { key: '顧客名称', caption: '顧客名称', width: 250 },
  { key: '利用終了日', caption: '利用終了日', width: 100, format: ymdFmt },
  { key: '種類', caption: '種類', width: 60, align: 'center' },
  { key: '請求金額', caption: '請求金額', width: 120, align: 'right', format: comma },
  { key: '請求日', caption: '請求日', width: 100, format: ymdFmt },
  { key: '納期', caption: '納期', width: 100, format: ymdFmt },
  { key: '最新入金日', caption: '最新入金日', width: 100, format: ymdFmt },
  { key: '入金額', caption: '入金額', width: 100, align: 'right', format: comma },
  { key: '残高', caption: '残高', width: 100, align: 'right', format: comma },
  { key: '状態', caption: '状態', width: 100 },
  { key: '発行数', caption: '発行数', width: 70, align: 'right', format: comma },
]

interface Props {
  /** No.23 請求情報から開いたとき（現行 dllCall = "DLL"）：料金情報で選んだ請求（予約番号 9 桁）を返す。選んでいなければ '' */
  dll?: { onPick: (seino: string) => void }
  onClose: () => void
}

export default function No025SeikyuKensaku({ dll, onClose }: Props) {
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const [snend1, setSnend1] = useState('')
  const [srenbn1, setSrenbn1] = useState('')
  const [snend2, setSnend2] = useState('')
  const [srenbn2, setSrenbn2] = useState('')
  const [noRange, setNoRange] = useState(false)
  const [kokkj, setKokkj] = useState('')
  const [dummy, setDummy] = useState(true)
  // 現行 Load：「範囲指定」をチェックし、始めは 1
  const [kinRange, setKinRange] = useState(true)
  const [kin1, setKin1] = useState('1')
  const [kin2, setKin2] = useState('')
  const [moyonm, setMoyonm] = useState('')
  const [chkSei, setChkSei] = useState(false)
  const [ss, setSs] = useState(todayIso())
  const [se, setSe] = useState(todayIso())
  const [chkShip, setChkShip] = useState(false)
  const [ns, setNs] = useState(todayIso())
  const [ne, setNe] = useState(todayIso())
  const [chkEnd, setChkEnd] = useState(false)
  const [es, setEs] = useState(todayIso())
  const [ee, setEe] = useState(todayIso())
  const [zc, setZc] = useState('')
  const [zr, setZr] = useState('')
  const [zs, setZs] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [sel, setSel] = useState<string | null>(null)
  const [ryokinOn, setRyokinOn] = useState(false)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    if (!dll) document.title = TITLE
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 ShiborikomiShori（種類・状態・請求書発行。読んだ一覧をその場で絞る） */
  const view = useMemo(
    () =>
      rows.filter(
        (r) =>
          (zc === '' || r['種類'] === zc) &&
          (zr === '' || r['状態'] === zr) &&
          (zs === '' || (zs === 'HK' ? Number(r['発行数']) >= 1 : Number(r['発行数']) === 0)),
      ),
    [rows, zc, zr, zs],
  )
  /** 絞り込みを変えたら選んでいない状態に（現行のまま：料金情報ボタンは押せるまま） */
  const refilter = () => setSel(null)

  /** 現行 btnSearch_Click */
  const search = async () => {
    setBusy(true)
    setRyokinOn(false)
    const q = new URLSearchParams({
      no1: snend1 + srenbn1, no2: snend2 + srenbn2, range: noRange ? '1' : '0', kokkj, dummy: dummy ? '1' : '0',
      kinRange: kinRange ? '1' : '0', kin1, kin2, moyonm,
      sei: chkSei ? '1' : '0', ss: String(isoToYmd(ss)), se: String(isoToYmd(se)),
      nou: chkShip ? '1' : '0', ns: String(isoToYmd(ns)), ne: String(isoToYmd(ne)),
      end: chkEnd ? '1' : '0', es: String(isoToYmd(es)), ee: String(isoToYmd(ee)),
    })
    try {
      const r = await apiGet<{ cols: string[]; rows: unknown[][] }>(`${API}/search?${q}`)
      setRows(r.rows.map((a) => Object.fromEntries(r.cols.map((c, i) => [c, a[i]]))))
      setSel(null)
    } catch (e) {
      // 現行：0 件ならメッセージ（一覧は空になる）
      setRows([])
      setSel(null)
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 ResetForm */
  const reset = () => {
    setSnend1('')
    setSrenbn1('')
    setSnend2('')
    setSrenbn2('')
    setNoRange(false)
    setKokkj('')
    setDummy(true)
    setKin1('')
    setKin2('')
    setKinRange(true)
    setMoyonm('')
    setZc('')
    setZr('')
    setChkSei(false)
    setSs(todayIso())
    setSe(todayIso())
    setChkShip(false)
    setNs(todayIso())
    setNe(todayIso())
    setRows([])
    setSel(null)
    setRyokinOn(false)
  }

  /** 現行 btnRyokin_Click */
  const ryokin = () => {
    const row = sel === null ? undefined : view.find((r) => String(r['予約番号']) === sel)
    if (dll) return dll.onPick(row ? String(row['予約番号']) : '')
    if (!row) return
    // 現行：料金情報（Act.Seikyu.SeikyuNyuryokuStart.exe）を別に開く。Web版は新しいタブで No.23 を開く
    const s = String(row['予約番号'])
    window.open(`${window.location.pathname}#/seikyu/no023?seino=${s.slice(0, 7)}-${s.slice(7)}&from=no025`, '_blank')
  }

  const radio = (cur: string, val: string, set: (v: string) => void) => ({
    checked: cur === val,
    onCheck: () => {
      set(val)
      refilter()
    },
  })
  const dateRange = (on: boolean, v: string, set: (s: string) => void, end?: { v: string; set: (s: string) => void }): FieldBind => ({
    value: v, type: 'date', disabled: !on,
    onChange: (x) => x && set(x),
    // 現行 dtpStaymd_Leave など：始めの日が終わりより後なら、終わりを同じ日に
    onBlur: end ? () => end.v < v && end.set(v) : undefined,
  })

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtSnendStart':
        // 現行 txtSnendStart_Leave：終わりの欄にも写す
        return { value: snend1, onChange: setSnend1, onBlur: () => setSnend2(snend1) }
      case 'txtSrenbnStart':
        return { value: srenbn1, onChange: setSrenbn1 }
      case 'txtSnendEnd':
        return { value: snend2, onChange: setSnend2 }
      case 'txtSrenbnEnd':
        return { value: srenbn2, onChange: setSrenbn2 }
      case 'chkSeikyuNo':
        return {
          checked: noRange,
          onCheck: (v) => {
            setNoRange(v)
            if (!v) setSnend2('')
          },
        }
      case 'txtKokyakuMeisyo':
        return { value: kokkj, onChange: setKokkj }
      case 'chkDummy':
        return { checked: dummy, onCheck: setDummy }
      case 'txtSeikyuKingakuStart':
        return { value: kin1, onChange: setKin1, align: 'right' }
      case 'txtSeikyuKingakuEnd':
        return { value: kin2, onChange: setKin2, align: 'right' }
      case 'chkSeikyuKingaku':
        return {
          checked: kinRange,
          // 現行 chkSeikyuKingaku_CheckedChanged：チェックで始めを 1、外すと始めも終わりも空
          onCheck: (v) => {
            setKinRange(v)
            if (v) setKin1('1')
            else {
              setKin2('')
              setKin1('')
            }
          },
        }
      case 'txtMoyooshiMeisyo':
        return { value: moyonm, onChange: setMoyonm }
      case 'chkSeikyuDate':
        return { checked: chkSei, onCheck: setChkSei }
      case 'dtpStaymd':
        return dateRange(chkSei, ss, setSs, { v: se, set: setSe })
      case 'dtpEndymd':
        return dateRange(chkSei, se, setSe)
      case 'chkShipDate':
        return { checked: chkShip, onCheck: setChkShip }
      case 'dtpStaShipymd':
        return dateRange(chkShip, ns, setNs, { v: ne, set: setNe })
      case 'dtpEndShipymd':
        return dateRange(chkShip, ne, setNe)
      case 'chkEndDate':
        return { checked: chkEnd, onCheck: setChkEnd }
      case 'dtpStaEndymd':
        return dateRange(chkEnd, es, setEs, { v: ee, set: setEe })
      case 'dtpEndEndymd':
        return dateRange(chkEnd, ee, setEe)
      // 請求種類（現行の比べる値は半角の「3割」「7割」）
      case 'ZCrbtAll':
        return radio(zc, '', setZc)
      case 'ZCrbt3':
        return radio(zc, '3割', setZc)
      case 'ZCrbt7':
        return radio(zc, '7割', setZc)
      case 'ZCrbtZG':
        return radio(zc, '全額', setZc)
      case 'ZCrbtSS':
        return radio(zc, '精算', setZc)
      case 'ZCrbtSFT':
        return radio(zc, '市負担', setZc)
      // 状態
      case 'ZRrbtAll':
        return radio(zr, '', setZr)
      case 'ZRrbt1':
        return radio(zr, '未納', setZr)
      case 'ZRrbt2':
        return radio(zr, '一部', setZr)
      case 'ZRrbt3':
        return radio(zr, '完納', setZr)
      // 請求書発行
      case 'ZSrbtAll':
        return radio(zs, '', setZs)
      case 'ZSrbtHK':
        return radio(zs, 'HK', setZs)
      case 'ZSrbtMHK':
        return radio(zs, 'MHK', setZs)
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return dll ? dll.onPick('') : onClose()
      case 'btnSearch':
        return void search()
      case 'btnClear':
        return reset()
      case 'btn0SS':
        // 現行 btn0SS_Click：0 円の請求
        setKinRange(true)
        setKin1('0')
        setKin2('0')
        return
      case 'btnKS':
        // 現行 btnKS_Click：還付請求（－1 以下）
        setKinRange(true)
        setKin1('')
        setKin2('-1')
        return
      case 'btnRyokin':
        return ryokin()
    }
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnRyokin' ? !ryokinOn : n === 'btnSearch' ? busy : false)}
        show={{
          txtSnendEnd: noRange, txtSrenbnEnd: noRange, lblHyphenEnd: noRange, lblSeikyuHani: noRange,
          txtSeikyuKingakuEnd: kinRange, lblSeikyuKingakuHani: kinRange,
        }}
        render={{
          // 作成日時・操作者の帯（現行 ststStatus）は出さない
          ststStatus: null,
          dgvSeikyu: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={view}
              rowKey={(r) => String(r['予約番号'])}
              storageKey="No025SeikyuKensaku"
              startEmpty={false}
              hideToolbar
              selectedKey={sel}
              // 現行 dgvSeikyu_CellClick：行を選ぶと料金情報が押せる
              onSelect={(r) => {
                if (!r) return
                setSel(String(r['予約番号']))
                setRyokinOn(true)
              }}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
