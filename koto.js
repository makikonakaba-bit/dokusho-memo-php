// ことのはと話す窓（index.php と detail.php で使う。write.js のあとに読みこむ）
// 元の Netlify 版 js/kotonoha.js の流れを、PHP 版に合わせて書きなおしたもの
// ・返事は koto.php にたのむ。AI のキーや、ことのはへの頼み方は、画面には出てこない

let kotoTalk = [];        // この本についての対話 [{ who: 'koto' か 'me' か 'draft', text, time, field }]
let kotoBook = [];        // 本のタイトルを聞くあいだのやりとり [{ who, text, guess }]
let kotoBusy = false;     // ことのはが考えているあいだは true
let kotoFresh = null;     // いま届いたばかりの言葉（一文ずつ、浮かび上がらせる）

const kotoTitle = document.getElementById('title');
const kotoAuthor = document.getElementById('author');

// ===== 部品を作る道具：文字は textContent で入れるので、記号が入っても安全 =====
function kotoMake(tag, className, text) {
  const el = document.createElement(tag);
  if (className) el.className = className;
  if (text !== undefined) el.textContent = text;
  if (tag === 'button') el.type = 'button';
  return el;
}
function kotoIcon() {
  const icon = kotoMake('span', 'koto-icon');
  const img = kotoMake('img');
  img.src = 'img/kotonoha.png';
  img.alt = '';
  icon.append(img);
  return icon;
}
function kotoTime() {
  const now = new Date();
  return now.getHours() + ':' + String(now.getMinutes()).padStart(2, '0');
}

// ===== 「ことのはと話す」ボタン（フォームの上に置く）=====
const kotoStart = kotoMake('div', 'koto-start-box');
const kotoOpenButton = kotoMake('button', 'koto-open');
const kotoOpenImg = kotoMake('img');
kotoOpenImg.src = 'img/kotonoha.png';
kotoOpenImg.alt = '';
kotoOpenButton.append(kotoOpenImg, 'ことのはと話す');
kotoStart.append(kotoOpenButton, kotoMake('p', 'koto-start-text',
  'ことのは図書館の司書・ことのはと、本の話をしましょう。話しているうちに、気づきが見えてきます。'));
form.before(kotoStart);

// ===== ことのはの窓 =====
const kotoPanel = kotoMake('div', 'koto');
kotoPanel.setAttribute('role', 'dialog');
kotoPanel.setAttribute('aria-label', 'ことのはとの対話');
kotoPanel.hidden = true;

const kotoHead = kotoMake('div', 'koto-head');
kotoHead.title = 'ここをつかんで、窓を動かせます';
const kotoName = kotoMake('span', 'koto-title', 'ことのは');
const kotoField = kotoMake('small', 'koto-field');
kotoName.append(kotoField);
const kotoSize = kotoMake('button', 'koto-size', '大きく');
const kotoCloseButton = kotoMake('button', 'koto-close', 'とじる');
kotoHead.append(kotoIcon(), kotoName, kotoSize, kotoCloseButton);

const kotoLog = kotoMake('div', 'koto-log');
kotoLog.setAttribute('aria-live', 'polite');

const kotoAnswerBox = kotoMake('div', 'koto-answer');
const kotoMic = kotoMake('button', 'koto-mic', '声で答える');
const kotoRow = kotoMake('div', 'koto-row');
const kotoAnswer = kotoMake('textarea');
kotoAnswer.id = 'koto-answer';
kotoAnswer.rows = 1;
kotoAnswer.maxLength = 2000;
kotoAnswer.setAttribute('aria-label', 'ことのはへの答え');
const kotoSend = kotoMake('button', 'koto-send', '送る');
kotoRow.append(kotoAnswer, kotoSend);
if (Speech) kotoAnswerBox.append(kotoMic);              // 声が使えないブラウザでは、ボタンを出さない
const kotoDraft = kotoMake('button', 'koto-draft', 'ここまでをまとめる');
kotoDraft.disabled = true;                              // まだ何も答えていないうちは、押せない
kotoAnswerBox.append(kotoRow, kotoDraft);

kotoPanel.append(kotoHead, kotoLog, kotoAnswerBox);
document.body.append(kotoPanel);

