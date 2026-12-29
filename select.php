<?php
// 読み返す（Read）：dokusho_memos の表からメモを取り出して、新しい日付から順に並べる

// ① functions.php を読み込んで、DB につなぐ
require_once 'functions.php';
require_once 'koto_talk.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
$pdo = db_conn();

// ② SQL文の準備（SELECT ... 読んだ日の新しい順）
$word = $_GET['word'] ?? '';
$stmt = $pdo->prepare(
  "SELECT * FROM dokusho_memos
   WHERE user_id = :user_id
     AND CONCAT_WS(' ', title, author, compare, abstract, discover, trend, fueki, neta, impress, utsushi) LIKE :word
   ORDER BY read_date DESC, id DESC"
);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':word', '%' . $word . '%', PDO::PARAM_STR);

// ③ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('ごめんなさい。うまくいきませんでした。少し待ってから、もう一度ためしてください。');
}

// ④ 取り出したメモを、全部 $memos に入れる
$memos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 画面に出す欄の一覧（表の列の名前 => 画面に出す名前）
$fields = [
  'compare'      => '比較',
  'abstract'     => '抽象',
  'discover'     => '発見',
  'trend'        => '流行',
  'fueki'        => '不易',
  'neta'         => '話の種🌱',
  'impress'      => 'ハイライト',
  'utsushi'      => '書き写し',
  'utsushi_page' => 'ページ',
];

// メモを月ごとに分けて、$months に入れる
$months = [];
foreach ($memos as $memo) {
  $month = date('Y年n月', strtotime($memo['read_date']));
  $months[$month][] = $memo;
}

// お知らせの一覧（insert.php・update.php・delete.php から、?msg=○○ でもどってくる）
$messages = [
  'saved'   => 'メモを保存しました。',
  'fixed'   => 'メモを修正しました。',
  'deleted' => 'メモを消しました。',
  'cover'   => 'メモは保存しました。画像は、保存できませんでした。JPEG・PNG・WebP の画像でためしてください。',
];
$msg = $_GET['msg'] ?? '';

// 思い出す一冊を選んで、$remember に入れる
// 忘れかけたころ（1週間・1か月・3か月・1年ほど前）の本があれば先に出し、なければ、くじ引きにする
$times = [                                 // 出すころ => [何日前から, 何日前まで]
  '1年ほど前'   => [350, 380],
  '3か月ほど前' => [80, 110],
  '1か月ほど前' => [25, 40],
  '1週間ほど前' => [6, 10],
];
$other = (int)($_GET['other'] ?? 0);       // 「ほかの本にする」を押したとき、いま出ていた本の番号
$olds = [];                                // きのうまでに読んだ本
$dues = [];                                // そのうち、忘れかけたころの本
foreach ($memos as $memo) {
  $days = (int)round((strtotime(date('Y-m-d')) - strtotime($memo['read_date'])) / 86400);   // 読んでから何日たったか
  if ($days < 1) continue;
  $memo['when'] = '';
  foreach ($times as $name => [$from, $to]) {
    if ($days >= $from && $days <= $to) $memo['when'] = $name;
  }
  $olds[] = $memo;
  if ($memo['when'] !== '') $dues[] = $memo;
}
if ($other > 0) {                          // ほかの本：いま出ていた本をのぞいて、全部の中からくじ引き
  $dues = [];
  $rest = array_filter($olds, fn($memo) => (int)$memo['id'] !== $other);
  if ($rest !== []) $olds = $rest;
}
$from_here = $dues !== [] ? $dues : $olds;
$remember = $from_here !== [] ? $from_here[array_rand($from_here)] : false;

