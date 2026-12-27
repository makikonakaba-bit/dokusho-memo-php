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
     AND CONCAT_WS(' ', title, author, compare, abstract, discover, trend, fueki, impress, utsushi) LIKE :word
   ORDER BY read_date DESC, id DESC"
);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':word', '%' . $word . '%', PDO::PARAM_STR);

// ③ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('SQLError:' . print_r($stmt->errorInfo(), true));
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

// 前に読んだ一冊を、くじ引きで選んで $remember に入れる
$stmt = $pdo->prepare('SELECT * FROM dokusho_memos WHERE user_id = :user_id AND read_date < :today ORDER BY RAND() LIMIT 1');
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':today', date('Y-m-d'), PDO::PARAM_STR);
$status = $stmt->execute();
if ($status === false) {
  exit('SQLError:' . print_r($stmt->errorInfo(), true));
}
$remember = $stmt->fetch(PDO::FETCH_ASSOC);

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
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&display=swap">
  <link rel="stylesheet" href="style.css?v=9">
</head>
<body>
  <header class="head">
    <h1>ことのは図書館</h1>
    <nav class="tabs">
      <a href="index.php">書く</a>
      <a href="select.php" class="now">読み返す</a>
      <a href="tsundoku.php">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん　<a href="logout.php">ログアウト</a></p>
  </header>

  <?php if (($_GET['msg'] ?? '') === 'cover'): ?>
    <p class="msg">メモは書きとめました。画像は、しまえませんでした。JPEG・PNG・WebP の画像でためしてください。</p>
  <?php endif; ?>

  <form method="GET" action="select.php" class="line-form">
    <input type="search" name="word" value="<?= h($_GET['word'] ?? '') ?>" placeholder="例：言語化">
    <button type="submit">さがす</button>
  </form>

  <?php if ($word !== ''): ?>
    <p>「<?= h($word) ?>」でさがしました：<?= count($memos) ?>件　<a href="select.php">全部のメモを見る</a></p>
  <?php endif; ?>
  <?php // 前に読んだ一冊を、思い出す ?>
  <?php if ($word === '' && $remember !== false): ?>
    <div class="remember">
      <h2>前に読んだ一冊を、思い出す</h2>
      <p class="book">『<?= h($remember['title']) ?>』</p>
      <p class="sub"><?= h($remember['author']) ?></p>
      <p><?= h($ask) ?>ひと呼吸おいて、思い出してみましょう。</p>
      <?php if ($hint !== ''): ?>
        <details>
          <summary>ヒントを見る</summary>
          <p><?= h(mb_substr($hint, 0, 15)) ?>…</p>
        </details>
      <?php endif; ?>
      <div class="buttons">
        <button type="button" class="small" popovertarget="memo-<?= h($remember['id']) ?>">メモをひらく</button>
        <a class="small" href="select.php">ほかの本</a>
      </div>
    </div>
  <?php endif; ?>

  <?php // ⑤ 月ごとの棚に、メモを本の表紙として並べる（foreach と h() を使う） ?>
  <?php foreach ($months as $month => $month_memos): ?>
    <details class="month" open>
      <summary><?= h($month) ?>の棚（<?= count($month_memos) ?>件）</summary>
      <div class="shelf">
        <?php foreach ($month_memos as $memo): ?>
          <?php // 表紙：押すと、下の「ひらいたメモ」が出る（popovertarget と id を同じ名前にする） ?>
          <button type="button" class="cover c<?= crc32($memo['title']) % 6 ?><?= $memo['cover'] !== '' ? ' has-img' : '' ?>" popovertarget="memo-<?= h($memo['id']) ?>">
            <span class="cover-date"><?= date('n/j', strtotime($memo['read_date'])) ?></span>
            <?php if ($memo['cover'] !== ''): ?>
              <img src="covers/<?= h($memo['cover']) ?>" alt="<?= h($memo['title']) ?>">
            <?php else: ?>
              <span class="cover-title"><?= h($memo['title']) ?></span>
              <span class="cover-author"><?= h($memo['author']) ?></span>
            <?php endif; ?>
            <?php if ($memo['impress'] !== ''): ?>
              <span class="obi"><?= h($memo['impress']) ?></span>
            <?php endif; ?>
          </button>

          <?php // ひらいたメモ：ふだんはかくれている ?>
          <div class="sheet" id="memo-<?= h($memo['id']) ?>" popover>
            <h2><?= h($memo['title']) ?></h2>
            <p class="sub"><?= h($memo['read_date']) ?>　<?= h($memo['author']) ?>　<?= h($memo['kind']) ?></p>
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
              <a class="small" href="detail.php?id=<?= h($memo['id']) ?>">直す</a>
              <form method="POST" action="delete.php" onsubmit="return confirm('このメモを消しますか？ 消すと、元に戻せません。')">
                <input type="hidden" name="id" value="<?= h($memo['id']) ?>">
                <button type="submit" class="small">消す</button>
              </form>
              <button type="button" class="small" popovertarget="memo-<?= h($memo['id']) ?>">とじる</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <?php // 全部消す（メモがあって、言葉でさがしていないときだけ出す） ?>
  <?php if ($word === '' && count($memos) > 0): ?>
    <form method="POST" action="delete_all.php" class="all" onsubmit="return confirm('自分のメモ<?= count($memos) ?>件と、表紙の画像を全部消しますか？ 消すと、元に戻せません。')">
      <button type="submit" class="small">全部消す</button>
    </form>
  <?php endif; ?>

  <footer class="foot"><a href="guide.php">使い方ガイド</a>　<a href="privacy.php">プライバシーポリシー</a>　<a href="contact.php">お問い合わせ</a></footer>
</body>
</html>
