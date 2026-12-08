-- HerTech Bridge | Team Umodzi | Initial schema for a fresh development database.
-- MySQL / MariaDB, InnoDB. No real participant data or credentials.
CREATE DATABASE IF NOT EXISTS hertech_bridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hertech_bridge;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(191) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('teacher','volunteer','coordinator','admin') NOT NULL,
  status ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending',
  phone VARCHAR(30) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE schools (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  location VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_school (name, location)
) ENGINE=InnoDB;

CREATE TABLE teacher_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  school_id INT UNSIGNED NOT NULL,
  CONSTRAINT fk_teacher_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_teacher_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE volunteer_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  major VARCHAR(100) NOT NULL,
  year_of_study TINYINT UNSIGNED NOT NULL,
  skills TEXT NULL,
  CONSTRAINT fk_volunteer_user FOREIGN KEY (user_id) REFERENCES users(id),
  CHECK (year_of_study > 0)
) ENGINE=InnoDB;

CREATE TABLE session_types (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  is_active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE survey_question_sets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE survey_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_set_id INT UNSIGNED NOT NULL,
  question_text VARCHAR(255) NOT NULL,
  display_order TINYINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_question_order (question_set_id, display_order),
  CONSTRAINT fk_question_set FOREIGN KEY (question_set_id) REFERENCES survey_question_sets(id)
) ENGINE=InnoDB;

CREATE TABLE visits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id INT UNSIGNED NOT NULL,
  requested_by INT UNSIGNED NOT NULL,
  session_type_id SMALLINT UNSIGNED NOT NULL,
  survey_question_set_id INT UNSIGNED NOT NULL,
  requested_date DATE NOT NULL,
  scheduled_at DATETIME NULL,
  expected_girls SMALLINT UNSIGNED NOT NULL,
  actual_girls SMALLINT UNSIGNED NULL,
  lab_available BOOLEAN NOT NULL DEFAULT FALSE,
  school_consent_confirmed BOOLEAN NOT NULL DEFAULT FALSE,
  request_notes TEXT NULL,
  volunteer_capacity SMALLINT UNSIGNED NULL,
  status ENUM('pending','approved','published','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_notes TEXT NULL,
  confirmed_by INT UNSIGNED NULL,
  confirmed_at DATETIME NULL,
  survey_code CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
  pre_survey_closes_at DATETIME NULL,
  followup_opens_at DATETIME NULL,
  followup_closes_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_visit_status_date (status, scheduled_at),
  CONSTRAINT fk_visit_school FOREIGN KEY (school_id) REFERENCES schools(id),
  CONSTRAINT fk_visit_teacher FOREIGN KEY (requested_by) REFERENCES teacher_profiles(user_id),
  CONSTRAINT fk_visit_type FOREIGN KEY (session_type_id) REFERENCES session_types(id),
  CONSTRAINT fk_visit_question_set FOREIGN KEY (survey_question_set_id) REFERENCES survey_question_sets(id),
  CONSTRAINT fk_visit_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
  CONSTRAINT fk_visit_confirmer FOREIGN KEY (confirmed_by) REFERENCES teacher_profiles(user_id),
  CHECK (expected_girls > 0),
  CHECK (volunteer_capacity IS NULL OR volunteer_capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE visit_signups (
  visit_id INT UNSIGNED NOT NULL,
  volunteer_id INT UNSIGNED NOT NULL,
  status ENUM('joined','cancelled') NOT NULL DEFAULT 'joined',
  checked_in_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (visit_id, volunteer_id),
  CONSTRAINT fk_signup_visit FOREIGN KEY (visit_id) REFERENCES visits(id),
  CONSTRAINT fk_signup_volunteer FOREIGN KEY (volunteer_id) REFERENCES volunteer_profiles(user_id)
) ENGINE=InnoDB;

CREATE TABLE volunteer_hours (
  visit_id INT UNSIGNED NOT NULL,
  volunteer_id INT UNSIGNED NOT NULL,
  hours DECIMAL(5,2) NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (visit_id, volunteer_id),
  CONSTRAINT fk_hours_signup FOREIGN KEY (visit_id, volunteer_id) REFERENCES visit_signups(visit_id, volunteer_id),
  CHECK (hours > 0)
) ENGINE=InnoDB;

CREATE TABLE visit_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visit_id INT UNSIGNED NOT NULL,
  volunteer_id INT UNSIGNED NOT NULL,
  girls_reported SMALLINT UNSIGNED NULL,
  story TEXT NOT NULL,
  status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_report_signup (visit_id, volunteer_id),
  CONSTRAINT fk_report_signup FOREIGN KEY (visit_id, volunteer_id) REFERENCES visit_signups(visit_id, volunteer_id),
  CONSTRAINT fk_report_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE visit_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id INT UNSIGNED NOT NULL,
  storage_key VARCHAR(191) NOT NULL UNIQUE,
  consent_confirmed BOOLEAN NOT NULL DEFAULT FALSE,
  status ENUM('pending','approved','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  withdrawn_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_photo_report FOREIGN KEY (report_id) REFERENCES visit_reports(id),
  CONSTRAINT fk_photo_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE survey_submissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visit_id INT UNSIGNED NOT NULL,
  phase ENUM('pre','followup') NOT NULL,
  form_level VARCHAR(20) NULL,
  age_range VARCHAR(20) NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_survey_visit_phase (visit_id, phase),
  CONSTRAINT fk_survey_visit FOREIGN KEY (visit_id) REFERENCES visits(id)
) ENGINE=InnoDB;

CREATE TABLE survey_answers (
  submission_id BIGINT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  answer_value TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (submission_id, question_id),
  CONSTRAINT fk_answer_submission FOREIGN KEY (submission_id) REFERENCES survey_submissions(id) ON DELETE CASCADE,
  CONSTRAINT fk_answer_question FOREIGN KEY (question_id) REFERENCES survey_questions(id),
  CHECK (answer_value BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE visit_ratings (
  visit_id INT UNSIGNED PRIMARY KEY,
  teacher_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  feedback TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rating_visit FOREIGN KEY (visit_id) REFERENCES visits(id),
  CONSTRAINT fk_rating_teacher FOREIGN KEY (teacher_id) REFERENCES teacher_profiles(user_id),
  CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB;
