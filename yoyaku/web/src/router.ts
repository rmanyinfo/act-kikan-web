// 画面の切り替え（URL は現行と同じ /login/・/admin/・/menu/・/reminder/・/change_password/ …）
// 画面の数が少ないので、ライブラリを使わずに history API だけで切り替える。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { useEffect, useState } from 'react'
import { appPath, url } from './base'

// 2026-12-09 置き場所（NASB は /yoyaku/）に合わせる：画面の中の住所は今までどおり /login/ の形。ブラウザに出す住所だけ先頭を付ける（base.ts）
export { url } from './base'

const EVENT = 'webyoyaku:navigate'

export function navigate(to: string, replace = false): void {
  if (replace) window.history.replaceState(null, '', url(to))
  else window.history.pushState(null, '', url(to))
  window.dispatchEvent(new Event(EVENT))
  window.scrollTo(0, 0)
}

/** いまの場所（パスと ? 以降）。戻る・進む・navigate で変わる */
export function useLocation(): { path: string; query: URLSearchParams } {
  const [loc, setLoc] = useState(() => ({ path: appPath(window.location.pathname), search: window.location.search }))
  useEffect(() => {
    const on = () => setLoc({ path: appPath(window.location.pathname), search: window.location.search })
    window.addEventListener('popstate', on)
    window.addEventListener(EVENT, on)
    return () => {
      window.removeEventListener('popstate', on)
      window.removeEventListener(EVENT, on)
    }
  }, [])
  return { path: loc.path, query: new URLSearchParams(loc.search) }
}

/** 画面の中のリンク（ページを読み直さずに切り替える。新しい窓のリンクは普通の a のまま） */
export function linkProps(to: string): { href: string; onClick: (e: React.MouseEvent) => void } {
  return {
    href: url(to),
    onClick: (e) => {
      if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return
      e.preventDefault()
      navigate(to)
    },
  }
}
