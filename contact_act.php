<?php
// お問い合わせを送る（Create）：contact.php から送られてきた内容を、dokusho_contacts の表に1行ふやす

// ① functions.php を読み込む
require_once 'functions.php';

// お知らせを付けて、contact.php にもどる関数
function back($msg) {
  header('Location: contact.php?msg=' . $msg);
  exit();
}

// ② 送られてきた内容を受け取る
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

// ③ 見えない欄に何か入っていたら、機械からの送信なので、しまわない
if (($_POST['website'] ?? '') !== '') back('done');

// ④ 正しく入っているか確かめる
if ($message === '') back('empty');
if (mb_strlen($name) > 50 || mb_strlen($email) > 200 || mb_strlen($message) > 2100) back('long');

// ⑤ SQL文の準備と、中身を入れる
$pdo = db_conn();
$stmt = $pdo->prepare(
  'INSERT INTO dokusho_contacts (name, email, message, created_at)
   VALUES (:name, :email, :message, now())'
);
$stmt->bindValue(':name',    $name,    PDO::PARAM_STR);
$stmt->bindValue(':email',   $email,   PDO::PARAM_STR);
$stmt->bindValue(':message', $message, PDO::PARAM_STR);

// ⑥ 実行する
$status = $stmt->execute();
if ($status === false) {
  exit('送れませんでした。少し時間をおいて、もう一度お願いします。');
}

// ⑦ お知らせを付けて、もどる
back('done');