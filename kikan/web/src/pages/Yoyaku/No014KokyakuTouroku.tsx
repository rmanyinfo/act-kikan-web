// No.14 顧客登録（顧客情報登録。現行 Act.Yoyaku.KokyakuTouroku の FormKokyakuTouroku）— 詳細表示まで
//
// 現行のまま再現したもの：
//   ・顧客CD を入れて「読込」。数字でなければ「顧客CDが正しくありません。」、数字なら左0埋め6桁で読み、
//     見つからなければ「顧客情報が見つかりません。」（ReadShori）
//   ・顧客照会から顧客CD を受け取って開いたときは、すぐ読み込む（FormKokyakuTouroku_Shown）
//   ・顧客情報・代表者情報・連絡者情報・減免・顧客備考・日付（0000/00/00 形式）・照会対象外・還付情報の表示（SetKokyakuData・SetTantoData）
//   ・連絡者の削除フラグ 1 の行はグレー
//   ・予約履歴（取消済はグレー・見積のみは薄緑、取消済非表示・見積のみ登録非表示）、料金履歴（未納は入金日を空）、\n//     規約違反履歴、アラート（未納・一部・過納）、預り金、連絡者の「非表示除く」（2026-12-02 No.14 の残り）\n// まだ作っていないもの（押すと「準備中」）：登録/更新・採番・郵便番号検索・補足入力・連絡者追加/編集・違反データ追加/編集・請求者住所
// 現行の読込は Web 予約側の会員パスワードも読んでいたが、Web版では読まない（docs/画面/No014_顧客登録.md）
// 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../Common/useEnterNext'

const TITLE = '顧客情報登録'
const API = '/yoyaku/no014'

interface Code {
  cd: string
  nihong: string | null
}
interface Combos {
  gyo: Code[]
  genm: Code[]
  tanto: { 担当者コード: string; 担当者名: string | null }[]
  ryu: { 留意区分: string; 留意内容: string | null }[]
}
type Row = Record<string, unknown>

const s = (v: unknown): string => (v === null || v === undefined ? '' : String(v))
/** 現行 ToString("0000/00/00")：20261201 → 2026/12/01、0 → 0000/00/00 */
const ymd = (v: unknown): string => {
  const t = String(Number(v ?? 0)).padStart(8, '0')
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}
const flag = (v: unknown): boolean => Number(v ?? 0) !== 0

// 予約履歴・料金履歴の列（現行 dgvRireki・dgvSeikyu の幅。予約段階・参照請求番号などは非表示）
const RIREKI_COLS: KanriColumn[] = [
  { key: '予約番号', caption: '予約番号', width: 80 },
  { key: '催物名', caption: '催物名', width: 289 },
  { key: '開始日', caption: '開始日', width: 90 },
  { key: '連絡者名', caption: '連絡者名', width: 110 },
]
const SEIKYU_COLS: KanriColumn[] = [
  { key: '請求番号', caption: '請求番号', width: 100 },
  { key: '種類', caption: '種類', width: 45 },
  { key: '金額', caption: '金額', width: 109, align: 'right' },
  { key: '請求日', caption: '請求日', width: 90 },
  { key: '納期日', caption: '納期日', width: 90 },
  { key: '入金日', caption: '入金日', width: 90 },
  { key: '状態', caption: '状態', width: 45 },
]
// 現行：取消済（予約段階 7）はグレー、見積のみ（M）は薄い緑
const rirekiStyle = (r: KanriRow) =>
  s(r['予約段階']) === '7'
    ? { background: 'rgb(175,175,175)' }
    : s(r['予約段階']) === 'M'
      ? { background: 'rgb(198,255,198)' }
      : undefined

function Field({ label, value, width = 260 }: { label: string; value: ReactNode; width?: number }) {
  return (
    <div className="d-flex align-items-center mb-1">
      <span className="no014-label">{label}</span>
      <span className="win-input no014-value" style={{ width }}>
        {value}
      </span>
    </div>
  )
}

interface Props {
  user: LoginUser
  kokcd: string
  onNavigate: (hash: string) => void
  onClose: () => void
}

