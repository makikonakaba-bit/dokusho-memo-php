<?php
// 画面から届いた「本・メモ・これまでの対話」を、AI に送る形に整える関数
// （元の Netlify 版の readAsk・context・buildMessages と同じはたらき）

// 文字を決まった長さまでにする（文字でなければ、空にする）
function koto_cut($text, $length) {
  return is_string($text) ? mb_substr($text, 0, $length) : '';
}

// 本の情報と、いま書いてあるメモ（ことのはに渡す前置き）
function koto_context($asked) {
  $title  = trim(koto_cut($asked['title'] ?? '', 200));
  $author = trim(koto_cut($asked['author'] ?? '', 200));
  if ($title === '') return null;

  $text = '本：『' . $title . '』' . ($author !== '' ? '（' . $author . '）' : '') . "\n\n";

  $names = array_map(fn($lens) => $lens[0], LENSES) + ['impress' => 'ハイライト'];
  $written = '';
  foreach ($names as $key => $name) {
    $note = koto_cut($asked['notes'][$key] ?? '', 4000);
    if ($note !== '') $written .= '【' . $name . '】' . $note . "\n";
  }
  return $text . ($written === '' ? "メモはまだ何も書かれていません。\n" : "いま書いてあるメモ：\n" . $written);
}

// AI に送る対話を作る。形がおかしいときは null を返す
function koto_messages($asked) {
  if (!is_array($asked)) return null;
  $context = koto_context($asked);
  if ($context === null) return null;

  $messages = [[
    'role' => 'user',
    'content' => $context . "\n（ここから対話が始まります。本の話から、最初の問いかけを1つしてください）",
  ]];

  $history = is_array($asked['history'] ?? null) ? array_slice($asked['history'], -24) : [];
  foreach ($history as $line) {
    $text = koto_cut($line['text'] ?? '', 2000);
    if ($text === '') continue;
    $role = ($line['who'] ?? '') === 'me' ? 'user' : 'assistant';
    $last = count($messages) - 1;
    if ($messages[$last]['role'] === $role) {
      $messages[$last]['content'] .= "\n" . $text;   // 同じ人が続いたら、1つにまとめる
    } else {
      $messages[] = ['role' => $role, 'content' => $text];
    }
  }

  // ことのはの番で終わっていたら、送らない
  return $messages[count($messages) - 1]['role'] === 'user' ? $messages : null;
}
