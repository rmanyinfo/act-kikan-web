// No.7 台帳メモ照会（現行 Act.Yoyaku.MemoSyokai の FormMemoSyokai）
//
// 現行のまま再現したもの：
//   ・検索条件：対象年月日（「指定する」のとき）・時間帯（午前・午後・夜間の組み合わせ。午前＋夜間だけは「時間帯が正しくありません。」）・
//     使用施設・使用部屋・登録者・最新更新者・担当者（メモ①〜③のどれか）・種別（どれか）・登録年月日・最新更新年月日・＊担当者・メモ内容（3 つまで。全部を含む）
//   ・登録者・担当者・最新更新者を選ぶと＊担当者を消し、＊担当者を選ぶとその 3 つを消す
//   ・0 件なら「条件に合うデータが見つかりませんでした」。並びは対象日・施設・部屋・時間帯
//   ・行をクリックすると、同じ最新更新日時・最新更新者の行を全部 薄い緑にする
//   ・「修正」：台帳メモ作成（No.6）を開く。薄い緑の行の「修正」なら一括（同じ更新の行をまとめて直す）、閉じたら検索し直して色を戻す
//   ・クリア：条件を初めに戻し、一覧を消す
// Web版で変えたところ（docs/画面/No006_007_台帳メモ.md）：
//   ・コンボは選ぶだけ（番号を打つ入れ方は無い）
// 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no007.json'
import no006Layout from '../../layouts/no006.json'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../../lib/useEnterNext'
import No006DaicyoMemo, { type MemoOpen } from './No006DaicyoMemo'

const TITLE = 'メモ照会'

/** 現行 SettingDataGridColumns（コードの列・日時の列は隠す） */
const COLUMNS: KanriColumn[] = [
  { key: '修正', caption: '修正', width: 50, button: '修正' },
  { key: '対象日', caption: '対象日', width: 100 },
  { key: '時間帯', caption: '時間帯', width: 30 },
  { key: '施設名', caption: '施設名', width: 120 },
  { key: '部屋名', caption: '部屋名', width: 170 },
  ...[1, 2, 3].flatMap((i) => [
    { key: `登録者${i}`, caption: `登録者${i}`, width: 100 },
    { key: `種別${i}`, caption: `種別${i}`, width: 60 },
    { key: `担当者${i}`, caption: `担当者${i}`, width: 100 },
    { key: `メモ${i}`, caption: `メモ${i}`, width: 200 },
  ]),
]

interface Item {
  cd: string
  name: string
}

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

interface Props {
  user?: LoginUser
  onClose: () => void
}

