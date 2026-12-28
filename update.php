<?php
// 書きかえる（Update）：detail.php から送られてきた内容で、dokusho_memos の1行を書きかえる

// ① functions.php を読み込む
require_once 'functions.php';
require_once 'cover_save.php';
require_once 'koto_talk.php';
$user_id = require_login();   // ログインしている人の会員番号（していなければ、ログインの画面へ）

// ② 送られてきた内容を受け取る（$_POST。番号の id も）
$id           = $_POST['id'];
$read_date    = $_POST['read_date'];
$title        = $_POST['title'];
$author       = $_POST['author'];
$kind         = $_POST['kind'];
$compare      = $_POST['compare'];
$abstract     = $_POST['abstract'];
$discover     = $_POST['discover'];
$trend        = $_POST['trend'];
$fueki        = $_POST['fueki'];
$neta         = $_POST['neta'] ?? '';
$impress      = $_POST['impress'];
$utsushi      = $_POST['utsushi'];
$utsushi_page = $_POST['utsushi_page'];
// 題名が空なら、しまわずに、ここで終わる
if (trim(mb_convert_kana($title, 's')) === '') {
  exit('本のタイトルが、まだ書かれていません。ブラウザーの「戻る」を押して、タイトルを書いてください。');
}
$koto         = koto_pack_talk($_POST['koto'] ?? '');   // ことのはとの対話を、しまう形に整える

// ③ DB につなぐ（db_conn() を使う）
$pdo = db_conn();

// 表紙の画像を決める（新しい画像があれば入れかえ、「外す」なら空、どちらでもなければ、いまのまま）
$stmt = $pdo->prepare('SELECT cover FROM dokusho_memos WHERE id = :id AND user_id = :user_id');
$stmt->bindValue(':id',      $id,      PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$old_cover = $stmt->fetchColumn();
if ($old_cover === false) {
  exit('メモが見つかりませんでした。');
}
$new_cover = save_cover($_FILES['cover'] ?? null);
$cover = $old_cover;
if ($new_cover !== '') {
  $cover = $new_cover;
} elseif (isset($_POST['cover_remove'])) {
  $cover = '';
}

// ④ SQL文の準備（UPDATE dokusho_memos SET ... WHERE id = :id）
$stmt = $pdo->prepare(
  'UPDATE dokusho_memos SET
     read_date = :read_date, title = :title, author = :author, kind = :kind, cover = :cover,
     compare = :compare, abstract = :abstract, discover = :discover,
     trend = :trend, fueki = :fueki, neta = :neta, impress = :impress,
     utsushi = :utsushi, utsushi_page = :utsushi_page, koto = :koto, updated_at = now()
   WHERE id = :id AND user_id = :user_id'
);

// ⑤ :title などの場所に、受け取った内容を入れる（bindValue）
$stmt->bindValue(':id',           $id,           PDO::PARAM_INT);
$stmt->bindValue(':user_id',      $user_id,      PDO::PARAM_INT);
$stmt->bindValue(':read_date',    $read_date,    PDO::PARAM_STR);
$stmt->bindValue(':title',        $title,        PDO::PARAM_STR);
$stmt->bindValue(':author',       $author,       PDO::PARAM_STR);
$stmt->bindValue(':kind',         $kind,         PDO::PARAM_STR);
$stmt->bindValue(':cover',        $cover,        PDO::PARAM_STR);
$stmt->bindValue(':compare',      $compare,      PDO::PARAM_STR);
$stmt->bindValue(':abstract',     $abstract,     PDO::PARAM_STR);
$stmt->bindValue(':discover',     $discover,     PDO::PARAM_STR);
$stmt->bindValue(':trend',        $trend,        PDO::PARAM_STR);
$stmt->bindValue(':fueki',        $fueki,        PDO::PARAM_STR);
$stmt->bindValue(':neta',         $neta,         PDO::PARAM_STR);
$stmt->bindValue(':impress',      $impress,      PDO::PARAM_STR);
$stmt->bindValue(':utsushi',      $utsushi,      PDO::PARAM_STR);
$stmt->bindValue(':utsushi_page', $utsushi_page, PDO::PARAM_STR);
$stmt->bindValue(':koto',         $koto,         PDO::PARAM_STR);

// ⑥ 実行する（失敗したらエラーを出す）
$status = $stmt->execute();
if ($status === false) {
  exit('ごめんなさい。うまくいきませんでした。少し待ってから、もう一度ためしてください。');
}

// 使わなくなった、前の画像を消す
if ($cover !== $old_cover) {
  delete_cover($old_cover);
}

// ⑦ 読み返す画面へ移る
// （画像をえらんだのに、しまえなかったときは、お知らせを付ける）
$failed = ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && $new_cover === '';
header('Location: select.php' . ($failed ? '?msg=cover' : '?msg=fixed'));
exit();