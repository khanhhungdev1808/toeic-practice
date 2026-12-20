// Tải audio các đề TOEICMaster bằng phiên đăng nhập hiện tại. Mỗi đề gói thành 1 file testN-audio.tar.
// Cách dùng: đăng nhập toeicmaster.com.vn, F12 > Console, dán toàn bộ file này, Enter.
// Chỉ đọc /data/... và /media/... trên chính trang này, không gửi dữ liệu đi đâu khác.
// Lần đầu trình duyệt hỏi "cho phép tải nhiều tệp" thì bấm Cho phép.
(async () => {
  const TESTS = Array.from({ length: 46 }, (_, i) => i + 1); // sửa nếu chỉ muốn vài đề, ví dụ [12, 13]
  const DELAY_MS = 300;                                        // nghỉ giữa các request cho nhẹ máy chủ
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const enc = new TextEncoder();

  // Ghi 1 file vào định dạng tar (ustar): header 512 byte + dữ liệu đệm cho đủ bội số 512.
  function tarEntry(name, data) {
    const h = new Uint8Array(512);
    const put = (str, off, len) => h.set(enc.encode(str).slice(0, len), off);
    const oct = (n, len) => n.toString(8).padStart(len - 1, '0') + '\0';
    put(name, 0, 100);
    put(oct(0o644, 8), 100, 8);
    put(oct(0, 8), 108, 8);
    put(oct(0, 8), 116, 8);
    put(oct(data.length, 12), 124, 12);
    put(oct(Math.floor(Date.now() / 1000), 12), 136, 12);
    put('        ', 148, 8);           // checksum tạm là 8 dấu cách
    put('0', 156, 1);                  // file thường
    put('ustar\0' + '00', 257, 8);
    const sum = h.reduce((a, b) => a + b, 0);
    put(sum.toString(8).padStart(6, '0') + '\0 ', 148, 8);
    const pad = new Uint8Array((512 - (data.length % 512)) % 512);
    return [h, data, pad];
  }

  for (const n of TESTS) {
    const urls = [];
    for (const p of [1, 2, 3, 4]) {
      const res = await fetch(`/data/toeicmaster/test${n}/part${p}.json`, { redirect: 'manual' });
      if (res.ok) for (const it of await res.json()) if (it.audioUrl) urls.push(it.audioUrl);
      await sleep(DELAY_MS);
    }
    if (!urls.length) { console.log(`– test${n}: không có audio`); continue; }

    const chunks = [];
    let failed = 0;
    for (const [i, url] of urls.entries()) {
      const res = await fetch(url, { redirect: 'manual' });
      if (res.ok) chunks.push(...tarEntry(`test${n}/${url.split('/').pop()}`, new Uint8Array(await res.arrayBuffer())));
      else { failed++; console.warn(`  lỗi ${res.status}: ${url}`); }
      if (i % 10 === 9) console.log(`  test${n}: ${i + 1}/${urls.length}`);
      await sleep(DELAY_MS);
    }
    chunks.push(new Uint8Array(1024)); // kết thúc tar: 2 khối 512 byte rỗng

    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(chunks, { type: 'application/x-tar' }));
    a.download = `test${n}-audio.tar`;
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    console.log(`✓ test${n}: ${urls.length - failed}/${urls.length} file audio${failed ? ' (có lỗi, chạy lại riêng đề này)' : ''}`);
    await sleep(1500);
  }
  console.log('Xong. Các file testN-audio.tar nằm trong thư mục Downloads.');
})();
