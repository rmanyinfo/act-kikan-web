// No.83「備品セット内訳マスタメンテナンス」（現行 マスターメンテナンス/bihinKtMst の frmUchiwake。備品マスタの「セット編集」から）
//
// 現行のまま再現したもの：
//   ・セット内訳の一覧（選択・所有種別・大分類・中分類・名称・規格№・保管施設・保管部屋・個数）、最後の行「＊」、構成備品数
//   ・「選 択」→ 下の欄に出す（行更新・行削除）。「＊」→ 下の欄を空にする（行追加）。「復 元」→ 削除した行を戻す
//   ・行更新・行追加・行削除は画面の中だけ。「登録/更新」でまとめて書く。「内訳全削除」は今ある行をすべて削除して書く
//   ・大分類を選ぶと中分類の候補を、中分類を選ぶと名称の候補を絞る。保管施設を選ぶと保管部屋を読む
//   ・閉じるとき、書いていない変更があれば「セット備品が更新されています。更新せずに閉じてもよろしいですか？」
//   ・構成備品数は 行追加で行数、行削除で −1、復元で ＋1（現行どおり）
// 現行と違うところ（確認事項 13）：「復 元」した行は削除の印を外し、状態はそのまま（現行は状態を 0 にして削除の印が残り、書くと削除されていた）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import type { Code } from './No083BunruiDialog'

const TITLE = '備品セット内訳マスタメンテナンス'
const SELECT = '選 択'
const RESTORE = '復 元'

export type SetKey = { setsyu: number; setdai: string; setchu: string; setsyo: string; setkik: number; setsis: string; sethey: string }
type URow = {
  sel: string
  syosyb: string
  daibun: string
  chubun: string
  syobun: string
  kikacd: string
  hsiscd: string
  hheycd: string
  kosu: string
  redno: string
  entymd: string
  rewymd: string
  status: number
  del: number
}
type Edit = { syosyb: string; daibun: string; chubun: string; syobun: string; kikacd: string; hsiscd: string; hheycd: string; kosu: string; entymd: string; rewymd: string }

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
// 現行 OtoDS：yyyyMMdd → yyyy/MM/dd（0 は 2199/12/31）
const otoDS = (v: unknown) => {
  const n = parseInt(String(v ?? '').replace(/,/g, ''), 10) || 0
  const t = String(n > 0 ? n : 21991231).padStart(8, '0')
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}
const otoI = (v: string) => parseInt(v.replace(/[/,]/g, ''), 10) || 0
const blankEdit = (): Edit => ({ syosyb: '', daibun: '', chubun: '', syobun: '', kikacd: '', hsiscd: '', hheycd: '', kosu: '', entymd: today(), rewymd: today() })

interface Props {
  show: boolean
  setKey: SetKey
  names: { bihinnm: string; kikanm: string; hsisnm: string; hheynm: string }
  codes: { syosyb: Code[]; daibun: Code[]; daichu: Code[]; bihsyb: Code[]; shisetu: { cd: string; nm: string }[] }
  onClose: () => void
}