export default function No014KokyakuTouroku({ user, kokcd: initialKokcd, onNavigate, onClose }: Props) {
  const [combos, setCombos] = useState<Combos | null>(null)
  const [kokcd, setKokcd] = useState(initialKokcd)
  const [k, setK] = useState<Row | null>(null)
  const [tanto, setTanto] = useState<Row[]>([])
  // 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」：予約履歴・料金履歴・違反・アラート・預り金
  const [ihan, setIhan] = useState<Row[]>([])
  const [rireki, setRireki] = useState<KanriRow[]>([])
  const [seikyu, setSeikyu] = useState<KanriRow[]>([])
  const [alert, setAlert] = useState('')
  const [azukin, setAzukin] = useState('')
  const [hideDel, setHideDel] = useState(false) // 連絡者「非表示除く」
  const [hideTorikeshi, setHideTorikeshi] = useState(false) // 予約履歴「取消済非表示」
  const [hideMitumori, setHideMitumori] = useState(false) // 予約履歴「見積のみ登録非表示」
  const [selRireki, setSelRireki] = useState<KanriRow | null>(null)
  const [selSeikyu, setSelSeikyu] = useState<KanriRow | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  // 一覧に渡す行は毎回作り直さない（作り直すと KanriList が選択行を戻してしまう）
  const rirekiView = useMemo(
    () => rireki.filter((r) => (!hideTorikeshi || s(r['予約段階']) !== '7') && (!hideMitumori || s(r['予約段階']) !== 'M')),
    [rireki, hideTorikeshi, hideMitumori],
  )
  const formRef = useRef<HTMLDivElement>(null)
  const kokcdRef = useRef<HTMLInputElement>(null)
  useEnterNext(formRef)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const read = useCallback(async (cd: string) => {
    try {
      const r = await apiGet<{
        kokcd: string
        kokyaku: Row
        tanto: Row[]
        ihan: Row[]
        rireki: KanriRow[]
        seikyu: KanriRow[]
        alert: string
        azukin: string
      }>(`${API}/kokyaku?kokcd=${encodeURIComponent(cd)}`)
      setKokcd(r.kokcd)
      setK(r.kokyaku)
      setTanto(r.tanto)
      setIhan(r.ihan)
      setRireki(r.rireki)
      // 現行：状態が「未納」の行は入金日を空にする
      setSeikyu(r.seikyu.map((x) => (x['状態'] === '未納' ? { ...x, 入金日: '' } : x)))
      setAlert(r.alert)
      setAzukin(r.azukin)
      setSelRireki(null)
      setSelSeikyu(null)
    } catch (e) {
      setK(null)
      setTanto([])
      fail(e)
      kokcdRef.current?.focus()
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    apiGet<Combos>(`${API}/combos`).then(setCombos).catch(fail)
    if (initialKokcd) void read(initialKokcd)
    else kokcdRef.current?.focus()
  }, [initialKokcd, read])

  const label = (list: { cd: string; nihong: string | null }[] | undefined, cd: unknown) => {
    const hit = list?.find((x) => x.cd === s(cd))
    return hit ? `${hit.cd} : ${hit.nihong ?? ''}` : s(cd)
  }
  const tantoLabel = (cd: unknown) => {
    const hit = combos?.tanto.find((t) => Number(t.担当者コード) === Number(cd))
    return hit ? `${hit.担当者コード} : ${hit.担当者名 ?? ''}` : ''
  }
  const ryuLabel = (cd: unknown) => {
    const hit = combos?.ryu.find((r) => r.留意区分 === s(cd))
    return hit ? `${hit.留意区分} : ${hit.留意内容 ?? ''}` : ''
  }
  // 現行：口座種別 kousyb=0 は、口座番号があれば「普通」、なければ空。それ以外は「当座」
  const kousyu = (r: Row) => (Number(r.kousyb ?? 0) === 0 ? (Number(r.kouno ?? 0) === 0 ? '' : '普通') : '当座')

  const notYet = (title: string) => setMessages([{ title: TITLE, message: `「${title}」は準備中です。\n（プログラム一覧 No.14 の残り）` }])

  const clear = () => {
    setKokcd('')
    setK(null)
    setTanto([])
    setIhan([])
    setRireki([])
    setSeikyu([])
    setAlert('')
    setAzukin('')
    kokcdRef.current?.focus()
  }

  return (
    <div className="p-3" ref={formRef} style={{ maxWidth: 1600 }}>
      <div className="d-flex align-items-start mb-2 gap-2">
        <h4 className="flex-grow-1 mb-0">{TITLE}</h4>
        <Button variant="light" className="border" onClick={() => onNavigate('#/yoyaku/no015')}>
          顧客照会
        </Button>
        <Button variant="light" className="border" onClick={() => notYet('施設予約')} disabled={!k}>
          施設予約
        </Button>
        <Button variant="light" className="border" onClick={() => notYet('登録/更新')} disabled>
          登録/更新
        </Button>
        <Button variant="light" className="border" onClick={clear}>
          クリア
        </Button>
        <Button variant="light" className="border" onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex align-items-center gap-2 mb-2">
        <span>顧客CD</span>
        <input
          ref={kokcdRef}
          className="win-input"
          style={{ width: 110, height: 24 }}
          value={kokcd}
          onChange={(e) => setKokcd(e.target.value)}
          readOnly={!!k}
          inputMode="numeric"
        />
        <Button size="sm" variant="light" className="border" onClick={() => void read(kokcd)} disabled={!!k}>
          読込
        </Button>
        <Button size="sm" variant="light" className="border" onClick={() => notYet('採番')} disabled={!!k}>
          採番
        </Button>
        <span className="ms-3">業種：</span>
        <span className="win-input no014-value" style={{ width: 240 }}>
          {k ? label(combos?.gyo, k.gyocd) : ''}
        </span>
      </div>

      {k && (
        <>
          <div className="d-flex flex-wrap gap-4">
            <fieldset className="border rounded px-3 pb-2">
              <legend className="float-none w-auto px-1 fs-6 mb-0">顧客情報</legend>
              <Field label="顧客名 ：" value={s(k.kokkj)} width={360} />
              <Field label="顧客名カナ ：" value={s(k.kokkn)} width={360} />
              <Field label="顧客名略称 ：" value={s(k.kokrya)} width={360} />
              <Field label="郵便番号 ：" value={s(k.kokpst)} width={110} />
              <Field label="県 ：" value={s(k.addr1)} width={110} />
              <Field label="市区 ：" value={s(k.addr2)} width={260} />
              <Field label="町村番地 ：" value={s(k.addr3)} width={360} />
              <Field label="方書き ：" value={s(k.addr4)} width={360} />
              <Field label="担当者 ：" value={tantoLabel(k.tantcd)} width={240} />
              <Field label="留意区分 ：" value={ryuLabel(k.ryucd)} width={240} />
              <div className="d-flex gap-3 mt-1">
                <label className="win-radio">
                  <input type="checkbox" checked={flag(k.otoflg)} readOnly disabled />
                  音注意顧客
                </label>
                <label className="win-radio">
                  <input type="checkbox" checked={flag(k.syuflg)} readOnly disabled />
                  収益団体
                </label>
                <label className="win-radio">
                  <input type="checkbox" checked={flag(k.sftnflg)} readOnly disabled />
                  市負担可
                </label>
              </div>
            </fieldset>

            <fieldset className="border rounded px-3 pb-2">
              <legend className="float-none w-auto px-1 fs-6 mb-0">代表者情報</legend>
              <Field label="氏名 ：" value={s(k.daikj)} />
              <Field label="氏名カナ ：" value={s(k.daikn)} />
              <Field label="役職名 ：" value={s(k.daiyak)} />
              <Field label="勤務先 ：" value={s(k.daikin)} />
              <Field label="TEL ：" value={s(k.daitel)} width={160} />
              <Field label="FAX ：" value={s(k.daifax)} width={160} />
            </fieldset>

            <fieldset className="border rounded px-3 pb-2">
              <legend className="float-none w-auto px-1 fs-6 mb-0">還付情報</legend>
              <Field label="金融機関コード ：" value={s(k.kincd)} width={80} />
              <Field label="金融機関名称 ：" value={s(k.kinnm)} width={200} />
              <Field label="支店コード ：" value={s(k.sitecd)} width={80} />
              <Field label="支店名称 ：" value={s(k.sitenm)} width={200} />
              <Field label="口座種別 ：" value={kousyu(k)} width={80} />
              <Field label="口座番号 ：" value={Number(k.kouno ?? 0) === 0 ? '' : s(k.kouno)} width={120} />
              <Field label="口座名義カナ ：" value={s(k.koukn)} width={200} />
            </fieldset>
          </div>

          <fieldset className="border rounded px-3 pb-2 mt-2">
            <legend className="float-none w-auto px-1 fs-6 mb-0">連絡者情報</legend>
            <label className="win-radio mb-1">
              <input type="checkbox" checked={hideDel} onChange={(e) => setHideDel(e.target.checked)} />
              {/* 現行：チェックすると文言が「全表示」に変わる */}
              {hideDel ? '全表示' : '非表示除く'}
            </label>
            <div className="kanri-grid" style={{ maxHeight: 200 }}>
              <table style={{ tableLayout: 'fixed' }}>
                <thead>
                  <tr>
                    {/* 現行：更新日・登録日は非表示、先頭に「編集」ボタン */}
                    {['', 'No.', '氏名', '氏名カナ', '所属', 'TEL', 'FAX', '携帯', 'メール1', 'メール2', '住所No', '非表示'].map((h) => (
                      <th key={h} style={{ cursor: 'default' }}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {tanto.filter((t) => !hideDel || s(t.delflg) !== '1').map((t) => (
                    // 現行：削除フラグ 1 の行はグレー（175,175,175）
                    <tr key={s(t.no)} style={{ background: s(t.delflg) === '1' ? 'rgb(175,175,175)' : undefined }}>
                      <td>
                        <button type="button" className="win-btn-cell" onClick={() => notYet('連絡者の編集')}>
                          編集
                        </button>
                      </td>
                      <td>{s(t.no)}</td>
                      <td>{s(t.renkj)}</td>
                      <td>{s(t.renkn)}</td>
                      <td>{s(t.rensyo)}</td>
                      <td>{s(t.rentel)}</td>
                      <td>{s(t.renfax)}</td>
                      <td>{s(t.renkei)}</td>
                      <td>{s(t.mail1)}</td>
                      <td>{s(t.mail2)}</td>
                      <td>{s(t.seikyujno)}</td>
                      <td>{s(t.delflg)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <div className="d-flex gap-2 mt-1">
              <Button size="sm" variant="light" className="border" onClick={() => notYet('連絡者追加')}>
                連絡者追加
              </Button>
              <Button size="sm" variant="light" className="border" onClick={() => notYet('補足入力')}>
                補足入力
              </Button>
            </div>
          </fieldset>

          <div className="d-flex flex-wrap gap-4 mt-2">
            <div>
              <Field label="減免理由 ：" value={label(combos?.genm, k.genmcd)} width={240} />
              <Field label="減免率 ：" value={`${s(k.genmri)} ％`} width={80} />
              <Field label="顧客備考 ：" value={<span style={{ whiteSpace: 'pre-wrap' }}>{s(k.biko)}</span>} width={480} />
              <label className="win-radio mt-1">
                <input type="checkbox" checked={flag(k.delflg)} readOnly disabled />
                照会対象外にする
              </label>
            </div>
            <div>
              <Field label="登録年月日 ：" value={ymd(k.entymd)} width={110} />
              <Field label="更新年月日 ：" value={ymd(k.rewtmd)} width={110} />
              <Field label="最終利用日 ：" value={ymd(k.endymd)} width={110} />
              <Field label="次回利用日 ：" value={ymd(k.nexymd)} width={110} />
            </div>
            <div>
              {/* 現行 Label31「規約違反履歴」と dgvIhan（事故ｺｰﾄﾞ・登録日・違反内容、先頭に「編集」） */}
              <div className="d-flex align-items-center gap-2 mb-1">
                <span>規約違反履歴</span>
                <Button size="sm" variant="light" className="border" onClick={() => notYet('違反データ追加')}>
                  違反データ追加
                </Button>
              </div>
              <div className="kanri-grid" style={{ maxHeight: 120, width: 520 }}>
                <table style={{ tableLayout: 'fixed' }}>
                  <thead>
                    <tr>
                      <th style={{ width: 50, cursor: 'default' }} />
                      <th style={{ width: 60, cursor: 'default' }}>事故ｺｰﾄﾞ</th>
                      <th style={{ width: 90, cursor: 'default' }}>登録日</th>
                      <th style={{ cursor: 'default' }}>違反内容</th>
                    </tr>
                  </thead>
                  <tbody>
                    {[...ihan].sort((a, b) => Number(b.entymd ?? 0) - Number(a.entymd ?? 0)).map((r) => (
                      <tr key={s(r.renban)}>
                        <td>
                          <button type="button" className="win-btn-cell" onClick={() => notYet('違反データの編集')}>
                            編集
                          </button>
                        </td>
                        <td>{s(r.jikocd)}</td>
                        <td>{ymd(r.entymd)}</td>
                        <td>{s(r.biko)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <div className="d-flex align-items-center gap-2 mt-2">
                <span>請求者住所：</span>
                <Button size="sm" variant="light" className="border" onClick={() => notYet('請求者住所（表示編集）')}>
                  表示編集
                </Button>
              </div>
            </div>
          </div>

          {/* 現行：アラート（未納・一部・過納）と預り金（返金予定／なし） */}
          <div className="d-flex gap-4 mt-2">
            <span>
              アラート：<span style={{ color: 'red', fontWeight: 'bold' }}>{alert}</span>
            </span>
            <span>
              預り金 ：<span style={{ color: azukin === '返金予定' ? 'red' : undefined, fontWeight: 'bold' }}>{azukin}</span>
            </span>
          </div>

          <div className="d-flex flex-wrap gap-4 mt-2">
            <div style={{ width: 640 }}>
              <div className="d-flex align-items-center gap-3 mb-1">
                <span>予約履歴</span>
                <label className="win-radio">
                  <input type="checkbox" checked={hideTorikeshi} onChange={(e) => setHideTorikeshi(e.target.checked)} />
                  取消済非表示
                </label>
                <label className="win-radio">
                  <input type="checkbox" checked={hideMitumori} onChange={(e) => setHideMitumori(e.target.checked)} />
                  見積のみ登録非表示
                </label>
                <Button
                  size="sm"
                  variant="light"
                  className="border ms-auto"
                  disabled={!selRireki}
                  onClick={() =>
                    selRireki
                      ? notYet(s(selRireki['予約段階']) === 'M' ? '見積のみ作成（No.16）' : '施設予約（No.8）')
                      : setMessages([{ title: '', message: '行を選択してください' }])
                  }
                >
                  選択した予約を表示
                </Button>
              </div>
              <KanriList
                columns={RIREKI_COLS}
                rows={rirekiView}

                rowKey={(r) => s(r['予約番号'])}
                storageKey="no014.rireki"
                onSelect={setSelRireki}
                rowStyle={rirekiStyle}
                hideToolbar
                startEmpty={false}
                height={220}
                onMessage={(title, message) => setMessages([{ title, message }])}
              />
            </div>
            <div style={{ width: 640 }}>
              <div className="d-flex align-items-center gap-3 mb-1">
                <span>料金履歴</span>
                <Button
                  size="sm"
                  variant="light"
                  className="border ms-auto"
                  disabled={!selSeikyu}
                  onClick={() =>
                    selSeikyu ? notYet('料金情報（No.23）') : setMessages([{ title: '', message: '行を選択してください' }])
                  }
                >
                  選択した料金情報を表示
                </Button>
              </div>
              <KanriList
                columns={SEIKYU_COLS}
                rows={seikyu}
                rowKey={(r) => s(r['請求番号'])}
                storageKey="no014.seikyu"
                onSelect={setSelSeikyu}
                hideToolbar
                startEmpty={false}
                height={220}
                onMessage={(title, message) => setMessages([{ title, message }])}
              />
            </div>
          </div>
        </>
      )}

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.14（詳細表示まで）</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
