// No.37 サポートサービス発注（現行 基幹システム/Act.SS.HacchuStart の FormSSHacchu「サポートサービス発注」）
//
// 現行のまま再現したもの：
//   ・開いたとき：渡された予約番号を読む（メニューからは空。「0」は読まない）。予約の担当者 1 を担当者のコンボで選ぶ
//   ・読込：予約共通（顧客名・催事名・利用日）とサポートの一覧。見積のみ（段階 M）は「見積のみ予約番号は発注できません」で一覧を読まない。
//     予約番号は 7 けたにして出す。取消済の行はグレー。下に取消でない行のサービス料・手数料の合計
//   ・「選択」：押した行で、新しい発注（団体名・担当者名・提供日・時刻・提携企業名が同じで発注していない行）・
//     発注済（同じ発注No の行）・取消済（同じ発注No の取消の行）を選び、黄緑にして押せるボタンを決める（dgvHacchu_CellContentClick）
//   ・発注書・確認書・変更確認書・取消確認書は、出力の様式（プリンタ・Excel・PDF）を選ぶ小さい画面（PrintDataForm）から出し、
//     出したあとに発注番号・確認日・変更日を書く（取消確認書は書かない）。「閉じる」で戻ると何も書かない
//   ・発注書№取消：発注番号と発注日を 0 にする。見積作成：見積・見積明細・見積書を作って見積照会（No.38）を開く
//   ・取消済非表示／取消済表示：取消の行を隠す・出す
//   ・閉じる：「画面を閉じてよろしいですか」
// 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
import { useEffect, useRef, useState, type CSSProperties } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layoutJson from '../../layouts/no037.json'
import printLayoutJson from '../../layouts/no037print.json'
import { downloadFile, openPrintPreview } from '../../lib/download'
import { useEnterNext } from '../../lib/useEnterNext'

const API = '/yoyaku/no037'
const layout = layoutJson as DLayout
const printLayout = printLayoutJson as DLayout

interface Row {
  予約年度: number
  予約連番: number
  サポート通番: number
  発注No: string
  更新日: string
  提携企業名: string
  提供日: string
  時刻: number
  団体名: string
  担当者名: string
  サービス名: string
  単価: string
  数量: string
  サービス料: string
  手数料: string
  提供施設: string
  提供場所: string
  発注書備考: string
  確認書備考: string
  発注日: string
  確認日: string
  変更日: string
  取消フラグ: number
}
interface ReadRes {
  zero?: boolean
  found?: boolean
  kyotu?: { kokkj: string; moyonm: string; staymd: string; endymd: string }
  tanto?: string
  rows?: Row[]
  hactubn?: number
  goukei?: { serv: number; tesu: number } | null
  messages?: Message[]
}
interface Opt {
  value: string
  label: string
}
type Prt = '発注書' | '確認書' | '変更確認書' | '取消確認書'
type OutMode = 'print' | 'excel' | 'pdf'

/** 押せるボタン（現行の Enabled） */
interface En {
  hac: boolean
  kak: boolean
  hen: boolean
  torikaku: boolean
  torikeshi: boolean
  mitu: boolean
}
const EN_OFF: En = { hac: false, kak: false, hen: false, torikaku: false, torikeshi: false, mitu: false }
/** 発注書№ の欄（現行 lbHacyno・lbKakno・lbHenko・lbTorikakunin・lbHacytorikesi・lbMitumori） */
type Lb = Record<'lbHacyno' | 'lbKakno' | 'lbHenko' | 'lbTorikakunin' | 'lbHacytorikesi' | 'lbMitumori', string>
const LB_OFF: Lb = { lbHacyno: '', lbKakno: '', lbHenko: '', lbTorikakunin: '', lbHacytorikesi: '', lbMitumori: '' }

