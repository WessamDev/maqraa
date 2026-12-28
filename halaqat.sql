-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 28, 2026 at 10:17 AM
-- Server version: 10.11.10-MariaDB
-- PHP Version: 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `halaqat`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `part_range` varchar(200) DEFAULT NULL,
  `assigned_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'مطلوب',
  `grade` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `kind` varchar(20) NOT NULL,
  `name` varchar(80) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_system` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `kind`, `name`, `sort_order`, `is_active`, `is_system`) VALUES
(1, 'revenue', 'رسوم اشتراك', 1, 1, 1),
(2, 'revenue', 'رسوم دورات', 2, 1, 0),
(3, 'revenue', 'اشتراك شهرى', 3, 1, 0),
(4, 'revenue', 'اشتراك سنوى', 4, 1, 0),
(5, 'expense', 'رواتب ومكافآت', 1, 1, 1),
(6, 'expense', 'إيجار', 2, 1, 0),
(7, 'expense', 'كهرباء', 3, 1, 0),
(8, 'expense', 'مصاحف', 4, 1, 0),
(9, 'expense', 'جوائز وحوافز', 5, 1, 0),
(10, 'expense', 'رحلات', 6, 1, 0),
(11, 'expense', 'صيانة', 7, 1, 0),
(12, 'expense', 'مياه', 8, 1, 0),
(13, 'donation', 'نقدي', 1, 1, 0),
(14, 'donation', 'تحويل بنكي', 2, 1, 0),
(15, 'donation', 'عيني', 3, 1, 0),
(16, 'donation', 'كفالة طالب', 4, 1, 0),
(17, 'donation', 'وقف', 5, 1, 0),
(18, 'exam', 'حفظ', 1, 1, 0),
(19, 'exam', 'مراجعة', 2, 1, 0),
(20, 'exam', 'تجويد', 3, 1, 0),
(21, 'exam', 'تلاوة', 4, 1, 0),
(22, 'exam', 'اختبار شهرى', 5, 1, 0),
(23, 'exam', 'اختبار نهائى', 6, 1, 0),
(24, 'lesson', 'حفظ جديد', 1, 1, 0),
(25, 'lesson', 'مراجعة قريبة', 2, 1, 0),
(26, 'lesson', 'مراجعة بعيدة', 3, 1, 0),
(27, 'lesson', 'تلقين', 4, 1, 0),
(28, 'lesson', 'تجويد', 5, 1, 0),
(29, 'lesson', 'تصحيح تلاوة', 6, 1, 0),
(31, 'lesson', 'تسميع للإجازة', 7, 1, 0),
(32, 'exam', 'اختبار اسبوعى', 7, 1, 0),
(33, 'revenue', 'اشتراك اسبوعى', 5, 1, 0),
(34, 'revenue', 'بالحصة', 6, 1, 0),
(35, 'expense', 'غاز أو انبوبة', 9, 1, 0),
(36, 'expense', 'ضيافة', 10, 1, 0),
(37, 'expense', 'أدوات مكتبية', 11, 1, 0),
(38, 'expense', 'بوفيه', 12, 1, 0),
(39, 'donation', 'جمعيات خيرية', 6, 1, 0),
(40, 'donation', 'تحويل على المحفظة', 7, 1, 0),
(41, 'exam', 'تصحيح تلاوة', 8, 1, 0),
(43, 'exam', 'اختبار شفوى', 9, 1, 0),
(44, 'exam', 'اختبار تحريرى', 10, 1, 0),
(45, 'lesson', 'التدريب على القراءة', 8, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `donor_name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `don_date` date NOT NULL,
  `donation_type` varchar(40) DEFAULT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `exam_type` varchar(40) DEFAULT NULL,
  `part_range` varchar(200) DEFAULT NULL,
  `score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `max_score` decimal(6,2) NOT NULL DEFAULT 100.00,
  `examiner` varchar(120) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(60) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `exp_date` date NOT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fees`
--

CREATE TABLE `fees` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'unpaid',
  `token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `guardian_students`
--

CREATE TABLE `guardian_students` (
  `user_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `relation` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `guardian_students`
--

INSERT INTO `guardian_students` (`user_id`, `student_id`, `relation`) VALUES
(6, 1, NULL),
(6, 2, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `halaqat`
--

CREATE TABLE `halaqat` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `schedule` varchar(150) DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `halaqat`
--

INSERT INTO `halaqat` (`id`, `name`, `teacher_id`, `schedule`, `location`, `notes`) VALUES
(1, 'حلقة مشارى', 2, 'بعد العصر', 'الهرم', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `lesson_date` date NOT NULL,
  `attendance` varchar(20) NOT NULL DEFAULT 'حاضر',
  `lesson_type` varchar(40) DEFAULT NULL,
  `part_range` varchar(200) DEFAULT NULL,
  `rating` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `meetings`
--

CREATE TABLE `meetings` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `halaqa_id` int(11) DEFAULT NULL,
  `platform` varchar(10) NOT NULL,
  `title` varchar(200) NOT NULL,
  `start_at` datetime NOT NULL,
  `duration` int(11) NOT NULL DEFAULT 60,
  `join_url` varchar(800) NOT NULL,
  `meeting_password` varchar(80) DEFAULT NULL,
  `external_id` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parent_followups`
--

CREATE TABLE `parent_followups` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `contact_date` date NOT NULL,
  `method` varchar(30) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `result` text DEFAULT NULL,
  `next_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `fee_id` int(11) NOT NULL,
  `method` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `gateway_ref` varchar(100) DEFAULT NULL,
  `payer_name` varchar(150) DEFAULT NULL,
  `payer_phone` varchar(30) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `receipt_file` varchar(255) DEFAULT NULL,
  `foreign_amount` decimal(12,2) DEFAULT NULL,
  `foreign_currency` char(3) DEFAULT NULL,
  `revenue_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `research`
--

CREATE TABLE `research` (
  `id` int(11) NOT NULL,
  `title` varchar(250) NOT NULL,
  `researcher` varchar(150) DEFAULT NULL,
  `supervisor` varchar(150) DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'مقترح',
  `start_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `revenues`
--

CREATE TABLE `revenues` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(60) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `rev_date` date NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_perms`
--

CREATE TABLE `role_perms` (
  `role` varchar(20) NOT NULL,
  `perm` varchar(40) NOT NULL,
  `allowed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_perms`
--

INSERT INTO `role_perms` (`role`, `perm`, `allowed`) VALUES
('accountant', 'categories_acad', 0),
('accountant', 'categories_fin', 0),
('accountant', 'donations', 1),
('accountant', 'exams', 0),
('accountant', 'expenses', 1),
('accountant', 'finance', 1),
('accountant', 'halaqat', 0),
('accountant', 'invoices', 1),
('accountant', 'lessons', 0),
('accountant', 'payments', 1),
('accountant', 'research', 0),
('accountant', 'revenues', 1),
('accountant', 'students', 0),
('accountant', 'teacher_accounts', 1),
('accountant', 'teachers_list', 0),
('teacher', 'categories_acad', 0),
('teacher', 'categories_fin', 0),
('teacher', 'donations', 0),
('teacher', 'exams', 1),
('teacher', 'expenses', 0),
('teacher', 'finance', 0),
('teacher', 'halaqat', 1),
('teacher', 'invoices', 0),
('teacher', 'lessons', 1),
('teacher', 'payments', 0),
('teacher', 'research', 1),
('teacher', 'revenues', 0),
('teacher', 'students', 1),
('teacher', 'teacher_page', 1),
('teacher', 'teachers_list', 0);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `skey` varchar(60) NOT NULL,
  `svalue` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('accountant_manage_categories', '1');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `guardian_name` varchar(120) DEFAULT NULL,
  `guardian_phone` varchar(30) DEFAULT NULL,
  `halaqa_id` int(11) DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `level` varchar(120) DEFAULT NULL,
  `status` enum('active','inactive','graduated') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `name`, `birth_date`, `phone`, `guardian_name`, `guardian_phone`, `halaqa_id`, `join_date`, `level`, `status`, `notes`, `photo`) VALUES
(1, 'هارون وسام احمد محمد', '2016-06-14', '01556534511', 'وسام احمد محمد', '01030107111', 1, '2026-12-24', 'الجزء الاول', 'active', NULL, NULL),
(2, 'موسى وسام احمد محمد', '2016-06-14', '01557163511', 'وسام احمد محمد', '01030107111', 1, '2026-12-24', 'الجزء الاول', 'active', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teacher_accounts`
--

CREATE TABLE `teacher_accounts` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `entry_date` date NOT NULL,
  `kind` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','accountant','student','guardian') NOT NULL DEFAULT 'teacher',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `created_at`, `phone`, `email`, `photo`, `bio`, `student_id`) VALUES
(1, 'ابو موسى المصرى', 'admin', '$2y$10$O35NLkQ4xtRP4bgnSDU6Zu9fTsoiSBDFGe/L3VSAEcY3jRHl6BG.G', 'admin', '2026-12-24 17:20:17', '01115670527', 'rabanistudentsone@gmail.com', 'ee120932e8d86bdaf804ef24.jpg', 'مؤسس أكاديمية حلقات على مواقع التواصل الاجتماعى', NULL),
(2, 'وسام احمد محمد', 'وسام', '$2y$10$HnIY6X6nVYKNkLfUvPD.NOaGcF6wPMjD70Gef.MEGVhoxhgYy8Wo.', 'teacher', '2026-12-24 17:21:42', '01115670527', 'rabanistudentsone@gmail.com', 'b41678aabe0375f528e0f194.jpg', 'معلم اول', NULL),
(4, 'المحاسب', 'المحاسب', '$2y$10$C9Gm7O4gViPyXjHOZ0I7k.XheND3s9O0VOnLRreLbGOk7BOpeEa/O', 'accountant', '2026-12-24 17:22:25', NULL, NULL, NULL, NULL, NULL),
(5, 'موسى وسام احمد محمد', 'moussa', '$2y$10$Zrolc.Uw49RYgO28J.AqYuPRBc1NVKcEOX0MTCDPVbT9vFWKmtldC', 'student', '2026-12-28 07:16:46', '01557163511', 'moussawessam@gmail.com', NULL, 'طالب بمعهد المدينة المنورة النموذجى', 2),
(6, 'ابو موسى وهارون', 'wesaam', '$2y$10$OE9hKKCkRl9elg4xgnJ1Y.q4wgVwsDsrbWGyj.I.faGq4SiyRO7Cu', 'guardian', '2026-12-28 07:18:27', NULL, NULL, NULL, NULL, NULL),
(7, 'هارون وسام احمد محمد', 'haroun', '$2y$10$/a4U41qqW5yA2Rs6bmZtXeVS4JE9jZsLzrZLIx.6eWx.MkFjPOaum', 'student', '2026-12-28 07:18:40', '01556534511', 'haroonwesaam@gmail.com', NULL, 'طالب بالصف الثانى الابتدائى', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kind_name` (`kind`,`name`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fees`
--
ALTER TABLE `fees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `guardian_students`
--
ALTER TABLE `guardian_students`
  ADD PRIMARY KEY (`user_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `halaqat`
--
ALTER TABLE `halaqat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `meetings`
--
ALTER TABLE `meetings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `halaqa_id` (`halaqa_id`);

--
-- Indexes for table `parent_followups`
--
ALTER TABLE `parent_followups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gateway_ref` (`gateway_ref`),
  ADD KEY `fee_id` (`fee_id`);

--
-- Indexes for table `research`
--
ALTER TABLE `research`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `revenues`
--
ALTER TABLE `revenues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `role_perms`
--
ALTER TABLE `role_perms`
  ADD PRIMARY KEY (`role`,`perm`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`skey`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `halaqa_id` (`halaqa_id`);

--
-- Indexes for table `teacher_accounts`
--
ALTER TABLE `teacher_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uq_users_student` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fees`
--
ALTER TABLE `fees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `halaqat`
--
ALTER TABLE `halaqat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `meetings`
--
ALTER TABLE `meetings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parent_followups`
--
ALTER TABLE `parent_followups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `research`
--
ALTER TABLE `research`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `revenues`
--
ALTER TABLE `revenues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `teacher_accounts`
--
ALTER TABLE `teacher_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fees`
--
ALTER TABLE `fees`
  ADD CONSTRAINT `fees_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `guardian_students`
--
ALTER TABLE `guardian_students`
  ADD CONSTRAINT `guardian_students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `guardian_students_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `halaqat`
--
ALTER TABLE `halaqat`
  ADD CONSTRAINT `halaqat_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `meetings`
--
ALTER TABLE `meetings`
  ADD CONSTRAINT `meetings_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `meetings_ibfk_2` FOREIGN KEY (`halaqa_id`) REFERENCES `halaqat` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `parent_followups`
--
ALTER TABLE `parent_followups`
  ADD CONSTRAINT `parent_followups_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `parent_followups_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `revenues`
--
ALTER TABLE `revenues`
  ADD CONSTRAINT `revenues_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`halaqa_id`) REFERENCES `halaqat` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `teacher_accounts`
--
ALTER TABLE `teacher_accounts`
  ADD CONSTRAINT `teacher_accounts_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
