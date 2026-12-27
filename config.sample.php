<?php
// DB の接続情報の見本
// このファイルを「config.php」という名前でコピーして使います（config.php は GitHub に上げない）
if ($_SERVER['HTTP_HOST'] === 'localhost') {
  // パソコン（XAMPP）のとき
  $db_host = 'localhost';
  $db_name = 'データベースの名前';
  $db_user = 'root';
  $db_pass = '';
} else {
  // サーバーのとき（同じ4行を書いた config_sakura.php を作る。これも GitHub に上げない）
  require __DIR__ . '/config_sakura.php';
}
