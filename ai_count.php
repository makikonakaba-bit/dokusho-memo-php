<?php
// ことのはと話した回数を数える関数を、入れておくファイル

// ① 1人が1日に話せる回数
const AI_LIMIT = 30;

function count_ai($pdo, $user_id) {
  // ② 今日の回数を1つふやす（今日はじめてなら、1回目の行を作る）
  $stmt = $pdo->prepare(
    'INSERT INTO dokusho_ai_counts (user_id, ai_day, times)
     VALUES (:user_id, CURDATE(), 1)
     ON DUPLICATE KEY UPDATE times = times + 1'
  );
  $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
  $stmt->execute();

  // ③ 今日の回数を読む
  $stmt = $pdo->prepare(
    'SELECT times FROM dokusho_ai_counts
     WHERE user_id = :user_id AND ai_day = CURDATE()'
  );
  $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
  $stmt->execute();
  $times = $stmt->fetchColumn();

  // ④ 30回までなら true、こえていたら false を返す
  return $times <= AI_LIMIT;
}