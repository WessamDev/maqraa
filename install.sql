SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS halaqat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE halaqat;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','teacher','accountant','student','guardian') NOT NULL DEFAULT 'teacher',
  student_id INT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  photo VARCHAR(255) NULL,
  bio TEXT NULL,
  signature VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE halaqat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  teacher_id INT NULL,
  schedule VARCHAR(150) NULL,
  location VARCHAR(150) NULL,
  notes TEXT NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  birth_date DATE NULL,
  phone VARCHAR(30) NULL,
  guardian_name VARCHAR(120) NULL,
  guardian_phone VARCHAR(30) NULL,
  halaqa_id INT NULL,
  join_date DATE NULL,
  level VARCHAR(120) NULL,
  status ENUM('active','inactive','graduated') NOT NULL DEFAULT 'active',
  photo VARCHAR(255) NULL,
  notes TEXT NULL,
  FOREIGN KEY (halaqa_id) REFERENCES halaqat(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  lesson_date DATE NOT NULL,
  attendance VARCHAR(20) NOT NULL DEFAULT 'حاضر',
  lesson_type VARCHAR(40) NULL,
  part_range VARCHAR(200) NULL,
  rating VARCHAR(20) NULL,
  notes TEXT NULL,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE exams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  exam_date DATE NOT NULL,
  exam_type VARCHAR(40) NULL,
  part_range VARCHAR(200) NULL,
  score DECIMAL(6,2) NOT NULL DEFAULT 0,
  max_score DECIMAL(6,2) NOT NULL DEFAULT 100,
  examiner VARCHAR(120) NULL,
  notes TEXT NULL,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE revenues (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(60) NULL,
  amount DECIMAL(12,2) NOT NULL,
  rev_date DATE NOT NULL,
  student_id INT NULL,
  notes TEXT NULL,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(60) NULL,
  amount DECIMAL(12,2) NOT NULL,
  exp_date DATE NOT NULL,
  notes TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE donations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  donor_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  don_date DATE NOT NULL,
  donation_type VARCHAR(40) NULL,
  purpose VARCHAR(200) NULL,
  notes TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE research (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(250) NOT NULL,
  researcher VARCHAR(150) NULL,
  supervisor VARCHAR(150) NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'مقترح',
  start_date DATE NULL,
  due_date DATE NULL,
  summary TEXT NULL,
  file VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS teacher_accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  entry_date DATE NOT NULL,
  kind VARCHAR(20) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  description VARCHAR(250) NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  student_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  part_range VARCHAR(200) NULL,
  assigned_date DATE NOT NULL,
  due_date DATE NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'مطلوب',
  grade VARCHAR(20) NULL,
  notes TEXT NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parent_followups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  student_id INT NOT NULL,
  contact_date DATE NOT NULL,
  method VARCHAR(30) NULL,
  subject VARCHAR(200) NOT NULL,
  result TEXT NULL,
  next_date DATE NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meetings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  halaqa_id INT NULL,
  platform VARCHAR(10) NOT NULL,
  title VARCHAR(200) NOT NULL,
  start_at DATETIME NOT NULL,
  duration INT NOT NULL DEFAULT 60,
  join_url VARCHAR(800) NOT NULL,
  meeting_password VARCHAR(80) NULL,
  external_id VARCHAR(100) NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (halaqa_id) REFERENCES halaqat(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  due_date DATE NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'unpaid',
  token VARCHAR(64) NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fee_id INT NOT NULL,
  method VARCHAR(20) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  gateway_ref VARCHAR(100) NULL,
  payer_name VARCHAR(150) NULL,
  payer_phone VARCHAR(30) NULL,
  reference_no VARCHAR(100) NULL,
  receipt_file VARCHAR(255) NULL,
  foreign_amount DECIMAL(12,2) NULL,
  foreign_currency CHAR(3) NULL,
  revenue_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  INDEX (gateway_ref),
  FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(20) NOT NULL,
  name VARCHAR(80) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_kind_name (kind, name)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (kind,name,sort_order,is_system) VALUES
('revenue','رسوم اشتراك',1,1),('revenue','رسوم دورات',2,0),('revenue','مبيعات',3,0),('revenue','إيرادات أخرى',4,0),
('expense','رواتب ومكافآت',1,1),('expense','إيجار',2,0),('expense','كهرباء وماء',3,0),('expense','مصاحف وأدوات',4,0),('expense','جوائز وحوافز',5,0),('expense','أنشطة ورحلات',6,0),('expense','صيانة',7,0),('expense','مصروفات أخرى',8,0),
('donation','نقدي',1,0),('donation','تحويل بنكي',2,0),('donation','عيني',3,0),('donation','كفالة طالب',4,0),('donation','وقف',5,0),
('exam','حفظ',1,0),('exam','مراجعة',2,0),('exam','تجويد',3,0),('exam','تلاوة',4,0),('exam','اختبار شهري',5,0),('exam','اختبار نهائي',6,0),
('lesson','حفظ جديد',1,0),('lesson','مراجعة قريبة',2,0),('lesson','مراجعة بعيدة',3,0),('lesson','تلقين',4,0),('lesson','تجويد',5,0);

CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(60) PRIMARY KEY,
  svalue VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO settings (skey, svalue) VALUES ('accountant_manage_categories', '1');

CREATE TABLE IF NOT EXISTS role_perms (
  role VARCHAR(20) NOT NULL,
  perm VARCHAR(40) NOT NULL,
  allowed TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (role, perm)
) ENGINE=InnoDB;

ALTER TABLE users ADD UNIQUE KEY uq_users_student (student_id),
  ADD CONSTRAINT fk_users_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS guardian_students (
  user_id INT NOT NULL,
  student_id INT NOT NULL,
  relation VARCHAR(30) NULL,
  PRIMARY KEY (user_id, student_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS isnads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  riwaya VARCHAR(80) NULL,
  teacher_id INT NULL,
  chain_text TEXT NOT NULL,
  notes VARCHAR(255) NULL,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  serial VARCHAR(24) NOT NULL UNIQUE,
  type VARCHAR(12) NOT NULL,
  student_id INT NOT NULL,
  issuer_id INT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  riwaya VARCHAR(80) NULL,
  recitation_mode VARCHAR(40) NULL,
  scope VARCHAR(200) NULL,
  isnad_title VARCHAR(200) NULL,
  isnad_text TEXT NULL,
  style VARCHAR(20) NOT NULL DEFAULT 'classic',
  issue_date DATE NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  sign_manager TINYINT(1) NOT NULL DEFAULT 1,
  sign_supervisor TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (issuer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (kind,name,sort_order) VALUES
('riwaya','حفص عن عاصم',1),('riwaya','شعبة عن عاصم',2),('riwaya','قالون عن نافع',3),('riwaya','ورش عن نافع',4),('riwaya','الدوري عن أبي عمرو',5),('riwaya','السوسي عن أبي عمرو',6),('riwaya','البزي عن ابن كثير',7),('riwaya','قنبل عن ابن كثير',8),('riwaya','هشام عن ابن عامر',9),('riwaya','ابن ذكوان عن ابن عامر',10),('riwaya','خلف عن حمزة',11),('riwaya','خلاد عن حمزة',12),('riwaya','الدوري عن الكسائي',13),('riwaya','أبو الحارث عن الكسائي',14),
('cert_title','شهادة تقدير',1),('cert_title','شهادة تفوق وتميّز',2),('cert_title','شهادة إتمام حفظ جزء',3),('cert_title','شهادة ختم القرآن الكريم',4),('cert_title','شهادة حضور ومواظبة',5),('cert_title','شهادة شكر وتقدير',6);
INSERT IGNORE INTO settings (skey, svalue) VALUES ('org_name', 'حلقات تحفيظ القرآن الكريم'), ('org_subtitle', 'نسأل الله أن يبارك في جهود القائمين عليها');

INSERT IGNORE INTO settings (skey, svalue) VALUES ('org_manager_title', 'مدير الحلقة'), ('org_supervisor_title', 'مشرف القراءات');
