// No.137 MN0004 配信完了
// 現行：shared/modules/actions/MN0004/default.php、MN0004.tpl
//   ・見出しは押したボタンの名前（確定配信・キャンセル配信）。表は配信した申込（「他の連番も更新」なら全部の連番）と、変えたあとのステータス
//   ・メールのチェックがあれば「↓　以下の内容で…いたしました。」と、チェックしたアドレス・タイトル・問合せ内容。無ければ「メールは送信されていません。」
//   ・「戻る」は予約一覧へ（条件なし）
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { usePage } from '../../components/usePage'
import { navigate } from '../../router'
import { MnFrame, MnTable } from './No133Kanri'
import type { MnResult } from './No133Types'

export default function Mn0004({ r }: { r: MnResult }) {
  const ready = usePage({
    fullTitle: 'Web予約申込受付システム｜お問合せ',
    base: 'old',
    css: ['contact.css', 'manage.css', '/shared/css/validationEngine.jquery.css'],
  })
  return (
    <MnFrame ready={ready}>
      <h2 className="style2">{r.btn}</h2>
      <form name="fm1" onSubmit={(e) => e.preventDefault()}>
        <div className="btn-con">
          <dl>
            <dd><a href="#" onClick={(e) => { e.preventDefault(); navigate('/manage/?act=MN0002') }}>戻る</a></dd>
          </dl>
        </div>
        <h2>{r.kokkj} 様</h2>
        <MnTable rows={r.rows} />
        {r.isemail.length > 0 ? (
          <>
            <p>↓　以下の内容で{r.btn}いたしました。</p>
            <table className="con-list">
              <tbody>
                {r.isemail.includes('1') && (
                  <tr><th>メールアドレス1</th><td>{r.email1.trim()}</td></tr>
                )}
                {r.isemail.includes('2') && (
                  <tr><th>メールアドレス2</th><td>{r.email2.trim()}</td></tr>
                )}
                <tr><th>タイトル</th><td>{r.title.trim()}</td></tr>
                <tr>
                  <th>問合せ内容</th>
                  {/* 現行 |hs|tr|nl2br：前後の空白を消し、改行を <br /> に */}
                  <td>{r.message.trim().split(/\r\n|\n|\r/).map((l, i) => <span key={i}>{i > 0 && <br />}{l}</span>)}</td>
                </tr>
              </tbody>
            </table>
          </>
        ) : (
          <p>メールは送信されていません。</p>
        )}
      </form>
      <div className="space50px" />
    </MnFrame>
  )
}
