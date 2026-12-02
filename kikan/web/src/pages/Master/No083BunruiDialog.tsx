// No.83「備品分類/名称新規登録」（現行 マスターメンテナンス/bihinKtMst の frmBunrui）
//
// 現行のまま再現したもの：
//   ・大分類・中分類・種別（小分類）のコードを入れて離れると、あれば名称を出して変更不可、なければ名称を入力できる（コードが空なら入力不可）
//   ・新しいコードが1つでもあれば「登録」を押せる →「備品分類および名称を新規登録します。よろしいですか？」→ 大→中→名称の順に追加
//     →「正常に登録しました。」／「エラーにより登録できませんでした。」（登録したあとも「登録」は押せるまま）
//   ・「閉じる」：3つのコードがそろい、名称がすべて変更不可（既にある／登録済み）なら「…一覧表に反映させます。よろしいですか？」→ 一覧に足す
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { ApiError, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no083bunrui.json'

const TITLE = '備品分類/名称新規登録'
export type Code = { cd: string; nm: string; kn: string }
type Part = { code: string; nm: string; kn: string; ro: boolean; flag: boolean }
const empty = (): Part => ({ code: '', nm: '', kn: '', ro: true, flag: false })

interface Props {
  show: boolean
  daibun: Code[]
  daichu: Code[]
  bihsyb: Code[]
  onAdded: (kind: 'daibun' | 'daichu' | 'bihsyb', row: Code) => void
  onClose: (codes: { dai: string; chu: string; syo: string } | null) => void
}

export default function No083BunruiDialog({ show, daibun, daichu, bihsyb, onAdded, onClose }: Props) {
  const [dai, setDai] = useState<Part>(empty())
  const [chu, setChu] = useState<Part>(empty())
  const [syo, setSyo] = useState<Part>(empty())
  const [confirm, setConfirm] = useState<{ title: string; message: string; run: (yes: boolean) => void } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  useEffect(() => {
    if (!show) return
    setDai(empty())
    setChu(empty())
    setSyo(empty())
  }, [show])

  // 現行 txtDaibun_Leave など：コードを離れたときに、あるかどうかを調べる
  const leave = (p: Part, list: Code[], key: string): Part => {
    const text = p.code.trim()
    const hit = [...list].reverse().find((x) => x.cd === key)
    if (hit) return { ...p, nm: hit.nm, kn: hit.kn, ro: true, flag: false }
    return { ...p, nm: '', kn: '', ro: text === '', flag: text !== '' }
  }
  const regist = dai.flag || chu.flag || syo.flag

  const register = () =>
    setConfirm({
      title: '登録',
      message: '備品分類および名称を新規登録します。\n\nよろしいですか？',
      run: async (yes) => {
        if (!yes) return
        try {
          const r = await apiSend<{ messages: Message[]; ok: boolean; added: Partial<Record<'daibun' | 'daichu' | 'bihsyb', Code>> }>('POST', '/master/no083/bunrui', {
            daibun: dai.code,
            chubun: chu.code,
            syobun: syo.code,
            newDaibun: dai.flag,
            newChubun: chu.flag,
            newSyobun: syo.flag,
            dainm: dai.nm,
            daikn: dai.kn,
            chunm: chu.nm,
            chukn: chu.kn,
            syonm: syo.nm,
            syokn: syo.kn,
          })
          if (r.added.daibun) {
            onAdded('daibun', r.added.daibun)
            setDai((x) => ({ ...x, ro: true }))
          }
          if (r.added.daichu) {
            onAdded('daichu', r.added.daichu)
            setChu((x) => ({ ...x, ro: true }))
          }
          if (r.added.bihsyb) {
            onAdded('bihsyb', r.added.bihsyb)
            setSyo((x) => ({ ...x, ro: true }))
          }
          setMessages(r.messages)
        } catch (e) {
          setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
        }
      },
    })

  const close = () => {
    const hanei = dai.code.trim() !== '' && dai.ro && chu.code.trim() !== '' && chu.ro && syo.code.trim() !== '' && syo.ro
    if (!hanei) return onClose(null)
    setConfirm({
      title: '登録',
      message: '備品分類および名称を一覧表に反映させます。\n\nよろしいですか？',
      run: (yes) => onClose(yes ? { dai: dai.code.trim(), chu: chu.code.trim(), syo: syo.code.trim() } : null),
    })
  }

  // 配置・文字・色は現行 frmBunrui.Designer.vb どおり（layouts/no083bunrui.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const PARTS: Record<string, [Part, (p: Part) => void, 'code' | 'nm' | 'kn', () => void]> = {
    txtDaibun: [dai, setDai, 'code', () => setDai((x) => leave(x, daibun, x.code))],
    txtDaibunnm: [dai, setDai, 'nm', () => undefined],
    txtDaibunkn: [dai, setDai, 'kn', () => undefined],
    txtChubun: [chu, setChu, 'code', () => setChu((x) => leave(x, daichu, dai.code + x.code))],
    txtChubunnm: [chu, setChu, 'nm', () => undefined],
    txtChubunkn: [chu, setChu, 'kn', () => undefined],
    txtSyobun: [syo, setSyo, 'code', () => setSyo((x) => leave(x, bihsyb, dai.code + chu.code + x.code))],
    txtBihinnm: [syo, setSyo, 'nm', () => undefined],
    txtBihinkn: [syo, setSyo, 'kn', () => undefined],
  }
  const field = (c: DCtl): FieldBind | undefined => {
    const p = PARTS[c.n]
    if (!p) return undefined
    const [part, set, k, onLeave] = p
    return {
      value: part[k],
      onChange: (v) => set({ ...part, [k]: v }),
      onBlur: k === 'code' ? onLeave : undefined,
      readOnly: k === 'code' ? false : part.ro,
      maxLength: k === 'code' ? 2 : k === 'nm' ? 40 : 20,
    }
  }

  return (
    <WinDialog show={show} layout={layout as DLayout} onHide={() => onClose(null)}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={(n) => (n === 'btnRegist' ? register() : n === 'btnClose' ? close() : undefined)}
        disabled={(n) => n === 'btnRegist' && !regist}
      />      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (run) run(yes)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}
