<?php
// ことのはとの対話を、DB にしまう形に整える関数・取り出す関数

const KOTO_WHO = ['koto', 'me', 'draft'];   // ことのは・自分・まとめ

// しまってある文字（JSON）を、対話の配列にもどす。形がおかしいものは入れない
function koto_open_talk($json) {
  $lines = is_string($json) ? json_decode($json, true) : null;
  $talk = [];
  foreach (is_array($lines) ? array_slice($lines, 0, 1000) : [] as $line) {
    $who  = $line['who'] ?? '';
    $text = $line['text'] ?? '';
    $time = $line['time'] ?? '';
    if (!in_array($who, KOTO_WHO, true) || !is_string($text) || trim($text) === '') continue;
    $clean = [
      'who'  => $who,
      'text' => mb_substr($text, 0, 4000),
      'time' => is_string($time) && preg_match('/^\d{1,2}:\d{2}$/', $time) ? $time : '',
    ];
    if ($who === 'draft') {
      $field = $line['field'] ?? '';
      $clean['field'] = is_string($field) && isset(LENSES[$field]) ? $field : 'impress';
    }
    $talk[] = $clean;
  }
  return $talk;
}

// 画面から届いた対話を、しまう文字にする。対話がなければ、空の文字を返す
function koto_pack_talk($json) {
  $talk = koto_open_talk($json);
  return $talk ? json_encode($talk, JSON_UNESCAPED_UNICODE) : '';
}
