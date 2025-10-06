-- キャリアコンサルタント実技練習アプリ データベース作成SQL
-- さくらインターネットのphpMyAdminで実行してください

CREATE DATABASE IF NOT EXISTS career_consultant CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE career_consultant;

-- ユーザーテーブル
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('candidate', 'consultant') NOT NULL,
    phone VARCHAR(20),
    bio TEXT,
    experience_years INT,
    certification_number VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ペルソナテーブル
CREATE TABLE personas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    age INT,
    gender ENUM('male', 'female', 'other'),
    occupation VARCHAR(255),
    background TEXT,
    concerns TEXT,
    goals TEXT,
    personality TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 予約テーブル
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    candidate_id INT NOT NULL,
    consultant_id INT,
    persona_id INT,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration INT DEFAULT 30,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    meeting_url VARCHAR(500),
    notes TEXT,
    candidate_notes TEXT,
    consultant_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (candidate_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (consultant_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE SET NULL
);

-- フィードバックテーブル
CREATE TABLE feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    appointment_id INT NOT NULL,
    consultant_id INT NOT NULL,
    candidate_id INT NOT NULL,
    overall_score INT,
    rapport_score INT,
    listening_score INT,
    questioning_score INT,
    summary_score INT,
    strengths TEXT,
    improvements TEXT,
    additional_comments TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (consultant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES users(id) ON DELETE CASCADE
);

-- サンプルペルソナの挿入
INSERT INTO personas (name, age, gender, occupation, background, concerns, goals, personality) VALUES
('田中花子', 28, 'female', '事務職', '大学卒業後、地元の中小企業で事務職として6年間勤務。最近、このままでいいのか不安を感じている。', 'キャリアアップの方法が分からない。このまま事務職を続けていていいのか迷っている。', '専門スキルを身につけてキャリアアップしたい。将来的には管理職を目指したい。', '真面目で責任感が強い。新しいことにチャレンジするのは少し苦手だが、一度決めると最後まで頑張る。'),

('佐藤健太', 35, 'male', '営業職', '新卒で大手商社に入社し、営業職として10年以上勤務。成績は悪くないが、最近仕事にやりがいを感じられない。', '仕事にマンネリを感じている。転職を考えているが、年齢的に不安。家族もいるので慎重に決めたい。', '新しい業界にチャレンジしたい。できれば人の役に立つ仕事がしたい。', '社交的で明るい性格。責任感が強く、チームワークを大切にする。変化を求めているが、安定性も重視する。'),

('山田美由紀', 42, 'female', '主婦', '結婚を機に会社を退職し、15年間主婦として子育てに専念。子どもが高校生になったので、復職を考えている。', 'ブランクが長くて復職できるか不安。パソコンスキルも古い。年齢的に採用してもらえるか心配。', 'まずはパートから始めて、いずれはフルタイムで働きたい。子育ての経験を活かせる仕事があれば理想的。', '穏やかで思いやりがある。家族を大切にしながらも、自分の可能性を諦めたくない気持ちが強い。');

-- デモユーザーの挿入
INSERT INTO users (name, email, password, user_type, bio, created_at) VALUES
('デモ受験者', 'demo-candidate@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate', '試験対策中の受験者です。', NOW()),
('デモ講師', 'demo-consultant@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'consultant', 'キャリアコンサルタント資格保有者です。', NOW());

-- パスワードは 'demo1234' です