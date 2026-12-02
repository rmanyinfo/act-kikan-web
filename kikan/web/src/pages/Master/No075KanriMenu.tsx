// No.75 システム管理メニュー（現行 マスターメンテナンス/ActKanriMenu の ActKanri.exe、frmMain）
//
// 現行のまま再現したもの（frmMain.Designer.vb / frmMain.vb）：
//   ・フォーム「施設予約システム管理者メニュー」（1584×861、背景 RosyBrown）
//   ・見出し「システム管理メニュー」、右上に「対象DB：」と接続先のDB名、「閉じる」
//   ・枠「マスタメンテナンス」（9ボタン）と「データメンテナンス」（2ボタン）、説明文、位置、色
//   ・「閉じる」：「施設予約システム管理者メニュー を終了します。（改行2つ）よろしいですか？」→ OK で終了
// 現行と違うところ（docs/画面/No075_システム管理メニュー.md）：
//   ・現行はログインなしで起動していた。Web版は統合メニューと同じログイン（セッション）が必要
//   ・各ボタンは exe を起動していた。Web版は作った画面へ移る（No.76〜80・No.82・No.85〜87。ほかは「準備中」）
//   ・「対象DB：」のダブルクリック（接続先設定 connInfo.exe、No.89）は「移行対象外」（2026-12-01 古屋さん決定）
//   ・「閉じる」で統合メニューに戻る（ブラウザの画面は閉じられないため）
//   ・画面が小さいときは、配置を変えずに全体を縮小する（統合メニューと同じ）
// 2026-12-01 古屋さん決定「No.75 システム管理メニューを別画面（#/kanri）で作る」
import { useEffect, useLayoutEffect, useState, type CSSProperties } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

const FORM_TEXT = '施設予約システム管理者メニュー'
const FORM = { w: 1584, h: 861 }
const YELLOW = '#ffff00'
const ORANGERED = '#ff4500'
/** 現行の既定フォント（MS UI Gothic 11.25pt 相当） */
const BASE_PX = 15

interface Btn {
  name: string
  text: string
  x: number
  y: number
  /** プログラム一覧の No. */
  no: number
  /** 作った画面のアドレス（無ければ準備中） */
  href?: string
}

interface Lbl {
  text: string
  x: number
  y: number
  w: number
  h: number
  color: string
}

// 枠「マスタメンテナンス」（GroupBox1：23,62 774×758）の中
const MASTER_BUTTONS: Btn[] = [
  { name: 'btnUnyJkn', text: '運用条件マスタ', x: 24, y: 80, no: 76, href: '#/master/no076' },
  { name: 'btnCal', text: 'カレンダマスタ', x: 24, y: 152, no: 77, href: '#/master/no077' },
  { name: 'btnCode', text: 'コードマスタ', x: 24, y: 224, no: 78, href: '#/master/no078' },
  { name: 'btnSst', text: '施設マスタ', x: 24, y: 296, no: 79, href: '#/master/no079' },
  { name: 'btnHeya', text: '部屋マスタ', x: 24, y: 368, no: 80, href: '#/master/no080' },
  { name: 'btnSyRkn', text: '使用料金マスタ', x: 24, y: 440, no: 82, href: '#/master/no082' },
  { name: 'btnBhnKt', text: '備品マスタ', x: 24, y: 512, no: 83, href: '#/master/no083' },
  { name: 'btnBhnSet', text: 'サポートサービス・雑収入', x: 24, y: 584, no: 84, href: '#/master/no084' },
  { name: 'btnKisei', text: '「音注意」規制設定', x: 24, y: 656, no: 85, href: '#/master/no085' },
]
const MASTER_LABELS: Lbl[] = [
  { text: 'システム運用データの追加・変更・削除等を行います。', x: 40, y: 37, w: 322, h: 15, color: '#000' },
  { text: '管理者名・口座・予約基本・消費税率の設定', x: 296, y: 96, w: 464, h: 24, color: YELLOW },
  { text: '年月・施設ごとの、土日祝祭日や休館日等の設定', x: 296, y: 168, w: 464, h: 24, color: YELLOW },
  { text: 'システムで使用する各種コードおよびその名称を設定', x: 296, y: 240, w: 464, h: 24, color: YELLOW },
  { text: '施設の名称と基本情報を設定', x: 296, y: 312, w: 464, h: 24, color: YELLOW },
  { text: '部屋の名称と基本情報および冷暖房料金や付帯情報の設定', x: 296, y: 384, w: 464, h: 24, color: YELLOW },
  { text: '部屋別の使用料金および料金率の設定', x: 296, y: 456, w: 464, h: 24, color: YELLOW },
  { text: '備品の分類/名称および使用料等の設定', x: 296, y: 528, w: 464, h: 24, color: YELLOW },
  { text: 'サービスの分類/名称および使用料・手数料等の設定', x: 296, y: 600, w: 464, h: 24, color: YELLOW },
  { text: '規制情報を作成する部屋の設定', x: 296, y: 672, w: 464, h: 24, color: YELLOW },
]

