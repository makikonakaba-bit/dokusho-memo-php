// 書く画面・直す画面のしかけ（index.php と detail.php で使う）
// JavaScript が動かないときは、全部の欄がそのまま見えて、ふつうに書ける

const form = document.querySelector('.write');

// ===== ① ５つの視点：ボタンを押した欄だけ開く =====
const lenses = form.querySelectorAll('.lens');          // 視点の欄（class="lens" の5つ）
const chips = document.createElement('div');            // ボタンを並べる場所
chips.className = 'chips';
lenses[0].before(chips);                                // 1つめの視点の欄の前に置く

lenses.forEach(function (lens) {
  const box = lens.querySelector('textarea');
  const chip = document.createElement('button');
  chip.type = 'button';                                 // 押しても、フォームを送らない
  chip.textContent = lens.querySelector('label').textContent;   // 「比較」など

  // 開く・とじる
  function setOpen(open) {
    lens.hidden = !open;
    chip.setAttribute('aria-expanded', open);
  }
  setOpen(box.value !== '');                            // 書いてある欄は、はじめから開いておく

  chip.addEventListener('click', function () {
    if (!lens.hidden && box.value === '') {
      setOpen(false);                                   // 空の欄は、もう一度押すと、とじる
    } else {
      setOpen(true);                                    // 書いてある欄は、とじずに、その欄へ行く
      box.focus();
    }
  });
  chips.append(chip);
});

// ===== ② 声で書く：話した言葉が、その欄に入る =====
const Speech = window.SpeechRecognition || window.webkitSpeechRecognition;   // Chrome に入っている道具
let stopNow = null;                                     // 聞いているときは、止めるための関数が入る

function addMic(box) {
  const mic = document.createElement('button');
  mic.type = 'button';
  mic.className = 'mic';
  mic.textContent = '声で書く';
  const note = document.createElement('span');          // うまくいかないときの、お知らせ
  note.className = 'note';
  note.setAttribute('role', 'status');
  form.querySelector('label[for="' + box.id + '"]').after(mic, note);

  let rec = null;                                       // いま聞いている道具（聞いていなければ null）
  function stop() {
    const old = rec;
    rec = null;
    stopNow = null;
    mic.textContent = '声で書く';
    mic.classList.remove('on');
    if (old) old.abort();
  }
  function listen() {
    const before = box.value;                           // 聞く前に書いてあった文字
    const now = new Speech();
    rec = now;
    now.lang = 'ja-JP';
    now.continuous = true;
    now.interimResults = true;                          // 話しているとちゅうの言葉も出す
    now.onresult = function (e) {
      if (rec !== now) return;                          // 止めたあとに届いた言葉は、入れない
      let text = '';
      for (const result of e.results) text += result[0].transcript;
      box.value = before + text.replaceAll(' ', '');
    };
    now.onerror = function (e) {
      if (rec !== now || e.error === 'no-speech') return;
      note.textContent = 'マイクが使えませんでした。ブラウザの許可を確かめてください。';
      stop();
    };
    now.onend = function () {                           // しばらく黙ると止まるので、「止める」まで聞きなおす
      if (rec === now) listen();
    };
    now.start();
  }
  mic.addEventListener('click', function () {
    if (rec) { stop(); return; }
    if (stopNow) stopNow();                             // ほかの欄で聞いていたら、先に止める
    note.textContent = '';
    mic.textContent = '止める';
    mic.classList.add('on');
    stopNow = stop;
    listen();
  });
}
if (Speech) {                                           // 使えないブラウザでは、ボタンを出さない
  form.querySelectorAll('textarea:not(#utsushi)').forEach(addMic);
}

// ===== ③ 書き写し：貼りつけはしない。自分の手で打ち込む =====
const utsushi = document.getElementById('utsushi');
const utsushiNote = document.createElement('span');
utsushiNote.className = 'note';
utsushiNote.setAttribute('role', 'status');
utsushi.after(utsushiNote);
['paste', 'drop'].forEach(function (name) {
  utsushi.addEventListener(name, function (e) {
    e.preventDefault();
    utsushiNote.textContent = 'ここは、自分の手で打ち込む場所です。一字ずつ、どうぞ。';
  });
});

// ===== ④ 表紙の画像：えらんだら、小さく縮めて、見本を出す =====
// 縮めて作りなおすので、写真に入っている撮影場所などの情報も、いっしょになくなる
const cover = document.getElementById('cover');
const coverView = document.createElement('img');
coverView.className = 'now-cover';
coverView.alt = 'えらんだ表紙';
coverView.hidden = true;
const coverNote = document.createElement('span');
coverNote.className = 'note';
coverNote.setAttribute('role', 'status');
cover.after(coverView, coverNote);

cover.addEventListener('change', async function () {
  coverNote.textContent = '';
  coverView.hidden = true;
  if (!cover.files[0]) return;
  const send = form.querySelector('button[type="submit"]');
  send.disabled = true;                                 // 縮めおわるまで、送れないようにする
  try {
    const photo = await createImageBitmap(cover.files[0]);
    const scale = Math.min(1, 800 / Math.max(photo.width, photo.height));   // 長いほうを800までにする
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(photo.width * scale);
    canvas.height = Math.round(photo.height * scale);
    const pen = canvas.getContext('2d');
    pen.fillStyle = '#fff';                             // すきとおったところは、白にする
    pen.fillRect(0, 0, canvas.width, canvas.height);
    pen.drawImage(photo, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(function (done) { canvas.toBlob(done, 'image/jpeg', 0.85); });
    const box = new DataTransfer();                     // 縮めた画像を、欄に入れなおす
    box.items.add(new File([blob], 'cover.jpg', { type: 'image/jpeg' }));
    cover.files = box.files;
    coverView.src = URL.createObjectURL(blob);
    coverView.hidden = false;
  } catch (e) {
    cover.value = '';
    coverNote.textContent = 'この画像は使えませんでした。別の画像をえらんでください。';
  }
  send.disabled = false;
});
