<?php
// 消す（Delete）：select.php の「消す」から送られてきた番号のメモを、dokusho_memos から消す

// ① functions.php を読み込んで、ログインを確かめ、DB につなぐ
require_once 'functions.php';
require_once 'cover_save.php';
$user_id = require_login();
$pdo = db_conn();

// ② どのメモか、番号を受け取る（$_POST['id']）
$id = $_POST['id'];

// 消す前に、表紙の画像の名前を聞いておく
$stmt = $pdo->prepare('SELECT cover FROM dokusho_memos WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':id',      $id,      PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$cover = (string)$stmt->fetchColumn();   // なければ空になる

// ③ その番号で、しかも自分のメモだけを消す
$stmt = $pdo->prepare('DELETE FROM dokusho_memos WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':id',      $id,      PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);

// ④ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('SQLError:' . print_r($stmt->errorInfo(), true));
}

// 表紙の画像も消す
delete_cover($cover);

// ⑤ 読み返す画面へ移る
header('Location: select.php?msg=deleted');
exit();