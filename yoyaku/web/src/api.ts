// API（kikan/api の /api/webyoyaku）との通信
// ログイン状態は Laravel のセッション（Cookie）。POST のときは XSRF-TOKEN の Cookie を X-XSRF-TOKEN で返す（基幹の web/src/api.ts と同じ）。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」

/** 現行の jAlert 1 つ分（タイトルと文言） */
export interface Message {
  title: string
  message: string
}

/**
 * API がエラーで返したもの
 *   messages：現行の jAlert で出していたもの（画面はそのまま）
 *   errorPage：現行の dispErrorPage（エラー画面に切り替える）
 *   network：現行の「通信に失敗しました。」（ajax の error）
 */
export class ApiError extends Error {
  constructor(
    readonly messages: Message[],
    readonly errorPage: string | null = null,
    readonly network = false,
  ) {
    super(errorPage ?? messages.map((m) => m.message).join('\n'))
  }
}

function xsrfToken(): string {
  const hit = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
  return hit ? decodeURIComponent(hit.substring('XSRF-TOKEN='.length)) : ''
}

async function request<T>(method: 'GET' | 'POST', path: string, body?: unknown): Promise<T> {
  // 直接開いた画面（パスワード再設定・変更など）は、最初の通信が POST になる。
  // CSRF 用の Cookie（XSRF-TOKEN）がまだ無ければ、先に GET を 1 回して受け取る（無いと 419 で止まる）
  if (method !== 'GET' && xsrfToken() === '') {
    await fetch('/api/webyoyaku/no102/me', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).catch(() => undefined)
  }
  let res: Response
  try {
    res = await fetch(`/api/webyoyaku${path}`, {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(method !== 'GET' ? { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() } : {}),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new ApiError([], null, true)
  }

  const data = (await res.json().catch(() => null)) as (T & { messages?: Message[]; errorPage?: string }) | null
  if (!res.ok) {
    if (data?.errorPage) throw new ApiError([], data.errorPage)
    if (data?.messages?.length) throw new ApiError(data.messages)
    if (res.status === 419) throw new ApiError([{ title: 'エラー', message: '画面の有効期限が切れました。もう一度操作してください。' }])
    throw new ApiError([], null, true)
  }
  return data as T
}

export const apiGet = <T>(path: string) => request<T>('GET', path)
export const apiPost = <T>(path: string, body: unknown = {}) => request<T>('POST', path, body)
