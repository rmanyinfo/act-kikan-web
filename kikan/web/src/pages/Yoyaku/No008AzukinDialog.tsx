// No.8 施設予約の子画面「預り金情報」（現行 FormAzukin。読むだけ）
//
// ・顧客の一番新しい入金が預り金（区分 1〜4）なら、その 1 行を出す（現行 f_nyukin_Azukin_Read）
// ・無ければ「対象データが見つかりません」（現行どおり）
// ・「残高「0」を表示」ボタンは現行で隠れているので出さない
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）預り金」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no008_FormAzukin.json'

interface Row {
  azuno: string
  azukbn: string
  nyuymd: string
  nyukin: string
  azuzan: string
  rewymd: string
  biko: string
}

interface Props {
  kokcd: string
  koknm: string
  onClose: () => void
}

/** 列（現行 CreateDataTableColumns の幅・寄せ） */
const COLS: [keyof Row, string, number, 'center' | 'right' | 'left'][] = [
  ['azuno', '預り金番号', 100, 'center'],
  ['azukbn', '預り金区分', 100, 'center'],
  ['nyuymd', '入金日', 100, 'center'],
  ['nyukin', '入金額', 100, 'right'],
  ['azuzan', '預り金残高', 100, 'right'],
  ['rewymd', '最終更新日', 100, 'center'],
  ['biko', '備考', 360, 'left'],
]

export default function No008AzukinDialog({ kokcd, koknm, onClose }: Props) {
  const [rows, setRows] = useState<Row[]>([])
  const [messages, setMessages] = useState<Message[]>([])

  useEffect(() => {
    apiGet<{ rows: Row[] }>(`/yoyaku/no008/azukin?kokcd=${encodeURIComponent(kokcd)}`)
      .then((r) => {
        setRows(r.rows)
        if (r.rows.length === 0) setMessages([{ title: '', message: '対象データが見つかりません' }])
      })
      .catch((e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: '預り金情報', message: String(e) }]))
  }, [kokcd])

  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n === 'txtkokcd') return { value: kokcd, readOnly: true }
    if (c.n === 'txtkoknm') return { value: koknm, readOnly: true }
    return undefined
  }

  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {COLS.map(([k, h, w]) => (
              <th key={k} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((r, i) => (
            <tr key={i}>
              {COLS.map(([k, , , a]) => (
                <td key={k} style={{ textAlign: a }}>
                  {r[k]}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <WinDialog show layout={layout as DLayout}>
      <DesignerForm layout={layout as DLayout} field={field} onButton={(n) => n === 'btnClose' && onClose()} render={{ dgvAzukin: grid }} />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}
