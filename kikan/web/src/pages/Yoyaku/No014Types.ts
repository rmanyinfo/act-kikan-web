// No.14 顧客登録で使う型と小さな関数（画面と、連絡者・違反の入力ダイアログで共通）
// 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」

/** 連絡者（f_tanto の1行。現行 mdtTanto） */
export interface Tanto {
  no: number
  renkj: string
  renkn: string
  rensyo: string
  rentel: string
  renfax: string
  renkei: string
  mail1: string
  mail2: string
  rewymd: number
  entymd: number
  delflg: string // '0' 表示 / '1' 非表示
  seikyujno: number
}

/** 違反（f_ihan の1行。現行 mdtIhan）。key は画面の中だけで使う */
export interface Ihan {
  key: number
  jikocd: string
  entymd: number
  biko: string
  entname: string
  updname: string
}

export interface Code {
  cd: string
  nihong: string | null
}

export const s = (v: unknown): string => (v === null || v === undefined ? '' : String(v))

/** 今日の yyyyMMdd（現行 Now.ToString("yyyyMMdd")） */
export const todayNum = (): number => {
  const d = new Date()
  return d.getFullYear() * 10000 + (d.getMonth() + 1) * 100 + d.getDate()
}

/** 20261201 → 2026/12/01（現行 ToString("yyyy/MM/dd")） */
export const ymdSlash = (v: unknown): string => {
  const t = String(Number(v ?? 0)).padStart(8, '0')
  return `${t.substring(0, 4)}/${t.substring(4, 6)}/${t.substring(6, 8)}`
}
