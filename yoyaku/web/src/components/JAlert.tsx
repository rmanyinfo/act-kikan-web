// 現行の jquery.alerts.js（jAlert・jConfirm）と同じ見た目のメッセージ
//   ・見た目は現行の shared/css/jquery.alerts.css をそのまま使う（#popup_container・#popup_title・#popup_content …）
//   ・画面の真ん中より 75px 上（verticalOffset: -75）、後ろに白い膜（opacity .01）を敷いて下を押せなくする
//   ・ボタンは「 OK 」「 Cancel 」（現行の okButton・cancelButton）。Enter で OK、Esc で OK（alert）／Cancel（confirm）
//   ・題名の帯をつかんで動かせる（現行の draggable）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { createContext, useCallback, useContext, useEffect, useLayoutEffect, useRef, useState, type ReactNode } from 'react'

type Kind = 'alert' | 'confirm'
interface Item {
  kind: Kind
  title: string
  message: string
  resolve: (ok: boolean) => void
}

interface Api {
  jAlert: (message: string, title?: string) => Promise<void>
  jConfirm: (message: string, title?: string) => Promise<boolean>
}

const Ctx = createContext<Api | null>(null)

export function useJAlert(): Api {
  const v = useContext(Ctx)
  if (!v) throw new Error('JAlertProvider がありません')
  return v
}

const NBSP = ' '

export function JAlertProvider({ children }: { children: ReactNode }) {
  const [queue, setQueue] = useState<Item[]>([])

  const push = useCallback((kind: Kind, message: string, title = '') =>
    new Promise<boolean>((resolve) => setQueue((q) => [...q, { kind, title, message, resolve }])), [])

  const api: Api = {
    jAlert: async (m, t) => {
      await push('alert', m, t)
    },
    jConfirm: (m, t) => push('confirm', m, t),
  }

  const close = (ok: boolean) => {
    setQueue((q) => {
      q[0]?.resolve(ok)
      return q.slice(1)
    })
  }

  return (
    <Ctx.Provider value={api}>
      {children}
      {queue[0] && <Popup key={queue.length} item={queue[0]} onClose={close} />}
    </Ctx.Provider>
  )
}

function Popup({ item, onClose }: { item: Item; onClose: (ok: boolean) => void }) {
  const box = useRef<HTMLDivElement>(null)
  const ok = useRef<HTMLInputElement>(null)
  const [pos, setPos] = useState<{ top: number; left: number; w: number } | null>(null)

  // 現行の _reposition：真ん中から上へ 75px。幅は一度描いた幅で固める
  useLayoutEffect(() => {
    const el = box.current
    if (!el) return
    const w = el.offsetWidth
    const top = Math.max(0, window.innerHeight / 2 - el.offsetHeight / 2 - 75)
    const left = Math.max(0, window.innerWidth / 2 - w / 2)
    setPos({ top, left, w })
  }, [])

  useEffect(() => {
    ok.current?.focus()
  }, [pos === null])

  const onKey = (e: React.KeyboardEvent) => {
    if (e.key === 'Enter') {
      e.preventDefault()
      onClose(true)
    } else if (e.key === 'Escape') {
      e.preventDefault()
      onClose(item.kind === 'alert')
    }
  }

  // 題名の帯をつかんで動かす
  const drag = (e: React.MouseEvent) => {
    if (!pos) return
    const sx = e.clientX
    const sy = e.clientY
    const p0 = pos
    const move = (ev: MouseEvent) => setPos({ ...p0, top: p0.top + ev.clientY - sy, left: p0.left + ev.clientX - sx })
    const up = () => {
      window.removeEventListener('mousemove', move)
      window.removeEventListener('mouseup', up)
    }
    window.addEventListener('mousemove', move)
    window.addEventListener('mouseup', up)
    e.preventDefault()
  }

  const lines = item.message.split('\n')

  return (
    <>
      <div
        id="popup_overlay"
        style={{
          position: 'absolute', zIndex: 99998, top: 0, left: 0, width: '100%',
          height: Math.max(document.documentElement.scrollHeight, window.innerHeight), background: '#FFF', opacity: 0.01,
        }}
      />
      <div
        id="popup_container"
        ref={box}
        role="dialog"
        aria-modal="true"
        aria-label={item.title}
        style={{
          position: 'fixed', zIndex: 99999, padding: 0, margin: 0,
          top: pos?.top ?? 0, left: pos?.left ?? 0,
          visibility: pos ? 'visible' : 'hidden',
          ...(pos ? { minWidth: pos.w, maxWidth: pos.w } : {}),
        }}
      >
        <h1 id="popup_title" onMouseDown={drag} style={{ cursor: 'move' }}>{item.title}</h1>
        <div id="popup_content" className={item.kind}>
          <div id="popup_message">
            {lines.map((l, i) => (
              <span key={i}>{i > 0 && <br />}{l}</span>
            ))}
          </div>
          <div id="popup_panel">
            <input type="button" id="popup_ok" ref={ok} value={`${NBSP}OK${NBSP}`} onClick={() => onClose(true)} onKeyDown={onKey} />
            {item.kind === 'confirm' && (
              <>
                {' '}
                <input type="button" id="popup_cancel" value={`${NBSP}Cancel${NBSP}`} onClick={() => onClose(false)} onKeyDown={onKey} />
              </>
            )}
          </div>
        </div>
      </div>
    </>
  )
}
