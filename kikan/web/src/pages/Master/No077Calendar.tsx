// No.77 カレンダマスタ メンテナンス（現行 マスターメンテナンス/calMst の frmCalMst。システム管理メニュー「カレンダマスタ」）
//
// 現行のまま再現したもの：
//   ・施設（施設マスタの一覧＋「** 【主要施設】」）と対象年月（yyyy年MM月）を選ぶと、その月のカレンダ（日曜始まり）が出る
//     右上に「新規」（まだない）か「更新」（ある）。主要施設は10施設をまとめて扱い、1つでもあれば「更新」で、最初にある施設の内容を出す
//   ・日ごとの小さいボタン（　・休・祝・検・工・他）を押すと、その日の指定が変わり、日付の色が変わる（休＝休館）
//     色：通常日 白、休館日 赤、祝祭日 赤（白字）、点検日 黄、工事休暇 青（白字）、その他 黄緑
//   ・「登録/更新」：「yyyy年 MM月 のカレンダーを新規登録しますか？」／「…を更新しますか？」（OK／キャンセル）
//     →「…のカレンダーを新規登録しました。」／「…を更新しました。」（失敗は「…の新規登録失敗しました。」など）
//   ・主要施設を新規登録したときは「引き続きyyyy年 MM月月の予約状況初期データを作成します。」のあと、その月の予約状況の
//     空の行（154部屋）を作り、「N件情報を追加しました」を出して画面を閉じる
// Web版で変えたところ：主要施設の10施設の書き込みを1つのトランザクションにした（現行は途中で失敗するとそこまでが残る）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

const TITLE = 'カレンダマスタ メンテナンス'
const API = '/master/no077'

interface Day {
  toubi: number
  sitei: string
  kyukan: number
}

// 指定の記号と色（現行 _MARK_xxx と lblCalN〜H・lblN〜H）
const MARKS = [
  { mark: '', small: '　', legend: '通常日', bg: 'white', fg: 'black' },
  { mark: '*', small: '休', legend: '休館日', bg: 'red', fg: 'black' },
  { mark: '#', small: '祝', legend: '祝祭日', bg: 'red', fg: 'white' },
  { mark: '%', small: '検', legend: '点検日', bg: 'yellow', fg: 'black' },
  { mark: '$', small: '工', legend: '工事休暇', bg: 'blue', fg: 'white' },
  { mark: '&', small: '他', legend: 'その他', bg: 'yellowgreen', fg: 'black' },
]
const colorOf = (sitei: string) => MARKS.find((m) => m.mark === sitei) ?? MARKS[0]
const WEEK = [
  { t: '日', c: 'red' },
  { t: '月', c: 'black' },
  { t: '火', c: 'black' },
  { t: '水', c: 'black' },
  { t: '木', c: 'black' },
  { t: '金', c: 'black' },
  { t: '土', c: 'blue' },
]

