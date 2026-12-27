<?php
// 「ここまでをまとめる」のための関数（元の Netlify 版の buildMessages・splitDraft と同じはたらき）
require_once 'koto_messages.php';

// これまでの対話を、「まとめてください」という1通の手紙にする。まだ何も答えていなければ null を返す
function koto_draft_messages($asked) {
  if (!is_array($asked)) return null;
  $context = koto_context($asked);
  if ($context === null) return null;

  $talk = '';
  $answered = false;
  $history = is_array($asked['history'] ?? null) ? array_slice($asked['history'], -24) : [];
  foreach ($history as $line) {
    $text = koto_cut($line['text'] ?? '', 2000);
    if ($text === '') continue;
    $me = ($line['who'] ?? '') === 'me';
    if ($me) $answered = true;
    $talk .= ($me ? '本人：' : 'ことのは：') . $text . "\n";
  }
  if (!$answered) return null;

  return [[
    'role' => 'user',
    'content' => $context . "\nこれまでの対話：\n" . $talk
      . "\nこの対話から、本人が書き写す下書きを作り、どの欄に書くとよさそうかを添えてください。",
  ]];
}

// 返事の「欄：不易（改行）下書きの文」を、['field' => 'fueki', 'text' => '下書きの文'] に分ける
function koto_split_draft($text) {
  $field = 'impress';                       // 欄がわからなければ、ハイライトへ
  if (preg_match('/^\s*欄[:：]\s*([^\n]+)\n+(.*)$/us', $text, $m)) {
    $name = preg_replace('/[「」『』\s]/u', '', $m[1]);
    foreach (LENSES as $key => $lens) {
      if ($lens[0] === $name) $field = $key;
    }
    $text = $m[2];
  }
  $text = preg_replace('/^(下書きの文|下書き|2行目)\s*[:：]\s*/u', '', trim($text));
  return ['field' => $field, 'text' => trim($text)];
}