// ===== 対話を画面に並べる（LINE 風）=====
function kotoLine(who, inside, time) {
  const line = kotoMake('div', 'koto-line ' + (who === 'me' ? 'koto-right' : 'koto-left'));
  const bubbles = kotoMake('div', 'koto-bubbles');
  if (who === 'me') {
    if (time) bubbles.append(kotoMake('span', 'koto-time', time));
    bubbles.append(inside);
    line.append(bubbles);
  } else {
    bubbles.append(inside);
    if (time) bubbles.append(kotoMake('span', 'koto-time', time));
    const right = kotoMake('div');
    right.append(kotoMake('span', 'koto-name', 'ことのは'), bubbles);
    line.append(kotoIcon(), right);
  }
  kotoLog.append(line);
}

function kotoShow() {
  kotoLog.textContent = '';

  // 本のタイトルがまだのとき：ことのはがたずねる
  if (kotoPanel.classList.contains('needbook')) {
    kotoLine('koto', kotoMake('p', 'koto-say',
      'ことのはです。どの本について、お話ししましょうか。本のタイトルを、' +
      (Speech ? '「声で答える」を押して話すか、' : '') + '書いて「送る」を押してください。'));
    kotoBook.forEach(function (b, i) {
      if (b.who === 'me') { kotoLine('me', kotoMake('p', 'koto-me', b.text)); return; }
      const say = kotoMake('div', 'koto-say koto-confirm');
      say.append(kotoMake('p', '', b.text));
      if (b.guess && i === kotoBook.length - 1) {       // いちばん新しいときだけ、ボタンをつける
        const row = kotoMake('div', 'koto-row');
        const yes = kotoMake('button', 'koto-goto', 'はい、この本で');
        const no = kotoMake('button', 'koto-more', 'ちがう');
        yes.addEventListener('click', function () {
          kotoTitle.value = b.guess;                    // 「本のタイトル」の欄にも入る
          kotoBegin();
        });
        no.addEventListener('click', function () {
          kotoBook.push({ who: 'koto', text: 'わかりました。本のタイトルだけを、もう一度教えてください。' });
          kotoShow();
          kotoAnswer.focus();
        });
        row.append(yes, no);
        say.append(row);
      }
      kotoLine('koto', say);
    });
  }

  kotoTalk.forEach(function (t) {
    if (t.who === 'me') { kotoLine('me', kotoMake('p', 'koto-me', t.text), t.time); return; }
    if (t.who === 'draft') { kotoLine('koto', kotoMemo(t)); return; }
    const say = kotoMake('p', 'koto-say');
    if (t === kotoFresh) {                              // 届いたばかりの言葉は、一文ずつ間をあけて
      const parts = t.text.match(/[^。？！?!\n]+[。？！?!]*\n*|\n+/g) || [t.text];
      parts.forEach(function (part, i) {
        const span = kotoMake('span', 'koto-sent', part);
        span.style.animationDelay = (0.2 + i * 1.3).toFixed(1) + 's';
        say.append(span);
      });
    } else {
      say.textContent = t.text;
    }
    kotoLine('koto', say, t.time);
  });

  if (kotoBusy) {                                       // 待っているあいだ、葉っぱがゆっくり呼吸する
    const line = kotoMake('div', 'koto-line koto-left koto-ma');
    const wait = kotoMake('p', 'koto-say koto-wait');
    wait.setAttribute('aria-label', 'ことのはが、ことばを選んでいます');
    for (let i = 0; i < 3; i++) wait.append(kotoMake('span', '', '・'));
    line.append(kotoIcon(), wait);
    kotoLog.append(line);
  }
  kotoFresh = null;
  kotoSend.disabled = kotoBusy;
  // 自分が1回でも答えたら、「ここまでをまとめる」を押せる
  kotoDraft.disabled = kotoBusy || !kotoTalk.some(function (t) { return t.who === 'me'; });
  kotoLog.scrollTop = kotoLog.scrollHeight;
  // いちばん新しい言葉が窓より長いときは、そのはじめから読めるようにする
  const last = kotoLog.lastElementChild;
  if (last) {
    const over = kotoLog.getBoundingClientRect().top + 12 - last.getBoundingClientRect().top;
    if (over > 0) kotoLog.scrollTop -= over;
  }
}

// お知らせ（エラーなど）。対話の記録には入れない
function kotoNote(text) {
  kotoLog.append(kotoMake('p', 'koto-note', text));
  kotoLog.scrollTop = kotoLog.scrollHeight;
}

