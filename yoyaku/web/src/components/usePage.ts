// 画面ごとの「題名・body の id・個別の stylesheet」を、現行のテンプレートの <head> と同じにする。
// 現行は画面ごとに別の HTML で、個別の css（login_rwd.css など）を読んでいた。
// ここでは画面を開いたときに <link> を足し、閉じたら外す（読み終わるまでは画面を隠し、崩れた見た目を出さない）。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { useEffect, useState } from 'react'
import { url } from '../base'

/**
 * base：共通の css。'rwd'＝いまの作り（common_rwd.css）、'old'＝古い作り（style.css。TP0001・error_wm）
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」：common_rwd.css を index.html から外し、画面ごとに読む
 */
/**
 * fullTitle：題名をそのまま使う（Web管理の画面は「Web予約管理システム｜予約一覧」などで、前に何も付かない）
 * css の「/」で始まるものは、そのまま読む（Web管理の /shared/css/validationEngine.jquery.css など）
 * 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
 */
export function usePage(opt: { title?: string; fullTitle?: string; css?: string[]; bodyId?: string; base?: 'rwd' | 'old' }): boolean {
  const base = opt.base === 'old' ? 'style.css' : 'common_rwd.css'
  const key = [base, ...(opt.css ?? [])].join(',')
  const [ready, setReady] = useState(key === '')

  useEffect(() => {
    document.title = opt.fullTitle ?? (opt.title ? `Web予約申込受付システム | ${opt.title}` : 'Web予約申込受付システム')
  }, [opt.title, opt.fullTitle])

  useEffect(() => {
    if (opt.bodyId) document.body.id = opt.bodyId
    return () => {
      if (opt.bodyId) document.body.removeAttribute('id')
    }
  }, [opt.bodyId])

  useEffect(() => {
    const files = key === '' ? [] : key.split(',')
    if (files.length === 0) {
      setReady(true)
      return
    }
    setReady(false)
    let left = files.length
    const done = () => {
      left -= 1
      if (left <= 0) setReady(true)
    }
    const links = files.map((f) => {
      const l = document.createElement('link')
      l.rel = 'stylesheet'
      l.type = 'text/css'
      // 2026-12-09 置き場所（NASB は /yoyaku/）の先頭を付ける（base.ts）
      l.href = url(f.startsWith('/') ? f : `/css/${f}`)
      l.dataset.page = '1'
      l.onload = done
      l.onerror = done
      document.head.appendChild(l)
      return l
    })
    return () => links.forEach((l) => l.remove())
  }, [key])

  return ready
}
