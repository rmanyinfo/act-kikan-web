// No.135 MN0002_select 処理選択（申込 1 件を見て、キャン中停止・キャンセル配信・確定配信を選ぶ）
// 現行：shared/modules/actions/MN0002/select.php、MN0002_select.tpl、manage/js/manage.js（stop-cancel-btn）、MN0003/stopcan.php
//   ・「キャン中停止」はキャン手続中・キャン停止中のときだけ押せる（ほかは薄く押せない）。押すと 2 回確かめる：
//       「キャンセル処理を停止し、ステータスを元に戻しますか？」→「お客さまにキャンセル停止完了のお知らせメールを送信しますか？」
//       （2 つ目で Cancel ならメールを送らずに戻す）。終わったらこの画面を読み直す
//   ・「キャンセル配信」「確定配信」は配信の画面（MN0003）へ。「戻る」は予約一覧へ（現行は検索の条件を持ち回さないので、条件なしの一覧）
//   ・現行の tpl は「キャン中停止」の input の後ろに「}-->」の書き間違いがあるが、タグの中の属性になるので画面には何も出ない
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useCallback, useEffect, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../../api'
import { useErrorPage } from '../../components/ErrorPage'
import { useJAlert } from '../../components/JAlert'
import { usePage } from '../../components/usePage'
import { navigate } from '../../router'
import { MnFrame, MnTable, toLogin } from './No133Kanri'
import type { MnKey, MnRow } from './No133Types'

interface SelectRes {
  rows: MnRow[]
  kokkj: string
  status: string
  tkn: string
}

export default function Mn0002Select({ k }: { k: MnKey }) {
  const ready = usePage({
    fullTitle: 'Web予約申込受付システム｜お問合せ',
    base: 'old',
    css: ['contact.css', 'manage.css', '/shared/css/validationEngine.jquery.css'],
  })
  const { jAlert, jConfirm } = useJAlert()
  const showErrorPage = useErrorPage()
  const [data, setData] = useState<SelectRes | null>(null)
  const q = `wentymd=${encodeURIComponent(k.wentymd)}&wenthms=${encodeURIComponent(k.wenthms)}&wno=${encodeURIComponent(k.wno)}`

  const fail = useCallback(async (e: unknown) => {
    if (e instanceof ApiError) {
      if (e.errorPage) return showErrorPage(e.errorPage)
      if (e.messages[0]?.message === 'ログインしてください。') return toLogin()
      if (e.messages.length) return jAlert(e.messages[0].message, e.messages[0].title)
    }
    window.alert('通信に失敗しました。')
  }, [jAlert, showErrorPage])

  const load = useCallback(async () => {
    try {
      setData(await apiGet<SelectRes>(`/no135/select?${q}`))
    } catch (e) {
      await fail(e)
    }
  }, [q, fail])

  useEffect(() => {
    void load()
  }, [load])

  const canStop = data?.status === '2' || data?.status === '3'

  const stopCancel = async () => {
    if (!data) return
    if (!(await jConfirm('キャンセル処理を停止し、ステータスを元に戻しますか？', 'キャンセル停止確認'))) return
    const mail = await jConfirm('お客さまにキャンセル停止完了のお知らせメールを送信しますか？', 'キャンセル停止メール送信確認\n')
    try {
      await apiPost('/no136/stopcan', { ...k, tkn: data.tkn, no_mail: mail ? '' : '1' })
    } catch (e) {
      return fail(e)
    }
    // 現行：処理選択の画面へ戻す（読み直し）
    await load()
  }

  return (
    <MnFrame ready={ready && data !== null}>
      <h2 className="style2">処理選択</h2>
      <form name="fm1" onSubmit={(e) => e.preventDefault()}>
        <div className="btn-con">
          <dl>
            <dd><a href="#" onClick={(e) => { e.preventDefault(); navigate('/manage/?act=MN0002') }}>戻る</a></dd>
          </dl>
        </div>
        {(data?.rows ?? []).map((r) => (
          <div key={`${r.wentymd}-${r.wenthms}-${r.wno}`} style={{ display: 'contents' }}>
            <h2>{data?.kokkj} 様</h2>
            <MnTable rows={[r]} />
          </div>
        ))}
        <div className="btn-area">
          <input name="stop-cancel-btn" id="stop-cancel-btn" type="button" className="next-btn" value="キャン中停止"
            disabled={!canStop} style={canStop ? undefined : { opacity: 0.5 }} onClick={stopCancel} />
          {' '}&#12288;&#12288;
          <input name="cancel-btn" id="cancel-btn" type="button" className="next-btn" value="キャンセル配信"
            onClick={() => navigate(`/manage/?act=MN0003&${q}`)} />&#12288;&#12288;
          <input name="regist-btn" id="regist-btn" type="button" className="next-btn" value="確定配信"
            onClick={() => navigate(`/manage/?act=MN0003&${q}&regs=1`)} />
        </div>
      </form>
      <div className="space50px" />
    </MnFrame>
  )
}
