"""Trích dữ liệu câu hỏi Part 5 và từ vựng từ bản clone HTML -> JSON để seed database.
Cách chạy: python3 -I scripts/extract_data.py <thư mục site của bản clone> <thư mục output>"""
import json, re, html, sys, os, glob

SITE, OUT = sys.argv[1], sys.argv[2]

def text_lines(s):
    t = re.sub(r'<script.*?</script>|<style.*?</style>', '', s, flags=re.S)
    t = re.sub(r'<[^>]+>', '\n', t)
    return [l for l in (x.strip() for x in html.unescape(t).split('\n')) if l]

def joined(lines):
    """Ghép các mảnh text bị tách bởi thẻ HTML thành câu."""
    out = ''
    for l in lines:
        if out and not out.endswith((' ', '(')) and not l.startswith((')', ',', '.', ';', ':')):
            out += ' '
        out += l
    return re.sub(r'\s+', ' ', out).replace('( ', '(').replace(' )', ')').strip()

def section(lines, start, ends):
    try: i = lines.index(start)
    except ValueError: return None
    j = i + 1
    while j < len(lines) and lines[j] not in ends: j += 1
    return joined(lines[i + 1:j]) or None

# ---------- Part 5 ----------
MARKERS = ['Dịch nghĩa:', 'Phân tích ngữ pháp:', 'Mẹo giải nhanh:', 'Từ vựng ăn điểm:', 'Ôn lý thuyết dạng câu này:',
           'Làm thêm 5 câu Part 5 hôm nay, xem lời giải tiếng Việt ngay sau mỗi câu. Không cần đăng nhập.', 'Câu cùng dạng']
questions = []
for f in sorted(glob.glob(os.path.join(SITE, 'q', '*.html'))):
    s = open(f, encoding='utf8').read()
    ld = re.search(r'"@type":"Question".*?"text":"(.*?)","acceptedAnswer":\{"@type":"Answer","text":"(.*?)"\},"suggestedAnswer":(\[.*?\])', s)
    if not ld: continue
    stem = json.loads('"' + ld.group(1) + '"')
    correct = json.loads('"' + ld.group(2) + '"')[1]
    choices = [json.loads('"' + c + '"') for c in re.findall(r'"text":"(.*?)"', ld.group(3))]
    choices = [{'label': c[1], 'text': c[4:].strip()} for c in choices]
    lines = text_lines(s)
    try: cat = lines[lines.index('TOEIC Part 5 ·') + 1]
    except ValueError: cat = None
    lvl = re.search(r'"educationalLevel":"TOEIC (\d+)\+"', s)
    questions.append({
        'code': os.path.basename(f)[:-5], 'part': 5, 'category': cat, 'stem': stem,
        'choices': choices, 'answer': correct, 'level': int(lvl.group(1)) if lvl else None,
        'translation': section(lines, 'Dịch nghĩa:', MARKERS),
        'explanation': section(lines, 'Phân tích ngữ pháp:', MARKERS),
        'tip': section(lines, 'Mẹo giải nhanh:', MARKERS),
        'vocabulary': section(lines, 'Từ vựng ăn điểm:', MARKERS),
    })

# ---------- Từ vựng theo chủ đề ----------
topics = []
for f in sorted(glob.glob(os.path.join(SITE, 'tu-vung-toeic', '*.html'))):
    s = open(f, encoding='utf8').read(); lines = text_lines(s)
    if 'Ví dụ ngữ cảnh TOEIC' not in lines: continue
    i = lines.index('Ví dụ ngữ cảnh TOEIC') + 1
    words = []
    while i + 5 < len(lines) and lines[i + 1].startswith('/') and re.fullmatch(r'\d+\+', lines[i + 4]):
        w, ipa, pos, mean, band, ex = lines[i:i + 6]
        words.append({'word': w, 'ipa': ipa, 'pos': pos, 'meaning': mean, 'band': int(band[:-1]), 'example': ex})
        i += 6
    if not words: continue
    name = re.search(r'"position":3,"name":"(.*?)"', s)
    en = lines[lines.index('Từ vựng TOEIC theo chủ đề ·') + 1] if 'Từ vựng TOEIC theo chủ đề ·' in lines else None
    topics.append({'slug': os.path.basename(f)[:-5], 'name': json.loads('"' + name.group(1) + '"') if name else None,
                   'name_en': en, 'words': words})

os.makedirs(OUT, exist_ok=True)
json.dump(questions, open(os.path.join(OUT, 'part5_questions.json'), 'w', encoding='utf8'), ensure_ascii=False, indent=1)
json.dump(topics, open(os.path.join(OUT, 'vocabulary.json'), 'w', encoding='utf8'), ensure_ascii=False, indent=1)
print(len(questions), 'questions;', len(topics), 'topics;', sum(len(t['words']) for t in topics), 'words')
