-- ことのは図書館・読書メモ（PHP版）の表
-- phpMyAdmin で gs_db_class を選び、「SQL」タブに貼って1回だけ実行します

-- ① 表を作る（名前は dokusho_memos）
CREATE TABLE dokusho_memos (

--   ② メモの番号（自動で増える）
  id INT AUTO_INCREMENT PRIMARY KEY,

--   ③ 本の情報（読んだ日・タイトル・著者・読んだ形）
  read_date DATE NOT NULL,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(200) NOT NULL,
  kind VARCHAR(20) NOT NULL,
    
--   ④ ５つの視点（比較・抽象・発見・流行・不易）
  compare TEXT NOT NULL,
  abstract TEXT NOT NULL,
  discover TEXT NOT NULL,
  trend TEXT NOT NULL,
  fueki TEXT NOT NULL,

--   ⑤ ハイライトと、書き写した文章・そのページ
  impress TEXT NOT NULL,
  utsushi TEXT NOT NULL,
  utsushi_page VARCHAR(8) NOT NULL,

--   ⑥ 書いた日時と、さいごに直した日時
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL

-- ⑦ 表をとじる（日本語が入る文字の決まり）
) DEFAULT CHARSET=utf8mb4;

-- 積読リストの表（名前は dokusho_tsundoku）
-- 読書メモの表はもうあるので、パソコンでは、ここから下だけを実行します
CREATE TABLE dokusho_tsundoku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(200) NOT NULL,
  created_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;


-- 使う人の名簿（名前は dokusho_users）
-- パソコンでは、ここから下だけを実行します
CREATE TABLE dokusho_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;


-- メモと積読に、持ち主（dokusho_users の id）の列を足す
-- パソコンでは、ここから下だけを実行します
ALTER TABLE dokusho_memos    ADD user_id INT NOT NULL AFTER id;
ALTER TABLE dokusho_tsundoku ADD user_id INT NOT NULL AFTER id;


-- メモに、表紙の画像のファイル名を入れる列を足す
-- パソコンでは、ここから下だけを実行します
ALTER TABLE dokusho_memos ADD cover VARCHAR(100) NOT NULL DEFAULT '' AFTER kind;


-- ことのはと話した回数を、1人・1日ごとに数える表（名前は dokusho_ai_counts）
-- パソコンでは、ここから下だけを実行します
CREATE TABLE dokusho_ai_counts (
  user_id INT NOT NULL,
  ai_day DATE NOT NULL,
  times INT NOT NULL,
  PRIMARY KEY (user_id, ai_day)
) DEFAULT CHARSET=utf8mb4;


-- メモに、ことのはとの対話をしまう列を足す
-- パソコンでは、ここから下だけを実行します
ALTER TABLE dokusho_memos ADD koto MEDIUMTEXT NOT NULL DEFAULT '' AFTER utsushi_page;


-- お問い合わせをしまう表（名前は dokusho_contacts）
-- パソコンでは、ここから下だけを実行します
CREATE TABLE dokusho_contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  email VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;

-- メモに、「人に話すなら」をしまう列を足す
-- パソコンでは、ここから下だけを実行します
ALTER TABLE dokusho_memos ADD neta VARCHAR(500) NOT NULL DEFAULT '' AFTER fueki;