"""Chuyển dữ liệu đề TOEICMaster (toeicmaster-all.json) sang định dạng test.json của app.

Đầu vào:
  - toeicmaster-all.json: file do download_data.js tạo ({"test12": {"1": [...], ..., "7": [...]}, ...})
  - thư mục media: chứa testN/<file> (audio giải nén từ các file .tar của download_audio.js, ảnh tự tải)
Đầu ra: <out>/tm-testN/{test.json, images/, audio/}, mỗi thư mục nhập bằng `php artisan toeic:import`.

Cách chạy (từ thư mục gốc repo):
  python3 scripts/toeicmaster/convert.py \
      backend/database/private-data/toeicmaster-raw/toeicmaster-all.json \
      backend/database/private-data/toeicmaster-raw \
      backend/database/private-data/toeicmaster \
      [--download-images] [--only test12,test13]

--download-images: tải ảnh còn thiếu từ trang (ảnh không cần đăng nhập), nghỉ 0.5 giây giữa mỗi file.
Dữ liệu này chỉ để học cá nhân: giữ trong private-data (đã gitignore), không commit, không chia sẻ.
"""
import argparse, html, json, os, re, shutil, subprocess, sys, time

BASE_URL = 'https://www.toeicmaster.com.vn'

# Nhãn trong phần giải thích HTML -> trường tương ứng của app. Nhãn khác gộp vào "explanation".
SECTION_FIELDS = {'Dịch nghĩa': 'translation', 'Mẹo giải nhanh': 'tip', 'Từ vựng ăn điểm': 'vocabulary'}


def html_to_text(s: str) -> str:
    """HTML đơn giản (p, br, b, i) -> chữ thuần, giữ xuống dòng."""
    s = re.sub(r'<br\s*/?>', '\n', s or '')
    s = re.sub(r'</p>\s*', '\n', s)
    s = re.sub(r'<[^>]+>', '', s)
    s = html.unescape(s)
    s = re.sub(r'[ \t]+\n', '\n', s)
    return re.sub(r'\n{3,}', '\n\n', s).strip()


def split_explanation(raw: str) -> dict:
    """Tách HTML giải thích thành translation / explanation / tip / vocabulary theo nhãn <b>Nhãn:</b> đầu mỗi đoạn."""
    out = {}
    rest = []
    for block in re.findall(r'<p>(.*?)</p>', raw or '', flags=re.S) or [raw or '']:
        m = re.match(r'\s*<b>([^<]{2,40}?):?\s*</b>:?\s*(.*)$', block, flags=re.S)
        label, body = (m.group(1).strip().rstrip(':'), m.group(2)) if m else (None, block)
        text = html_to_text(body)
        if not text:
            continue
        field = SECTION_FIELDS.get(label)
        if field:
            out[field] = (out[field] + '\n' + text) if field in out else text
        elif label in (None, 'Phân tích') or label.startswith('Đáp án đúng'):
            if label and label.startswith('Đáp án đúng'):
                continue  # app đã tự hiện "Đáp án đúng"
            rest.append(text)
        else:
            rest.append(f'{label}: {text}')
    if rest:
        out['explanation'] = '\n'.join(rest)
    return out


def transcript_text(raw: str) -> str:
    t = html_to_text(raw)
    return re.sub(r'^Transcript:\s*', '', t).strip()


def media(path: str, kind: str, test_key: str, media_dir: str, out_dir: str, missing: list) -> str:
    """Copy file media vào thư mục đề, trả về đường dẫn tương đối dùng trong test.json."""
    name = os.path.basename(path)
    src = os.path.join(media_dir, test_key, name)
    rel = f'{kind}/{name}'
    if os.path.isfile(src):
        os.makedirs(os.path.join(out_dir, kind), exist_ok=True)
        shutil.copyfile(src, os.path.join(out_dir, rel))
    else:
        missing.append(f'{test_key}/{name}')
    return rel


def choices(options: dict) -> dict | None:
    # Part 1, 2: options chỉ là "(A)", "(B)"... (đáp án nằm trong audio) -> để importer tự tạo
    if all(re.fullmatch(r'\([A-D]\)', (v or '').strip()) for v in options.values()):
        return None
    return {k: html_to_text(v) for k, v in options.items()}


def question(q: dict, stem_key: str = 'text') -> dict:
    r = {'answer': q['correctAnswer']}
    if q.get(stem_key):
        r['stem'] = html_to_text(q[stem_key])
    c = choices(q.get('options', {}))
    if c:
        r['choices'] = c
    cat = q.get('subCategory') or q.get('questionType')
    if cat:
        r['category'] = cat
    r.update(split_explanation(q.get('explanation', '')))
    hint = q.get('clueHint') or q.get('strategyHint')
    if hint and 'tip' not in r:
        r['tip'] = html_to_text(hint)
    return r


def passage_text(p: dict) -> str:
    content = p.get('content', '')
    text = html_to_text(content) if '<' in content else content.strip()
    head = [f'{k}: {p[v]}' for k, v in (('From', 'sender'), ('To', 'recipient'), ('Date', 'date'))
            if p.get(v) and p[v] not in text]
    title = (p.get('title') or '').strip()
    return '\n'.join(([title, ''] if title else []) + head + ([''] if head else []) + [text])


