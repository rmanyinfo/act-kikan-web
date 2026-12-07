// No.19 キャンセル待ち入力（現行 Act.Yoyaku.CancelMatiNyuryoku の FormCancelMatiNyuryoku）
//
// 現行のまま再現したもの：
//   ・新しく入れるとき：入力日時は開いた時刻（登録の後も、その時刻に戻す）。顧客コードを受け取ったら顧客を読む
//   ・読込・顧客照会：顧客名と連絡者（「no : 名前」。1 人目と電話番号を入れる）
//   ・登録：担当者 → 使用日が過去なら確認 → 時間帯・施設・部屋のチェック → 予約を探す（空いていれば「空いているので、予約できます」）
//     → キャンセル待ちがあれば「キャンセル待ちが 「n」件 あります」→「予約番号「NNNNNNN-EE」のキャンセル待ちとなります」→ 登録 →「登録しました」→ 初めに戻す
//   ・訂正（No.20 の「訂正」から入力日時を受け取ったとき）：使用日・時間帯・施設・部屋は変えられない。登録すると閉じる
//   ・削除：「削除しますか。」→ 消して「削除が完了しました」→ 閉じる
// Web版で変えたところ（docs/画面/No019・020_キャンセル待ち.md）：
//   ・訂正で開いたとき、時間帯が夜間のもの（夜間・午後夜間）は夜間にも印を付ける（現行は夜間の印が付かず、登録すると時間帯が変わってしまう。確認事項 50）
//   ・コンボは選ぶだけ（連絡者は打つこともできる＝現行どおり）
// 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no019.json'
import no015Layout from '../../layouts/no015.json'
import { useEnterNext } from '../Common/useEnterNext'
import No015KokyakuSyokai from './No015KokyakuSyokai'

const TITLE = 'キャンセル待ち入力'
const API = '/yoyaku/no019'

interface Item {
  cd: string
  name: string
}
interface Ren {
  label: string
  tel: string
}

