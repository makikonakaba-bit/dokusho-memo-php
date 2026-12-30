<?php
// 書く画面（Create の入口）
// 「保存する」を押すと、入力した内容を insert.php に送る
require_once 'functions.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
require_once 'sayings.php';

// 今日の言葉を選ぶ（2026年1月1日から何日たったかで決める）
$days   = intdiv(strtotime('today') - strtotime('2026-01-01'), 60 * 60 * 24);
$saying = SAYINGS[$days % count(SAYINGS)];  

// 積読リストの「読み終わった」から来たとき、その本を取り出して $book に入れる
$tsundoku_id = (int)($_GET['tsundoku'] ?? 0);
$pdo  = db_conn();
$stmt = $pdo->prepare('SELECT * FROM dokusho_tsundoku WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':id',      $tsundoku_id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id,     PDO::PARAM_INT);
$stmt->execute();
$book = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ことのは図書館・読書メモ（PHP版）｜書く</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=18">
  <link rel="stylesheet" href="koto.css?v=4">
</head>
<body>
  <header class="head">
    <p class="brand"><img src="img/logo.svg" alt="">ことのは図書館</p>
    <nav class="tabs">
      <a href="index.php" class="now" aria-current="page">書く</a>
      <a href="select.php">読み返す</a>
      <a href="tsundoku.php">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん <a href="logout.php">ログアウト</a></p>
  </header>
  <p class="today"><?= h($saying[0]) ?><span>― <?= h($saying[1]) ?></span></p>
  <h1>読んだ本のことを、書く</h1>
  <p class="lead">本のタイトルだけでも大丈夫です。書いたら、いちばん下の「保存する」を押します。</p>
  <?php // ① フォームをはじめる（送り先は insert.php） ?>
  <form method="POST" action="insert.php" class="write" enctype="multipart/form-data">
  <?php if ($book !== false): ?>
    <?php // 積読リストから来たとき：本の番号もいっしょに送る（保存したら、積読リストから外すため） ?>
    <input type="hidden" name="tsundoku_id" value="<?= h($book['id']) ?>">
  <?php endif; ?>

  <?php // ② 本の情報（読んだ日・タイトル・著者・読んだ形） ?>
  <div class="field">
    <label for="read_date">読んだ日<small>必ず書きます</small></label>
       <input type="date" id="read_date" name="read_date" value="<?= h(date('Y-m-d')) ?>" required>
  </div>
  <div class="field">
    <label for="title">本のタイトル<small>必ず書きます</small></label>
    <input type="text" id="title" name="title" maxlength="200" value="<?= h($book['title'] ?? '') ?>" required>
  </div>
  <div class="field">
    <label for="author">著者</label>
    <input type="text" id="author" name="author" maxlength="200" value="<?= h($book['author'] ?? '') ?>">
  </div>
  <div class="field" role="radiogroup" aria-labelledby="kind-name">
    <span class="name" id="kind-name">読んだ形</span>
    <div class="choices">
    <label><input type="radio" name="kind" value="紙の本" checked> 紙の本</label>
    <label><input type="radio" name="kind" value="Kindle"> Kindle</label>
    </div>
  </div>
  <div class="field">
    <label for="cover">表紙の画像<small>なくても大丈夫です</small></label>
    <input type="file" id="cover" name="cover" accept="image/*">
  </div>
  <?php // ③ ５つの視点（比較・抽象・発見・流行・不易） ?>
    <h2>心に残ったこと</h2>
    <p class="lead">書きたいところだけで大丈夫です。あとから書き足せます。</p>

    <div class="field">
      <label for="impress">ハイライト</label>
      <p class="help">いちばん心に残ったことを、ひとこと。本だなの表紙にも出ます。</p>
      <textarea id="impress" name="impress" rows="4"></textarea>
    </div>

    <h2>5つの視点</h2>
    <p class="lead">読んだ本は、料理の素材です。ひとつ選んで、自分の味をつけてみましょう。</p>
    <?php foreach (LENSES as $key => $lens): ?>
      <?php if ($key === 'compare'): ?><h3 class="lens-group">まずは、ここから</h3><?php endif; ?>
      <?php if ($key === 'trend'): ?><h3 class="lens-group">なれてきたら</h3><?php endif; ?>
      <div class="lens">
        <label for="<?= $key ?>"><?= $lens[0] ?></label>
        <p class="what"><?= $lens[2] ?></p>
        <p class="help"><?= $lens[1] ?></p>
        <textarea id="<?= $key ?>" name="<?= $key ?>" rows="4"></textarea>
      </div>
    <?php endforeach; ?>

    <h2>話の種<span aria-hidden="true">🌱</span></h2>
    <p class="lead">この本のことを、だれかに話すとしたら？ ひとことで書いてみましょう。</p>
    <div class="field">
      <label for="neta">人に話すなら</label>
      <textarea id="neta" name="neta" rows="4" maxlength="400"></textarea>
    </div>

    <h2>書き写し</h2>
    <p class="lead">心に残った文章を、本を見ながら、一字ずつ書き写します。</p>
    <div class="field">
      <label for="utsushi">書き写した文章</label>
      <textarea id="utsushi" name="utsushi" rows="4"></textarea>
    </div>
    <div class="field">
      <label for="utsushi_page">その文章のページ</label>
      <input type="text" id="utsushi_page" name="utsushi_page" maxlength="8">
    </div>

  <?php // ⑤ 「保存する」ボタンと、フォームをとじる ?>
  <button type="submit">保存する</button>
  </form>
  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a> <a href="contact.php">お問い合わせ</a></footer>
  <script src="write.js?v=6"></script>
  <script src="koto.js?v=6"></script>
</body>
</html>