// ===== koto.php にたのんで、ことのはの言葉をもらう =====
async function kotoAsk(mode) {                          // mode は 'talk'（対話）か 'draft'（まとめ）
  const notes = {};
  ['compare', 'abstract', 'discover', 'trend', 'fueki', 'impress'].forEach(function (key) {
    notes[key] = document.getElementById(key).value;
  });
  try {
    const res = await fetch('koto.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        mode: mode,
        title: kotoTitle.value,
        author: kotoAuthor.value,
        notes: notes,
        history: kotoTalk.filter(function (t) { return t.who !== 'draft'; }).map(function (t) { return { who: t.who, text: t.text }; })
      })
    });
    return await res.json();
  } catch (e) {
    return { error: 'ことのはと、つながりませんでした。ネットにつながっているか、たしかめてください。' };
  }
}

async function kotoNext() {
  if (kotoBusy) return;
  kotoBusy = true;
  kotoShow();
  const res = await kotoAsk('talk');
  kotoBusy = false;
  if (res.text) {
    kotoFresh = { who: 'koto', text: res.text, time: kotoTime() };
    kotoTalk.push(kotoFresh);
  }
  kotoShow();
  if (res.error) kotoNote(res.error);
}

// ===== ここまでをまとめる：まとめと、どの欄に書くとよさそうかを見せる（欄には入れない）=====
const KOTO_FIELDS = ['compare', 'abstract', 'discover', 'trend', 'fueki', 'impress'];
function kotoFieldName(key) {                           // 欄の名前（「比較」など）を、画面から読む
  return form.querySelector('label[for="' + key + '"]').textContent;
}

kotoDraft.addEventListener('click', async function () {
  if (kotoBusy) return;
  kotoMicStop();
  kotoBusy = true;
  kotoShow();
  const res = await kotoAsk('draft');
  kotoBusy = false;
  if (res.text) {
    const field = KOTO_FIELDS.includes(res.field) ? res.field : 'impress';
    kotoFresh = { who: 'draft', text: res.text, field: field, time: kotoTime() };
    kotoTalk.push(kotoFresh);
  }
  kotoShow();
  if (res.error) kotoNote(res.error);
});

// まとめの紙を作る
function kotoMemo(t) {
  const memo = kotoMake('div', 'koto-memo' + (t === kotoFresh ? ' koto-fresh' : ''));
  const name = kotoFieldName(t.field);
  const tip = t.field === 'impress'
    ? 'この本を思い出す手がかりになりそうです。「ハイライト」の欄に、残してみてください。'
    : '「' + name + '」の気づきかもしれません。その欄に、残してみてください。';
  const copy = kotoMake('button', 'koto-copy', 'まとめをコピー');
  copy.addEventListener('click', async function () {
    try {
      await navigator.clipboard.writeText(t.text);
      copy.textContent = 'コピーしました';
    } catch (e) {
      copy.textContent = '言葉をえらんで、コピーしてください';
    }
  });
  const row = kotoMake('div', 'koto-row');
  const go = kotoMake('button', 'koto-goto', '「' + name + '」の欄に書きにいく');
  go.addEventListener('click', function () { kotoGoto(t.field); });
  const more = kotoMake('button', 'koto-more', 'もう少し話す');
  more.addEventListener('click', function () { kotoAnswer.focus(); });
  row.append(go, more);
  const other = kotoMake('p', 'koto-other', 'ほかの欄に書く：');
  KOTO_FIELDS.forEach(function (key) {
    if (key === t.field) return;
    const small = kotoMake('button', 'koto-goto koto-goto-small', kotoFieldName(key));
    small.addEventListener('click', function () { kotoGoto(key); });
    other.append(small);
  });
  memo.append(kotoMake('p', 'koto-memo-head', 'ここまでのお話を、まとめてみました'),
    kotoMake('p', 'koto-memo-text', t.text),
    kotoMake('p', 'koto-memo-tip', tip + 'コピーして貼りつけても、自分の言葉に直してもかまいません。'),
    copy, row, other);
  return memo;
}

