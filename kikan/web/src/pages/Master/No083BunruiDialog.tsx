// No.83「備品分類/名称新規登録」（現行 マスターメンテナンス/bihinKtMst の frmBunrui）
//
// 現行のまま再現したもの：
//   ・大分類・中分類・種別（小分類）のコードを入れて離れると、あれば名称を出して変更不可、なければ名称を入力できる（コードが空なら入力不可）
//   ・新しいコードが1つでもあれば「登録」を押せる →「備品分類および名称を新規登録します。よろしいですか？」→ 大→中→名称の順に追加
//     →「正常に登録しました。」／「エラーにより登録できませんでした。」（登録したあとも「登録」は押せるまま）
//   ・「閉じる」：3つのコードがそろい、名称がすべて変更不可（既にある／登録済み）なら「…一覧表に反映させます。よろしいですか？」→ 一覧に足す
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import { ApiError, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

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

  const block = (label: string, p: Part, set: (p: Part) => void, onLeave: () => void, nmLabel: string, knLabel: string, nmMax: number) => (
    <fieldset className="border rounded px-2 pb-2 mb-2">
      <legend className="float-none w-auto px-1 fs-6 mb-0">{label}</legend>
      <div className="d-flex align-items-center gap-2 mb-1">
        <span style={{ width: 100 }} className="text-end">
          コード：
        </span>
        <input className="win-input" style={{ width: 50 }} maxLength={2} value={p.code} aria-label={`${label}コード`} onChange={(e) => set({ ...p, code: e.target.value })} onBlur={onLeave} />
      </div>
      <div className="d-flex align-items-center gap-2 mb-1">
        <span style={{ width: 100 }} className="text-end">
          {nmLabel}
        </span>
        <input className="win-input" style={{ width: 300 }} maxLength={nmMax} value={p.nm} readOnly={p.ro} aria-label={`${label}名`} onChange={(e) => set({ ...p, nm: e.target.value })} />
      </div>
      <div className="d-flex align-items-center gap-2">
        <span style={{ width: 100 }} className="text-end">
          {knLabel}
        </span>
        <input className="win-input" style={{ width: 200 }} maxLength={20} value={p.kn} readOnly={p.ro} onChange={(e) => set({ ...p, kn: e.target.value })} />
      </div>
    </fieldset>
  )

  return (
    <Modal show={show} onHide={() => onClose(null)} centered backdrop="static" size="lg">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          {TITLE}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body style={{ background: 'tan', fontSize: 13 }}>
        <div className="fw-bold mb-2" style={{ color: 'orangered' }}>
          備品 分類および名称 新規登録
        </div>
        {block('大分類', dai, setDai, () => setDai((x) => leave(x, daibun, x.code)), '分類名：', '分類名カナ：', 40)}
        {block('中分類', chu, setChu, () => setChu((x) => leave(x, daichu, dai.code + x.code)), '分類名：', '分類名カナ：', 40)}
        {block('種別', syo, setSyo, () => setSyo((x) => leave(x, bihsyb, dai.code + chu.code + x.code)), '備品名称：', '備品名カナ：', 40)}
      </Modal.Body>
      <Modal.Footer className="py-1">
        <Button size="sm" variant="light" className="border px-4" disabled={!regist} onClick={register}>
          登録
        </Button>
        <Button size="sm" variant="light" className="border px-3" onClick={close}>
          閉じる
        </Button>
      </Modal.Footer>
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (run) run(yes)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </Modal>
  )
}