def convert_test(key: str, data: dict, media_dir: str, out_root: str, missing: list) -> str:
    num = int(re.sub(r'\D', '', key))
    slug = f'tm-test{num}'
    out_dir = os.path.join(out_root, slug)
    os.makedirs(out_dir, exist_ok=True)
    M = lambda path, kind: media(path, kind, key, media_dir, out_dir, missing)
    items = []

    for q in data['1']:
        r = question(q)
        r.update(part=1, image=M(q['image'], 'images'), audio=M(q['audioUrl'], 'audio'),
                 transcript=transcript_text(q['transcript']))
        items.append(r)
    for q in data['2']:
        r = question(q, stem_key='__none__')   # Part 2 thi thật không in câu hỏi
        r.update(part=2, audio=M(q['audioUrl'], 'audio'), transcript=transcript_text(q['transcript']))
        items.append(r)
    for part in ('3', '4'):
        for g in data[part]:
            grp = {'part': int(part), 'audio': M(g['audioUrl'], 'audio'),
                   'transcript': '\n'.join(filter(None, [g.get('context', ''), transcript_text(g['transcript'])]))}
            if g.get('image'):
                grp['image'] = M(g['image'], 'images')
            items.append({'group': grp, 'questions': [question(q) for q in g['questions']]})
    for q in data['5']:
        r = question(q)
        r['stem'] = re.sub(r'_{2,}', '____', r.get('stem', ''))
        r['part'] = 5
        items.append(r)
    for g in data['6']:
        body = html_to_text(g['content'])
        # "(131) ___" hoặc "___ (131)" -> "___(131)___" theo quy ước của app
        body = re.sub(r'\((\d{3})\)\s*_{2,}|_{2,}\s*\((\d{3})\)', lambda m: f'___({m.group(1) or m.group(2)})___', body)
        qs = []
        for q in g['questions']:
            r = question(q)
            r['stem'] = f"Câu ({q['number']})"
            qs.append(r)
        items.append({'group': {'part': 6, 'passage': f"{g.get('title', '').strip()}\n\n{body}".strip()}, 'questions': qs})
    for g in data['7']:
        passage = '\n---\n'.join(passage_text(p) for p in g['passages'])
        items.append({'group': {'part': 7, 'passage': passage}, 'questions': [question(q) for q in g['questions']]})

    test = {
        'slug': slug,
        'title': f'TOEICMaster – Đề {num}',
        'description': 'Đề full 200 câu lấy từ toeicmaster.com.vn (được chủ trang đồng ý). Chỉ dùng học cá nhân, không chia sẻ.',
        'duration_minutes': 120,
        'expected_questions': 200,
        'items': items,
    }
    with open(os.path.join(out_dir, 'test.json'), 'w', encoding='utf8') as f:
        json.dump(test, f, ensure_ascii=False, indent=1)
    return slug


def download_images(all_data: dict, media_dir: str) -> None:
    for key, data in all_data.items():
        for part in ('1', '3', '4'):
            for it in data[part]:
                path = it.get('image')
                if not path:
                    continue
                dst = os.path.join(media_dir, key, os.path.basename(path))
                if os.path.isfile(dst) and os.path.getsize(dst) > 0:
                    continue
                os.makedirs(os.path.dirname(dst), exist_ok=True)
                # Dùng curl: trang chặn thư viện urllib mặc định của Python (lỗi 403) nhưng cho curl tải bình thường
                r = subprocess.run(['curl', '-sS', '-f', '-o', dst, BASE_URL + path], capture_output=True, text=True)
                if r.returncode == 0:
                    print('tải ảnh:', key, os.path.basename(path))
                else:
                    print('LỖI tải ảnh:', path, r.stderr.strip())
                    if os.path.exists(dst):
                        os.remove(dst)
                time.sleep(0.5)


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('source'); ap.add_argument('media_dir'); ap.add_argument('out_dir')
    ap.add_argument('--download-images', action='store_true')
    ap.add_argument('--only', help='danh sách đề, ví dụ test12,test13')
    a = ap.parse_args()

    all_data = json.load(open(a.source, encoding='utf8'))
    if a.only:
        keep = set(a.only.split(','))
        all_data = {k: v for k, v in all_data.items() if k in keep}
    if a.download_images:
        download_images(all_data, a.media_dir)

    missing: list = []
    for key in sorted(all_data, key=lambda k: int(re.sub(r'\D', '', k))):
        before = len(missing)
        slug = convert_test(key, all_data[key], a.media_dir, a.out_dir, missing)
        lack = len(missing) - before
        print(f'{slug}: ' + ('đủ file' if not lack else f'thiếu {lack} file media'))
    if missing:
        print(f'\nThiếu {len(missing)} file (audio chưa giải nén?). Ví dụ:', *missing[:5], sep='\n  ')
        sys.exit(1)


if __name__ == '__main__':
    main()