// 「〇〇の欄に書きにいく」：その欄を開いて、書けるようにする（窓はひらいたまま）
function kotoGoto(key) {
  const box = document.getElementById(key);
  const i = [...lenses].findIndex(function (lens) { return lens.contains(box); });
  if (i >= 0 && lenses[i].hidden) lensButtons[i].click();   // とじている視点の欄は、開く
  const small = window.matchMedia('(max-width: 820px)').matches;
  if (small) {                                          // スマホでは、窓を下へよけて、欄を上に出す
    kotoMoveTo(8, window.innerHeight);
    box.parentElement.scrollIntoView({ block: 'start', behavior: 'smooth' });
  } else {
    box.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }
  box.focus({ preventScroll: true });
  box.classList.add('koto-target');                     // 書く欄を、少しのあいだ光らせる
  setTimeout(function () { box.classList.remove('koto-target'); }, 2000);
}

// ===== 対話をはじめる（本のタイトル → ことのはの最初の問い）=====
function kotoBegin() {
  const title = kotoTitle.value.trim();
  kotoPanel.classList.toggle('needbook', title === '');
  kotoField.textContent = title === '' ? '' : '・『' + title + '』';
  kotoAnswer.placeholder = title === '' ? '本のタイトル' : (Speech ? '声で答えるか、ここに書く' : 'ここに書く');
  if (title !== '') kotoBook = [];
  kotoShow();
  if (title !== '' && kotoTalk.length === 0) {
    kotoNext();                                         // はじめてなら、ことのはから問いかける
  } else {
    kotoAnswer.focus();
  }
}

// ===== 話す前の、ひと呼吸（葉っぱを押すと、すぐ対話へ）=====
let kotoBreathTimer = null;
function kotoBreathe() {
  kotoPanel.classList.add('breathing');
  kotoLog.textContent = '';
  const breath = kotoMake('div', 'koto-breath');
  breath.setAttribute('role', 'img');
  breath.setAttribute('aria-label', '話す前の、ひと呼吸');
  const leaf = kotoMake('div', 'koto-breath-leaf');
  leaf.append(kotoIcon());
  breath.append(leaf);
  breath.addEventListener('click', kotoBreathEnd);
  kotoLog.append(breath);
  kotoBreathTimer = setTimeout(kotoBreathEnd, 11000);
}
function kotoBreathStop() {
  clearTimeout(kotoBreathTimer);
  kotoPanel.classList.remove('breathing');
}
function kotoBreathEnd() {
  if (!kotoPanel.classList.contains('breathing')) return;
  kotoBreathStop();
  kotoBegin();
}

// ===== ひらく・とじる =====
function kotoClose() {
  kotoBreathStop();
  kotoMicStop();
  kotoPanel.hidden = true;
  kotoOpenButton.classList.remove('on');
}
kotoOpenButton.addEventListener('click', function () {
  if (!kotoPanel.hidden) { kotoClose(); return; }       // もう一度押したら、とじる
  if (stopNow) stopNow();                               // ほかの欄で声を聞いていたら、止める
  kotoPanel.hidden = false;
  kotoOpenButton.classList.add('on');
  kotoKeepInside();
  if (kotoBusy || kotoTalk.length > 0 || kotoBook.length > 0) {
    if (kotoBusy) kotoShow(); else kotoBegin();
  } else {
    kotoBreathe();                                      // はじめて話すときは、ひと呼吸してから
  }
});
kotoCloseButton.addEventListener('click', kotoClose);

// ===== 「送る」=====
function kotoGrow() {                                   // 書いた長さに合わせて、欄を高くする
  kotoAnswer.style.height = '52px';
  kotoAnswer.style.height = Math.min(kotoAnswer.scrollHeight + 4, 190) + 'px';
  kotoAnswer.scrollTop = kotoAnswer.scrollHeight;
}
kotoAnswer.addEventListener('input', kotoGrow);

kotoSend.addEventListener('click', function () {
  if (kotoBusy) return;
  kotoMicStop();
  const text = kotoAnswer.value.trim();
  if (text === '') { kotoNote('答えを書いてから、「送る」を押してください。'); return; }
  kotoAnswer.value = '';
  kotoGrow();
  if (kotoPanel.classList.contains('needbook')) {       // 本のタイトルの答え：この本でよいか、たしかめる
    const guess = text.replace(/[『』「」。、\n]/g, '').trim().slice(0, 200);
    kotoBook.push({ who: 'me', text: text });
    kotoBook.push(guess === ''
      ? { who: 'koto', text: 'ごめんなさい、本のタイトルがわかりませんでした。もう一度教えてください。' }
      : { who: 'koto', text: '『' + guess + '』ですね。この本について、お話ししましょうか。', guess: guess });
    kotoShow();
    return;
  }
  kotoTalk.push({ who: 'me', text: text, time: kotoTime() });
  kotoNext();
});
// Enter で「送る」（Shift+Enter は改行。日本語の変換を決める Enter では送らない）
kotoAnswer.addEventListener('keydown', function (e) {
  if (e.key !== 'Enter' || e.shiftKey || e.isComposing || e.keyCode === 229) return;
  e.preventDefault();
  kotoSend.click();
});

