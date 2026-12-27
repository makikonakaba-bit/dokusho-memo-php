<?php
// 積読から消す（Delete）：tsundoku.php の「消す」から送られてきた番号の本を、dokusho_tsundoku から消す

// ① functions.php を読み込んで、DB につなぐ
require_once 'functions.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）
$pdo = db_conn();

// ② どの本か、番号を受け取る
$id = $_POST['id'];

// ③ SQL文の準備（DELETE FROM dokusho_tsundoku WHERE id = :id）と、番号を入れる
$stmt = $pdo->prepare('DELETE FROM dokusho_tsundoku WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);

// ④ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('SQLError:' . print_r($stmt->errorInfo(), true));
}

// ⑤ 積読リストの画面へ移る
header('Location: tsundoku.php');
exit();
