// API（Laravel）との通信
// ログイン状態は Laravel のセッション（Cookie）で持つ。
// POST のときは、Laravel が配る XSRF-TOKEN の Cookie を X-XSRF-TOKEN ヘッダーで送り返す（CSRF 対策）。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』

/** 現行の MessageBox 1つ分（タイトルと文言） */
export interface Message {
  title: string
  message: string
}

export interface LoginUser {
  loginId: string
  loginName: string
}

/** API がエラーで返したメッセージ（現行どおり、順番に出す） */
export class ApiError extends Error {
  readonly messages: Message[]
  readonly focus: string | null

  constructor(messages: Message[], focus: string | null = null) {
    super(messages.map((m) => m.message).join('\n'))
    this.messages = messages
    this.focus = focus
  }
}

function xsrfToken(): string {
  const hit = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
  return hit ? decodeURIComponent(hit.substring('XSRF-TOKEN='.length)) : ''
}

async function request<T>(method: 'GET' | 'POST' | 'PUT' | 'DELETE', path: string, body?: unknown, retried = false): Promise<T> {
  let res: Response
  try {
    res = await fetch(`/api${path}`, {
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
    // API 自体が動いていないとき
    throw new ApiError([{ title: '接続エラー', message: 'サーバーに接続できません。APIが起動しているか確認してください。' }])
  }

  const data = (await res.json().catch(() => null)) as
    | (T & { messages?: Message[]; focus?: string | null })
    | null

  if (!res.ok) {
    if (data?.messages?.length) {
      throw new ApiError(data.messages, data.focus ?? null)
    }
    if (res.status === 419 && method !== 'GET' && !retried) {
      // CSRF の合言葉が古い（419）ときは、GET で新しい合言葉の Cookie を受け取り直して 1 回だけ送り直す。
      // 2026-12-10 太田さんの動作検証（入金確定の「選択除外」で「画面の有効期限が切れました」）
      await fetch('/api/auth/me', { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => null)
      return request<T>(method, path, body, true)
    }
    if (res.status === 419) {
      throw new ApiError([{ title: '統合メニュー', message: '画面の有効期限が切れました。もう一度操作してください。' }])
    }
    throw new ApiError([{ title: 'エラー', message: `サーバーでエラーが発生しました（${res.status}）。` }])
  }
  return data as T
}

/**
 * 共通の GET（画面ごとの API から使う。エラーは ApiError で、現行と同じメッセージが入る）
 * 2026-12-01 古屋さん依頼（共通部品①）
 */
export function apiGet<T>(path: string): Promise<T> {
  return request<T>('GET', path)
}

/**
 * 共通の登録・更新・削除（POST / PUT / DELETE）
 * 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
 */
export function apiSend<T>(method: 'POST' | 'PUT' | 'DELETE', path: string, body: unknown): Promise<T> {
  return request<T>(method, path, body)
}

type MeResponse = { loggedIn: false } | ({ loggedIn: true } & LoginUser)

/** ログイン中の人（いなければ null）。起動時に呼び、CSRF 用の Cookie も受け取る */
export async function fetchMe(): Promise<LoginUser | null> {
  const r = await request<MeResponse>('GET', '/auth/me')
  return r.loggedIn ? { loginId: r.loginId, loginName: r.loginName } : null
}

export async function login(loginId: string, password: string): Promise<LoginUser> {
  const r = await request<{ loggedIn: true } & LoginUser>('POST', '/auth/login', { loginId, password })
  return { loginId: r.loginId, loginName: r.loginName }
}

export async function logout(): Promise<void> {
  await request('POST', '/auth/logout')
}

/**
 * ブラウザのタブ・ウィンドウを閉じる／再読み込みするときに送る（keepalive で、ページが無くなっても届くようにする）。
 * 返事は待たない。編集中の印を消すのに使う。
 * 2026-12-04 古屋さん依頼（抜け漏れ調査 3-1「編集中の印が、タブを閉じたときに消えない」）
 */
export function apiSendOnUnload(method: 'POST' | 'DELETE', path: string, body: unknown = {}): void {
  try {
    void fetch(`/api${path}`, {
      method,
      credentials: 'same-origin',
      keepalive: true,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': xsrfToken(),
      },
      body: JSON.stringify(body),
    }).catch(() => undefined)
  } catch {
    // 送れなくても、印は期限で消える
  }
}