// ===== 声で答える（write.js の「声で書く」と同じしくみ）=====
let kotoRec = null;
function kotoMicStop() {
  const old = kotoRec;
  if (!old) return;
  kotoRec = null;
  stopNow = null;
  kotoMic.textContent = '声で答える';
  kotoMic.classList.remove('on');
  old.abort();
}
function kotoListen() {
  const before = kotoAnswer.value;
  const now = new Speech();
  kotoRec = now;
  now.lang = 'ja-JP';
  now.continuous = true;
  now.interimResults = true;
  now.onresult = function (e) {
    if (kotoRec !== now) return;
    let text = '';
    for (const result of e.results) text += result[0].transcript;
    kotoAnswer.value = before + text.replaceAll(' ', '');
    kotoGrow();
  };
  now.onerror = function (e) {
    if (kotoRec !== now || e.error === 'no-speech') return;
    kotoNote('マイクが使えませんでした。ブラウザの許可を確かめてください。');
    kotoMicStop();
  };
  now.onend = function () { if (kotoRec === now) kotoListen(); };
  now.start();
}
kotoMic.addEventListener('click', function () {
  if (kotoRec) { kotoMicStop(); return; }
  if (stopNow) stopNow();
  kotoMic.textContent = '止める';
  kotoMic.classList.add('on');
  stopNow = kotoMicStop;
  kotoListen();
});

// ===== 窓を、上の帯をつかんで動かす・大きくする =====
let kotoDrag = null;
function kotoMoveTo(left, top) {                        // 画面の外に、はみ出さないように置く
  left = Math.max(0, Math.min(left, window.innerWidth - kotoPanel.offsetWidth));
  top = Math.max(0, Math.min(top, window.innerHeight - kotoPanel.offsetHeight));
  kotoPanel.style.left = left + 'px';
  kotoPanel.style.top = top + 'px';
  kotoPanel.style.right = 'auto';
  kotoPanel.style.bottom = 'auto';
}
function kotoKeepInside() {
  const box = kotoPanel.getBoundingClientRect();
  kotoMoveTo(box.left, box.top);
}
kotoHead.addEventListener('pointerdown', function (e) {
  if (e.target.closest('button')) return;
  const box = kotoPanel.getBoundingClientRect();
  kotoDrag = { x: e.clientX - box.left, y: e.clientY - box.top };
  kotoHead.setPointerCapture(e.pointerId);
  kotoPanel.classList.add('dragging');
});
kotoHead.addEventListener('pointermove', function (e) {
  if (kotoDrag) kotoMoveTo(e.clientX - kotoDrag.x, e.clientY - kotoDrag.y);
});
['pointerup', 'pointercancel'].forEach(function (name) {
  kotoHead.addEventListener(name, function () {
    kotoDrag = null;
    kotoPanel.classList.remove('dragging');
  });
});
window.addEventListener('resize', function () { if (!kotoPanel.hidden) kotoKeepInside(); });
kotoSize.addEventListener('click', function () {
  kotoSize.textContent = kotoPanel.classList.toggle('big') ? '小さく' : '大きく';
  kotoKeepInside();
  kotoLog.scrollTop = kotoLog.scrollHeight;
});

// ===== 「書きとめる」「直す」を押したとき：対話も、フォームといっしょに送る =====
let kotoHidden = form.querySelector('input[name="koto"]');
if (kotoHidden) {                                       // 直す画面：しまってある対話をもどす（続きから話せる）
  try { kotoTalk = JSON.parse(kotoHidden.value || '[]'); } catch (e) { kotoTalk = []; }
} else {                                                // 書く画面：対話を入れる、見えない欄を作る
  kotoHidden = kotoMake('input');
  kotoHidden.type = 'hidden';
  kotoHidden.name = 'koto';
  form.append(kotoHidden);
}
form.addEventListener('submit', function () {
  kotoHidden.value = kotoTalk.length > 0 ? JSON.stringify(kotoTalk) : '';
});
