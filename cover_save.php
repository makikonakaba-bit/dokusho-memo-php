<?php
// 表紙の画像をしまう関数（insert.php と update.php で使う）
// しまえたら、付けた名前を返す。しまえなかったら、空を返す
function save_cover($file) {
  // ① 画像がえらばれていなければ、何もしない
  if ($file === null || $file['error'] !== UPLOAD_ERR_OK || $file['size'] === 0) {
    return '';
  }

  // ② 本当に画像か、種類を確かめる
  $types = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
  ];
  $info = getimagesize($file['tmp_name']);
  if ($info === false || !isset($types[$info['mime']])) {
    return '';
  }

  // ③ 名前を付けなおして、covers フォルダーにしまう
  $name = bin2hex(random_bytes(16)) . '.' . $types[$info['mime']];
  if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/covers/' . $name)) {
    return '';
  }
  return $name;
}

// いらなくなった画像を、covers フォルダーから消す関数
function delete_cover($name) {
  $path = __DIR__ . '/covers/' . basename($name);
  if ($name !== '' && is_file($path)) {
    unlink($path);
  }
}
