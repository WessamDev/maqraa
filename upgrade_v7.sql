USE halaqat;
-- يتطلب تطبيق v6 أولاً. شغّله مرة واحدة فقط (لا تشغّله على تثبيت جديد)
ALTER TABLE users MODIFY role ENUM('admin','teacher','accountant','student','guardian') NOT NULL DEFAULT 'teacher';
ALTER TABLE users ADD COLUMN student_id INT NULL;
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