// 枠「データメンテナンス」（GroupBox2：816,62 756×758）の中
const DATA_BUTTONS: Btn[] = [
  { name: 'btnEditMent', text: '編集中メンテナンス', x: 16, y: 112, no: 86, href: '#/master/no086' },
  { name: 'btnIdxNumUpdate', text: '採番年度更新', x: 16, y: 256, no: 87, href: '#/master/no087' },
]
const DATA_LABELS: Lbl[] = [
  { text: 'データの補正・初期設定・定期設定を行います。', x: 40, y: 43, w: 291, h: 15, color: '#000' },
  { text: '【補正処理】', x: 10, y: 89, w: 83, h: 15, color: YELLOW },
  { text: '施設予約および料金情報画面の編集中データを補正します。', x: 288, y: 128, w: 376, h: 23, color: YELLOW },
  { text: '【年度処理】', x: 10, y: 233, w: 83, h: 15, color: YELLOW },
  { text: '予約番号や領収書番号等の年度を更新し、1から採番するよう設定します。', x: 288, y: 272, w: 456, h: 24, color: YELLOW },
]

interface Props {
  user: LoginUser
  onNavigate: (hash: string) => void
  onClose: () => void
}

export default function No075KanriMenu({ user, onNavigate, onClose }: Props) {
  const [dbName, setDbName] = useState('未接続') // 現行 lblConnInfo の初期表示
  const [messages, setMessages] = useState<Message[]>([])
  const [confirmClose, setConfirmClose] = useState(false)
  const [scale, setScale] = useState(1)

  useLayoutEffect(() => {
    const fit = () => setScale(Math.max(0.5, Math.min(1, (window.innerWidth - 16) / FORM.w, (window.innerHeight - 16) / (FORM.h + 22))))
    fit()
    window.addEventListener('resize', fit)
    return () => window.removeEventListener('resize', fit)
  }, [])

  // 現行 frmMain_Load：接続先を読んで、DB名を「対象DB：」に出す
  useEffect(() => {
    document.title = FORM_TEXT
    apiGet<{ database: string }>('/master/no075/conninfo')
      .then((r) => setDbName(r.database))
      .catch((e) => setMessages(e instanceof ApiError ? e.messages : [{ title: FORM_TEXT, message: String(e) }]))
  }, [])

  const notYet = (title: string, no: number) =>
    setMessages([{ title: FORM_TEXT, message: `「${title}」は準備中です。\n（プログラム一覧 No.${no}）` }])

  const onButton = (b: Btn) => (b.href ? onNavigate(b.href) : notYet(b.text, b.no))

  const abs = (x: number, y: number, w?: number, h?: number): CSSProperties => ({ left: x, top: y, width: w, height: h })

  const renderButton = (b: Btn) => (
    <button
      key={b.name}
      type="button"
      className="abs win-button kanri-menu-button"
      style={{ ...abs(b.x, b.y, 264, 56), fontWeight: 'bold', fontSize: BASE_PX }}
      title={`プログラム一覧 No.${b.no}`}
      onClick={() => onButton(b)}
    >
      {b.text}
    </button>
  )

  const renderLabel = (l: Lbl, i: number) => (
    <div key={i} className="abs win-label nowrap" style={{ ...abs(l.x, l.y, undefined, l.h), color: l.color, fontSize: BASE_PX }}>
      {l.text}
    </div>
  )

  return (
    <div className="menu-page">
      <div className="win-form" style={{ width: FORM.w * scale, height: (FORM.h + 22) * scale }}>
        <div
          className="win-client"
          style={{ width: FORM.w, height: FORM.h + 22, background: '#bc8f8f', transform: `scale(${scale})`, transformOrigin: 'left top', fontSize: BASE_PX }}
        >
          <div className="abs" style={{ ...abs(19, 19), color: ORANGERED, fontWeight: 'bold', fontSize: 21 }}>
            システム管理メニュー
          </div>
          <div className="abs" style={{ ...abs(1184, 16, 104, 32), color: ORANGERED, fontWeight: 'bold', fontSize: 21 }}>
            対象DB：
          </div>
          <div
            className="abs"
            style={{ ...abs(1288, 16, 184, 32), color: ORANGERED, fontWeight: 'bold', fontSize: 21, cursor: 'default' }}
            // 2026-12-01 古屋さん決定「No.89 接続先設定は Web版では移行対象外（.env で代替）」
            onDoubleClick={() =>
              setMessages([{ title: FORM_TEXT, message: '「接続先設定」は移行対象外です。\n（プログラム一覧 No.89。接続先は API の .env で設定します）' }])
            }
            title="ダブルクリックで接続先設定（現行 connInfo.exe）"
          >
            {dbName}
          </div>
          <button
            type="button"
            className="abs win-button"
            style={{ ...abs(1483, 8, 88, 47), background: '#646464', color: '#fff', fontSize: BASE_PX }}
            onClick={() => setConfirmClose(true)}
          >
            閉じる
          </button>

          <fieldset className="abs win-group kanri-menu-group" style={abs(23, 62, 774, 758)}>
            <legend>マスタメンテナンス</legend>
            {MASTER_LABELS.map(renderLabel)}
            {MASTER_BUTTONS.map(renderButton)}
          </fieldset>
          <fieldset className="abs win-group kanri-menu-group" style={abs(816, 62, 756, 758)}>
            <legend>データメンテナンス</legend>
            {DATA_LABELS.map(renderLabel)}
            {DATA_BUTTONS.map(renderButton)}
          </fieldset>

          <div className="abs win-status" style={{ left: 0, top: FORM.h, width: FORM.w, height: 22 }}>
            <span className="win-status-item">No.75</span>
            <span className="win-status-spring" />
            <span className="win-status-item">オペレーター名：{user.loginName}</span>
          </div>
        </div>
      </div>

      <ConfirmDialog
        title={FORM_TEXT}
        message={confirmClose ? `${FORM_TEXT} を終了します。\n\nよろしいですか？` : null}
        onClose={(ok) => {
          setConfirmClose(false)
          if (ok) onClose()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
