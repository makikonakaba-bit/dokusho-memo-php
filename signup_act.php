<?php
// 会員になる（Create）：signup.php から送られてきた人を、dokusho_users の表に1行ふやす

// ① functions.php と、合言葉を読み込む
require_once 'functions.php';
require 'ai_key.php';

// お知らせを付けて、signup.php にもどる関数
function back($msg) {
  header('Location: signup.php?msg=' . $msg);
  exit();
}

// ② 名前・パスワード・合言葉を受け取る
$name      = trim($_POST['name'] ?? '');
$password  = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';
$answer    = trim($_POST['aikotoba'] ?? '');

// ③ 合言葉が合っているか確かめる（ちがったら、ここで終わり）
if (!hash_equals($aikotoba, $answer)) back('secret');

// ④ 正しく入っているか確かめる（だめなら、お知らせを付けてもどる）
if ($name === '' || mb_strlen($name) > 50) back('name');
if (mb_strlen($password) < 8) back('short');
if (strlen($password) > 72) back('long');
if ($password !== $password2) back('differ');

// ⑤ パスワードを、読めない形に変える
$hash = password_hash($password, PASSWORD_DEFAULT);

// ⑥ SQL文の準備と、中身を入れる
$pdo = db_conn();
$stmt = $pdo->prepare('INSERT INTO dokusho_users (name, password, created_at) VALUES (:name, :password, now())');
$stmt->bindValue(':name',     $name, PDO::PARAM_STR);
$stmt->bindValue(':password', $hash, PDO::PARAM_STR);

// ⑦ 実行する（同じ名前の人がいたら、お知らせを付けてもどる）
try {
  $stmt->execute();
} catch (PDOException $e) {
  if ($e->getCode() === '23000') back('used');
  exit('登録できませんでした。少し時間をおいて、もう一度押してください。');
}

// ⑧ 登録できたお知らせを出す
back('done');