const thisMonth = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No077Calendar({ user, onClose }: Props) {
  const [sisetsu, setSisetsu] = useState<{ cd: string; nm: string }[]>([])
  const [sisecd, setSisecd] = useState('')
  const [month, setMonth] = useState(thisMonth()) // yyyy-MM
  const [mode, setMode] = useState<'' | 'add' | 'update'>('')
  const [days, setDays] = useState<Day[]>([])
  const [confirm, setConfirm] = useState<string | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const [after, setAfter] = useState<(() => void) | null>(null) // メッセージを閉じたあとにすること
  const [busy, setBusy] = useState(false)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const ym = month.replace('-', '')
  const ymText = `${month.substring(0, 4)}年 ${month.substring(5, 7)}月`
  const [y, m] = [Number(month.substring(0, 4)), Number(month.substring(5, 7))]
  const lastDay = new Date(y, m, 0).getDate()
  const firstWeek = new Date(y, m - 1, 1).getDay()

  useEffect(() => {
    document.title = TITLE
    apiGet<{ rows: { cd: string; nm: string }[] }>(`${API}/sisetsu`)
      .then((r) => setSisetsu(r.rows))
      .catch(fail)
  }, [])

  const load = useCallback(async (cd: string, yyyymm: string) => {
    if (cd === '') return
    try {
      const r = await apiGet<{ addnew: boolean; days: Day[] }>(`${API}/calendar?sisecd=${encodeURIComponent(cd)}&ym=${yyyymm}`)
      setDays(r.days)
      setMode(r.addnew ? 'add' : 'update')
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    void load(sisecd, ym)
  }, [sisecd, ym, load])

  // 現行 siteiSet：指定を変え、休館（*）なら休館フラグ 1
  const setSitei = (i: number, mark: string) => {
    if (sisecd === '') return
    setDays(days.map((d, j) => (j === i ? { ...d, sitei: mark, kyukan: mark === '*' ? 1 : 0 } : d)))
  }

  const save = async () => {
    setBusy(true)
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', `${API}/calendar`, { sisecd, ym, mode, days })
      const wasAdd = mode === 'add'
      setMode('update')
      if (wasAdd && sisecd === '**') {
        // 現行：主要施設を新規登録したら、続けて予約状況の初期データを作り、画面を閉じる
        setMessages([...r.messages, { title: TITLE, message: `引き続き${ymText}月の予約状況初期データを作成します。` }])
        setAfter(() => async () => {
          try {
            const r2 = await apiSend<{ messages: Message[] }>('POST', `${API}/yoyakujyokyo`, { ym })
            setMessages(r2.messages)
            setAfter(() => () => onClose())
          } catch (e) {
            fail(e)
          }
        })
      } else {
        setMessages(r.messages)
      }
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  const onMessageClose = (rest: Message[]) => {
    setMessages(rest)
    if (rest.length === 0 && after) {
      const fn = after
      setAfter(null)
      fn()
    }
  }

  // 日曜始まりのマス目（前の空き＋日数）
  const cells: (number | null)[] = [...Array(firstWeek).fill(null), ...Array.from({ length: lastDay }, (_, i) => i + 1)]

  return (
    <div className="p-3" style={{ maxWidth: 1584, minHeight: 861, background: 'tan' }}>
      <div className="d-flex align-items-start mb-3">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button variant="light" className="border me-2" style={{ width: 88, height: 47, fontSize: 12 }} disabled={sisecd === '' || busy} onClick={() => setConfirm(mode === 'add' ? `${ymText} のカレンダーを新規登録しますか？` : `${ymText} のカレンダーを更新しますか？`)}>
          登録/更新
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <div className="d-flex align-items-center gap-3 mb-3" style={{ paddingLeft: 160 }}>
        <span>施設</span>
        <select className="win-input" style={{ width: 220, height: 26 }} value={sisecd} onChange={(e) => setSisecd(e.target.value)} aria-label="施設">
          <option value="" />
          {sisetsu.map((s) => (
            <option key={s.cd} value={s.cd}>
              {s.cd} {s.nm}
            </option>
          ))}
        </select>
        <span className="ms-5">対象年月</span>
        <input type="month" className="win-input" style={{ width: 175, height: 26 }} value={month} onChange={(e) => e.target.value && setMonth(e.target.value)} aria-label="対象年月" />
        <span className="ms-5" style={{ color: '#0078d7', minWidth: 64 }}>
          {mode === 'add' ? '新規' : mode === 'update' ? '更新' : ''}
        </span>
      </div>

      <div className="d-flex gap-4">
        <div style={{ marginLeft: 160 }}>
          <div className="d-grid" style={{ gridTemplateColumns: 'repeat(7, 144px)', columnGap: 8 }}>
            {WEEK.map((w) => (
              <div key={w.t} className="text-center fs-4" style={{ color: w.c, height: 48 }}>
                {w.t}
              </div>
            ))}
          </div>
          <div className="d-grid" style={{ gridTemplateColumns: 'repeat(7, 144px)', columnGap: 8, rowGap: 16 }}>
            {cells.map((d, i) =>
              d === null ? (
                <div key={`e${i}`} />
              ) : (
                <div key={d} style={{ border: '1px solid #555', height: 72, background: 'white' }}>
                  <div
                    className="text-center fs-3"
                    style={{ height: 48, lineHeight: '48px', background: sisecd ? colorOf(days[d - 1]?.sitei ?? '').bg : 'white', color: sisecd ? colorOf(days[d - 1]?.sitei ?? '').fg : 'black' }}
                  >
                    {d}
                  </div>
                  <div className="d-flex">
                    {MARKS.map((mk) => (
                      <button
                        key={mk.legend}
                        type="button"
                        title={mk.legend}
                        onClick={() => setSitei(d - 1, mk.mark)}
                        style={{ width: 24, height: 24, padding: 0, border: '1px solid #888', background: mk.bg, color: mk.fg, fontSize: 12, lineHeight: '22px' }}
                      >
                        {mk.small}
                      </button>
                    ))}
                  </div>
                </div>
              ),
            )}
          </div>
        </div>
        <div className="d-flex flex-column gap-4" style={{ marginTop: 56 }}>
          {MARKS.map((mk) => (
            <div key={mk.legend} className="text-center border" style={{ width: 77, height: 24, lineHeight: '22px', background: mk.bg, color: mk.fg }}>
              {mk.legend}
            </div>
          ))}
        </div>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.77</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <ConfirmDialog
        title={mode === 'add' ? '新規登録' : '更新'}
        message={confirm}
        onClose={(yes) => {
          setConfirm(null)
          if (yes) void save()
        }}
      />
      <MessageDialog messages={messages} onClose={onMessageClose} />
    </div>
  )
}