export default function No007MemoSyokai({ onClose }: Props) {
  const [tantoList, setTantoList] = useState<Item[]>([])
  const [astList, setAstList] = useState<Item[]>([])
  const [shisetuList, setShisetuList] = useState<Item[]>([])
  const [heyaList, setHeyaList] = useState<Item[]>([])
  const [syuList, setSyuList] = useState<Item[]>([])
  const [siyoub, setSiyoub] = useState(false)
  const [sta, setSta] = useState(today())
  const [end, setEnd] = useState(today())
  const [gozen, setGozen] = useState(false)
  const [gogo, setGogo] = useState(false)
  const [yakan, setYakan] = useState(false)
  const [sisecd, setSisecd] = useState('')
  const [heyacd, setHeyacd] = useState('')
  const [entTanto, setEntTanto] = useState('')
  const [updTanto, setUpdTanto] = useState('')
  const [tanto, setTanto] = useState('')
  const [syubetu, setSyubetu] = useState('')
  const [astTanto, setAstTanto] = useState('')
  const [chkEnt, setChkEnt] = useState(false)
  const [entS, setEntS] = useState(today())
  const [entE, setEntE] = useState(today())
  const [chkUpd, setChkUpd] = useState(false)
  const [updS, setUpdS] = useState(today())
  const [updE, setUpdE] = useState(today())
  const [memo1, setMemo1] = useState('')
  const [memo2, setMemo2] = useState('')
  const [memo3, setMemo3] = useState('')
  const [rows, setRows] = useState<KanriRow[]>([])
  // 現行 B_UPDtime・B_UPDcd：クリックした行の最新更新日時・最新更新者（同じ行を薄い緑にする）
  const [bUpd, setBUpd] = useState<{ tim: string; cd: string } | null>(null)
  const [open, setOpen] = useState<MemoOpen | null>(null)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  // 現行 Search_Syori
  const search = async () => {
    if (busy) return
    setBusy(true)
    try {
      const r = await apiSend<{ rows: KanriRow[]; messages: Message[] }>('POST', '/yoyaku/no007/search', {
        taisyo: siyoub ? [sta, end] : null,
        gozen,
        gogo,
        yakan,
        sisecd,
        heyacd,
        entTanto,
        updTanto,
        tanto,
        syubetu,
        ent: chkEnt ? [entS, entE] : null,
        upd: chkUpd ? [updS, updE] : null,
        astTanto,
        memo1,
        memo2,
        memo3,
      })
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      // 一覧を出し直すと色は消える（現行も同じ）。Web版は選んだ更新の印も一緒に消す（色の無い行で一括にならないように）
      setBUpd(null)
      if (r.messages.length > 0) setMessages(r.messages)
    } catch (e) {
      // 現行：時間帯が正しくないときは一覧を消してからメッセージ
      setRows([])
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    document.title = '台帳メモ照会'
    apiGet<{ tanto: Item[]; shisetu: Item[] }>('/yoyaku/no019/combos')
      .then((r) => {
        setTantoList(r.tanto)
        setShisetuList(r.shisetu)
      })
      .catch(fail)
    apiGet<{ tantoA: Item[]; syubetu: Item[] }>('/yoyaku/no007/combos')
      .then((r) => {
        setAstList(r.tantoA)
        setSyuList(r.syubetu)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 現行 SetSisetuName：施設を選ぶと部屋を出す
  useEffect(() => {
    if (sisecd === '') {
      setHeyaList([])
      setHeyacd('')
      return
    }
    apiGet<{ list: Item[] }>(`/yoyaku/no019/heya?sisecd=${encodeURIComponent(sisecd)}`)
      .then((r) => {
        setHeyaList(r.list)
        setHeyacd('')
      })
      .catch(fail)
  }, [sisecd])

  // 現行 btnClear_Click
  const clear = () => {
    setSisecd('')
    setHeyacd('')
    setEntTanto('')
    setSyubetu('')
    setTanto('')
    setUpdTanto('')
    setAstTanto('')
    setGozen(false)
    setGogo(false)
    setYakan(false)
    setSiyoub(false)
    setChkEnt(false)
    setChkUpd(false)
    setSta(today())
    setEnd(today())
    setEntS(today())
    setEntE(today())
    setUpdS(today())
    setUpdE(today())
    setMemo1('')
    setMemo2('')
    setMemo3('')
    setRows([])
  }

  // 現行 dgvMemo_CellClick の「修正」：台帳メモ作成を開く
  const openMemo = (r: KanriRow) => {
    const tim = String(r['更新日時'] ?? '')
    const cd = String(r['更新担当cd'] ?? '')
    const same = bUpd !== null && bUpd.tim === tim && bUpd.cd === cd
    const ymd = (s: string) => s.replace(/-/g, '')
    setOpen({
      list: [{ taiymd: Number(String(r['対象日']).replace(/\//g, '')), tkbn: String(r['時間帯']), sisecd: String(r['施設']), heyacd: String(r['部屋']) }],
      fuku: same,
      bulk: same,
      mupd: { updtim: Number(tim), updcd: cd, updnm: String(r['更新担当'] ?? '') },
      // 現行：施設を選んでいないときは部屋も渡さない
      cond: { chkT: siyoub, st: ymd(sta), ed: ymd(end), A: gozen, P: gogo, N: yakan, sisecd, heyacd: sisecd === '' ? '' : heyacd },
    })
  }
  const closeMemo = () => {
    setOpen(null)
    setBUpd(null)
    void search()
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnSearch':
        return void search()
      case 'btnClear':
        return clear()
    }
  }

  const items = (list: Item[]) => list.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.name}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'chkSiyoub':
        return { checked: siyoub, onCheck: setSiyoub }
      case 'dtpStaymd':
        return { value: sta, onChange: (v) => v !== '' && setSta(v), type: 'date', disabled: !siyoub }
      case 'dtpEndymd':
        return { value: end, onChange: (v) => v !== '' && setEnd(v), type: 'date', disabled: !siyoub }
      case 'chkGozen':
        return { checked: gozen, onCheck: setGozen }
      case 'chkGogo':
        return { checked: gogo, onCheck: setGogo }
      case 'chkYakan':
        return { checked: yakan, onCheck: setYakan }
      case 'cmbSisecd':
        return { value: sisecd, onChange: setSisecd, items: items(shisetuList) }
      // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行は部屋のコンボを使えなくしない（施設を選ぶ前は候補が空なだけ）
      case 'cmbHeyacd':
        return { value: heyacd, onChange: setHeyacd, items: items(heyaList) }
      // 現行 cmbEntTanto_Click など：登録者・担当者・最新更新者を選ぶと＊担当者を消す。＊担当者を選ぶとその 3 つを消す
      case 'cmbEntTanto':
        return { value: entTanto, onChange: (v) => (setEntTanto(v), setAstTanto('')), items: items(tantoList) }
      case 'cmbUpdTanto':
        return { value: updTanto, onChange: (v) => (setUpdTanto(v), setAstTanto('')), items: items(tantoList) }
      case 'cmbTanto':
        return { value: tanto, onChange: (v) => (setTanto(v), setAstTanto('')), items: items(tantoList) }
      case 'cmbAstTanto':
        return {
          value: astTanto,
          onChange: (v) => {
            setAstTanto(v)
            setEntTanto('')
            setTanto('')
            setUpdTanto('')
          },
          items: items(astList),
        }
      case 'cmbSyubetu':
        return { value: syubetu, onChange: setSyubetu, items: items(syuList) }
      case 'chkEnt':
        return { checked: chkEnt, onCheck: setChkEnt }
      case 'dtpEntSymd':
        return { value: entS, onChange: (v) => v !== '' && setEntS(v), type: 'date', disabled: !chkEnt }
      case 'dtpEntEymd':
        return { value: entE, onChange: (v) => v !== '' && setEntE(v), type: 'date', disabled: !chkEnt }
      case 'chkUpd':
        return { checked: chkUpd, onCheck: setChkUpd }
      case 'dtpUpdSymd':
        return { value: updS, onChange: (v) => v !== '' && setUpdS(v), type: 'date', disabled: !chkUpd }
      case 'dtpUpdEymd':
        return { value: updE, onChange: (v) => v !== '' && setUpdE(v), type: 'date', disabled: !chkUpd }
      case 'txtMemo1':
        return { value: memo1, onChange: setMemo1 }
      case 'txtMemo2':
        return { value: memo2, onChange: setMemo2 }
      case 'txtMemo3':
        return { value: memo3, onChange: setMemo3 }
    }
    return undefined
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnSearch' ? busy : false)}
        render={{
          dgvMemo: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={rows}
              rowKey={(r) => String(r.__i)}
              storageKey="No007MemoSyokai"
              startEmpty={false}
              hideToolbar
              height={720}
              // 現行：同じ最新更新日時・最新更新者の行を薄い緑（LightGreen）に
              rowStyle={(r) =>
                bUpd !== null && String(r['更新日時'] ?? '') === bUpd.tim && String(r['更新担当cd'] ?? '') === bUpd.cd ? { background: '#90EE90' } : undefined
              }
              onSelect={(r) => r !== null && setBUpd({ tim: String(r['更新日時'] ?? ''), cd: String(r['更新担当cd'] ?? '') })}
              onCellButton={(r) => openMemo(r)}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      {open !== null && (
        <WinDialog show layout={no006Layout as DLayout} onHide={closeMemo}>
          <No006DaicyoMemo open={open} onClose={closeMemo} />
        </WinDialog>
      )}
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
