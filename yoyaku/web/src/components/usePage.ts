// 画面ごとの「題名・body の id・個別の stylesheet」を、現行のテンプレートの <head> と同じにする。
// 現行は画面ごとに別の HTML で、個別の css（login_rwd.css など）を読んでいた。
// ここでは画面を開いたときに <link> を足し、閉じたら外す（読み終わるまでは画面を隠し、崩れた見た目を出さない）。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { useEffect, useState } from 'react'

export function usePage(opt: { title: string; css?: string[]; bodyId?: string }): boolean {
  const key = (opt.css ?? []).join(',')
  const [ready, setReady] = useState(key === '')

  useEffect(() => {
    document.title = `Web予約申込受付システム | ${opt.title}`
  }, [opt.title])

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
      l.href = `/css/${f}`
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
