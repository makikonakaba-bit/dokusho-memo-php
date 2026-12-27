<?php
// 積読に足す（Create）：tsundoku.php から送られてきた本を、dokusho_tsundoku の表に1行ふやす

// ① functions.php を読み込んで、DB につなぐ
require_once 'functions.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
$pdo = db_conn();

// ② 送られてきたタイトルと著者を受け取る
$title  = $_POST['title'];
$author = $_POST['author'];

// ③ SQL文の準備（INSERT INTO dokusho_tsundoku ...）と、中身を入れる
$stmt = $pdo->prepare(
  'INSERT INTO dokusho_tsundoku (user_id, title, author, created_at)
   VALUES (:user_id, :title, :author, now())'
);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':title',  $title,  PDO::PARAM_STR);
$stmt->bindValue(':author', $author, PDO::PARAM_STR);

// ④ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('SQLError:' . print_r($stmt->errorInfo(), true));
}

// ⑤ 積読リストの画面へ移る
header('Location: tsundoku.php');
exit();
