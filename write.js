// 書く画面・直す画面のしかけ（index.php と detail.php で使う）
// JavaScript が動かないときは、全部の欄がそのまま見えて、ふつうに書ける

const form = document.querySelector('.write');

// ===== ① ５つの視点：行を押すと、その下に書く欄がひらく =====
const lenses = form.querySelectorAll('.lens');          // 視点の欄（class="lens" の5つ）
const lensButtons = [];                                 // 欄をひらくボタン（koto.js からも使う）
form.classList.add('lenses-ready');

lenses.forEach(function (lens) {
  const box = lens.querySelector('textarea');
  const button = document.createElement('button');
  button.type = 'button';                               // 押しても、フォームを送らない
  button.className = 'lens-open';
  const name = document.createElement('b');             // 「比較」など
  name.textContent = lens.querySelector('label').textContent;
  const how = document.createElement('span');           // 何をするか（「ほかの作品と比べる」など）
  how.className = 'how';
  how.textContent = lens.querySelector('.what').textContent;
  const ask = document.createElement('span');           // 問いかけ
  ask.className = 'q';
  ask.textContent = lens.querySelector('.help').textContent;
  const what = document.createElement('span');          // 押すとどうなるか
  what.className = 'do';
  button.append(name, how, what, ask);
  lens.before(button);

  // ひらく・とじる
  function setOpen(open) {
    lens.hidden = !open;
    button.setAttribute('aria-expanded', open);
    what.textContent = !open ? '書く' : (box.value === '' ? 'とじる' : '');
  }
  setOpen(box.value !== '');                            // 書いてある欄は、はじめからひらいておく
  box.addEventListener('input', function () { setOpen(true); });

  button.addEventListener('click', function () {
    if (!lens.hidden && box.value === '') {
      setOpen(false);                                   // 空の欄は、もう一度押すと、とじる
    } else {
      setOpen(true);                                    // 書いてある欄は、とじずに、その欄へ行く
      box.focus();
    }
  });
  lensButtons.push(button);
});
const lensesEnd = document.createElement('div');        // いちばん下の線
lensesEnd.className = 'lenses-end';
lenses[lenses.length - 1].after(lensesEnd);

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

// ===== ⑤ タイトルが空のとき：送る前にお知らせを出して、タイトルの欄へもどる =====
// （書いたものは、画面にそのまま残る。insert.php でも、もう一度確かめている）
const bookTitle = document.getElementById('title');

function askTitle(e) {
  e.preventDefault();                                   // 送らない
  alert('本のタイトルが、まだ書かれていません。\nタイトルを書いてから、もう一度押してください。');
  bookTitle.focus();                                    // タイトルの欄へもどる
}

bookTitle.addEventListener('invalid', askTitle);        // 何も書いていないとき
form.addEventListener('submit', function (e) {
  if (bookTitle.value.trim() === '') askTitle(e);       // 空白だけのとき（trim は全角の空白も取る）
});
