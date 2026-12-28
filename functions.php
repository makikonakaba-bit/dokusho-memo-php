<?php
// いろいろなファイルから使う関数を、まとめておくファイル
date_default_timezone_set('Asia/Tokyo');

// ５つの視点の一覧（表の列の名前 => [画面に出す名前, 問いかけ, 何をするか]）
const LENSES = [
  'compare'  => ['比較', '何か思い出した作品はありますか？ 比べてみると、何が違いますか？', 'ほかの作品と比べる'],
  'abstract' => ['抽象', 'はじめと終わりで、何が変わりましたか？', 'テーマを言葉にする'],
  'discover' => ['発見', '出てきてもおかしくないのに、描かれていないものはありますか？', '書かれていないことを見つける'],
  'trend'    => ['流行', '同じ時期に話題になったものと、どこか通じるところはありますか？', 'いまの時代と重ねる'],
  'fueki'    => ['不易', '昔の作品にも、これと似た場面や物語の型がありますか？', '昔から変わらないテーマとして見る'],
];
// ① 文字を安全に画面に出す関数 h()
function h($string) {
  return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

// ② DB につなぐ関数 db_conn()
function db_conn() {
  require 'config.php';
  try {
    $db = 'mysql:dbname=' . $db_name . ';charset=utf8mb4;host=' . $db_host;
    $pdo = new PDO($db, $db_user, $db_pass);
    return $pdo;
  } catch (PDOException $e) {
    exit('DBに接続できませんでした。config.php を確かめてください。');
  }
}

// ③ セッションを始める関数（ログインしたことを、覚えておくしくみ）
function open_session() {
  session_name('DOKUSHO');
  session_save_path(__DIR__ . '/sessions');
  ini_set('session.gc_maxlifetime', 60 * 60 * 12);
  $secure = $_SERVER['HTTP_HOST'] !== 'localhost';   // さくらでは、https のときだけ番号札を送る
  session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
  session_start();
}

// ④ 番号札を確かめる関数（ログインしていない人は、ログインの画面へ）
function require_login() {
  open_session();
  if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
  }
  return $_SESSION['user_id'];
}

// ⑤ 思いがけない失敗のとき：やさしい文だけを画面に出し、くわしいことは記録に残す
function show_sorry($e) {
  error_log($e->getMessage());
  http_response_code(500);
  exit('ごめんなさい。うまくいきませんでした。少し待ってから、もう一度ためしてください。');
}
set_exception_handler('show_sorry');