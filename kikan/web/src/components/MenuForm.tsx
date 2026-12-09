// 統合メニュー（現行 Act.Menu.TougouMenu の FormMenu）
// 部品の位置・大きさ・文言・色は menuLayout.ts（現行の Designer から書き出したもの）をそのまま使う。
// 画面が小さいときは、全体を縮小して1画面に収める（配置は変えない）。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
import { useEffect, useLayoutEffect, useRef, useState, type CSSProperties, type ReactNode } from 'react'
import { ApiError, logout, type LoginUser, type Message } from '../api'
import { MENU_FORM_SIZE, MENU_LAYOUT, type MenuNode } from '../menuLayout'
import { DAICYO_RADIO_KBN, MENU_ACTIONS } from '../menuActions'
import MessageDialog from './MessageDialog'

interface Props {
  user: LoginUser
  onLogout: () => void
  /** 作った画面へ移る（2026-12-02 顧客照会・顧客登録から使う） */
  onNavigate: (hash: string) => void
}

/** WinForms のタブ見出しの高さ（タブページの y=22 に合わせる） */
const TAB_HEADER_H = 22
/** ステータスバーの高さ（現行の共通フォーム FormHanyo の StatusStrip と同じ 22px） */
const STATUS_BAR_H = 22
const MENU_TITLE = '統合メニュー'

function todayIso(): string {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}

/** ポイント → ピクセル（96dpi） */
function ptToPx(pt?: number): number {
  return Math.round(((pt ?? 9) * 96) / 72)
}

function boxStyle(n: MenuNode): CSSProperties {
  return {
    left: n.x ?? 0,
    top: n.y ?? 0,
    width: n.w,
    height: n.h,
    fontSize: ptToPx(n.pt),
    fontWeight: n.bold ? 'bold' : undefined,
    fontFamily: n.font ? `"${n.font}", "MS Gothic", monospace` : undefined,
    backgroundColor: n.bg,
  }
}

/** 文言の改行（現行の vbCrLf）を <br> にする */
function lines(text?: string): ReactNode {
  if (!text) return null
  const parts = text.split('\n')
  return parts.map((t, i) => (
    <span key={i}>
      {t}
      {i < parts.length - 1 && <br />}
    </span>
  ))
}

