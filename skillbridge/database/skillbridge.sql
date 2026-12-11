-- SkillBridge database (MySQL / MariaDB). Import via phpMyAdmin. Demo password for all seeded accounts: password
CREATE DATABASE IF NOT EXISTS skillbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skillbridge;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS site_settings, user_reports, user_warnings, user_restrictions, admin_activity_logs, notifications, reviews, messages, learning_sessions, skill_matches, skill_requests, learning_goals, user_skills, skills, skill_categories, users, admins;
DROP VIEW IF EXISTS v_user_activity, v_match_details, v_skill_popularity, v_user_rating;
DROP FUNCTION IF EXISTS fn_unread_count; DROP FUNCTION IF EXISTS fn_user_avg_rating; DROP FUNCTION IF EXISTS fn_is_match_member;
DROP PROCEDURE IF EXISTS sp_accept_request; DROP PROCEDURE IF EXISTS sp_decline_request; DROP PROCEDURE IF EXISTS sp_update_goal_progress; DROP PROCEDURE IF EXISTS sp_mark_all_read;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE admins (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  username VARCHAR(40) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  bio TEXT,
  preferred_format ENUM('Online','In-person','Either') NOT NULL DEFAULT 'Either',
  status ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL
);
CREATE TABLE skill_categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(60) NOT NULL UNIQUE
);
CREATE TABLE skills (
  skill_id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  skill_name VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255),
  FOREIGN KEY (category_id) REFERENCES skill_categories(category_id) ON DELETE RESTRICT
);
CREATE TABLE user_skills (
  user_id INT NOT NULL,
  skill_id INT NOT NULL,
  skill_role ENUM('Teach','Learn') NOT NULL,
  proficiency_level ENUM('Beginner','Intermediate','Advanced') NOT NULL DEFAULT 'Beginner',
  PRIMARY KEY (user_id, skill_id, skill_role),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE CASCADE
);
CREATE TABLE skill_requests (
  request_id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  offered_skill_id INT NOT NULL,
  wanted_skill_id INT NOT NULL,
  message VARCHAR(500),
  status ENUM('Pending','Accepted','Declined') NOT NULL DEFAULT 'Pending',
  request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CHECK (sender_id <> receiver_id),
  FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (offered_skill_id) REFERENCES skills(skill_id),
  FOREIGN KEY (wanted_skill_id) REFERENCES skills(skill_id)
);
CREATE TABLE skill_matches (
  match_id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL UNIQUE,
  matched_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status ENUM('Active','Completed','Cancelled') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (request_id) REFERENCES skill_requests(request_id) ON DELETE CASCADE
);
CREATE TABLE learning_sessions (
  session_id INT AUTO_INCREMENT PRIMARY KEY,
  match_id INT NOT NULL,
  session_date DATETIME NOT NULL,
  duration_min INT NOT NULL DEFAULT 60 CHECK (duration_min > 0),
  format ENUM('Online','In-person') NOT NULL DEFAULT 'Online',
  status ENUM('Scheduled','Completed','Cancelled') NOT NULL DEFAULT 'Scheduled',
  FOREIGN KEY (match_id) REFERENCES skill_matches(match_id) ON DELETE CASCADE
);
CREATE TABLE messages (
  message_id INT AUTO_INCREMENT PRIMARY KEY,
  match_id INT NOT NULL,
  sender_id INT NOT NULL,
  content TEXT NOT NULL,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (match_id) REFERENCES skill_matches(match_id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE
);
CREATE TABLE reviews (
  review_id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  reviewer_id INT NOT NULL,
  reviewee_id INT NOT NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment VARCHAR(500),
  review_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (session_id, reviewer_id),
  CHECK (reviewer_id <> reviewee_id),
  FOREIGN KEY (session_id) REFERENCES learning_sessions(session_id) ON DELETE CASCADE,
  FOREIGN KEY (reviewer_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (reviewee_id) REFERENCES users(user_id) ON DELETE CASCADE
);
CREATE TABLE learning_goals (
  goal_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  skill_id INT NOT NULL,
  description VARCHAR(255) NOT NULL,
  target_date DATE,
  status ENUM('Not started','In progress','Completed') NOT NULL DEFAULT 'Not started',
  progress_percent TINYINT NOT NULL DEFAULT 0 CHECK (progress_percent BETWEEN 0 AND 100),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE CASCADE
);
CREATE TABLE notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('request_received','request_accepted','request_declined','message','admin') NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(120),
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);
CREATE TABLE admin_activity_logs (
  log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id BIGINT NULL,
  details VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_log_created (created_at),
  FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL
);
-- moderation (v4): account restrictions, warnings, member reports and site settings
CREATE TABLE user_restrictions (
  restriction_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  admin_id INT NULL,
  type ENUM('full','messaging','requests','sessions','reviews','hidden') NOT NULL,
  reason VARCHAR(500),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NULL,          -- NULL = permanent
  lifted_at DATETIME NULL,           -- set when an admin lifts it early
  lifted_by INT NULL,
  INDEX idx_restr_user (user_id,type),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL
);
CREATE TABLE user_warnings (
  warning_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  admin_id INT NULL,
  message VARCHAR(500) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL
);
CREATE TABLE user_reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  reported_id INT NOT NULL,
  match_id INT NULL,
  reason ENUM('Harassment','Spam','Inappropriate content','No-show','Scam or fraud','Other') NOT NULL,
  details VARCHAR(1000),
  status ENUM('Open','Resolved','Dismissed') NOT NULL DEFAULT 'Open',
  admin_note VARCHAR(500),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  resolved_by INT NULL,
  CHECK (reporter_id <> reported_id),
  FOREIGN KEY (reporter_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (reported_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (match_id) REFERENCES skill_matches(match_id) ON DELETE SET NULL
);
CREATE TABLE site_settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  setting_value TEXT
);
-- derived attribute avg_rating from the ERD
CREATE VIEW v_user_rating AS
  SELECT reviewee_id AS user_id, ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS review_count FROM reviews GROUP BY reviewee_id;

-- View 2: how many people teach / want to learn each skill, and open requests for it
CREATE VIEW v_skill_popularity AS
  SELECT s.skill_id, s.skill_name, c.category_name,
    (SELECT COUNT(*) FROM user_skills us WHERE us.skill_id=s.skill_id AND us.skill_role='Teach') AS teachers,
    (SELECT COUNT(*) FROM user_skills us WHERE us.skill_id=s.skill_id AND us.skill_role='Learn') AS learners,
    (SELECT COUNT(*) FROM skill_requests r WHERE r.wanted_skill_id=s.skill_id AND r.status='Pending') AS pending_requests
  FROM skills s JOIN skill_categories c ON c.category_id=s.category_id;
-- View 3: every partnership with both member names and both skills
CREATE VIEW v_match_details AS
  SELECT m.match_id, m.status, m.matched_date, r.request_id, r.sender_id, a.full_name AS sender_name,
         r.receiver_id, b.full_name AS receiver_name, o.skill_name AS offered_skill, w.skill_name AS wanted_skill
  FROM skill_matches m JOIN skill_requests r ON r.request_id=m.request_id
  JOIN users a ON a.user_id=r.sender_id JOIN users b ON b.user_id=r.receiver_id
  JOIN skills o ON o.skill_id=r.offered_skill_id JOIN skills w ON w.skill_id=r.wanted_skill_id;
-- View 4: one-row activity summary per member
CREATE VIEW v_user_activity AS
  SELECT u.user_id, u.full_name, u.status,
    (SELECT COUNT(*) FROM user_skills us WHERE us.user_id=u.user_id AND us.skill_role='Teach') AS skills_taught,
    (SELECT COUNT(*) FROM user_skills us WHERE us.user_id=u.user_id AND us.skill_role='Learn') AS skills_learning,
    (SELECT COUNT(*) FROM skill_requests r WHERE r.sender_id=u.user_id) AS requests_sent,
    (SELECT COUNT(*) FROM skill_requests r WHERE r.receiver_id=u.user_id) AS requests_received,
    (SELECT COUNT(*) FROM learning_goals g WHERE g.user_id=u.user_id AND g.status='Completed') AS goals_completed,
    IFNULL(v.avg_rating,0) AS avg_rating
  FROM users u LEFT JOIN v_user_rating v ON v.user_id=u.user_id;

-- ---------- sample data ----------
INSERT INTO admins (username,email,password_hash) VALUES ('admin','admin@skillbridge.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO users (admin_id,username,email,password_hash,full_name,bio,preferred_format) VALUES
(1,'samia','samia@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Samia Alam','Design lover who wants to learn backend development.','Online'),
(1,'shrity','shrity@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Shrity Sharna Hossain','Loves PHP and wants to improve her design sense.','Either'),
(1,'sidratul','sidratul@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','MD Sidratul Muntaha','Guitar player learning Spanish.','In-person'),
(1,'nabil','nabil@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Mohammad Ali Nabil','Spanish speaker who wants to learn guitar.','Online');
INSERT INTO skill_categories (category_name) VALUES ('Programming'),('Design'),('Languages'),('Music'),('Business');
INSERT INTO skills (category_id,skill_name,description) VALUES
(1,'PHP','Server-side web development'),(1,'MySQL','Relational database design and SQL'),(1,'JavaScript','Interactive web pages'),
(2,'Graphic Design','Layout, color and typography'),(2,'UI/UX Design','Interfaces people enjoy using'),
(3,'Spanish','Conversational Spanish'),(3,'English Speaking','Fluency and pronunciation'),
(4,'Guitar','Chords and basic songs'),(5,'Public Speaking','Presenting with confidence');
INSERT INTO user_skills VALUES
(1,4,'Teach','Advanced'),(1,5,'Teach','Intermediate'),(1,1,'Learn','Beginner'),
(2,1,'Teach','Advanced'),(2,2,'Teach','Intermediate'),(2,4,'Learn','Beginner'),
(3,8,'Teach','Advanced'),(3,6,'Learn','Beginner'),
(4,6,'Teach','Advanced'),(4,8,'Learn','Beginner');
INSERT INTO skill_requests (sender_id,receiver_id,offered_skill_id,wanted_skill_id,message,status) VALUES
(1,2,4,1,'I can teach you Graphic Design if you teach me PHP!','Accepted'),
(3,4,8,6,'Guitar lessons for Spanish practice?','Pending');
INSERT INTO skill_matches (request_id) VALUES (1);
INSERT INTO learning_sessions (match_id,session_date,duration_min,format,status) VALUES (1,'2026-11-10 17:00:00',60,'Online','Completed'),(1,'2026-11-24 17:00:00',60,'Online','Scheduled');
INSERT INTO messages (match_id,sender_id,content) VALUES (1,1,'Hi Shrity! Does Tuesday 5 PM work for our first session?'),(1,2,'Yes, perfect. See you then!');
INSERT INTO reviews (session_id,reviewer_id,reviewee_id,rating,comment) VALUES (1,1,2,5,'Clear explanations and very patient.'),(1,2,1,5,'Great design tips!');
INSERT INTO learning_goals (user_id,skill_id,description,target_date,status,progress_percent) VALUES
(1,1,'Build a login system in PHP','2026-12-20','In progress',40),(3,6,'Hold a 10-minute Spanish conversation','2027-01-15','Not started',0);

INSERT INTO notifications (user_id,type,message,link,is_read) VALUES
(4,'request_received','MD Sidratul Muntaha sent you a skill exchange request.','requests.php',0),
(1,'request_accepted','Shrity Sharna Hossain accepted your skill exchange request.','matches.php',1),
(2,'message','New message from Samia Alam.','messages.php?match=1',0);

INSERT INTO site_settings VALUES ('maintenance','0'),('registration','1'),('banner','');

-- ---------- functions, procedures and triggers ----------
DELIMITER $$
CREATE FUNCTION fn_unread_count(p_user INT) RETURNS INT READS SQL DATA
BEGIN
  RETURN (SELECT COUNT(*) FROM notifications WHERE user_id=p_user AND is_read=0);
END$$
CREATE FUNCTION fn_user_avg_rating(p_user INT) RETURNS DECIMAL(3,1) READS SQL DATA
BEGIN
  RETURN IFNULL((SELECT ROUND(AVG(rating),1) FROM reviews WHERE reviewee_id=p_user),0);
END$$
CREATE FUNCTION fn_is_match_member(p_match INT, p_user INT) RETURNS TINYINT READS SQL DATA
BEGIN
  RETURN EXISTS(SELECT 1 FROM skill_matches m JOIN skill_requests r ON r.request_id=m.request_id
                WHERE m.match_id=p_match AND (r.sender_id=p_user OR r.receiver_id=p_user));
END$$

CREATE PROCEDURE sp_accept_request(IN p_request INT, IN p_user INT)
BEGIN
  DECLARE v_ok INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  SELECT COUNT(*) INTO v_ok FROM skill_requests WHERE request_id=p_request AND receiver_id=p_user AND status='Pending';
  IF v_ok=0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Request not found or already answered'; END IF;
  START TRANSACTION;
  UPDATE skill_requests SET status='Accepted' WHERE request_id=p_request;
  INSERT INTO skill_matches(request_id) VALUES (p_request);
  COMMIT;
END$$
CREATE PROCEDURE sp_decline_request(IN p_request INT, IN p_user INT)
BEGIN
  UPDATE skill_requests SET status='Declined' WHERE request_id=p_request AND receiver_id=p_user AND status='Pending';
END$$
CREATE PROCEDURE sp_update_goal_progress(IN p_goal INT, IN p_user INT, IN p_pct INT)
BEGIN
  UPDATE learning_goals SET progress_percent=GREATEST(0,LEAST(100,p_pct)) WHERE goal_id=p_goal AND user_id=p_user;
END$$
CREATE PROCEDURE sp_mark_all_read(IN p_user INT)
BEGIN
  UPDATE notifications SET is_read=1 WHERE user_id=p_user;
END$$

CREATE TRIGGER trg_request_after_insert AFTER INSERT ON skill_requests FOR EACH ROW
BEGIN
  INSERT INTO notifications(user_id,type,message,link)
  SELECT NEW.receiver_id,'request_received',CONCAT(u.full_name,' sent you a skill exchange request.'),'requests.php'
  FROM users u WHERE u.user_id=NEW.sender_id;
END$$
CREATE TRIGGER trg_request_after_update AFTER UPDATE ON skill_requests FOR EACH ROW
BEGIN
  IF NEW.status<>OLD.status AND NEW.status IN ('Accepted','Declined') THEN
    INSERT INTO notifications(user_id,type,message,link)
    SELECT NEW.sender_id, IF(NEW.status='Accepted','request_accepted','request_declined'),
           CONCAT(u.full_name, IF(NEW.status='Accepted',' accepted',' declined'),' your skill exchange request.'),
           IF(NEW.status='Accepted','matches.php','requests.php')
    FROM users u WHERE u.user_id=NEW.receiver_id;
  END IF;
END$$
CREATE TRIGGER trg_message_after_insert AFTER INSERT ON messages FOR EACH ROW
BEGIN
  INSERT INTO notifications(user_id,type,message,link)
  SELECT IF(r.sender_id=NEW.sender_id,r.receiver_id,r.sender_id),'message',CONCAT('New message from ',u.full_name,'.'),CONCAT('messages.php?match=',NEW.match_id)
  FROM skill_matches m JOIN skill_requests r ON r.request_id=m.request_id JOIN users u ON u.user_id=NEW.sender_id
  WHERE m.match_id=NEW.match_id;
END$$
CREATE TRIGGER trg_goal_before_update BEFORE UPDATE ON learning_goals FOR EACH ROW
BEGIN
  IF NEW.progress_percent<0 THEN SET NEW.progress_percent=0; END IF;
  IF NEW.progress_percent>100 THEN SET NEW.progress_percent=100; END IF;
  SET NEW.status = CASE WHEN NEW.progress_percent=100 THEN 'Completed' WHEN NEW.progress_percent>0 THEN 'In progress' ELSE 'Not started' END;
END$$
DELIMITER ;
