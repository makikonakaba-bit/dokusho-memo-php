<?php
// ログインの画面：「ログイン」を押すと、login_act.php に送る
require_once 'functions.php';

// お知らせの一覧（?msg=○○ でもどってくる）
$messages = [
  'ng'  => '名前かパスワードが、ちがっています。',
  'out' => 'ログアウトしました。',
];
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜ログイン</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=17">
</head>
<body>
  <header class="head">
    <p class="brand big"><img src="img/logo.svg" alt="">ことのは図書館</p>
  </header>
  <h1>ログイン</h1>

  <?php if (isset($messages[$msg])): ?>
    <p class="msg" role="status"><?= h($messages[$msg]) ?></p>
  <?php endif; ?>

  <form method="POST" action="login_act.php" class="write member">
    <p>
      <label for="name">名前</label>
      <input type="text" id="name" name="name" maxlength="50" required autocomplete="username">
    </p>
    <p>
      <label for="password">パスワード</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </p>
    <button type="submit">ログイン</button>
  </form>
  <p class="next">はじめての方は、先に会員になります。</p>
  <p><a class="small" href="signup.php">会員になる</a></p>
  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a> <a href="contact.php">お問い合わせ</a></footer>
</body>
</html>
