<?php
// お問い合わせの画面（ログインしていなくても使える）：「送る」を押すと、contact_act.php に送る
require_once 'functions.php';

// お知らせの一覧（contact_act.php から、?msg=○○ でもどってくる）
$messages = [
  'done'  => '送りました。ありがとうございます。',
  'empty' => '内容を書いてください。',
  'long'  => '長すぎます。内容は2000字までにしてください。',
];
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜お問い合わせ</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=17">
</head>
<body>
  <header class="head">
    <p class="brand"><img src="img/logo.svg" alt="">ことのは図書館</p>
    <nav class="tabs"><a href="index.php">アプリにもどる</a></nav>
  </header>
  <h1>お問い合わせ</h1>

  <?php if (is_string($msg) && isset($messages[$msg])): ?>
    <p class="msg" role="status"><?= h($messages[$msg]) ?></p>
  <?php endif; ?>

  <?php if ($msg !== 'done'): ?>
    <p class="lead">困ったこと、感想、会員をやめたいときなど、お知らせください。パスワードは書かないでください。</p>
    <form method="POST" action="contact_act.php" class="write">
      <p>
        <label for="name">お名前<small>書かなくても大丈夫です</small></label>
        <input type="text" id="name" name="name" maxlength="50" autocomplete="name">
      </p>
      <p>
        <label for="email">メールアドレス<small>お返事がいらないときは、空のままで</small></label>
        <input type="email" id="email" name="email" maxlength="200" autocomplete="email">
      </p>
      <p>
        <label for="message">内容<small>必ず書きます。2000字まで</small></label>
        <textarea id="message" name="message" rows="8" maxlength="2000" required></textarea>
      </p>
      <?php // 機械の迷惑な送信を見分ける欄（人には見えないので、空のまま届く） ?>
      <input type="text" name="website" hidden tabindex="-1" autocomplete="off">
      <button type="submit">送る</button>
    </form>
  <?php endif; ?>
  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a></footer>
</body>
</html>
