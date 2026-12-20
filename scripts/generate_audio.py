"""Tạo file audio (mp3) cho đề từ transcript trong test.json, bằng giọng đọc tổng hợp espeak-ng.

Mỗi dòng transcript bắt đầu bằng người nói:
  N: người dẫn (giọng Anh-Anh)   W: nữ (Anh-Mỹ)   M: nam (Anh-Mỹ)
  W2, M2: người nói thứ hai cùng giới (hội thoại 3 người), giọng Anh-Anh để dễ phân biệt
Chỉ tạo cho câu / nhóm câu có trường "audio" và "transcript". File đã có thì bỏ qua (dùng --force để tạo lại).

Cài đặt (Ubuntu):  sudo apt install espeak-ng ffmpeg
Cách chạy:         python3 scripts/generate_audio.py backend/database/data/example-test [--force]

Giọng đọc máy nghe chưa tự nhiên như đề thật, nhưng đủ để luyện tập và thử tính năng.
"""
import json, os, re, subprocess, sys, tempfile

VOICES = {'N': ('en-gb', 150), 'W': ('en-us+f3', 155), 'M': ('en-us+m3', 150),
          'W2': ('en-gb+f4', 150), 'M2': ('en-gb-x-rp+m1', 145)}
GAP = 0.6  # giây im lặng giữa hai câu nói


def synth(transcript: str, out: str) -> None:
    with tempfile.TemporaryDirectory() as tmp:
        parts = []
        for i, line in enumerate(l.strip() for l in transcript.splitlines() if l.strip()):
            m = re.match(r'^([NWM]2?):\s*(.*)$', line)
            who, text = (m.group(1), m.group(2)) if m else ('N', line)
            text = re.sub(r'\(([A-D])\)', r'\1.', text)  # "(A)" -> "A." cho dễ nghe
            voice, speed = VOICES[who]
            wav = os.path.join(tmp, f'{i:03}.wav')
            subprocess.run(['espeak-ng', '-v', voice, '-s', str(speed), '-w', wav, text], check=True)
            parts.append(wav)
        silence = os.path.join(tmp, 'gap.wav')
        subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-f', 'lavfi', '-i', 'anullsrc=r=22050:cl=mono',
                        '-t', str(GAP), silence], check=True)
        lst = os.path.join(tmp, 'list.txt')
        with open(lst, 'w') as f:
            for p in parts:
                f.write(f"file '{p}'\nfile '{silence}'\n")
        os.makedirs(os.path.dirname(out), exist_ok=True)
        subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', lst,
                        '-ar', '22050', '-ac', '1', '-b:a', '48k', out], check=True)


def main() -> None:
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    folder, force = sys.argv[1], '--force' in sys.argv
    data = json.load(open(os.path.join(folder, 'test.json'), encoding='utf8'))

    targets = []
    for item in data['items']:
        node = item.get('group', item)
        if node.get('audio') and node.get('transcript'):
            targets.append((node['audio'], node['transcript']))

    for rel, transcript in targets:
        out = os.path.join(folder, rel)
        if os.path.exists(out) and not force:
            print('bỏ qua (đã có):', rel)
            continue
        synth(transcript, out)
        print('đã tạo:', rel)


if __name__ == '__main__':
    main()
