<?php
// 書く画面（Create の入口）
// 「書きとめる」を押すと、入力した内容を insert.php に送る
require_once 'functions.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
require_once 'sayings.php';

// 今日の言葉を選ぶ（2026年1月1日から何日たったかで決める）
$days   = intdiv(strtotime('today') - strtotime('2026-01-01'), 60 * 60 * 24);
$saying = SAYINGS[$days % count(SAYINGS)];  
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜書く</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&display=swap">
  <link rel="stylesheet" href="style.css?v=8">
  <link rel="stylesheet" href="koto.css?v=2">
</head>
<body>
  <header class="head">
    <h1>ことのは図書館</h1>
    <nav class="tabs">
      <a href="index.php" class="now">書く</a>
      <a href="select.php">読み返す</a>
      <a href="tsundoku.php">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん　<a href="logout.php">ログアウト</a></p>
  </header>
  <p class="today"><?= h($saying[0]) ?><span>― <?= h($saying[1]) ?></span></p>
  <?php // ① フォームをはじめる（送り先は insert.php） ?>
  <form method="POST" action="insert.php" class="write" enctype="multipart/form-data">

  <?php // ② 本の情報（読んだ日・タイトル・著者・読んだ形） ?>
  <p>
    <label for="read_date">読んだ日</label>
       <input type="date" id="read_date" name="read_date" value="<?= h(date('Y-m-d')) ?>" required>
  </p>
  <p>
    <label for="title">本のタイトル</label>
    <input type="text" id="title" name="title" maxlength="200" required>
  </p>
  <p>
    <label for="author">著者</label>
    <input type="text" id="author" name="author" maxlength="200">
  </p>
  <p>
    読んだ形
    <label><input type="radio" name="kind" value="紙の本" checked> 紙の本</label>
    <label><input type="radio" name="kind" value="Kindle"> Kindle</label>
  </p>
  <p>
    <label for="cover">表紙の画像（なくても大丈夫です）</label>
    <input type="file" id="cover" name="cover" accept="image/*">
  </p>
  <?php // ③ ５つの視点（比較・抽象・発見・流行・不易） ?>
    <?php foreach (LENSES as $key => $lens): ?>
    <p class="lens">
      <label for="<?= $key ?>"><?= $lens[0] ?></label><br>
      <?= $lens[1] ?><br>
      <textarea id="<?= $key ?>" name="<?= $key ?>" rows="4" cols="50"></textarea>
    </p>
  <?php endforeach; ?>

  <?php // ④ ハイライトと、書き写した文章・そのページ ?>
  <p>
    <label for="impress">ハイライト</label><br>
    <textarea id="impress" name="impress" rows="4" cols="50"></textarea>
  </p>
  <p>
    <label for="utsushi">書き写し</label><br>
    <textarea id="utsushi" name="utsushi" rows="4" cols="50"></textarea>
  </p>
  <p>
    <label for="utsushi_page">ページ</label>
    <input type="text" id="utsushi_page" name="utsushi_page" maxlength="8">
  </p>

  <?php // ⑤ 「書きとめる」ボタンと、フォームをとじる ?>
  <button type="submit">書きとめる</button>
  </form>
  <footer class="foot"><a href="guide.php">使い方ガイド</a>　<a href="privacy.php">プライバシーポリシー</a>　<a href="contact.php">お問い合わせ</a></footer>
  <script src="write.js?v=2"></script>
  <script src="koto.js?v=4"></script>
</body>
</html>
