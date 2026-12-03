// No.8 施設予約の書類の小窓（区切り6b）
//
// ・No008PrintDataDialog：施設予約帳票出力（現行 PrintDataForm）
//     「〇〇印刷選択」・出力様式（プリンタ・Excel・PDF）・「〇〇印刷」・閉じる
//     事業計画書のときは回答期限（1年6ヶ月前・6ヶ月前・1年前）を出し、選ぶまで「事業計画書印刷」を出さない（現行 rad0＝未選択・隠れている）
//     見積のときは「見積明細印刷」も出す（区切り6c）
//     出せなかったとき（データがない など）は小窓を閉じない（現行どおり）
// ・No008DateDialog：仮予約締日設定（現行 ShimeForm）・予約確認書出力設定（現行 YkakuninForm）
//     初めの日：画面の仮予約締日（無ければ今日から14日後）／確認書の日付（無ければ今日）
//     予約確認書：もう日付があるときは、OK で「予約確認書出力日が変更されていますがよろしいですか？」（はい・いいえ）
//       現行は日付と時刻の文字を比べていて、日付を変えなくても必ず出ていた。Web版も同じく必ず出す
//     仮予約締日：現行の「仮予約締日が変更されていませんがよろしいですか？」は同じ理由で一度も出ないので、出さない
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
import { useEffect, useState } from 'react'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DLayout } from '../../components/DesignerForm'
import WinDialog from '../../components/WinDialog'
import prtLayout from '../../layouts/no008_PrintDataForm.json'
import shimeLayout from '../../layouts/no008_ShimeForm.json'
import ykakuLayout from '../../layouts/no008_YkakuninForm.json'

export type PrtMode = 'print' | 'excel' | 'pdf'

interface PrintProps {
  /** 帳票名（予約申込書・予約確認書・変更確認書・仮予約確認書・事業計画書・見積） */
  prtName: string | null
  /** 印刷を押したとき。true を返したら閉じる。kigen は事業計画書の回答期限（1：1年6ヶ月前、2：6ヶ月前、3：1年前） */
  onPrint: (mode: PrtMode, kigen: number, syosai: boolean) => Promise<boolean>
  onClose: () => void
}

const RDO: Record<string, PrtMode> = { rdoPrinter: 'print', rdoExcel: 'excel', rdoPdf: 'pdf' }
const KIGEN: Record<string, number> = { rad0: 0, rad16: 1, rad6: 2, rad1: 3 }

export function No008PrintDataDialog({ prtName, onPrint, onClose }: PrintProps) {
  const [mode, setMode] = useState<PrtMode>('print')
  const [kigen, setKigen] = useState(0)
  const [busy, setBusy] = useState(false)
  useEffect(() => {
    // 現行 InitForm：プリンタ、回答期限は「未選択」
    setMode('print')
    setKigen(0)
  }, [prtName])
  const keikaku = prtName === '事業計画書'
  const run = async (syosai: boolean) => {
    if (busy) return
    setBusy(true)
    try {
      if (await onPrint(mode, kigen, syosai)) onClose()
    } finally {
      setBusy(false)
    }
  }
  const lay = prtLayout as DLayout
  return (
    <WinDialog show={prtName !== null} layout={lay} onHide={onClose}>
      <DesignerForm
        layout={lay}
        show={{ grpKigen: keikaku, btnPrint: !keikaku || kigen !== 0, btnSyosaiPrint: prtName === '見積' }}
        text={(c) =>
          c.n === 'Label1' ? `${prtName}印刷選択` : c.n === 'btnPrint' ? `${prtName}印刷` : c.n === 'btnSyosaiPrint' ? `${prtName}明細印刷` : undefined
        }
        field={(c) =>
          RDO[c.n]
            ? { checked: mode === RDO[c.n], onCheck: () => setMode(RDO[c.n]) }
            : c.n in KIGEN
              ? { checked: kigen === KIGEN[c.n], onCheck: () => setKigen(KIGEN[c.n]) }
              : undefined
        }
        disabled={(n) => busy && (n === 'btnPrint' || n === 'btnSyosaiPrint')}
        onButton={(n) => (n === 'btnClose' ? onClose() : n === 'btnPrint' ? void run(false) : n === 'btnSyosaiPrint' ? void run(true) : undefined)}
      />
    </WinDialog>
  )
}

interface DateProps {
  kind: 'shime' | 'ykakunin' | null
  /** 画面の日付（yyyy/MM/dd、無ければ 0000/00/00） */
  current: string
  /** 設定→印刷：yyyyMMdd */
  onOk: (ymd: string) => void
  onCancel: () => void
}

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

export function No008DateDialog({ kind, current, onOk, onCancel }: DateProps) {
  const [v, setV] = useState('')
  const [ask, setAsk] = useState(false)
  useEffect(() => {
    if (kind === null) return
    const has = /^\d{4}\/\d{2}\/\d{2}$/.test(current) && current !== '0000/00/00'
    const d = new Date()
    if (kind === 'shime') d.setDate(d.getDate() + 14)
    setV(has ? current.split('/').join('-') : iso(d))
    setAsk(false)
  }, [kind, current])
  const lay = (kind === 'shime' ? shimeLayout : ykakuLayout) as DLayout
  const dtp = kind === 'shime' ? 'dtpShimeDate' : 'dtpYkakuninDate'
  const ok = () => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) return
    if (kind === 'ykakunin' && current !== '0000/00/00' && current !== '') return setAsk(true)
    onOk(v.split('-').join(''))
  }
  return (
    <>
      <WinDialog show={kind !== null} layout={lay} onHide={onCancel}>
        <DesignerForm
          layout={lay}
          field={(c) => (c.n === dtp ? { value: v, onChange: setV } : undefined)}
          onButton={(n) => (n === 'btnOK' ? ok() : n === 'btnNG' ? onCancel() : undefined)}
        />
      </WinDialog>
      <ConfirmDialog
        title="予約確認書出力設定確認"
        message={ask ? '予約確認書出力日が変更されていますがよろしいですか？' : null}
        okText="はい"
        cancelText="いいえ"
        defaultCancel={false}
        onClose={(yes: boolean) => {
          setAsk(false)
          // いいえ：小窓に戻る（現行 Exit Sub）
          if (yes) onOk(v.split('-').join(''))
        }}
      />
    </>
  )
}
