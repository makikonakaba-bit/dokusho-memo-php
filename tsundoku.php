<?php
// 積読リストの画面：まだ読んでいない本を並べる。本を足す欄もここに置く

// ① functions.php を読み込んで、DB につなぐ
require_once 'functions.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
$pdo = db_conn();

// ② 積読の本を、足した順に全部取り出して $books に入れる
$stmt = $pdo->prepare('SELECT * FROM dokusho_tsundoku WHERE user_id = :user_id ORDER BY id');
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$status = $stmt->execute();
if ($status === false) {
  exit('ごめんなさい。うまくいきませんでした。少し待ってから、もう一度ためしてください。');
}
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜積読リスト</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=18">
</head>
<body>
  <header class="head">
    <p class="brand"><img src="img/logo.svg" alt="">ことのは図書館</p>
    <nav class="tabs">
      <a href="index.php">書く</a>
      <a href="select.php">読み返す</a>
      <a href="tsundoku.php" class="now" aria-current="page">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん <a href="logout.php">ログアウト</a></p>
  </header>

  <h1>積読リスト</h1>
  <p class="lead">手もとにあって、まだ読んでいない本を並べておけます。読んだら「読み終わった」を押すと、メモを書けます。</p>

  <?php // ③ 本を足すフォーム（送り先は tsundoku_insert.php） ?>
  <form method="POST" action="tsundoku_insert.php" class="line-form">
    <label>本のタイトル
      <input type="text" name="title" maxlength="200" required>
    </label>
    <label>著者
      <input type="text" name="author" maxlength="200">
    </label>
    <button type="submit">リストに足す</button>
  </form>

  <?php // ④ 本を1冊ずつ並べる（「読み終わった」は index.php に番号を送る） ?>
  <?php if ($books === []): ?>
    <p class="empty">まだ、本がありません。上の欄にタイトルを書いて、「リストに足す」を押してください。</p>
  <?php else: ?>
  <ul class="books">
    <?php foreach ($books as $book): ?>
      <li>
        <div class="t">
          <b><?= h($book['title']) ?></b>
          <span class="sub"><?= h($book['author']) ?></span>
        </div>
        <a class="small main" href="index.php?tsundoku=<?= h($book['id']) ?>">読み終わった</a>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php // ⑤ まちがえて足した本を消すところ（ふだんは、たたんでおく） ?>
  <details class="tidy">
    <summary>読まずに、リストから消す</summary>
    <ul class="books">
      <?php foreach ($books as $book): ?>
        <li>
          <div class="t"><b><?= h($book['title']) ?></b></div>
          <form method="POST" action="tsundoku_delete.php" onsubmit="return confirm('この本を積読リストから消しますか？')">
            <input type="hidden" name="id" value="<?= h($book['id']) ?>">
            <button type="submit" class="small danger">消す</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>
  <?php endif; ?>
  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a> <a href="contact.php">お問い合わせ</a></footer>
</body>
</html>