/** 一覧の見えている列（現行 SerGridInit の幅・寄せ。見出しは中央） */
const COLS: { key: keyof Row; w: number; right?: boolean }[] = [
  { key: '発注No', w: 90 }, { key: '更新日', w: 75 }, { key: '提携企業名', w: 120 }, { key: '提供日', w: 73 }, { key: '時刻', w: 60 },
  { key: '団体名', w: 200 }, { key: '担当者名', w: 100 }, { key: 'サービス名', w: 150 }, { key: '単価', w: 65, right: true },
  { key: '数量', w: 65, right: true }, { key: 'サービス料', w: 100, right: true }, { key: '手数料', w: 100, right: true },
  { key: '提供施設', w: 100 }, { key: '提供場所', w: 100 }, { key: '発注書備考', w: 100 }, { key: '確認書備考', w: 100 },
  { key: '発注日', w: 75 }, { key: '確認日', w: 75 }, { key: '変更日', w: 75 },
]

/** VB の Val（空白を除いて、頭の数字だけ） */
const val = (s: string) => {
  const m = /^[+-]?\d+/.exec(s.replace(/\s+/g, ''))
  return m ? parseInt(m[0], 10) : 0
}
const comma = (n: number) => n.toLocaleString('ja-JP')

/** 確認書の種類（API の kind） */
const KIND: Record<Exclude<Prt, '発注書'>, string> = { 確認書: 'kakunin', 変更確認書: 'henko', 取消確認書: 'torikesi' }
/** 出し終わったときのメッセージ（現行の文言・タイトル） */
const DONE: Record<Prt, Message> = {
  発注書: { title: '発注書印刷', message: '発注書の印刷が完了しました' },
  確認書: { title: '確認書印刷', message: '確認書の印刷が完了しました' },
  変更確認書: { title: '変更確認書印刷', message: '変更確認書の印刷が完了しました' },
  取消確認書: { title: '発取消確認書印刷', message: '取消確認書の印刷が完了しました' },
}

