// Tải dữ liệu đề TOEICMaster (câu hỏi, đáp án, transcript, giải thích) bằng phiên đăng nhập hiện tại,
// gộp thành 1 file toeicmaster-all.json. Cách dùng: đăng nhập, F12 > Console, dán file này, Enter.
// Chỉ đọc /data/toeicmaster/test<N>/part<1-7>.json trên chính trang này; không gửi dữ liệu đi đâu khác.
(async () => {
  const MAX_TEST = 150;            // thử số đề từ 1 đến 150, đề không tồn tại thì bỏ qua
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const all = {};
  let misses = 0;
  for (let n = 1; n <= MAX_TEST && misses < 20; n++) {
    const parts = {};
    for (let p = 1; p <= 7; p++) {
      const res = await fetch(`/data/toeicmaster/test${n}/part${p}.json`, { redirect: 'manual' });
      if (res.ok) {
        try { parts[p] = await res.json(); } catch { /* không phải JSON thì bỏ qua */ }
      }
      await sleep(300);              // nghỉ giữa các request để không làm nặng máy chủ
    }
    if (Object.keys(parts).length) { all[`test${n}`] = parts; misses = 0; console.log(`✓ test${n}: ${Object.keys(parts).length}/7 part`); }
    else { misses++; console.log(`– test${n}: không có`); }
  }
  const blob = new Blob([JSON.stringify(all)], { type: 'application/json' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob); a.download = 'toeicmaster-all.json'; a.click();
  console.log(`Xong: ${Object.keys(all).length} đề. File toeicmaster-all.json đã được tải về.`);
})();
