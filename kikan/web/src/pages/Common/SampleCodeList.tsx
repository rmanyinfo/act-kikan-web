// 共通部品②の動作確認用サンプル：コード一覧 → 帳票選択 → 出力
// 現行の管理帳票（FormKanri）と同じ並びのボタン（印刷・Excel書出・PDF書出・CSV書出・終了）と、
// 個別帳票で使う「出力様式選択」（FormOutputSelect）の両方を試せるようにしている。
// 開き方：ログインしたあと、アドレスの最後に #/sample/codes を付ける（メニューには出さない）。
// コードマスタの pass 列は API が返さないので、ここにも出ない。
// 2026-12-01 古屋さん依頼「共通部品②」
import { useCallback, useEffect, useRef, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, type LoginUser, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile, openPrintPreview } from '../../lib/download'
import KanriList, { type KanriColumn, type KanriRow } from './KanriList'
import { fetchCodes } from '../../lib/masters'
import OutputSelectDialog, { type OutputMode } from './OutputSelectDialog'
import { useEnterNext } from '../../lib/useEnterNext'

const COLUMNS: KanriColumn[] = [
  { key: 'cd', caption: 'コード', width: 80 },
  { key: 'nihong', caption: '名称', width: 260 },
  { key: 'eisukn', caption: '英数名', width: 140 },
  { key: 'suuji', caption: '数値', width: 80, align: 'right' },
  { key: 'rewymd', caption: '更新日', width: 90, align: 'right' },
  { key: 'entymd', caption: '登録日', width: 90, align: 'right' },
]

const OUTPUT_API = '/common/sample/codes/output'

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function SampleCodeList({ user, onClose }: Props) {
  const [cdsyu, setCdsyu] = useState('MOKUCD')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [messages, setMessages] = useState<Message[]>([])
  const [showSelect, setShowSelect] = useState(false)
  const viewRef = useRef<KanriRow[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: 'エラー', message: String(e) }])

  const load = useCallback(async (syu: string) => {
    try {
      setRows((await fetchCodes(syu)) as unknown as KanriRow[])
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    void load(cdsyu)
  }, []) // eslint-disable-line react-hooks/exhaustive-deps

  const onViewChange = useCallback((v: KanriRow[]) => {
    viewRef.current = v
  }, [])

  const output = async (mode: OutputMode) => {
    // 現行：データがなければ「該当データがありません」（サーバー側でも同じ判定をする）
    const keys = viewRef.current.map((r) => String(r.cd))
    if (keys.length === 0) {
      setMessages([{ title: '', message: '該当データがありません' }])
      return
    }
    try {
      if (mode === 'excel') await downloadFile(OUTPUT_API, { cdsyu, format: 'xlsx', keys }, 'コード一覧.xlsx')
      else if (mode === 'csv') await downloadFile(OUTPUT_API, { cdsyu, format: 'csv', keys, withHeader: false }, 'コード一覧.csv')
      else if (mode === 'print' || mode === 'preview') await openPrintPreview(OUTPUT_API, { cdsyu, format: 'html', keys }, mode === 'print')
      else if (mode === 'pdf') {
        // PDF はブラウザの印刷で「PDFに保存」を選んでもらう（印刷用の画面を開いて、印刷ダイアログを出す）
        // 2026-12-01 古屋さん決定「PDFは当面ブラウザ印刷、必要ならライブラリ」
        await openPrintPreview(OUTPUT_API, { cdsyu, format: 'html', keys }, true)
        setMessages([{ title: 'PDF書出', message: '印刷の画面で、印刷先（送信先）に「PDFに保存」を選んでください。' }])
      }
    } catch (e) {
      fail(e)
    }
  }

  return (
    <div className="p-3" ref={formRef}>
      <div className="d-flex align-items-center gap-2 mb-2">
        <h5 className="mb-0 me-3">コード一覧（共通部品②のサンプル）</h5>
        <label htmlFor="cdsyu">コード種別</label>
        <input
          id="cdsyu"
          className="win-input"
          style={{ width: 90, height: 24 }}
          value={cdsyu}
          onChange={(e) => setCdsyu(e.target.value.toUpperCase())}
          maxLength={6}
        />
        <Button size="sm" variant="light" className="border" onClick={() => void load(cdsyu)}>
          再表示
        </Button>
        <span className="flex-grow-1" />
        <Button size="sm" variant="light" className="border" onClick={onClose}>
          終了
        </Button>
      </div>

      <KanriList
        columns={COLUMNS}
        rows={rows}
        rowKey={(r) => String(r.cd)}
        storageKey="SampleCodeList"
        onViewChange={onViewChange}
        onOpen={(r) => setMessages([{ title: 'サンプル', message: `コード ${String(r.cd)} の詳細を開きます（サンプルなので画面はありません）。` }])}
        onMessage={(title, message) => setMessages([{ title, message }])}
        toolbar={
          <>
            <Button size="sm" variant="light" className="border" onClick={() => void output('print')}>
              印刷
            </Button>
            <Button size="sm" variant="light" className="border" onClick={() => void output('excel')}>
              Excel書出
            </Button>
            <Button size="sm" variant="light" className="border" onClick={() => void output('pdf')}>
              PDF書出
            </Button>
            <Button size="sm" variant="light" className="border" onClick={() => void output('csv')}>
              CSV書出
            </Button>
            <Button size="sm" variant="light" className="border" onClick={() => setShowSelect(true)}>
              出力様式選択…
            </Button>
          </>
        }
      />

      <div className="win-status mt-2 border">
        <span className="win-status-item">サンプル</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <OutputSelectDialog
        show={showSelect}
        csv
        preview
        onClose={(mode) => {
          setShowSelect(false)
          if (mode) void output(mode)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}
