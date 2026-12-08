# 現行 RV0003_item_*.tpl（9 種）の「備品入力の表」を、画面で描くための JSON（木）にする
import json, re, sys
from html.parser import HTMLParser

SRC = 'E:/03_アクト/アクトWEBシステムPHP移行/htdocs_kanri/htdocs_responsive/shared/modules/Smarty/templates/'
KEYS = ['23_27', '24_25', '26', '31-35', '36_37', '38', '41_42_51_52', '43_44_45_51_61', '62']

def prep(s):
    s = re.sub(r'<!--\{\*.*?\*\}-->', '', s, flags=re.S)
    s = re.sub(r'<!--(?!\{).*?(?<!\})-->', '', s, flags=re.S)  # 普通の HTML コメント（中の Smarty のタグも一緒に消える）
    s = re.sub(r'\[<!--\{\$taiymd\}-->\]\[<!--\{\$cd\}-->\]\[<!--\{\$apn\}-->\]', '', s)
    s = re.sub(r'<!--\{if \$smarty\.post\.reg_(\w+)\[\$taiymd\]\[\$cd\]\[\$apn\]\}-->checked<!--\{/if\}-->', r'data-ck="\1"', s)
    s = re.sub(r'<!--\{if not \$smarty\.post\.reg_(\w+)\[\$taiymd\]\[\$cd\]\[\$apn\]\}-->style="display:\s*none;?"<!--\{/if\}-->', r'data-hide="\1"', s)
    s = re.sub(r'<!--\{if not \$smarty\.post\.reg_(\w+)\[\$taiymd\]\[\$cd\]\[\$apn\]\}-->disabled="disabled"<!--\{/if\}-->', r'data-dis="\1"', s)
    s = re.sub(r'<!--\{if not \$smarty\.post\.reg_(\w+)\[\$taiymd\]\[\$cd\]\[\$apn\]\s*(==|>=)\s*["\']?([^"\'}]*)["\']?\}-->style="display:\s*none;?"<!--\{/if\}-->',
               lambda m: f'data-hide2="{m.group(1)}{m.group(2)}{m.group(3)}"', s)
    s = re.sub(r'<!--\{foreach from=\$(tbl_\w+) item=foo\}-->.*?<!--\{/foreach\}-->', r'<option data-tbl="\1"></option>', s, flags=re.S)
    def sec(m):
        a, b, body = int(m.group(1)), int(m.group(2)), m.group(3)
        unit = re.search(r'\{\$smarty\.section\.foo\.index\}-->([^<]*)</option>', body).group(1)
        return f'<option data-range="{a}-{b - 1}" data-unit="{unit}"></option>'
    s = re.sub(r'<!--\{section name=foo start=(\d+) loop=(\d+)\}-->(.*?)<!--\{/section\}-->', sec, s, flags=re.S)
    s = re.sub(r'value="<!--\{\$smarty\.post\.reg_\w+\[\$taiymd\]\[\$cd\]\[\$apn\]\}-->"', 'value=""', s)
    s = re.sub(r'><!--\{\$smarty\.post\.reg_\w+\[\$taiymd\]\[\$cd\]\[\$apn\]\}--></textarea>', '></textarea>', s)
    return s

VOID = {'input', 'br', 'img'}

class P(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.root = {'tag': 'root', 'attrs': {}, 'children': []}
        self.stack = [self.root]
    def handle_starttag(self, tag, attrs):
        node = {'tag': tag, 'attrs': {k: (v if v is not None else '') for k, v in attrs}, 'children': []}
        self.stack[-1]['children'].append(node)
        if tag not in VOID:
            self.stack.append(node)
    def handle_startendtag(self, tag, attrs):
        node = {'tag': tag, 'attrs': {k: (v if v is not None else '') for k, v in attrs}, 'children': []}
        self.stack[-1]['children'].append(node)
    def handle_endtag(self, tag):
        if tag in VOID:
            return
        for i in range(len(self.stack) - 1, 0, -1):
            if self.stack[i]['tag'] == tag:
                del self.stack[i:]
                return
        print('unmatched end', tag, file=sys.stderr)
    def handle_data(self, d):
        t = re.sub(r'\s+', ' ', d)
        if t.strip() == '':
            if t and self.stack[-1]['children'] and isinstance(self.stack[-1]['children'][-1], dict):
                self.stack[-1]['children'].append(' ')
            return
        self.stack[-1]['children'].append(t)

def compact(n):
    """ JSON を短くする：[tag, attrs, ...children] / 文字列 """
    if isinstance(n, str):
        return n
    ch = [compact(c) for c in n['children']]
    # 前後の空白だけの文字列は落とす
    while ch and ch[0] == ' ':
        ch.pop(0)
    while ch and ch[-1] == ' ':
        ch.pop()
    a = {k: v for k, v in n['attrs'].items() if k not in ('id',) or n['tag'] != 'textarea'}
    return [n['tag'], a] + ch

out = {}
for k in KEYS:
    raw = open(SRC + f'RV0003_item_{k}.tpl', encoding='utf-8').read()
    m = re.search(r'<table class="detail-item">(.*?)</table>', raw, flags=re.S)
    body = prep(m.group(1))
    left = re.findall(r'<!--\{.*?\}-->', body)
    # 見出しの行（th）は画面で描くので除く
    body = re.sub(r'<tr>\s*<th>.*?</th>\s*</tr>', '', body, count=1, flags=re.S)
    left = re.findall(r'<!--\{.*?\}-->', body)
    if left:
        print(k, 'LEFT', left[:5], file=sys.stderr)
    p = P(); p.feed(body)
    rows = [compact(c) for c in p.root['children'] if isinstance(c, dict)]
    nm = re.search(r'<p class="txt_notice">(.*?)</p>', raw, flags=re.S)
    notice = [re.sub(r'\s+', ' ', x).strip() for x in re.split(r'<br\s*/?>', nm.group(1))] if nm else []
    notice = [x for x in notice if x]
    intro = re.search(r'<p class="txt_intro">(.*?)</p>', raw, flags=re.S).group(1)
    intro = [re.sub(r'\s+', ' ', x).strip() for x in re.split(r'<br\s*/?>', intro) if x.strip()]
    out[k] = {'rows': rows, 'notice': notice, 'intro': intro}
    names = set(re.findall(r'name="(\w+)"', body))
    print(k, len(rows), 'rows', sorted(names), file=sys.stderr)

json.dump(out, open(sys.argv[1], 'w', encoding='utf-8'), ensure_ascii=False, indent=None, separators=(',', ':'))
