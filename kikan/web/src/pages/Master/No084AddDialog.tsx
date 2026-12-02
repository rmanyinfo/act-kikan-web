// No.84「サポートサービス・雑収入 分類/名称新規登録」（現行 マスターメンテナンス/ZaSS の frmZaSSAdd）
//
// 現行のまま再現したもの：
//   ・大分類：88 より前なら 88、そうでなければ 89～90 のコード。開いたときは一覧の大分類を選ぶ
//   ・中分類：一覧の中分類（コード2桁・分類名・カナは変更不可）。別のコードを入れて離れると、あれば名称を出して変更不可、なければ入力できる
//   ・小分類（名称）：その中分類の名称コードの最大＋1（00 は 01）。あるコードなら名称を出して「登録」を押せない。コードを変えるたびに名称を空にする
//   ・「登録」：大分類・中分類・小分類が空なら「…を選択（入力）してください。」（登録エラー）→ 追加 →「登録が完了しました。」。画面は閉じない
//   ・新しい中分類のときは中分類も追加する（現行は失敗していたのを直した。確認事項 10）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'

const TITLE = 'サポートサービス・雑収入 分類/名称新規登録'
type Code = { cd: string; nm: string; kn: string }
export type AddedRow = { cd: string; dai: string; chu: string; nm: string; kn: string }

interface Props {
  show: boolean
  daibun: string
  daichu: string
  onClose: (added: AddedRow | null) => void
}

