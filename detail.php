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
  exit('ごめんなさい。うまくいきませんでした。少し待ってから、もう一度ためしてください。');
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
  <title>ことのは図書館・読書メモ（PHP版）｜修正</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@500;700&family=Zen+Antique+Soft&display=swap">
  <link rel="icon" type="image/png" href="img/icon.png">
  <link rel="stylesheet" href="style.css?v=17">
  <link rel="stylesheet" href="koto.css?v=4">
</head>
<body>
  <header class="head">
    <p class="brand"><img src="img/logo.svg" alt="">ことのは図書館</p>
    <nav class="tabs">
      <a href="index.php">書く</a>
      <a href="select.php">読み返す</a>
      <a href="tsundoku.php">積読リスト</a>
    </nav>
    <p class="who"><?= h($_SESSION['name']) ?>さん <a href="logout.php">ログアウト</a></p>
  </header>
  <h1>メモを修正</h1>

  <?php 
  
  // ⑥ フォーム（送り先は update.php。欄に、いまの内容を入れておく） ?>
  <form method="POST" action="update.php" class="write" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= h($memo['id']) ?>">
    <?php // しまってある対話（koto.js が読みこんで、続きから話せるようにする） ?>
    <input type="hidden" name="koto" value="<?= h($memo['koto']) ?>">
    <div class="field">
      <label for="read_date">読んだ日<small>必ず書きます</small></label>
      <input type="date" id="read_date" name="read_date" value="<?= h($memo['read_date']) ?>" required>
    </div>
    <div class="field">
      <label for="title">本のタイトル<small>必ず書きます</small></label>
      <input type="text" id="title" name="title" maxlength="200" value="<?= h($memo['title']) ?>" required>
    </div>
    <div class="field">
      <label for="author">著者</label>
      <input type="text" id="author" name="author" maxlength="200" value="<?= h($memo['author']) ?>">
    </div>
    <div class="field" role="radiogroup" aria-labelledby="kind-name">
    <span class="name" id="kind-name">読んだ形</span>
    <div class="choices">
      <label><input type="radio" name="kind" value="紙の本" <?= $memo['kind'] === '紙の本' ? 'checked' : '' ?>> 紙の本</label>
      <label><input type="radio" name="kind" value="Kindle" <?= $memo['kind'] === 'Kindle' ? 'checked' : '' ?>> Kindle</label>
    </div>
  </div>
    <div class="field">
      <label for="cover">表紙の画像<small>変えるときだけ、えらびます</small></label>
      <?php if ($memo['cover'] !== ''): ?>
        <img class="now-cover" src="covers/<?= h($memo['cover']) ?>" alt="いまの表紙">
        <label class="check"><input type="checkbox" name="cover_remove" value="1"> 画像を外す</label>
      <?php endif; ?>
      <input type="file" id="cover" name="cover" accept="image/*">
    </div>
    <h2>心に残ったこと</h2>
    <p class="lead">書きたいところだけで大丈夫です。あとから書き足せます。</p>

    <div class="field">
      <label for="impress">ハイライト</label>
      <p class="help">いちばん心に残ったことを、ひとこと。本だなの表紙にも出ます。</p>
      <textarea id="impress" name="impress" rows="4"><?= h($memo['impress']) ?></textarea>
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
        <textarea id="<?= $key ?>" name="<?= $key ?>" rows="4"><?= h($memo[$key]) ?></textarea>
      </div>
    <?php endforeach; ?>

    <h2>話の種<span aria-hidden="true">🌱</span></h2>
    <p class="lead">この本のことを、だれかに話すとしたら？ ひとことで書いてみましょう。</p>
    <div class="field">
      <label for="neta">人に話すなら</label>
      <textarea id="neta" name="neta" rows="4" maxlength="400"><?= h($memo['neta']) ?></textarea>
    </div>

    <h2>書き写し</h2>
    <p class="lead">心に残った文章を、本を見ながら、一字ずつ書き写します。</p>
    <div class="field">
      <label for="utsushi">書き写した文章</label>
      <textarea id="utsushi" name="utsushi" rows="4"><?= h($memo['utsushi']) ?></textarea>
    </div>
    <div class="field">
      <label for="utsushi_page">その文章のページ</label>
      <input type="text" id="utsushi_page" name="utsushi_page" maxlength="8" value="<?= h($memo['utsushi_page']) ?>">
    </div>
    <button type="submit">保存する</button>
  </form>
  <footer class="foot"><a href="guide.php">使い方ガイド</a> <a href="privacy.php">プライバシーポリシー</a> <a href="contact.php">お問い合わせ</a></footer>
  <script src="write.js?v=6"></script>
  <script src="koto.js?v=6"></script>
</body>
</html>
