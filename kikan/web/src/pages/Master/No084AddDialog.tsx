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
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no084add.json'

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
  // 配置・文字・色は現行 frmZaSSAdd.Designer.vb どおり（layouts/no084add.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'cmbDaibun':
        return { value: dai, items: daiList.map((d) => ({ value: d.cd, label: d.cd })), noBlank: true, onChange: setDai }
      case 'txtDainm':
        return { value: daiRow?.nm ?? '', disabled: true }
      case 'txtDaikn':
        return { value: daiRow?.kn ?? '', disabled: true }
      case 'txtChubun':
        return { value: chubun, maxLength: 2, onChange: (v) => setChubun(digits(v)), onBlur: chubunLeave }
      case 'txtChunm':
        return { value: chunm, maxLength: 40, disabled: !chuEnabled, onChange: setChunm }
      case 'txtChukn':
        return { value: chukn, maxLength: 20, disabled: !chuEnabled, onChange: setChukn }
      case 'txtSyoubn':
        return {
          value: syobun,
          maxLength: 2,
          onChange: (v) => {
            const s = digits(v)
            setSyobun(s)
            syobunChk(syoList, dai, chubun, s) // 現行 txtSyoubn_TextChanged
          },
        }
      case 'txtSyunm':
        return { value: syunm, maxLength: 24, disabled: !syuEnabled, onChange: setSyunm }
      case 'txtSyukn':
        return { value: syukn, maxLength: 20, disabled: !syuEnabled, onChange: setSyukn }
    }
    return undefined
  }

  return (
    <WinDialog show={show} layout={layout as DLayout} onHide={() => onClose(added)}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={(n) => (n === 'btnTorok' ? void register() : n === 'btnClose' ? onClose(added) : undefined)}
        disabled={(n) => n === 'btnTorok' && !btnEnabled}
      />      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}
