<?php
// 直す画面（Update の入口）：えらんだメモを1つ取り出して、欄に入れた形で見せる
// 「直す」を押すと、内容を update.php に送る

// ① functions.php を読み込んで、DB につなぐ
require_once 'functions.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
$pdo = db_conn();

// ② どのメモか、番号を受け取る（$_GET['id']）
$id = $_GET['id'];

// ③ SQL文の準備（SELECT ... WHERE id = :id）と、番号を入れる
$stmt = $pdo->prepare('SELECT * FROM dokusho_memos WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);

// ④ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('SQLError:' . print_r($stmt->errorInfo(), true));
}

// ⑤ メモを1つ取り出して $memo に入れる（なければ、文を出して終わる）
$memo = $stmt->fetch(PDO::FETCH_ASSOC);
if ($memo === false) {
  exit('メモが見つかりませんでした。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜直す</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&display=swap">
  <link rel="stylesheet" href="style.css?v=9">
  <link rel="stylesheet" href="koto.css?v=2">
</head>
<body>
  <header class="head">
    <h1>ことのは図書館</h1>
    <nav class="tabs">
      <a href="index.php">書く</a>
      <a href="select.php">読み返す</a>
      <a href="tsundoku.php">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん　<a href="logout.php">ログアウト</a></p>
  </header>
  <h2>メモを直す</h2>

  <?php 
  
  // ⑥ フォーム（送り先は update.php。欄に、いまの内容を入れておく） ?>
  <form method="POST" action="update.php" class="write" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= h($memo['id']) ?>">
    <?php // しまってある対話（koto.js が読みこんで、続きから話せるようにする） ?>
    <input type="hidden" name="koto" value="<?= h($memo['koto']) ?>">
    <p>
      <label for="read_date">読んだ日</label>
      <input type="date" id="read_date" name="read_date" value="<?= h($memo['read_date']) ?>" required>
    </p>
    <p>
      <label for="title">本のタイトル</label>
      <input type="text" id="title" name="title" maxlength="200" value="<?= h($memo['title']) ?>" required>
    </p>
    <p>
      <label for="author">著者</label>
      <input type="text" id="author" name="author" maxlength="200" value="<?= h($memo['author']) ?>">
    </p>
    <p>
      読んだ形
      <label><input type="radio" name="kind" value="紙の本" <?= $memo['kind'] === '紙の本' ? 'checked' : '' ?>> 紙の本</label>
      <label><input type="radio" name="kind" value="Kindle" <?= $memo['kind'] === 'Kindle' ? 'checked' : '' ?>> Kindle</label>
    </p>
    <p>
      <label for="cover">表紙の画像（変えるときだけ、えらびます）</label>
      <?php if ($memo['cover'] !== ''): ?>
        <img class="now-cover" src="covers/<?= h($memo['cover']) ?>" alt="いまの表紙">
        <label><input type="checkbox" name="cover_remove" value="1"> 画像を外す</label>
      <?php endif; ?>
      <input type="file" id="cover" name="cover" accept="image/*">
    </p>
    <?php foreach (LENSES as $key => $lens): ?>
      <p class="lens">
        <label for="<?= $key ?>"><?= $lens[0] ?></label><br>
        <?= $lens[1] ?><br>
        <textarea id="<?= $key ?>" name="<?= $key ?>" rows="4" cols="50"><?= h($memo[$key]) ?></textarea>
      </p>
    <?php endforeach; ?>
    <p>
      <label for="impress">ハイライト</label><br>
      <textarea id="impress" name="impress" rows="4" cols="50"><?= h($memo['impress']) ?></textarea>
    </p>
    <p>
      <label for="utsushi">書き写し</label><br>
      <textarea id="utsushi" name="utsushi" rows="4" cols="50"><?= h($memo['utsushi']) ?></textarea>
    </p>
    <p>
      <label for="utsushi_page">ページ</label>
      <input type="text" id="utsushi_page" name="utsushi_page" maxlength="8" value="<?= h($memo['utsushi_page']) ?>">
    </p>
    <button type="submit">直す</button>
  </form>
  <footer class="foot"><a href="guide.php">使い方ガイド</a>　<a href="privacy.php">プライバシーポリシー</a>　<a href="contact.php">お問い合わせ</a></footer>
  <script src="write.js?v=2"></script>
  <script src="koto.js?v=4"></script>
</body>
</html>