export default function No083UchiwakeDialog({ show, setKey, names, codes, onClose }: Props) {
  const [rows, setRows] = useState<URow[]>([])
  const [count, setCount] = useState('0')
  const [seleRow, setSeleRow] = useState(-1)
  const [ed, setEd] = useState<Edit>(blankEdit())
  const [editEnabled, setEditEnabled] = useState(false)
  const [chuList, setChuList] = useState<Code[]>(codes.daichu)
  const [syoList, setSyoList] = useState<Code[]>(codes.bihsyb)
  const [heyaList, setHeyaList] = useState<{ cd: string; nm: string }[]>([])
  const [btn, setBtn] = useState({ rowUpd: false, rowAdd: false, rowDel: false, update: false, delete: false })
  const [confirm, setConfirm] = useState<{ title: string; message: string; run: (yes: boolean) => void } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const nm = (list: { cd: string; nm: string }[], cd: string) => list.find((x) => x.cd === cd)?.nm ?? ''
  const label = (list: { cd: string; nm: string }[], cd: string) => (cd === '' ? '' : `${cd} ${nm(list, cd)}`)

  const load = async () => {
    try {
      const q = new URLSearchParams(Object.entries(setKey).map(([k, v]) => [k, String(v)])).toString()
      const r = await apiGet<{ rows: Record<string, unknown>[] }>(`/master/no083/uchiwake?${q}`)
      const list: URow[] = r.rows.map((x) => {
        const s = (k: string) => String(x[k] ?? '')
        const dai = s('daibun')
        const chu = dai + s('chubun')
        const syo = chu + s('syobun')
        return {
          sel: SELECT,
          syosyb: `${s('syosyb')} ${nm(codes.syosyb, s('syosyb'))}`,
          daibun: `${dai} ${nm(codes.daibun, dai)}`,
          chubun: `${chu} ${nm(codes.daichu, chu)}`,
          syobun: `${syo} ${nm(codes.bihsyb, syo)}`,
          kikacd: s('kikacd'),
          hsiscd: `${s('hsiscd')} ${nm(codes.shisetu, s('hsiscd'))}`,
          hheycd: `${s('hheycd')} ${s('heyanm')}`,
          kosu: s('kosu'),
          redno: s('redno'),
          entymd: otoDS(x.entymd),
          rewymd: otoDS(x.rewymd),
          status: 0,
          del: 0,
        }
      })
      setRows(list)
      setCount(String(list.length))
      setBtn((b) => ({ ...b, delete: b.delete || list.length > 0 }))
    } catch (e) {
      setRows([])
      fail(e)
    }
  }

  useEffect(() => {
    if (!show) return
    setSeleRow(-1)
    setEd(blankEdit())
    setEditEnabled(false)
    setChuList(codes.daichu)
    setSyoList(codes.bihsyb)
    setHeyaList([])
    setBtn({ rowUpd: false, rowAdd: false, rowDel: false, update: false, delete: false })
    void load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [show])

  const loadHeya = async (sisecd: string) => {
    if (sisecd === '') return setHeyaList([])
    try {
      const r = await apiGet<{ rows: { cd: string; nm: string }[] }>(`/master/no083/heya?sisecd=${encodeURIComponent(sisecd)}`)
      setHeyaList(r.rows)
    } catch (e) {
      fail(e)
    }
  }

  // 現行 updateCheck
  const updateCheck = (list = rows) =>
    list.some((r) => (r.status > 0 && r.del === 0) || (r.status === 2 && r.del === 1) || (r.status === 1 && r.del === 0) || (r.status === 0 && r.del === 1))

  // 現行 editContensSet
  const editAdd = () => {
    setEd(blankEdit())
    setHeyaList([])
    setEditEnabled(true)
  }
  const editRow = async (r: URow) => {
    const dai = r.daibun.substring(0, 2)
    const chu = r.chubun.substring(0, 4)
    const chus = codes.daichu.filter((x) => x.cd.startsWith(dai))
    const syos = codes.bihsyb.filter((x) => x.cd.startsWith(chu))
    setChuList(chus)
    setSyoList(syos)
    const sise = r.hsiscd.substring(0, 2)
    await loadHeya(sise)
    const d = (s: string) => {
      const t = String(otoI(s)).padStart(8, '0')
      return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
    }
    setEd({
      syosyb: r.syosyb.substring(0, 1),
      daibun: dai,
      chubun: chus.some((x) => x.cd === chu) ? chu : '',
      syobun: r.syobun.substring(0, 6),
      kikacd: r.kikacd,
      hsiscd: sise,
      hheycd: r.hheycd.substring(0, 4),
      kosu: r.kosu,
      entymd: d(r.entymd),
      rewymd: d(r.rewymd),
    })
    setEditEnabled(true)
  }

  const clickRow = (i: number) => {
    setSeleRow(i)
    const r = rows[i]
    if (!r) {
      editAdd()
      setBtn((b) => ({ ...b, rowUpd: false, rowAdd: true, rowDel: false }))
      return
    }
    if (r.sel === SELECT) {
      void editRow(r)
      setBtn((b) => ({ ...b, rowUpd: true, rowAdd: false, rowDel: true }))
      return
    }
    // 復元
    editAdd()
    setBtn((b) => ({ ...b, rowUpd: false, rowAdd: false, rowDel: false }))
    setConfirm({
      title: '復元',
      message: '選択行の削除データを復元します。\n\nよろしいですか？',
      run: (yes) => {
        if (!yes) return
        const next = rows.map((x, j) => (j === i ? { ...x, sel: SELECT, del: 0 } : x))
        setRows(next)
        setCount((c) => String(otoI(c) + 1))
        setBtn((b) => ({ ...b, rowUpd: true, rowAdd: false, rowDel: true, update: updateCheck(next) }))
      },
    })
  }

  // 下の欄の表示（現行のコンボの文字）
  const texts = () => ({
    syosyb: label(codes.syosyb, ed.syosyb),
    daibun: label(codes.daibun, ed.daibun),
    chubun: label(chuList, ed.chubun),
    syobun: label(syoList, ed.syobun),
    hsiscd: label(codes.shisetu, ed.hsiscd),
    hheycd: label(heyaList, ed.hheycd),
  })
  const slash = (s: string) => s.replace(/-/g, '/')

  const rowUpdate = () =>
    setConfirm({
      title: '更新',
      message: '選択行を更新します。\n\nよろしいですか？',
      run: (yes) => {
        if (!yes || seleRow < 0) return
        const t = texts()
        setRows(rows.map((x, j) => (j === seleRow ? { ...x, ...t, kikacd: ed.kikacd, kosu: ed.kosu, entymd: slash(ed.entymd), rewymd: slash(ed.rewymd), status: x.status === 0 ? 2 : x.status } : x)))
        setBtn((b) => ({ ...b, update: true }))
      },
    })

  const rowAdd = () =>
    setConfirm({
      title: '追加',
      message: '入力した内容を追加します。\n\nよろしいですか？',
      run: (yes) => {
        if (!yes) return
        const t = texts()
        const checks: [string, string][] = [
          [t.syosyb, '所有種別を選択して下さい。'], [t.daibun, '大分類を選択して下さい。'], [t.chubun, '中分類を選択して下さい。'], [t.syobun, '名称を選択して下さい。'],
          [ed.kikacd, '規格№を入力して下さい。'], [t.hsiscd, '保管施設を選択して下さい。'], [t.hheycd, '保管部屋を選択して下さい。'], [ed.kosu, '個数を入力して下さい。'],
        ]
        const ng = checks.find(([v]) => v.trim() === '')
        if (ng) return setMessages([{ title: '追加', message: ng[1] }])
        const redno = Math.max(0, ...rows.map((x) => otoI(x.redno))) + 1
        const next = [...rows, { sel: SELECT, ...t, kikacd: ed.kikacd, kosu: ed.kosu, redno: String(redno), entymd: slash(ed.entymd), rewymd: slash(ed.rewymd), status: 1, del: 0 }]
        setRows(next)
        setCount(String(next.length))
        setBtn((b) => ({ ...b, rowUpd: true, rowAdd: false, rowDel: true, update: true }))
      },
    })

  const rowDelete = () =>
    setConfirm({
      title: '削除',
      message: '選択行を削除します。\n\nよろしいですか？',
      run: (yes) => {
        if (!yes || seleRow < 0) return
        setRows(rows.map((x, j) => (j === seleRow ? { ...x, sel: RESTORE, del: 1 } : x)))
        setCount((c) => String(otoI(c) - 1))
        editAdd()
        setBtn((b) => ({ ...b, rowUpd: false, rowAdd: false, rowDel: false, update: true }))
      },
    })

  const write = async (list: URow[], mode: 'update' | 'deleteAll') => {
    try {
      const r = await apiSend<{ messages: Message[]; ok: boolean }>('POST', '/master/no083/uchiwake', { set: setKey, mode, rows: list })
      if (r.ok) await load()
      setMessages(r.messages)
    } catch (e) {
      fail(e)
    }
  }

  const update = () =>
    setConfirm({ title: '登録/更新', message: 'セット備品の登録/更新を行います。\n\nよろしいですか？', run: (yes) => yes && void write(rows, 'update') })

  const deleteAll = () =>
    setConfirm({
      title: '削除',
      message: 'セット備品の削除を行います。\n\nよろしいですか？',
      run: (yes) => {
        if (!yes) return
        let cnt = 0
        const next = rows.map((x) => {
          if ((x.status === 0 || x.status === 2) && (x.sel === SELECT || x.sel === RESTORE)) {
            cnt++
            return { ...x, del: 1 }
          }
          return x
        })
        setRows(next)
        if (cnt > 0) void write(next, 'deleteAll')
      },
    })

  const close = () => {
    if (!updateCheck()) return onClose()
    setConfirm({ title: '閉じる', message: 'セット備品が更新されています。\n\n更新せずに閉じてもよろしいですか？', run: (yes) => yes && onClose() })
  }

  const sel = (k: keyof Edit, list: { cd: string; nm: string }[], aria: string, on?: (v: string) => void, width = 200) => (
    <select
      className="win-input"
      style={{ width, height: 24 }}
      value={ed[k]}
      disabled={!editEnabled}
      aria-label={aria}
      onChange={(e) => {
        setEd({ ...ed, [k]: e.target.value })
        on?.(e.target.value)
      }}
    >
      <option value="" />
      {list.map((x) => (
        <option key={x.cd} value={x.cd}>
          {x.cd} {x.nm}
        </option>
      ))}
    </select>
  )

  return (
    <Modal show={show} onHide={close} centered backdrop="static" size="xl">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          {TITLE}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body style={{ background: 'tan', fontSize: 13 }}>
        <div className="fw-bold mb-2" style={{ color: 'orangered' }}>
          セット備品編集
        </div>
        <div className="d-flex flex-wrap gap-3 mb-2">
          {(
            [
              ['セット備品名：', names.bihinnm],
              ['規格名：', names.kikanm],
              ['保管施設：', names.hsisnm],
              ['保管部屋：', names.hheynm],
            ] as const
          ).map(([l, v]) => (
            <span key={l} className="d-inline-flex align-items-center gap-1">
              {l}
              <input className="win-input" style={{ width: 200 }} value={v} readOnly />
            </span>
          ))}
        </div>
        <div className="kanri-grid mb-2" style={{ height: 260, background: '#fff' }}>
          <table style={{ tableLayout: 'fixed' }}>
            <thead>
              <tr>
                <th style={{ width: 50 }} />
                <th style={{ width: 110 }}>所有種別</th>
                <th style={{ width: 130 }}>大分類</th>
                <th style={{ width: 150 }}>中分類</th>
                <th style={{ width: 200 }}>名称</th>
                <th style={{ width: 60 }}>規格№</th>
                <th style={{ width: 120 }}>保管施設</th>
                <th style={{ width: 120 }}>保管部屋</th>
                <th style={{ width: 50 }}>個数</th>
              </tr>
            </thead>
            <tbody>
              {[...rows, null].map((r, i) => (
                <tr key={i} className={i === seleRow ? 'selected' : undefined} style={r?.del === 1 && r.sel === RESTORE ? { background: 'gray' } : undefined}>
                  <td>
                    <button type="button" className="win-btn-cell" onClick={() => clickRow(i)}>
                      {r ? r.sel : '＊'}
                    </button>
                  </td>
                  <td>{r?.syosyb}</td>
                  <td>{r?.daibun}</td>
                  <td>{r?.chubun}</td>
                  <td>{r?.syobun}</td>
                  <td>{r?.kikacd}</td>
                  <td>{r?.hsiscd}</td>
                  <td>{r?.hheycd}</td>
                  <td>{r?.kosu}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <fieldset className="border rounded px-2 pb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">セット内訳</legend>
          <div className="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span>構成備品数：</span>
            <input className="win-input text-end" style={{ width: 60 }} value={count} readOnly aria-label="構成備品数" />
          </div>
          <div className="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span>所有種別：</span>
            {sel('syosyb', codes.syosyb, '内訳所有種別', undefined, 140)}
            <span>大分類：</span>
            {sel('daibun', codes.daibun, '内訳大分類', (v) => {
              if (v !== '') setChuList(codes.daichu.filter((x) => x.cd.startsWith(v)))
              setEd((x) => ({ ...x, daibun: v, chubun: '' }))
            })}
            <span>中分類：</span>
            {sel('chubun', chuList, '内訳中分類', (v) => {
              if (v !== '') setSyoList(codes.bihsyb.filter((x) => x.cd.startsWith(v)))
              setEd((x) => ({ ...x, chubun: v, syobun: '' }))
            })}
            <span>名称：</span>
            {sel('syobun', syoList, '内訳名称', undefined, 260)}
          </div>
          <div className="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span>規格№：</span>
            <input className="win-input" style={{ width: 70 }} maxLength={5} value={ed.kikacd} readOnly={!editEnabled} aria-label="内訳規格№" onChange={(e) => setEd({ ...ed, kikacd: e.target.value })} />
            <span>保管施設：</span>
            {sel('hsiscd', codes.shisetu, '内訳保管施設', (v) => {
              setEd((x) => ({ ...x, hsiscd: v, hheycd: '' }))
              void loadHeya(v)
            })}
            <span>保管部屋：</span>
            {sel('hheycd', heyaList, '内訳保管部屋')}
            <span>個数：</span>
            <input className="win-input" style={{ width: 70 }} maxLength={5} value={ed.kosu} readOnly={!editEnabled} aria-label="内訳個数" onChange={(e) => setEd({ ...ed, kosu: e.target.value })} />
          </div>
          <div className="d-flex flex-wrap align-items-center gap-2">
            <span>登録年月日</span>
            <input type="date" className="win-input" style={{ width: 150 }} value={ed.entymd} disabled={!editEnabled} onChange={(e) => e.target.value && setEd({ ...ed, entymd: e.target.value })} />
            <span>最終更新日</span>
            <input type="date" className="win-input" style={{ width: 150 }} value={ed.rewymd} disabled={!editEnabled} onChange={(e) => e.target.value && setEd({ ...ed, rewymd: e.target.value })} />
            <span className="ms-auto" />
            <Button size="sm" variant="light" className="border" disabled={!btn.rowUpd} onClick={rowUpdate}>
              行更新
            </Button>
            <Button size="sm" variant="light" className="border" disabled={!btn.rowAdd} onClick={rowAdd}>
              行追加
            </Button>
            <Button size="sm" variant="light" className="border" disabled={!btn.rowDel} onClick={rowDelete}>
              行削除
            </Button>
          </div>
        </fieldset>
      </Modal.Body>
      <Modal.Footer className="py-1">
        <Button size="sm" variant="light" className="border" disabled={!btn.delete} onClick={deleteAll}>
          内訳全削除
        </Button>
        <Button size="sm" variant="light" className="border" disabled={!btn.update} onClick={update}>
          登録/更新
        </Button>
        <Button size="sm" variant="light" className="border px-3" onClick={close}>
          閉じる
        </Button>
      </Modal.Footer>
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (run) run(yes)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </Modal>
  )
}
