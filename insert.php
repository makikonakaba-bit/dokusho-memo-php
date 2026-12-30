<?php
// 書きとめる（Create）：index.php から送られてきたメモを、dokusho_memos の表に1行ふやす

// ① functions.php を読み込んで、ログインを確かめる
require_once 'functions.php';
require_once 'cover_save.php';
require_once 'koto_talk.php';
$user_id = require_login();

// ② 送られてきた内容を受け取る（$_POST）
$read_date    = $_POST['read_date'];
$title        = $_POST['title'];
$author       = $_POST['author'];
$kind         = $_POST['kind'];
$compare      = $_POST['compare'];
$abstract     = $_POST['abstract'];
$discover     = $_POST['discover'];
$trend        = $_POST['trend'];
$fueki        = $_POST['fueki'];
$neta         = $_POST['neta'] ?? '';
$impress      = $_POST['impress'];
$utsushi      = $_POST['utsushi'];
$utsushi_page = $_POST['utsushi_page'];
// 題名が空なら、しまわずに、ここで終わる
if (trim(mb_convert_kana($title, 's')) === '') {
  exit('本のタイトルが、まだ書かれていません。ブラウザーの「戻る」を押して、タイトルを書いてください。');
}
$koto         = koto_pack_talk($_POST['koto'] ?? '');   // ことのはとの対話を、しまう形に整える
$cover        = save_cover($_FILES['cover'] ?? null);   // 表紙の画像をしまって、名前を受け取る

// ③ DB につなぐ（db_conn() を使う）
$pdo = db_conn();

// ④ SQL文の準備（だれのメモか、user_id もいっしょに入れる）
$stmt = $pdo->prepare(
  'INSERT INTO dokusho_memos
    (user_id, read_date, title, author, kind, cover, compare, abstract, discover, trend, fueki,
     neta, impress, utsushi, utsushi_page, koto, created_at, updated_at)
   VALUES
    (:user_id, :read_date, :title, :author, :kind, :cover, :compare, :abstract, :discover, :trend, :fueki,
     :neta, :impress, :utsushi, :utsushi_page, :koto, now(), now())'
);

// ⑤ :title などの場所に、受け取った内容を入れる（bindValue）
$stmt->bindValue(':user_id',      $user_id,      PDO::PARAM_INT);
$stmt->bindValue(':read_date',    $read_date,    PDO::PARAM_STR);
$stmt->bindValue(':title',        $title,        PDO::PARAM_STR);
$stmt->bindValue(':author',       $author,       PDO::PARAM_STR);
$stmt->bindValue(':kind',         $kind,         PDO::PARAM_STR);
$stmt->bindValue(':cover',        $cover,        PDO::PARAM_STR);
$stmt->bindValue(':compare',      $compare,      PDO::PARAM_STR);
$stmt->bindValue(':abstract',     $abstract,     PDO::PARAM_STR);
$stmt->bindValue(':discover',     $discover,     PDO::PARAM_STR);
$stmt->bindValue(':trend',        $trend,        PDO::PARAM_STR);
$stmt->bindValue(':fueki',        $fueki,        PDO::PARAM_STR);
$stmt->bindValue(':neta',         $neta,         PDO::PARAM_STR);
$stmt->bindValue(':impress',      $impress,      PDO::PARAM_STR);
$stmt->bindValue(':utsushi',      $utsushi,      PDO::PARAM_STR);
$stmt->bindValue(':utsushi_page', $utsushi_page, PDO::PARAM_STR);
$stmt->bindValue(':koto',         $koto,         PDO::PARAM_STR);

// ⑥ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('ごめんなさい。うまくいきませんでした。少し待ってから、もう一度ためしてください。');
}

// 積読リストから来た本なら、積読リストから外す
$tsundoku_id = (int)($_POST['tsundoku_id'] ?? 0);
$stmt = $pdo->prepare('DELETE FROM dokusho_tsundoku WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':id',      $tsundoku_id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id,     PDO::PARAM_INT);
$stmt->execute();

// ⑦ 読み返す画面へ移る
// （画像をえらんだのに、しまえなかったときは、お知らせを付ける）
$failed = ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && $cover === '';
header('Location: select.php' . ($failed ? '?msg=cover' : '?msg=saved'));
exit();