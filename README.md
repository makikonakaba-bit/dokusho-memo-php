# ことのは図書館・読書メモ（PHP版）

読んだ本の内容を、あとで思い出せるように残しておく読書メモです。PHP と MySQL で作っています。

## できること

- 読書メモを書く・読み返す・直す・消す（５つの視点、ハイライト、書き写し、表紙の画像）
- 月ごとの本だな、言葉でさがす、前に読んだ一冊を思い出す
- 積読リスト
- 司書「ことのは」（AI）と本の話をして、気づきをまとめる（1人1日30回まで）
- 会員登録（合言葉つき）・ログイン、お問い合わせ

５つの視点は、三宅香帆『「話が面白い人」は何をどう読んでいるのか』を参考にしています。

## 動かし方

1. PHP 8 と MySQL（または MariaDB）を用意する
2. データベースを作り、`setup.sql` を上から順に実行する
3. `config.sample.php` を `config.php` という名前でコピーして、接続情報を書く
4. `ai_key.sample.php` を `ai_key.php` という名前でコピーして、Claude の APIキーと合言葉を書く
5. `secret/koto_role.sample.php` を `secret/koto_role.php` という名前でコピーして、ことのはへの頼み方を書く

`config.php`・`config_sakura.php`・`ai_key.php`・`secret/koto_role.php` は、GitHub に上げません（`.gitignore` に入っています）。
