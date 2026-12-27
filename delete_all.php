<?php
// 全部消す（Delete）：ログインしている人のメモと、表紙の画像を、全部消す

// ① ファイルを読み込んで、ログインを確かめ、DB につなぐ
require_once 'functions.php';
require_once 'cover_save.php';
$user_id = require_login();
$pdo = db_conn();

// 「全部消す」ボタンから来たときだけ、先へ進む
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: select.php');
  exit();
}

// ② 消す前に、自分の表紙の画像の名前を、全部聞いておく
$stmt = $pdo->prepare('SELECT cover FROM dokusho_memos WHERE user_id = :user_id');
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$covers = $stmt->fetchAll(PDO::FETCH_COLUMN);

// ③ 自分のメモを、全部消す
$stmt = $pdo->prepare('DELETE FROM dokusho_memos WHERE user_id = :user_id');
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();

// ④ 表紙の画像も、全部消す
foreach ($covers as $cover) {
  delete_cover($cover);
}

// ⑤ 読み返す画面へ移る
header('Location: select.php');
exit();