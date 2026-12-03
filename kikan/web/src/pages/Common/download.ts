// 帳票・CSV の受け取り（API から返ったファイルを保存する／印刷用の HTML を開く）
// 現行は SaveFileDialog（保存先を選ぶ画面）でデスクトップに保存していた。
// Web版ではブラウザのダウンロード（保存先はブラウザの設定どおり）になる。
// 2026-12-01 古屋さん依頼「共通部品②」
import { ApiError, type Message } from '../../api'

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
 */
export async function openPrintPreview(path: string, body: unknown, print: boolean): Promise<void> {
  const win = window.open('', '_blank')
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
