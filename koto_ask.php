<?php
// ことのは（AI）に頼む関数を、入れておくファイル

function ask_koto($role, $messages) {
  require 'ai_key.php';

  // ① 頼む中身を作る
  $body = [
    'model' => 'claude-opus-5-5',
    'max_tokens' => 4000,
    'output_config' => ['effort' => 'low'],
    'fallbacks' => 'default',
    'system' => $role,
    'messages' => $messages,
  ];

  // ② 手紙の送り方を決める
  $options = ['http' => [
    'method' => 'POST',
    'header' => "Content-Type: application/json\r\n"
      . "x-api-key: " . $claude_key . "\r\n"
      . "anthropic-version: 2023-06-01\r\n"
      . "anthropic-beta: server-side-fallback-2026-07-01\r\n",
    'content' => json_encode($body),
    'ignore_errors' => true,
    'timeout' => 60,
  ]];

  // ③ 送って、返事を受け取る
  $url = 'https://api.anthropic.com/v1/messages';
  $res = @file_get_contents($url, false, stream_context_create($options));
  $data = json_decode((string)$res, true);

  // ④ うまくいかなかったとき
  if (!isset($data['content'])) {
    return ['error' => 'ことのはと、つながりませんでした。少し待ってから、もう一度どうぞ。'];
  }

  // ⑤ 返事の中から、文だけを取り出す
  $text = '';
  foreach ($data['content'] as $block) {
    if ($block['type'] === 'text') {
      $text .= $block['text'];
    }
  }
  if ($data['stop_reason'] === 'refusal' || trim($text) === '') {
    return ['error' => 'ことのはが、うまく答えられませんでした。言いかえて、もう一度どうぞ。'];
  }
  return ['text' => trim($text)];
}   