// 問い（$ask）とヒント（$hint）を決める
$ask  = 'どんな本だったでしょう。';
$hint = '';
if ($remember !== false) {
  $hint = $remember['impress'];

  // 書いてある視点の名前を集める
  $filled = [];
  foreach (LENSES as $key => $lens) {
    if ($remember[$key] !== '') {
      $filled[] = $key;
    }
  }

  // 書いてある視点があれば、その中から1つ選んで問いにする
  if ($filled !== []) {
    $key = $filled[array_rand($filled)];
    $ask = 'この本で、どんな「' . LENSES[$key][0] . '」に気づいたでしょう。';
    if ($hint === '') {
      $hint = $remember[$key];
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜読み返す</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=17">
</head>
<body>
  <header class="head">
    <p class="brand"><img src="img/logo.svg" alt="">ことのは図書館</p>
    <nav class="tabs">
      <a href="index.php">書く</a>
      <a href="select.php" class="now" aria-current="page">読み返す</a>
      <a href="tsundoku.php">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん <a href="logout.php">ログアウト</a></p>
  </header>

  <h1>読み返す</h1>

  <?php if (is_string($msg) && isset($messages[$msg])): ?>
    <p class="msg" role="status"><?= h($messages[$msg]) ?></p>
  <?php endif; ?>

  <form method="GET" action="select.php" class="line-form">
    <label>メモをさがす
      <input type="search" name="word" value="<?= h($_GET['word'] ?? '') ?>" placeholder="本の名前や、書いた言葉">
    </label>
    <button type="submit">さがす</button>
  </form>

  <?php if ($word !== ''): ?>
    <p>「<?= h($word) ?>」のメモは、<?= count($memos) > 0 ? count($memos) . '冊ありました。' : '見つかりませんでした。短い言葉にすると、見つかることがあります。' ?></p>
    <p class="next"><a class="small" href="select.php">全部のメモを見る</a></p>
  <?php elseif ($memos === []): ?>
    <p>まだ、メモがありません。はじめの一冊を書くと、ここに本だなができます。</p>
    <p class="next"><a class="small main" href="index.php">はじめの一冊を書く</a></p>
  <?php endif; ?>
  <?php // 前に読んだ一冊を、思い出す ?>
  <?php if ($word === '' && $remember !== false): ?>
    <div class="remember">
      <h2><?= h($remember['when'] !== '' ? $remember['when'] : '前') ?>に読んだ一冊を、思い出す</h2>
      <p class="book">『<?= h($remember['title']) ?>』</p>
      <p class="sub"><?= h($remember['author']) ?></p>
      <p class="ask"><?= h($ask) ?>ひと呼吸おいて、思い出してみましょう。</p>
      <?php if ($hint !== ''): ?>
        <details>
          <summary>ヒントを見る</summary>
          <p><?= h(mb_substr($hint, 0, 15)) ?>…</p>
        </details>
      <?php endif; ?>
      <div class="buttons">
        <button type="button" class="small" popovertarget="memo-<?= h($remember['id']) ?>">メモをひらく</button>
        <?php if (count($olds) > 1 || $other > 0): ?>
          <a class="small" href="select.php?other=<?= h($remember['id']) ?>">ほかの本にする</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($memos !== []): ?>
    <p class="guide">表紙を押すと、メモがひらきます。修正も、そこからできます。</p>
  <?php endif; ?>

  <?php // ⑤ 月ごとの棚に、メモを本の表紙として並べる（foreach と h() を使う） ?>
  <?php foreach ($months as $month => $month_memos): ?>
    <details class="month" open>
      <summary><?= h($month) ?><small><?= count($month_memos) ?>冊</small></summary>
      <div class="shelf">
        <?php foreach ($month_memos as $memo): ?>
          <?php // 表紙：押すと、下の「ひらいたメモ」が出る（popovertarget と id を同じ名前にする） ?>
          <button type="button" class="cover c<?= crc32($memo['title']) % 6 ?><?= $memo['cover'] !== '' ? ' has-img' : '' ?>" popovertarget="memo-<?= h($memo['id']) ?>">
            <span class="cover-date"><?= date('n月j日', strtotime($memo['read_date'])) ?></span>
            <?php if ($memo['cover'] !== ''): ?>
              <span class="cover-title"><?= h($memo['title']) ?></span>
              <img src="covers/<?= h($memo['cover']) ?>" alt="">
            <?php else: ?>
              <span class="cover-title"><?= h($memo['title']) ?></span>
              <span class="cover-author"><?= h($memo['author']) ?></span>
            <?php endif; ?>
            <?php if ($memo['impress'] !== ''): ?>
              <span class="obi"><span class="obi-text"><?= h($memo['impress']) ?></span></span>
            <?php endif; ?>
          </button>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <?php // ひらいたメモ：ふだんはかくれている。表紙を押すと出る ?>
  <?php foreach ($memos as $memo): ?>
    <div class="sheet" id="memo-<?= h($memo['id']) ?>" popover role="dialog" aria-modal="true" aria-labelledby="name-<?= h($memo['id']) ?>">
      <h2 id="name-<?= h($memo['id']) ?>" tabindex="-1" autofocus><?= h($memo['title']) ?></h2>
      <p class="sub"><?= date('Y年n月j日', strtotime($memo['read_date'])) ?>　<?= h($memo['author']) ?>　<?= h($memo['kind']) ?></p>
      <?php foreach ($fields as $key => $name): ?>
        <?php if ($memo[$key] !== ''): ?>
          <h3><?= $name ?></h3>
          <p><?= nl2br(h($memo[$key])) ?></p>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php // ことのはとの対話（あるときだけ出す） ?>
      <?php $talk = koto_open_talk($memo['koto']); ?>
      <?php if ($talk !== []): ?>
        <details class="talk">
          <summary>ことのはとの対話</summary>
          <?php foreach ($talk as $line): ?>
            <p class="talk-<?= h($line['who']) ?>"><?= nl2br(h($line['text'])) ?></p>
          <?php endforeach; ?>
        </details>
      <?php endif; ?>
      <div class="buttons">
        <button type="button" class="small main" popovertarget="memo-<?= h($memo['id']) ?>">とじる</button>
        <a class="small" href="detail.php?id=<?= h($memo['id']) ?>">修正</a>
        <form method="POST" action="delete.php" onsubmit="return confirm('このメモを消しますか？ 消すと、元に戻せません。')">
          <input type="hidden" name="id" value="<?= h($memo['id']) ?>">
          <button type="submit" class="small danger">消す</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <?php // 全部消す（メモがあって、言葉でさがしていないときだけ出す） ?>
  <?php if ($word === '' && count($memos) > 0): ?>
    <details class="all">
      <summary>メモを全部消したいとき</summary>
      <p>自分のメモ<?= count($memos) ?>冊と、表紙の画像が全部消えます。元には戻せません。</p>
    <form method="POST" action="delete_all.php" onsubmit="return confirm('自分のメモ<?= count($memos) ?>件と、表紙の画像を全部消しますか？ 消すと、元に戻せません。')">
      <button type="submit" class="small danger">全部消す</button>
    </form>
    </details>
  <?php endif; ?>

  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a> <a href="contact.php">お問い合わせ</a></footer>
  <script>
    // メモがひらいているあいだは、うしろの画面へ移れないようにする
    document.querySelectorAll('.sheet').forEach((sheet) => {
      const lock = (on) => {
        for (const part of document.body.children) {
          if (part !== sheet) part.inert = on;
        }
      };
      sheet.addEventListener('toggle', (e) => { if (e.newState === 'open') lock(true); });
      sheet.addEventListener('beforetoggle', (e) => { if (e.newState === 'closed') lock(false); });
    });
  </script>
</body>
</html>
