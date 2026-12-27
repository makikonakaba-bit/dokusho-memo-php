<?php
// ログインの確認：名前とパスワードを確かめて、番号札を渡す

// ① functions.php を読み込んで、セッションを始める
require_once 'functions.php';
open_session();

// ② 名前とパスワードを受け取る
$name     = trim($_POST['name'] ?? '');
$password = $_POST['password'] ?? '';

// ③ その名前の人を、dokusho_users からさがす
$pdo = db_conn();
$stmt = $pdo->prepare('SELECT * FROM dokusho_users WHERE name = :name');
$stmt->bindValue(':name', $name, PDO::PARAM_STR);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ④ いない、またはパスワードがちがうなら、お知らせを付けてもどる
if ($user === false || !password_verify($password, $user['password'])) {
  header('Location: login.php?msg=ng');
  exit();
}

// ⑤ 番号札を渡す（セッションに、会員番号と名前を入れる）
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['name']    = $user['name'];

// ⑥ 読み返す画面へ移る
header('Location: select.php');
exit();