export default function No037SsHacchu({ user, yoyano, onClose }: { user: LoginUser | null; yoyano: string; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: layout.form.text, message: String(e) }])])

  // 現行：メニューからは予約番号が空（'' → 0 → 「0」）。No.39 からは頭の 0 を外した予約番号
  const [txt, setTxt] = useState(yoyano === '' ? '0' : yoyano)
  const [kyotu, setKyotu] = useState({ kokkj: '', moyonm: '', staymd: '', endymd: '' })
  const [tantoItems, setTantoItems] = useState<Opt[]>([])
  const [tanto, setTanto] = useState('')
  const [rows, setRows] = useState<Row[]>([])
  // 読んだ予約（書く処理・読み直しに使う）
  const [key, setKey] = useState<{ yn: number; yr: number } | null>(null)
  // 現行 _intHactubn（今の発注通番。発注書を出すと 1 進む。発注書№取消では戻らない）
  const [hactubn, setHactubn] = useState(0)
  const [goukei, setGoukei] = useState({ serv: 0, tesu: 0 })
  // 現行の更新フラグ＝1 の行（サポート通番）と、それを黄緑にしているか（rowColorGray で消え、dgvSelectColor で付く）
  const [flags, setFlags] = useState<number[]>([])
  const [green, setGreen] = useState(false)
  // 現行 _blHacnoFlag（発注済の行を選んだ＝発注書を出しても発注日を変えない）
  const [hacno, setHacno] = useState(false)
  const [en, setEn] = useState<En>(EN_OFF)
  const [lb, setLb] = useState<Lb>(LB_OFF)
  // 現行 _btnTorihiFlag（true＝取消済も出している。ボタンは「取消済非表示」）
  const [showAll, setShowAll] = useState(true)
  const [prt, setPrt] = useState<Prt | null>(null)
  const [outMode, setOutMode] = useState<OutMode>('print')
  const [busy, setBusy] = useState(false)
  const [askClose, setAskClose] = useState(false)

  /** 予約を読む（現行 ReadYoyaku。fromButton は読込ボタン：先に一覧と予約の欄を空にし、あとで予約番号を 7 けたにする） */
  const readYoyaku = async (text: string, tantoList: Opt[], fromButton: boolean) => {
    if (fromButton) {
      setRows([])
      setKyotu({ kokkj: '', moyonm: '', staymd: '', endymd: '' })
      // Web版：前の予約で選んでいたものは消す（現行は「選択」のボタンが押せたまま残る）
      setFlags([])
      setGreen(false)
      setEn(EN_OFF)
      setLb(LB_OFF)
      setKey(null)
    }
    let after = text
    try {
      const r = await apiGet<ReadRes>(`${API}/read?${new URLSearchParams({ yoyano: text }).toString()}`)
      if (r.zero) {
        after = ''
      } else if (r.found && r.kyotu) {
        setKyotu(r.kyotu)
        const n = val(text)
        setKey({ yn: Math.trunc(n / 100000), yr: n % 100000 })
        setRows(r.rows ?? [])
        setHactubn(r.hactubn ?? 0)
        if (r.goukei) setGoukei(r.goukei)
        // 現行：コンボの頭から「担当者コード 5 けた」で探す（無ければ空）
        const t = r.tanto ?? ''
        setTanto(tantoList.find((o) => o.label.toLowerCase().startsWith(t.toLowerCase()))?.value ?? '')
      }
      setMessages((m) => [...m, ...(r.messages ?? [])])
    } catch (e) {
      fail(e)
    }
    setTxt(fromButton ? String(val(after)).padStart(7, '0') : after)
  }

  useEffect(() => {
    document.title = layout.form.text
    apiGet<{ tanto: Opt[] }>(`${API}/init`)
      .then((r) => {
        setTantoItems(r.tanto)
        return readYoyaku(txt, r.tanto, false)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 書いたあとの読み直し（現行は画面の一覧の値を書き換える。Web版は読み直す。発注通番はそのまま） */
  const reread = async () => {
    if (!key) return
    try {
      const r = await apiGet<ReadRes>(`${API}/read?${new URLSearchParams({ yoyano: `${key.yn}${String(key.yr).padStart(5, '0')}` }).toString()}`)
      setRows(r.rows ?? [])
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 dgvHacchu_CellContentClick（押した行で選ぶ行とボタンを決める） */
  const select = (row: Row) => {
    const no = row.発注No
    const hacymd = val(row.発注日)
    const hakymd = val(row.確認日)
    const torflg = row.取消フラグ
    const next: En = { ...en, kak: false, hen: false, torikaku: false, torikeshi: false, mitu: false }
    const l: Lb = { ...lb, lbHacyno: '', lbHenko: '', lbKakno: '', lbTorikakunin: '', lbHacytorikesi: '' }
    let f = flags
    if (no === '' && hacymd === 0 && torflg === 0) {
      // 新しい発注：団体名・担当者名・提供日・時刻・提携企業名が同じで、発注していない取消でない行
      f = rows
        .filter((r) => r.団体名 === row.団体名 && r.担当者名 === row.担当者名 && val(r.提供日) === val(row.提供日) && r.時刻 === row.時刻 &&
          r.提携企業名 === row.提携企業名 && val(r.発注日) === 0 && r.発注No === '' && r.取消フラグ === 0)
        .map((r) => r.サポート通番)
      setHacno(false)
      next.hac = true
      l.lbHacyno = no
    } else if (no !== '' && hacymd !== 0 && torflg === 0) {
      // 発注済：同じ発注No の取消でない行
      f = rows.filter((r) => val(r.発注日) !== 0 && r.発注No === no && r.取消フラグ === 0).map((r) => r.サポート通番)
      setHacno(true)
      next.hac = true
      next.kak = true
      next.mitu = true
      l.lbHacyno = no
      l.lbKakno = no
      l.lbMitumori = no
      if (hakymd !== 0) {
        next.hen = true
        l.lbHenko = no
      } else {
        next.torikeshi = true
        l.lbHacytorikesi = no
      }
    } else if (torflg === 1) {
      // 取消済：同じ発注No の取消の行
      f = rows.filter((r) => r.発注No === no && r.取消フラグ === 1).map((r) => r.サポート通番)
      next.hac = false
      next.torikaku = true
      l.lbTorikakunin = no
    }
    // ほかのとき（発注Noだけ・発注日だけの行）は、前に選んだ行がそのまま（現行どおり）
    setFlags(f)
    setGreen(true)
    setEn(next)
    setLb(l)
  }

  /** 出し終わったとき・閉じたときに選んだものを戻す（現行 lbClear と Enabled = False・rowColorGray） */
  const reset = () => {
    setLb(LB_OFF)
    setEn(EN_OFF)
    setGreen(false)
    setFlags([])
  }

  const sel = () => rows.filter((r) => flags.includes(r.サポート通番)).map((r) => r.サポート通番)

  /** PrintDataForm の「印刷」（出して、書いて、メッセージ） */
  const print = async () => {
    if (busy || !prt || !key) return
    setBusy(true)
    const base = { ynendo: key.yn, yrenbn: key.yr, suppnos: sel() }
    const body =
      prt === '発注書'
        ? { ...base, hactubn, sai: hacno, tanto: tantoItems.find((o) => o.value === tanto)?.label ?? '' }
        : { ...base, kind: KIND[prt] }
    const path = `${API}/${prt === '発注書' ? 'hacchu' : 'kakunin'}`
    try {
      if (outMode === 'excel') await downloadFile(path, { ...body, format: 'xlsx' }, `${prt}.xlsx`)
      else await openPrintPreview(path, { ...body, format: 'html' }, true)
      const done = prt
      setPrt(null)
      if (done === '発注書') setHactubn((n) => n + 1)
      setMessages((m) => [...m, DONE[done]])
      reset()
      await reread()
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnTorikeshi_Click（発注書№取消） */
  const torikeshi = async () => {
    if (!key) return
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/clear`, { ynendo: key.yn, yrenbn: key.yr, suppnos: sel() })
      setMessages((m) => [...m, ...r.messages])
      reset()
      await reread()
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 btnMitumori_Click（見積を作って見積照会を開く。ボタンはそのまま、色だけ戻す） */
  const mitumori = async () => {
    if (!key || flags.length === 0) return
    // 見積照会（No.38）は新しいタブで開く。先に開いておく（あとから開くとブラウザが止めることがある）
    const w = window.open('', '_blank')
    try {
      const r = await apiSend<{ mitubn: number; messages: Message[] }>('POST', `${API}/mitumori`, { ynendo: key.yn, yrenbn: key.yr, suppnos: sel() })
      setMessages((m) => [...m, ...r.messages])
      const url = `${window.location.pathname}#/yoyaku/no038?${new URLSearchParams({ yoybn: txt, mitubn: String(r.mitubn) }).toString()}`
      if (w) w.location.href = url
      else window.open(url, '_blank')
    } catch (e) {
      w?.close()
      fail(e)
    }
    setGreen(false)
  }

  /** 現行 btnTorihihyou_Click */
  const toggleTori = () => {
    setShowAll((v) => !v)
    setEn((e) => ({ ...EN_OFF, mitu: e.mitu }))
    setLb(LB_OFF)
    setGreen(false)
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnYoyaku':
        return void readYoyaku(txt, tantoItems, true)
      case 'btnHacsyutu':
        setOutMode('print')
        return setPrt('発注書')
      case 'btnKakunin':
        setOutMode('print')
        return setPrt('確認書')
      case 'btnHenkokaku':
        setOutMode('print')
        return setPrt('変更確認書')
      case 'btnTorikaunin':
        setOutMode('print')
        return setPrt('取消確認書')
      case 'btnTorikeshi':
        return void torikeshi()
      case 'btnMitumori':
        return void mitumori()
      case 'btnTorihyouji':
        return toggleTori()
      case 'btnTojiru':
        return setAskClose(true)
    }
  }

  const disabled = (n: string) => {
    switch (n) {
      case 'btnHacsyutu':
        return !en.hac
      case 'btnKakunin':
        return !en.kak
      case 'btnHenkokaku':
        return !en.hen
      case 'btnTorikaunin':
        return !en.torikaku
      case 'btnTorikeshi':
        return !en.torikeshi
      case 'btnMitumori':
        return !en.mitu
    }
    return false
  }

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtYoyaku':
        return { value: txt, onChange: setTxt, maxLength: 7 }
      case 'cmbTanto':
        return { value: tanto, items: tantoItems, onChange: setTanto }
      case 'lbHacytorikesi':
        return { value: lb.lbHacytorikesi, readOnly: true }
    }
    return undefined
  }

  const labels: Record<string, string> = {
    lbKokkj: kyotu.kokkj,
    lbSaijinm: kyotu.moyonm,
    lbStartymd: kyotu.staymd,
    lbEndymd: kyotu.endymd,
    lbServgk: comma(goukei.serv),
    lbTesugk: comma(goukei.tesu),
    btnTorihyouji: showAll ? '取消済非表示' : '取消済表示',
    ...lb,
  }

  const td = (right: boolean, back: string): CSSProperties => ({
    textAlign: right ? 'right' : 'center', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', height: 24, background: back,
  })
  const shown = showAll ? rows : rows.filter((r) => r.取消フラグ === 0)
  const back = (r: Row) => (green && flags.includes(r.サポート通番) ? 'lightgreen' : r.取消フラグ === 1 ? 'lightgray' : 'white')

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        text={(c) => labels[c.n]}
        render={{
          // 現行の画面の外に置かれた使っていない部品
          DataGridView5: null,
          TextBox25: null,
          TextBox26: null,
          dgvHacchu: (
            <div className="kanri-grid" style={{ width: '100%', height: '100%', overflow: 'auto', background: '#ABABAB', fontSize: '11pt' }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    <th style={{ width: 60, cursor: 'default', textAlign: 'center' }}>選択</th>
                    {COLS.map((c) => (
                      <th key={c.key} style={{ width: c.w, cursor: 'default', textAlign: 'center' }}>
                        {c.key}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {shown.map((r) => {
                    const b = back(r)
                    return (
                      <tr key={r.サポート通番}>
                        <td style={td(false, b)}>
                          <button type="button" className="btn btn-light btn-sm py-0" style={{ width: '100%' }} onClick={() => select(r)}>
                            選択
                          </button>
                        </td>
                        {COLS.map((c) => (
                          <td key={c.key} style={td(!!c.right, b)}>
                            {/* 現行の CellContentClick：文字を押しても選ぶ */}
                            <span style={{ cursor: 'default' }} onClick={() => select(r)}>
                              {String(r[c.key] ?? '')}
                            </span>
                          </td>
                        ))}
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          ),
          StatusStrip1: (
            <div className="win-status" style={{ width: '100%', height: '100%' }}>
              <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
              <span className="win-status-spring" />
              <span className="win-status-item">オペレーター名：{user?.loginName ?? ''}</span>
            </div>
          ),
        }}
      />
      {/* 現行 PrintDataForm（題名は「○○印刷」、上に帳票の名前。初めはプリンタ） */}
      <WinDialog show={prt !== null} layout={printLayout} title={`${prt ?? ''}印刷`} onHide={() => (setPrt(null), reset())}>
        <DesignerForm
          layout={printLayout}
          field={(c) => {
            const m: Record<string, OutMode> = { rdbPrinta: 'print', rdbExcel: 'excel', rdbPdf: 'pdf' }
            return m[c.n] ? { checked: outMode === m[c.n], onCheck: () => setOutMode(m[c.n]) } : undefined
          }}
          text={(c) => (c.n === 'lbHyodai' ? (prt ?? '') : undefined)}
          disabled={(n) => busy && n === 'btnPrint'}
          onButton={(n) => (n === 'btnPrint' ? void print() : n === 'btnClose' ? (setPrt(null), reset()) : undefined)}
        />
      </WinDialog>
      {askClose && (
        <ConfirmDialog
          title="閉じる"
          message="画面を閉じてよろしいですか"
          defaultCancel
          okText="はい"
          cancelText="いいえ"
          onClose={(ok) => {
            setAskClose(false)
            if (ok) onClose()
          }}
        />
      )}
      <MessageDialog messages={askClose ? [] : messages} onClose={setMessages} />
    </div>
  )
}