export default function No084AddDialog({ show, daibun, daichu, onClose }: Props) {
  const [daiList, setDaiList] = useState<Code[]>([])
  const [chuList, setChuList] = useState<Code[]>([])
  const [syoList, setSyoList] = useState<Code[]>([])
  const [dai, setDai] = useState('')
  const [chubun, setChubun] = useState('')
  const [chunm, setChunm] = useState('')
  const [chukn, setChukn] = useState('')
  const [chuEnabled, setChuEnabled] = useState(true)
  const [syobun, setSyobun] = useState('')
  const [syunm, setSyunm] = useState('')
  const [syukn, setSyukn] = useState('')
  const [syuEnabled, setSyuEnabled] = useState(true)
  const [btnEnabled, setBtnEnabled] = useState(false) // 現行 btnTorok（最初は押せない）
  const [added, setAdded] = useState<AddedRow | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const daiRow = daiList.find((x) => x.cd === dai)

  // 現行 syobun_Chk：大・中・小が2桁以上なら、あるコードか調べる
  const syobunChk = (list: Code[], d: string, c: string, s: string) => {
    const hit = d.length > 1 && c.length > 1 && s.length > 1 ? list.find((x) => x.cd === d + c + s) : undefined
    if (hit) {
      setSyunm(hit.nm)
      setSyukn(hit.kn)
      setSyuEnabled(false)
    } else {
      setSyunm('')
      setSyukn('')
      setSyuEnabled(true)
    }
    setBtnEnabled(!hit)
  }

  useEffect(() => {
    if (!show) return
    setAdded(null)
    setChubun('')
    setChunm('')
    setChukn('')
    setChuEnabled(true)
    setSyobun('')
    setSyunm('')
    setSyukn('')
    setSyuEnabled(true)
    setBtnEnabled(false)
    apiGet<{ daibun: Code[]; daichu: Code[]; bihsyb: Code[]; next: string }>(
      `/master/no084/add-init?daibun=${encodeURIComponent(daibun)}&daichu=${encodeURIComponent(daichu)}`,
    )
      .then((r) => {
        setDaiList(r.daibun)
        setChuList(r.daichu)
        setSyoList(r.bihsyb)
        const d = r.daibun.find((x) => x.cd.startsWith(daibun.substring(0, 2)))?.cd ?? ''
        setDai(d)
        let c = ''
        if (daichu.length >= 4) {
          const hit = r.daichu.find((x) => x.cd === daichu.substring(0, 4))
          if (hit) {
            c = daichu.substring(2, 4)
            setChubun(c)
            setChunm(hit.nm)
            setChukn(hit.kn)
            setChuEnabled(false)
          }
          setSyobun(r.next)
          syobunChk(r.bihsyb, d, c, r.next) // 現行：小分類を入れたときの TextChanged
        }
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [show, daibun, daichu])

  // 現行 txtChubun_Validating（中分類のコードを離れたとき）
  const chubunLeave = () => {
    const hit = chubun.length === 2 ? chuList.find((x) => x.cd === dai.substring(0, 2) + chubun) : undefined
    if (hit) {
      setChunm(hit.nm)
      setChukn(hit.kn)
      setChuEnabled(false)
    } else {
      setChunm('')
      setChukn('')
      setChuEnabled(true)
    }
    if (syobun !== '') syobunChk(syoList, dai, chubun, syobun)
  }

  const register = async () => {
    try {
      const r = await apiSend<{ messages: Message[]; ok: boolean }>('POST', '/master/no084/add', {
        daibun: dai,
        chubun,
        syobun,
        newChubun: chuEnabled,
        chunm,
        syunm,
        syukn,
      })
      setMessages(r.messages)
      if (r.ok) setAdded({ cd: dai + chubun + syobun, dai: daiRow?.nm ?? '', chu: chunm, nm: syunm, kn: syukn })
    } catch (e) {
      fail(e)
    }
  }

  const digits = (s: string) => s.replace(/[^0-9]/g, '').substring(0, 2)
  const box = (label: string, children: React.ReactNode) => (
    <div className="d-flex align-items-center gap-2 mb-1">
      <span style={{ width: 90 }} className="text-end">
        {label}
      </span>
      {children}
    </div>
  )

  return (
    <Modal show={show} onHide={() => onClose(added)} centered backdrop="static" size="lg">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          {TITLE}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body style={{ background: 'tan', fontSize: 13 }}>
        <div className="fw-bold mb-2" style={{ color: 'orangered' }}>
          サポートサービス・雑収入 分類および名称 新規登録
        </div>
        <fieldset className="border rounded px-2 pb-2 mb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">大分類</legend>
          {box(
            'コード：',
            <select className="win-input" style={{ width: 80 }} value={dai} aria-label="大分類" onChange={(e) => setDai(e.target.value)}>
              {daiList.map((d) => (
                <option key={d.cd} value={d.cd}>
                  {d.cd}
                </option>
              ))}
            </select>,
          )}
          {box('分類名：', <input className="win-input" style={{ width: 300 }} value={daiRow?.nm ?? ''} disabled />)}
          {box('分類名カナ：', <input className="win-input" style={{ width: 200 }} value={daiRow?.kn ?? ''} disabled />)}
        </fieldset>
        <fieldset className="border rounded px-2 pb-2 mb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">中分類：</legend>
          {box(
            'コード：',
            <input className="win-input" style={{ width: 50 }} maxLength={2} value={chubun} aria-label="中分類コード" onChange={(e) => setChubun(digits(e.target.value))} onBlur={chubunLeave} />,
          )}
          {box('分類名：', <input className="win-input" style={{ width: 300 }} maxLength={40} value={chunm} disabled={!chuEnabled} aria-label="中分類名" onChange={(e) => setChunm(e.target.value)} />)}
          {box('分類名カナ：', <input className="win-input" style={{ width: 200 }} maxLength={20} value={chukn} disabled={!chuEnabled} onChange={(e) => setChukn(e.target.value)} />)}
        </fieldset>
        <fieldset className="border rounded px-2 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">種別：</legend>
          {box(
            'コード：',
            <input
              className="win-input"
              style={{ width: 50 }}
              maxLength={2}
              value={syobun}
              aria-label="小分類コード"
              onChange={(e) => {
                const s = digits(e.target.value)
                setSyobun(s)
                syobunChk(syoList, dai, chubun, s) // 現行 txtSyoubn_TextChanged
              }}
            />,
          )}
          {box('名称：', <input className="win-input" style={{ width: 300 }} maxLength={24} value={syunm} disabled={!syuEnabled} aria-label="名称" onChange={(e) => setSyunm(e.target.value)} />)}
          {box('名称カナ：', <input className="win-input" style={{ width: 200 }} maxLength={20} value={syukn} disabled={!syuEnabled} onChange={(e) => setSyukn(e.target.value)} />)}
        </fieldset>
      </Modal.Body>
      <Modal.Footer className="py-1">
        <Button size="sm" variant="light" className="border px-4" disabled={!btnEnabled} onClick={() => void register()}>
          登録
        </Button>
        <Button size="sm" variant="light" className="border px-3" onClick={() => onClose(added)}>
          閉じる
        </Button>
      </Modal.Footer>
      <MessageDialog messages={messages} onClose={setMessages} />
    </Modal>
  )
}
