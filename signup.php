<?php
// 会員になる画面：「登録する」を押すと、signup_act.php に送る
require_once 'functions.php';

// お知らせの一覧（signup_act.php から、?msg=○○ でもどってくる）
$messages = [
  'done'   => '登録できました。',
  'name'   => '名前は、1文字から50文字までで入れてください。',
  'short'  => 'パスワードは、8文字以上にしてください。',
  'long'   => 'パスワードが長すぎます。もう少し短くしてください。',
  'differ' => '2回のパスワードが、ちがっています。',
  'secret' => '合言葉がちがいます。もう一度入れてください。',
  'used'   => 'その名前は、もう使われています。別の名前にしてください。',
];
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜会員になる</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=17">
</head>
<body>
  <header class="head">
    <p class="brand big"><img src="img/logo.svg" alt="">ことのは図書館</p>
  </header>
  <h1>会員になる</h1>

  <?php if (isset($messages[$msg])): ?>
    <p class="msg" role="status"><?= h($messages[$msg]) ?></p>
  <?php endif; ?>

  <?php if ($msg === 'done'): ?>
    <p><a class="small main" href="login.php">ログインへ進む</a></p>
  <?php else: ?>
    <form method="POST" action="signup_act.php" class="write member">
      <p>
        <label for="name">名前<small>ログインのときに使います</small></label>
        <input type="text" id="name" name="name" maxlength="50" required autocomplete="username">
      </p>
      <p>
        <label for="password">パスワード<small>8文字以上</small></label>
        <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
      </p>
      <p>
        <label for="password2">パスワードをもう一度</label>
        <input type="password" id="password2" name="password2" minlength="8" required autocomplete="new-password">
      </p>
      <p>
        <label for="aikotoba">合言葉<small>知っている方だけが、会員になれます</small></label>
        <input type="password" id="aikotoba" name="aikotoba" required autocomplete="off">
      </p>
      <button type="submit">登録する</button>
    </form>
    <p class="next">もう会員の方は、<a href="login.php">ログイン</a>へ進んでください。</p>
  <?php endif; ?>
  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a> <a href="contact.php">お問い合わせ</a></footer>
</body>
</html>
