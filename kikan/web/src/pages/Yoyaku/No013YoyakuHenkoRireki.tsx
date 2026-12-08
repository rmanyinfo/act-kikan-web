// No.13 予約変更履歴（現行 Act.Yoyaku.YoyakuhenkouRireki の FormYoyakuhenkouRireki）
//
// 現行のまま再現したもの：
//   ・予約番号を受け取って開いたときはすぐ読む（見つからなくてもメッセージは出さない）
//   ・検索：予約番号が空なら「予約番号を入力してください」、0 件なら「条件に合うデータが見つかりませんでした」（顧客名・催物名は前の値のまま）
//   ・枝番：「指定する」に印を付けたときだけ範囲を入れられる。外すと空にする。数でない・マイナスは止める（現行 CheckNum）
//   ・一覧の列：枝番・変更日・取扱者・変更項目名・変更前数字・変更前区分・変更後数字・変更後区分（現行で見えている列と幅）
//   ・変更履歴Excel出力：0 件なら「出力するデータがありません」。全部の列を文字で書く
// Web版で変えたところ（docs/画面/No013_予約変更履歴.md）：
//   ・No.8 施設予約の「変更履歴」からは新しいタブで開く（現行は別のプログラムとして開いていた）
//   ・Excel は保存先を選ばずにダウンロード
// 2026-12-03 古屋さん依頼「予約の残り No.13 予約変更履歴」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no013.json'
import { downloadFile } from '../../lib/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../../lib/useEnterNext'

const TITLE = '予約変更履歴照会'
const API = '/yoyaku/no013'

/** 現行 SetDataGridColumns で見えている列と幅 */
const COLUMNS: KanriColumn[] = [
  { key: '枝番', caption: '枝番', width: 60 },
  { key: '変更日', caption: '変更日', width: 120 },
  { key: '取扱者', caption: '取扱者', width: 120 },
  { key: '変更項目名', caption: '変更項目名', width: 240 },
  { key: '変更前数字', caption: '変更前数字', width: 120 },
  { key: '変更前区分', caption: '変更前区分', width: 120 },
  { key: '変更後数字', caption: '変更後数字', width: 120 },
  { key: '変更後区分', caption: '変更後区分', width: 120 },
]

interface Props {
  user?: LoginUser
  yoyano: string
  onClose: () => void
}

/** 現行 CheckNum：空は OK。数でない・マイナスはメッセージ（題名は現行のまま「予約詳細」） */
function checkNum(s: string): string | null {
  const t = s.split(',').join('')
  if (t === '') return null
  if (t.startsWith('-') || t.startsWith('－')) return 'マイナス値は入力できません'
  if (!/^\d+$/.test(t)) return '数値を入力してください'
  return null
}

export default function No013YoyakuHenkoRireki({ yoyano: initNo, onClose }: Props) {
  const [yoyano, setYoyano] = useState(initNo)
  const [eda, setEda] = useState(false)
  const [edaS, setEdaS] = useState('')
  const [edaE, setEdaE] = useState('')
  const [kokNm, setKokNm] = useState('')
  const [moyoNm, setMoyoNm] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const params = () => new URLSearchParams({ yoyano: yoyano.trim(), eda: eda ? '1' : '0', edaS, edaE })

  /** 現行 ReadShori。0 件のとき顧客名・催物名は変えない */
  const read = async (no: string, notFound: boolean) => {
    setBusy(true)
    try {
      const q = params()
      q.set('yoyano', no)
      const r = await apiGet<{ rows: KanriRow[] }>(`${API}/rireki?${q.toString()}`)
      setRows(r.rows)
      if (r.rows.length > 0) {
        setKokNm(String(r.rows[0]['顧客名'] ?? ''))
        setMoyoNm(String(r.rows[0]['催物名'] ?? ''))
      } else if (notFound) {
        setMessages([{ title: '検索結果', message: '条件に合うデータが見つかりませんでした' }])
      }
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    document.title = '予約変更履歴'
    // 現行 Load：予約番号があればすぐ読む
    if (initNo.trim() !== '') void read(initNo.trim(), false)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const search = () => {
    if (busy) return
    if (yoyano.length === 0) return setMessages([{ title: TITLE, message: '予約番号を入力してください' }])
    for (const v of eda ? [edaS, edaE] : []) {
      const m = checkNum(v)
      if (m) return setMessages([{ title: '予約詳細', message: m }])
    }
    void read(yoyano, true)
  }

  const excel = async () => {
    if (rows.length === 0) return setMessages([{ title: '予約変更履歴', message: '出力するデータがありません' }])
    try {
      await downloadFile(`${API}/excel`, { yoyano: yoyano.trim(), eda, edaS, edaE }, '予約変更履歴.xlsx')
    } catch (e) {
      fail(e)
    }
  }

  /** 枝番の欄を離れたときの確かめ（現行 txtEdaS_Validating・txtEdaE_Validating） */
  const blurNum = (v: string) => {
    const m = checkNum(v)
    if (m) setMessages([{ title: '予約詳細', message: m }])
  }

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtYoybn':
        return { value: yoyano, onChange: setYoyano, inputMode: 'numeric' }
      case 'chkEda':
        return {
          checked: eda,
          onCheck: (v) => {
            // 現行 chkEda_CheckedChanged：外すと枝番を空にする
            setEda(v)
            if (!v) {
              setEdaS('')
              setEdaE('')
            }
          },
        }
      case 'txtEdaS':
        return { value: edaS, onChange: setEdaS, disabled: !eda, inputMode: 'numeric', onBlur: () => blurNum(edaS) }
      case 'txtEdaE':
        return { value: edaE, onChange: setEdaE, disabled: !eda, inputMode: 'numeric', onBlur: () => blurNum(edaE) }
      case 'txtKokNm':
        return { value: kokNm, readOnly: true }
      case 'txtMoyoNm':
        return { value: moyoNm, readOnly: true }
    }
    return undefined
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        disabled={(n) => n === 'btnSearch' && busy}
        onButton={(n) => (n === 'btnClose' ? onClose() : n === 'btnSearch' ? search() : n === 'btnOutExcel' ? void excel() : undefined)}
        render={{
          dgvRireki: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(rows.indexOf(r))}
              storageKey="No013YoyakuHenkoRireki"
              startEmpty={false}
              hideToolbar
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
