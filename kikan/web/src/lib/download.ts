// 帳票・CSV の受け取り（API から返ったファイルを保存する／印刷用の HTML を開く）
// 現行は SaveFileDialog（保存先を選ぶ画面）でデスクトップに保存していた。
// Web版ではブラウザのダウンロード（保存先はブラウザの設定どおり）になる。
// 2026-12-01 古屋さん依頼「共通部品②」
import { ApiError, type Message } from '../api'

function xsrfToken(): string {
  const hit = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
  return hit ? decodeURIComponent(hit.substring('XSRF-TOKEN='.length)) : ''
}

async function post(path: string, body: unknown): Promise<Response> {
  let res: Response
  try {
    res = await fetch(`/api${path}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': xsrfToken(),
      },
      body: JSON.stringify(body),
    })
  } catch {
    throw new ApiError([{ title: '接続エラー', message: 'サーバーに接続できません。APIが起動しているか確認してください。' }])
  }
  if (!res.ok) {
    const data = (await res.json().catch(() => null)) as { messages?: Message[]; message?: string } | null
    if (data?.messages?.length) throw new ApiError(data.messages)
    throw new ApiError([{ title: 'エラー', message: data?.message ?? `サーバーでエラーが発生しました（${res.status}）。` }])
  }
  return res
}

/** Content-Disposition からファイル名を取り出す（日本語のファイル名は filename*=UTF-8'' の方に入る） */
function fileNameOf(res: Response, fallback: string): string {
  const cd = res.headers.get('Content-Disposition') ?? ''
  const star = /filename\*=UTF-8''([^;]+)/i.exec(cd)
  if (star) return decodeURIComponent(star[1])
  const plain = /filename="?([^";]+)"?/i.exec(cd)
  return plain ? plain[1] : fallback
}

/** ファイル（Excel・CSV）を受け取って保存する（保存したファイル名を返す。2026-12-04 No.62：現行の「ファイルパス:」のメッセージに使う） */
export async function downloadFile(path: string, body: unknown, fallbackName: string): Promise<string> {
  const res = await post(path, body)
  const blob = await res.blob()
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  const name = fileNameOf(res, fallbackName)
  a.download = name
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 10_000)
  return name
}

/**
 * 印刷・プレビュー：差し込んだ帳票を HTML で受け取り、新しい画面で開いて印刷のダイアログを出す
 * （現行の PreviewControl.SetPrinter → PrintOut にあたる。プリンタの選択はブラウザの印刷画面で行う）
 * ポップアップを止められないよう、先に空の画面を開いてから中身を書き込む。
 * 2026-12-09：前に時間のかかる処理がある画面（No.50 残高チェック表は数分）は、押したときに開いた画面を opened で渡す
 * （待ったあとに開くと、ブラウザがポップアップとして止める）
 */
export async function openPrintPreview(path: string, body: unknown, print: boolean, opened?: Window | null): Promise<void> {
  const win = opened === undefined ? window.open('', '_blank') : opened
  if (!win) {
    throw new ApiError([{ title: '印刷', message: '新しい画面を開けませんでした。ブラウザのポップアップの設定を確認してください。' }])
  }
  win.document.write('<p style="font-family:sans-serif">帳票を作成しています…</p>')
  try {
    const html = await (await post(path, body)).text()
    win.document.open()
    win.document.write(html)
    win.document.close()
    if (print) {
      win.addEventListener('load', () => win.print(), { once: true })
      setTimeout(() => win.print(), 800)
    }
  } catch (e) {
    win.close()
    throw e
  }
}

/**
 * Excel の出力は 1 か月分まで（2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」。古屋さん依頼「進めてください」）。
 * 始めの日から 1 か月後の同じ日（無ければその月の末日）の前の日まで。超えていればメッセージ、よければ null。
 * サーバー（KanriService::excelMonth）も同じに調べる。s・e は「2026-11-01」「20261101」「2026/11/01」のどれでもよい
 */
export function excelMonthMessage(s: string | number | null | undefined, e: string | number | null | undefined): string | null {
  return within(s, e, 1) ? null : 'Excel の出力は 1 か月分までです。\n期間を 1 か月以内にして出力してください。'
}

/**
 * 印刷・PDF の出力は 1 年分まで（No.99：2026/12/07 太田さん回答「長期間の選択ができない様に」。案「一覧は 1 年」で仮に作った。
 * 2026-12-10 ふるやさん依頼「そっちでできるものはやって」）。サーバー（KanriService::outputLimit）も同じに調べる
 */
export function printYearMessage(s: string | number | null | undefined, e: string | number | null | undefined): string | null {
  return within(s, e, 12) ? null : '印刷・PDF の出力は 1 年分までです。\n期間を 1 年以内にして出力してください。'
}

/** s〜e が「始めの日から months か月後の同じ日（無ければその月の末日）の前の日まで」に入るか（日付が読めなければ true） */
function within(s: string | number | null | undefined, e: string | number | null | undefined, months: number): boolean {
  const d = (v: string | number | null | undefined) => {
    const t = String(v ?? '').replace(/\D/g, '')
    return t.length === 8 ? new Date(Number(t.slice(0, 4)), Number(t.slice(4, 6)) - 1, Number(t.slice(6, 8))) : null
  }
  const a = d(s)
  const b = d(e)
  if (!a || !b) return true
  const last = new Date(a.getFullYear(), a.getMonth() + months + 1, 0).getDate()
  const next = new Date(a.getFullYear(), a.getMonth() + months, Math.min(a.getDate(), last))
  next.setDate(next.getDate() - 1)
  return b <= next
}