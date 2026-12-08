// No.51 入金確定情報（現行 Act.Zuizi.NyukinKakuteiJoho の FormNyukinKakuteiJoho）
//   上：入金確定期間（確定処理日）、下：使用終了日。チェック出力は入金確定期間の日ごと（f_nyukin_ReadNikkei）
// 2026-12-04 古屋さん依頼「お金：No.51 入金確定情報」
import type { LoginUser } from '../../api'
import KakuteiJoho from './No051_052KakuteiJoho'

export default function No051NyukinKakuteiJoho({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  return (
    <KakuteiJoho
      user={user}
      onClose={onClose}
      title="入金確定情報"
      outTitle="入金確定情報"
      api="/kingaku/no051"
      program="Act.Zuizi.NyukinKakuteiJoho"
      label1="入金確定期間："
      label2="使用終了日："
      checkKind={1}
    />
  )
}