const pad = (n: number) => String(n).padStart(2, '0')
/** 現行 Now.ToString("yyyy/MM/dd HH:mm:ss") */
const nowText = () => {
  const d = new Date()
  return `${d.getFullYear()}/${pad(d.getMonth() + 1)}/${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

interface Props {
  user?: LoginUser
  /** 現行 New(strEnttim …)：入力日時（訂正で開くとき） */
  enttim?: string
  /** 現行 New(… vstrkokcd)：顧客コード（新しく入れるとき） */
  kokcd?: string
  onClose: () => void
  /** ダイアログで開いたとき（No.20 の訂正）は題名を変えない */
  inDialog?: boolean
}

export default function No019CancelMatiNyuryoku({ enttim: editEnttim = '', kokcd: initKokcd = '', onClose, inDialog }: Props) {
  const edit = editEnttim !== ''
  const [tantoList, setTantoList] = useState<Item[]>([])
  const [shisetuList, setShisetuList] = useState<Item[]>([])
  const [heyaList, setHeyaList] = useState<Item[]>([])
  const [enttim, setEnttim] = useState(edit ? '' : nowText())
  const [tanto, setTanto] = useState('')
  const [kokcd, setKokcd] = useState('')
  const [kokkj, setKokkj] = useState('')
  const [renkj, setRenkj] = useState('')
  const [renList, setRenList] = useState<Ren[]>([])
  const [rentel, setRentel] = useState('')
  const [siyoub, setSiyoub] = useState(today())
  const [gozen, setGozen] = useState(false)
  const [gogo, setGogo] = useState(false)
  const [yakan, setYakan] = useState(false)
  const [sisecd, setSisecd] = useState('')
  const [heyacd, setHeyacd] = useState('')
  const [biko, setBiko] = useState('')
  const [pick, setPick] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ title: string; message: string; next: () => void } | null>(null)
  // メッセージを閉じたあとにすること（「登録しました」→ 初めに戻す／閉じる など）
  const afterMsg = useRef<(() => void) | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const ask = (message: string, next: () => void, title = TITLE) => setConfirm({ title, message, next })
  const say = (message: string, after?: () => void, title = TITLE) => {
    afterMsg.current = after ?? null
    setMessages([{ title, message }])
  }

  const focusKokcd = () => setTimeout(() => formRef.current?.querySelector<HTMLInputElement>('[aria-label="txtKokCd"]')?.focus(), 0)

  // 現行 ResetForm
  const reset = () => {
    setEnttim(nowText())
    setTanto('')
    setKokcd('')
    setKokkj('')
    setRenkj('')
    setRenList([])
    setRentel('')
    setSiyoub(today())
    setGozen(false)
    setGogo(false)
    setYakan(false)
    setSisecd('')
    setHeyacd('')
    setBiko('')
  }

  // 現行 ReadKokyaku
  const readKokyaku = async (cd: string) => {
    try {
      const r = await apiGet<{ kokkj: string; renraku: Ren[] }>(`${API}/kokyaku?kokcd=${encodeURIComponent(cd)}`)
      setKokkj(r.kokkj)
      setRenList(r.renraku)
      setRenkj(r.renraku[0]?.label ?? '')
      setRentel(r.renraku[0]?.tel ?? '')
    } catch (e) {
      fail(e)
    }
  }

  useEffect(() => {
    if (!inDialog) document.title = TITLE
    apiGet<{ tanto: Item[]; shisetu: Item[] }>(`${API}/combos`)
      .then((r) => {
        setTantoList(r.tanto)
        setShisetuList(r.shisetu)
      })
      .catch(fail)
    if (edit) {
      // 現行 ReadData・SetData
      apiGet<{ data: Record<string, string>; renraku: Ren[] }>(`${API}/read?enttim=${encodeURIComponent(editEnttim)}`)
        .then(({ data: d, renraku }) => {
          setEnttim(d['入力日時'])
          setTanto(d['担当者コード'])
          setKokcd(d['顧客コード'])
          setKokkj(d['顧客名'])
          setRenkj(d['連絡者名漢字'])
          setRentel(d['連絡者電話番号'])
          if (/^\d{4}\/\d{2}\/\d{2}$/.test(d['使用日'])) setSiyoub(d['使用日'].replace(/\//g, '-'))
          const h = [d['使用時間帯１'], d['使用時間帯２']]
          // 現行：Z は全部。A → 午前、P → 午後（Web版は N → 夜間 も。確認事項 50）
          setGozen(h.includes('A') || h[0] === 'Z')
          setGogo(h.includes('P') || h[0] === 'Z')
          setYakan(h.includes('N') || h.includes('Z'))
          setSisecd(d['施設コード'])
          setHeyacd(d['部屋コード'])
          setBiko(d['備考'])
          setRenList(renraku)
        })
        .catch((e) => {
          // 現行：「キャンセル待ちデータが見つかりません」→ 閉じる
          afterMsg.current = onClose
          fail(e)
        })
    } else if (initKokcd !== '') {
      setKokcd(initKokcd)
      void readKokyaku(initKokcd)
    }
    focusKokcd()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 現行 SetSisetuName：施設を選ぶと部屋を出す
  useEffect(() => {
    if (sisecd === '') {
      setHeyaList([])
      return
    }
    apiGet<{ list: Item[] }>(`${API}/heya?sisecd=${encodeURIComponent(sisecd)}`)
      .then((r) => {
        setHeyaList(r.list)
        setHeyacd((h) => (r.list.some((x) => x.cd === h) ? h : ''))
      })
      .catch(fail)
  }, [sisecd])

  const body = () => ({
    mode: edit ? 'edit' : '',
    enttim,
    tantou: tanto,
    kokcd,
    kokkj,
    renkj,
    rentel,
    siyoub,
    gozen,
    gogo,
    yakan,
    sisecd,
    heyacd,
    biko,
  })

  const save = async () => {
    try {
      const r = await apiSend<{ message: string }>('POST', `${API}/touroku`, body())
      // 現行：「登録しました」→ 新しく入れるときは初めに戻す、訂正は閉じる
      say(r.message, edit ? onClose : () => {
        reset()
        focusKokcd()
      })
    } catch (e) {
      fail(e)
    }
  }

  // 現行 btnTouroku_Click
  const touroku = () => {
    if (busy) return
    // 現行 ErrorCheck の順：担当者 → 使用日が過去なら確認 → 残りはサーバーで同じ順に調べる
    if (tanto === '') return say('担当者が選択されていません')
    const go = async () => {
      if (edit) return save()
      setBusy(true)
      try {
        const c = await apiSend<{ free: boolean; mati?: number; yoyano?: string }>('POST', `${API}/check`, body())
        if (c.free) return say('空いているので、予約できます')
        const last = () => ask(`予約番号「${c.yoyano}」のキャンセル待ちとなります`, () => void save())
        if ((c.mati ?? 0) !== 0) ask(`キャンセル待ちが 「${c.mati}」件 あります`, last)
        else last()
      } catch (e) {
        fail(e)
      } finally {
        setBusy(false)
      }
    }
    if (siyoub.replace(/-/g, '') < today().replace(/-/g, '')) ask('使用日が過去になっています', () => void go())
    else void go()
  }

  // 現行 btnDel_Click
  const del = () =>
    ask(
      '削除しますか。',
      async () => {
        try {
          const r = await apiSend<{ message: string }>('DELETE', `${API}/delete`, { enttim: editEnttim })
          say(r.message, onClose, '')
        } catch (e) {
          fail(e)
          afterMsg.current = onClose
        }
      },
      '警告',
    )

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnTouroku':
        return touroku()
      case 'btnDel':
        return del()
      case 'btnKokyakuRead':
        return void readKokyaku(kokcd)
      case 'brnKokyaku':
        return setPick(true)
    }
  }

  const items = (list: Item[]) => list.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.name}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtEnttim':
        return { value: enttim, readOnly: true }
      case 'cmbTanto1':
        return { value: tanto, onChange: setTanto, items: items(tantoList) }
      case 'txtKokCd':
        return { value: kokcd, onChange: setKokcd, maxLength: 6 }
      // 現行 ClipDEL：改行は消す（貼り付けたとき）
      case 'txtKokkj':
        return { value: kokkj, onChange: (v) => setKokkj(v.replace(/[\r\n]/g, '')), maxLength: 60 }
      case 'txtRentel':
        return { value: rentel, onChange: (v) => setRentel(v.replace(/[\r\n]/g, '')), maxLength: 13 }
      case 'dtpSiyoub':
        return { value: siyoub, onChange: (v) => v !== '' && setSiyoub(v), type: 'date', disabled: edit }
      case 'chkGozen':
        return { checked: gozen, onCheck: setGozen, disabled: edit }
      case 'chkGogo':
        return { checked: gogo, onCheck: setGogo, disabled: edit }
      case 'chkYakan':
        return { checked: yakan, onCheck: setYakan, disabled: edit }
      case 'cmbSisecd':
        return { value: sisecd, onChange: setSisecd, items: items(shisetuList), disabled: edit }
      // 現行 ClipCHG：備考は複数行（改行は CRLF にそろえる＝サーバーで）
      case 'txtBiko':
        return { value: biko, onChange: setBiko }
      case 'cmbHeyacd':
        // 2026/12/07 現行アプリとの見比べ：現行は施設を選ぶ前も使用部屋を選べる（cmbHeyacd.Enabled を False にするのは、入力済のものを開いたときだけ）
        return { value: heyacd, onChange: setHeyacd, items: items(heyaList), disabled: edit }
    }
    return undefined
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnTouroku' ? busy : false)}
        render={{
          // 現行：連絡者は選ぶことも打つこともできるコンボ（DropDown）
          cmbRenkj: (
            <>
              <input
                aria-label="cmbRenkj"
                className="win-input"
                list="no019-renkj"
                maxLength={20}
                value={renkj}
                // 現行は選んでも電話番号は変わらない（読込のときの 1 人目だけ）。Web版も同じ
                onChange={(e) => setRenkj(e.target.value)}
              />
              <datalist id="no019-renkj">
                {renList.map((x) => (
                  <option key={x.label} value={x.label} />
                ))}
              </datalist>
            </>
          ),
        }}
      />
      {pick && (
        <WinDialog show layout={no015Layout as DLayout} onHide={() => setPick(false)}>
          <No015KokyakuSyokai
            onClose={() => setPick(false)}
            pick={{
              layout: no015Layout as DLayout,
              // 現行 gfrmCMTouroku：顧客照会の「キャンセル待ち登録」で選んだ顧客を読む
              button: 'btnMoveCancelMTouroku',
              onPick: (cd) => {
                setPick(false)
                setKokcd(cd)
                void readKokyaku(cd)
              },
            }}
          />
        </WinDialog>
      )}
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        defaultCancel
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          if (ok) c?.next()
        }}
      />
      <MessageDialog
        messages={messages}
        onClose={(m) => {
          setMessages(m)
          if (m.length === 0 && afterMsg.current) {
            const f = afterMsg.current
            afterMsg.current = null
            f()
          }
        }}
      />
    </div>
  )
}
