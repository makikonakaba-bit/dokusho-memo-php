<?php
// 画面から届いた言葉を、ことのはに取りつぐ係
require_once 'functions.php';
require_once 'ai_count.php';
require_once 'secret/koto_role.php';   // ことのはへの頼み方（GitHub には上げない）
require_once 'koto_messages.php';
require_once 'koto_draft.php';
require_once 'koto_ask.php';
header('Content-Type: application/json; charset=UTF-8');

// 返事を画面に返して、終わる
function reply($data) {
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit();
}

// ① ログインしている人か確かめる
open_session();
if (!isset($_SESSION['user_id'])) {
  reply(['error' => 'ログインが切れています。ログインし直してください。']);
}
$user_id = $_SESSION['user_id'];
session_write_close();

// ② 画面から届いた言葉を受け取る（まとめるのか、話すのかで、手紙を変える）
$asked = json_decode(file_get_contents('php://input'), true);
$is_draft = ($asked['mode'] ?? '') === 'draft';
if ($is_draft) {
  $role = DRAFT_ROLE;
  $messages = koto_draft_messages($asked);
} else {
  $role = TALK_ROLE;
  $messages = koto_messages($asked);
}
if ($messages === null) {
  reply(['error' => '先に、本のタイトルを書いて、ことのはと話してください。']);
}

// ③ 今日の回数を数える
if (!count_ai(db_conn(), $user_id)) {
  reply(['error' => '今日は、たくさんお話ししましたね。続きは、また明日どうぞ。']);
}

// ④ ことのはに頼む
$answer = ask_koto($role, $messages);

// ⑤ まとめのときは、返事を「どの欄か」と「文」に分ける
if ($is_draft && isset($answer['text'])) {
  $answer = koto_split_draft($answer['text']);
}
reply($answer);