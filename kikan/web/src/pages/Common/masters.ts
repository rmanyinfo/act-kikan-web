// コード・施設・部屋マスタの読込（API：/api/common/*）
// 画面のコンボボックスなどで使う。読むだけ。
// 2026-12-01 古屋さん依頼（共通部品①：コード・施設・部屋マスタの読込）
import { apiGet } from '../../api'

/** コードマスタ（m_code）の1行。pass は返ってこない */
export interface CodeRow {
  cdsyu: string
  cd: string
  cdsynm: string | null
  nihong: string | null
  eisukn: string | null
  suuji: number | null
  rewymd: number | null
  entymd: number | null
}

/** 施設マスタ（m_shisetu）の1行（よく使う列だけ型を付ける） */
export interface ShisetuRow {
  sisecd: string
  sisenm: string | null
  [column: string]: unknown
}

/** 部屋マスタ（m_heya）の1行。heyanm_siyoub / timkbn_siyoub は使用日に合わせて切り替えた値 */
export interface HeyaRow {
  sisecd: string
  heyacd: string
  heyanm: string | null
  heyanm_siyoub: string | null
  timkbn: number | null
  timkbn_siyoub: number | null
  [column: string]: unknown
}

/** 'yyyy-mm-dd' や Date を、API に渡す yyyymmdd にする */
export function toYmd(d: Date | string): string {
  if (typeof d === 'string') return d.replace(/[-/]/g, '').substring(0, 8)
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}`
}

export async function fetchCodes(cdsyu: string): Promise<CodeRow[]> {
  return (await apiGet<{ rows: CodeRow[] }>(`/common/codes/${encodeURIComponent(cdsyu)}`)).rows
}

export async function fetchShisetu(): Promise<ShisetuRow[]> {
  return (await apiGet<{ rows: ShisetuRow[] }>('/common/shisetu')).rows
}

/**
 * 部屋マスタを読む
 * @param sisecd 施設コード（空なら全施設）
 * @param siyoub 使用日（部屋名・時間帯区分の切替に使う。省略したら今日）
 */
export async function fetchHeya(sisecd = '', siyoub?: Date | string): Promise<HeyaRow[]> {
  const q = new URLSearchParams()
  if (sisecd) q.set('sisecd', sisecd)
  if (siyoub) q.set('ymd', toYmd(siyoub))
  return (await apiGet<{ rows: HeyaRow[] }>(`/common/heya?${q.toString()}`)).rows
}
