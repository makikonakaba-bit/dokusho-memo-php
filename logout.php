<?php
// ログアウト：番号札を捨てて、ログインの画面へもどる

// ① functions.php を読み込んで、セッションを始める（だれの番号札かを思い出す）
require_once 'functions.php';
open_session();

// ② 番号札を捨てる
$_SESSION = [];
session_destroy();

// ③ ログインの画面へ移る
header('Location: login.php?msg=out');
exit();
