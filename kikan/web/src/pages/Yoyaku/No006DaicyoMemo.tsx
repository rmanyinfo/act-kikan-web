// No.6 台帳メモ作成（現行 Act.Yoyaku.YoyakuDaicyoMemo の FormYoyakuDaicyoMemo）。No.7 台帳メモ照会・No.11 施設予約詳細からダイアログで開く
//
// 現行のまま再現したもの：
//   ・見出し：メモ日・時間帯・施設名・部屋名・予約№（その時間帯の予約）・催事名・登録日時・最新更新日時・最新更新者
//   ・メモ①〜③：登録者・種別・担当者・メモ。メモを入れると登録者に自分（空のとき）、メモを消すと登録者も消す。変えると「登録/更新」の文字が濃いピンク
//   ・クリア：その枠を空にする
//   ・連続処理（No.7 で同じ更新の行を選んで開き、1 件のときだけ）：「指定する」でその日・時間帯から、選んだ日・時間帯までまとめて書く
//   ・登録/更新：種別・担当者・メモのそろい方を確かめて赤い文字で出す →（サーバーで）新規・更新・削除・書けない行を決めて書く → 結果のメッセージ
//   ・書いたら最新更新日時・最新更新者をこの書き込みにする
// Web版で変えたところ（docs/画面/No006_007_台帳メモ.md）：
//   ・種別・担当者は選ぶだけ（番号を打つ入れ方は無い）
// 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
import { useEffect, useState } from 'react'
import { ApiError, apiSend, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no006.json'

const TITLE = '台帳メモ'

export interface SiseHeya {
  taiymd: number
  tkbn: string
  sisecd: string
  heyacd: string
}

/** 開き方：No.7（行と一括の印・検索条件）か、No.11（その部屋と時間帯。分けた部屋はサーバーで足す） */
export type MemoOpen =
  | {
      list: SiseHeya[]
      fuku: boolean
      bulk: boolean
      mupd: { updtim: number; updcd: string; updnm: string }
      cond: { chkT: boolean; st: string; ed: string; A: boolean; P: boolean; N: boolean; sisecd: string; heyacd: string }
    }
  | { syosai: SiseHeya }

interface Slot {
  inp: string
  syu: string
  tant: string
  memo: string
}
interface Init {
  list: SiseHeya[]
  mupd: { updtim: number; updcd: string; updnm: string }
  memoYmd: string
  tkbn: string
  shnm: string
  hynm: string
  yoyano: string
  moyonm: string
  inptim: string
  lastTime0: string
  lastName0: string
  loginInp: string
  slots: Slot[]
  syubetsu: { value: string; label: string }[]
  tanto: { value: string; label: string }[]
}

const MARU = ['①', '②', '③']
const ymd8 = (d: string) => Number(d.replace(/-/g, ''))
const isoOf = (n: number) => {
  const s = String(n).padStart(8, '0')
  return `${s.slice(0, 4)}-${s.slice(4, 6)}-${s.slice(6, 8)}`
}

interface Props {
  open: MemoOpen
  /** 閉じたとき。updated：「登録/更新」したか（現行 UpdateResult＝Yes。台帳 No.5 が読み直すのに使う。2026-12-04 古屋さん依頼「台帳も作って」） */
  onClose: (updated?: boolean) => void
  /** 「登録/更新」できたとき（ダイアログの × で閉じても分かるように。2026-12-04 No.5 で追加） */
  onUpdated?: () => void
}

export default function No006DaicyoMemo({ open, onClose, onUpdated }: Props) {
  const [d, setD] = useState<Init | null>(null)
  const [slots, setSlots] = useState<Slot[]>([])
  const [mupd, setMupd] = useState<Init['mupd'] | null>(null)
  const [updated, setUpdated] = useState(false)
  const [last, setLast] = useState({ time: '', name: '' })
  const [renzoku, setRenzoku] = useState(false)
  const [ed, setEd] = useState('')
  const [cmbed, setCmbed] = useState('A')
  const [dirty, setDirty] = useState(false)
  const [busy, setBusy] = useState(false)
  const [lbl, setLbl] = useState('')
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  // 現行 FormYoyakuMemo_Load（初回画面設定・メモ情報の設定）
  useEffect(() => {
    apiSend<Init>('POST', '/yoyaku/no006/init', 'syosai' in open ? { syosai: open.syosai } : { list: open.list, mupd: open.mupd })
      .then((r) => {
        setD(r)
        setSlots(r.slots)
        setMupd(r.mupd)
        setLast({ time: r.lastTime0, name: r.lastName0 })
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const list = d?.list ?? []
  // 現行：連続処理は「複数データ」の印があって、1 件のときだけ
  const fuku = 'syosai' in open ? false : open.fuku
  const canRenzoku = fuku && list.length === 1

  const setSlot = (i: number, s: Partial<Slot>) => {
    setSlots((xs) => xs.map((x, j) => (j === i ? { ...x, ...s } : x)))
    setDirty(true)
  }
  // 現行 txtMemo1_TextChanged：メモを入れたら登録者（空なら自分）、消したら登録者も消す
  const onMemo = (i: number, v: string) => {
    // 現行のテキストボックスの改行は CR+LF
    const memo = v.replace(/\r?\n/g, '\r\n')
    const cur = slots[i]
    setSlot(i, { memo, inp: memo.trim() !== '' ? (cur.inp.trim() === '' ? (d?.loginInp ?? '') : cur.inp) : '' })
  }

  // 現行 FuncMemoUpdateCheck
  const check = (): string => {
    for (let i = 0; i < 3; i++) {
      const s = slots[i]
      const syu = s.syu !== ''
      const tant = s.tant !== ''
      const memo = s.memo.trim() !== ''
      if (!syu && tant) return `メモ${MARU[i]}の種別を設定して下さい。`
      if (syu && !tant) return `メモ${MARU[i]}の担当者を設定して下さい。`
      if (!syu && !tant && memo) return `メモ${MARU[i]}の種別および担当者を設定して下さい。`
      if (syu && tant && !memo) return `メモ${MARU[i]}のメモ内容を設定して下さい。`
    }
    return ''
  }

  // 現行 btnUpdate_Click
  const touroku = async () => {
    if (!d || !mupd || busy) return
    const err = check()
    if (err !== '') return setLbl(err)
    setLbl('')
    setBusy(true)
    try {
      const r = await apiSend<{ result: boolean; message: string; icon: string; mupd: Init['mupd']; lastTime0: string; lastName0: string }>('POST', '/yoyaku/no006/touroku', {
        list,
        renzoku: { on: canRenzoku && renzoku, ed: ed === '' ? list[0].taiymd : ymd8(ed), cmbed },
        bulk: 'syosai' in open ? false : open.bulk,
        mupd,
        cond: 'syosai' in open ? {} : open.cond,
        slots,
        inptim: d.inptim,
      })
      setMessages([{ title: TITLE, message: r.message }])
      // 2026-12-04 古屋さん依頼「通しの再確認」：現行 UpdateResult は 1 件でも書けたときだけ Yes。
      // 「メモの更新を行う必要がありませんでした。」のときは台帳（No.5）を読み直さない（選びも残る）
      if (r.result) {
        setUpdated(true)
        onUpdated?.()
      }
      setDirty(false)
      setMupd(r.mupd)
      setLast({ time: r.lastTime0, name: r.lastName0 })
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    if (n === 'btnClose') return onClose(updated)
    if (n === 'btnUpdate') return void touroku()
    const m = /^btnClear([123])$/.exec(n)
    // 現行 btnClear1_Click：登録者・種別・担当者・メモを空に
    if (m) setSlot(Number(m[1]) - 1, { inp: '', syu: '', tant: '', memo: '' })
  }

  const ro = (v: string): FieldBind => ({ value: v, readOnly: true })
  const field = (c: DCtl): FieldBind | undefined => {
    if (!d) return undefined
    const m = /^(txtInpcd|cmbMemosyu|cmbTantcd|txtMemo)([123])$/.exec(c.n)
    if (m) {
      const i = Number(m[2]) - 1
      const s = slots[i]
      switch (m[1]) {
        case 'txtInpcd':
          return ro(s.inp)
        case 'cmbMemosyu':
          return { value: s.syu, onChange: (v) => setSlot(i, { syu: v }), items: d.syubetsu }
        case 'cmbTantcd':
          return { value: s.tant, onChange: (v) => setSlot(i, { tant: v }), items: d.tanto }
        case 'txtMemo':
          return { value: s.memo, onChange: (v) => onMemo(i, v) }
      }
    }
    switch (c.n) {
      case 'txtMemoYMD':
        return ro(d.memoYmd)
      case 'txtTimeK':
        return ro(d.tkbn)
      case 'txtShnm':
        return ro(d.shnm)
      case 'txtHynm':
        return ro(d.hynm)
      case 'txtYoyano':
        return ro(d.yoyano)
      case 'txtMoyonm':
        return ro(d.moyonm)
      case 'txtInptim':
        return ro(d.inptim)
      case 'txtLastUpdateTime0':
        return ro(last.time)
      case 'txtLastUpdateName0':
        return ro(last.name)
      case 'dtpsd':
        return { value: isoOf(list[0]?.taiymd ?? 0), type: 'date', disabled: true }
      case 'cmbsd':
        return { value: list[0]?.tkbn ?? '', items: ['A', 'P', 'N'].map((x) => ({ value: x, label: x })), noBlank: true, disabled: true }
      // 現行 chkRenzoku1_CheckedChanged：終了日・時間帯を開始と同じにして出す
      case 'chkRenzoku':
        return {
          checked: renzoku,
          disabled: !canRenzoku,
          onCheck: (v) => {
            setRenzoku(v)
            setEd(isoOf(list[0]?.taiymd ?? 0))
            setCmbed(list[0]?.tkbn ?? 'A')
          },
        }
      case 'dtped':
        return { value: ed, onChange: (v) => v !== '' && setEd(v), type: 'date' }
      case 'cmbed':
        return { value: cmbed, onChange: setCmbed, items: ['A', 'P', 'N'].map((x) => ({ value: x, label: x })), noBlank: true }
    }
    return undefined
  }

  return (
    <div className="p-0">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnUpdate' ? busy || !d : n === 'lblRenzoku' ? !canRenzoku : false)}
        show={{ dtped: renzoku, cmbed: renzoku, lblKara: renzoku, txtLastUpdateTime: false, txtLastUpdateName: false }}
        text={(c) => (c.n === 'lblMessage' ? lbl : undefined)}
        buttonClass={(n) => (n === 'btnUpdate' && dirty ? 'win-fc-deeppink' : undefined)}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