export default function MenuForm({ user, onLogout, onNavigate }: Props) {
  const [tabIndex, setTabIndex] = useState(0)
  const [radio, setRadio] = useState('rbt1')
  const [date, setDate] = useState(todayIso())
  const [messages, setMessages] = useState<Message[]>([])
  const [scale, setScale] = useState(1)
  const daicyoRef = useRef<HTMLButtonElement | null>(null)

  // 画面の大きさに合わせて縮小する（拡大はしない）
  useLayoutEffect(() => {
    const fit = () => {
      const s = Math.min(
        1,
        (window.innerWidth - 16) / MENU_FORM_SIZE.w,
        (window.innerHeight - 16) / (MENU_FORM_SIZE.h + STATUS_BAR_H),
      )
      setScale(Math.max(0.5, s))
    }
    fit()
    window.addEventListener('resize', fit)
    return () => window.removeEventListener('resize', fit)
  }, [])

  // 現行: FormMenu_Shown で 予約台帳 ボタンにフォーカス
  useEffect(() => {
    daicyoRef.current?.focus()
    document.title = MENU_TITLE
    return () => {
      document.title = '施設管理システム'
    }
  }, [])

  const show = (message: string) => setMessages([{ title: MENU_TITLE, message }])

  // 現行の「終了」は Application.Exit。Web版ではログアウトしてログイン画面に戻る。
  const doLogout = async () => {
    try {
      await logout()
    } catch (e) {
      if (e instanceof ApiError) {
        setMessages(e.messages)
        return
      }
    }
    onLogout()
  }

  const onButton = (name: string) => {
    if (name === 'btnEnd') {
      void doLogout()
      return
    }
    const a = MENU_ACTIONS[name]
    if (!a) {
      show('このボタンの動きはまだ決まっていません。')
      return
    }
    if (a.kind === 'excluded') {
      show(`「${a.title}」は移行対象外です。\n（プログラム一覧 No.${a.no}）`)
      return
    }
    if (name === 'btnYoyakuDaicyo') {
      // 現行 btnYoyakuDaicyo_Click → CallDaicyo(True)：ボタンから開くときは「本日・大中展示イベ（区分1）」で台帳を開く
      openDaicyo('1', todayIso())
      return
    }
    if (a.kind === 'ready') {
      if (a.href) {
        onNavigate(a.href)
        return
      }
      if (name === 'btnMail') {
        // 現行: Process.Start("mailto:")
        window.location.href = 'mailto:'
      }
      return
    }
    show(`「${a.title}」は準備中です。\n（プログラム一覧 No.${a.no}）`)
  }

  // 現行: 日付を選ぶと（dtpDate_CloseUp）、選んでいる区分と日付で台帳を開く
  const onDateChange = (v: string) => {
    setDate(v)
    if (!v) return
    openDaicyo(DAICYO_RADIO_KBN[radio], v)
  }

  /**
   * 予約台帳（No.5）を開く（現行 CallDaicyo：Act.Yoyaku.YoyakuDaicyoStart.exe に 区分「1」〜「5」と日付 yyyy/MM/dd を渡す）。
   * No.5 ができたら menuActions の btnYoyakuDaicyo を ready にして href を書くと、「href?kbn=区分&date=yyyy/MM/dd」で開く。
   * 現行は開いている台帳を閉じてから開き直す（Web版は同じタブで移るので、開き直すのと同じ）。
   * 2026-12-04 古屋さん依頼「No.4 メニューのつなぎ（No.5 はつなぐところだけ）」
   */
  const openDaicyo = (kbn: string, iso: string) => {
    const a = MENU_ACTIONS.btnYoyakuDaicyo
    const ymd = iso.replace(/-/g, '/')
    if (a.kind === 'ready' && a.href) {
      onNavigate(`${a.href}?${new URLSearchParams({ kbn, date: ymd }).toString()}`)
      return
    }
    show(`「${a.title}」は準備中です。\n（プログラム一覧 No.${a.no}／区分 ${kbn}・${ymd} で開く予定）`)
  }

  const render = (n: MenuNode): ReactNode => {
    switch (n.kind) {
      case 'button': {
        const a = MENU_ACTIONS[n.name]
        return (
          <button
            key={n.name}
            ref={n.name === 'btnYoyakuDaicyo' ? daicyoRef : undefined}
            type="button"
            className={`abs win-button menu-button${a?.kind === 'excluded' ? ' is-excluded' : ''}${a?.kind === 'notyet' ? ' is-notyet' : ''}`}
            style={boxStyle(n)}
            title={a ? `プログラム一覧 No.${a.no}` : undefined}
            onClick={() => onButton(n.name)}
          >
            {lines(n.text)}
          </button>
        )
      }
      case 'label':
        return (
          <div key={n.name} className="abs win-label nowrap" style={{ ...boxStyle(n), width: undefined, height: undefined }}>
            {lines(n.text)}
          </div>
        )
      case 'group':
        return (
          <fieldset key={n.name} className="abs win-group" style={boxStyle(n)}>
            <legend>{n.text}</legend>
            {n.children?.map(render)}
          </fieldset>
        )
      case 'radio':
        return (
          <label key={n.name} className="abs win-radio" style={boxStyle(n)}>
            <input type="radio" name="daicyoKbn" checked={radio === n.name} onChange={() => setRadio(n.name)} />
            {n.text}
          </label>
        )
      case 'date':
        return (
          <input
            key={n.name}
            type="date" max="9999-12-31"
            className="abs win-input"
            style={boxStyle(n)}
            value={date}
            onChange={(e) => onDateChange(e.target.value)}
          />
        )
      case 'tabs': {
        const pages = n.children ?? []
        const page = pages[tabIndex]
        return (
          <div key={n.name} className="abs win-tabs" style={boxStyle(n)}>
            <div className="win-tab-headers" style={{ height: TAB_HEADER_H }}>
              {pages.map((p, i) => (
                <button
                  key={p.name}
                  type="button"
                  className={`win-tab-header${i === tabIndex ? ' active' : ''}`}
                  onClick={() => setTabIndex(i)}
                >
                  {p.text}
                </button>
              ))}
            </div>
            {page && (
              <div className="abs win-tab-page" style={boxStyle(page)}>
                {page.children?.map(render)}
              </div>
            )}
          </div>
        )
      }
      default:
        return null
    }
  }

  return (
    <div className="menu-page">
      <div
        className="win-form"
        style={{ width: MENU_FORM_SIZE.w * scale, height: (MENU_FORM_SIZE.h + STATUS_BAR_H) * scale }}
        data-login-id={user.loginId}
      >
        <div
          className="win-client"
          style={{
            width: MENU_FORM_SIZE.w,
            height: MENU_FORM_SIZE.h + STATUS_BAR_H,
            transform: `scale(${scale})`,
            transformOrigin: 'left top',
          }}
        >
          {MENU_LAYOUT.map(render)}
          {/*
            ステータスバー（左：作成日時、右：ログイン名）
            現行の FormMenu.vb の frmMenu_Load でコメントアウトされていた
              tslLoginName.Text = LoginName / tslMessage.Text = "作成日時：…"
            を、共通フォーム FormHanyo の StatusStrip と同じ並びで出す。
            メニューの部品と重ならないよう、フォームの下に 22px 足して置く。
            2026-12-01 古屋さん依頼「ログイン名は欲しいね」
          */}
          <div className="abs win-status" style={{ left: 0, top: MENU_FORM_SIZE.h, width: MENU_FORM_SIZE.w, height: STATUS_BAR_H }}>
            <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
            <span className="win-status-spring" />
            <span className="win-status-item" data-testid="login-name">
              {user.loginName}
            </span>
          </div>
        </div>
      </div>
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
