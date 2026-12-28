-- さくらの DB に、ことのは図書館の表を全部作る（1回だけ実行する）
-- setup.sql を上から順に実行した、できあがりの形と同じ
CREATE TABLE dokusho_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE dokusho_memos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  read_date DATE NOT NULL,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(200) NOT NULL,
  kind VARCHAR(20) NOT NULL,
  cover VARCHAR(100) NOT NULL DEFAULT '',
  compare TEXT NOT NULL,
  abstract TEXT NOT NULL,
  discover TEXT NOT NULL,
  trend TEXT NOT NULL,
  fueki TEXT NOT NULL,
  neta VARCHAR(500) NOT NULL DEFAULT '',
  impress TEXT NOT NULL,
  utsushi TEXT NOT NULL,
  utsushi_page VARCHAR(8) NOT NULL,
  koto MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE dokusho_tsundoku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(200) NOT NULL,
  created_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE dokusho_ai_counts (
  user_id INT NOT NULL,
  ai_day DATE NOT NULL,
  times INT NOT NULL,
  PRIMARY KEY (user_id, ai_day)
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE dokusho_contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  email VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;
