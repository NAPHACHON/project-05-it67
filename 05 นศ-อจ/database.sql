-- =====================================================
-- Student & Teacher Management System Database
-- ระบบจัดการนักศึกษาและอาจารย์
-- =====================================================

DROP DATABASE IF EXISTS student_management;
CREATE DATABASE student_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_management;

-- =====================================================
-- 1. Users Table (ข้อมูล login)
-- =====================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 2. Faculties Table (คณะ)
-- =====================================================
CREATE TABLE faculties (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    name_en VARCHAR(100),
    code VARCHAR(10) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 3. Departments Table (ภาควิชา/สาขา)
-- =====================================================
CREATE TABLE departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    name_en VARCHAR(100),
    code VARCHAR(10) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 4. Students Table (ข้อมูลนักศึกษา)
-- =====================================================
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    student_code VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    first_name_en VARCHAR(50),
    last_name_en VARCHAR(50),
    faculty_id INT NOT NULL,
    department_id INT NOT NULL,
    year_level TINYINT NOT NULL DEFAULT 1,
    gender ENUM('male', 'female', 'other') DEFAULT 'male',
    birth_date DATE,
    phone VARCHAR(15),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculties(id),
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- =====================================================
-- 5. Teachers Table (ข้อมูลอาจารย์)
-- =====================================================
CREATE TABLE teachers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    teacher_code VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    first_name_en VARCHAR(50),
    last_name_en VARCHAR(50),
    position VARCHAR(50) DEFAULT 'อาจารย์',
    department_id INT NOT NULL,
    gender ENUM('male', 'female', 'other') DEFAULT 'male',
    phone VARCHAR(15),
    office_room VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- =====================================================
-- 6. Courses Table (ข้อมูลรายวิชา)
-- =====================================================
CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    name_en VARCHAR(100),
    description TEXT,
    credits TINYINT NOT NULL DEFAULT 3,
    teacher_id INT,
    department_id INT,
    max_students INT DEFAULT 40,
    semester TINYINT DEFAULT 1,
    academic_year VARCHAR(10) DEFAULT '2567',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- =====================================================
-- 7. Schedules Table (ตารางเรียน)
-- =====================================================
CREATE TABLE schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT NOT NULL,
    day_of_week ENUM('mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    room VARCHAR(20) NOT NULL,
    building VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 8. Enrollments Table (การลงทะเบียน)
-- =====================================================
CREATE TABLE enrollments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('enrolled', 'withdrawn', 'completed') DEFAULT 'enrolled',
    withdrawn_at TIMESTAMP NULL,
    UNIQUE KEY unique_enrollment (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 9. Attendance Table (เช็คชื่อ)
-- =====================================================
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    schedule_id INT NOT NULL,
    student_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'leave') NOT NULL DEFAULT 'absent',
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_attendance (schedule_id, student_id, attendance_date),
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 10. Grades Table (คะแนน)
-- =====================================================
CREATE TABLE grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    enrollment_id INT UNIQUE NOT NULL,
    midterm_score DECIMAL(5,2) DEFAULT 0,
    final_score DECIMAL(5,2) DEFAULT 0,
    attendance_score DECIMAL(5,2) DEFAULT 0,
    assignment_score DECIMAL(5,2) DEFAULT 0,
    quiz_score DECIMAL(5,2) DEFAULT 0,
    total_score DECIMAL(5,2) DEFAULT 0,
    grade CHAR(2) DEFAULT NULL,
    grade_point DECIMAL(3,2) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- Sample Data - คณะ
-- =====================================================
INSERT INTO faculties (name, name_en, code) VALUES
('คณะวิทยาศาสตร์และเทคโนโลยี', 'Faculty of Science and Technology', 'SCI'),
('คณะวิศวกรรมศาสตร์', 'Faculty of Engineering', 'ENG'),
('คณะบริหารธุรกิจ', 'Faculty of Business Administration', 'BUS'),
('คณะมนุษยศาสตร์', 'Faculty of Humanities', 'HUM');

-- =====================================================
-- Sample Data - ภาควิชา/สาขา
-- =====================================================
INSERT INTO departments (faculty_id, name, name_en, code) VALUES
(1, 'สาขาวิทยาการคอมพิวเตอร์', 'Computer Science', 'CS'),
(1, 'สาขาเทคโนโลยีสารสนเทศ', 'Information Technology', 'IT'),
(2, 'สาขาวิศวกรรมคอมพิวเตอร์', 'Computer Engineering', 'CPE'),
(2, 'สาขาวิศวกรรมไฟฟ้า', 'Electrical Engineering', 'EE'),
(3, 'สาขาการจัดการ', 'Management', 'MGT'),
(3, 'สาขาการตลาด', 'Marketing', 'MKT'),
(4, 'สาขาภาษาอังกฤษ', 'English', 'ENG'),
(4, 'สาขาภาษาไทย', 'Thai', 'THAI');

-- =====================================================
-- Sample Data - Admin User
-- Password: admin123
-- =====================================================
INSERT INTO users (username, password, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@university.ac.th', 'admin');

-- =====================================================
-- Sample Data - Teachers
-- Password: teacher123 (same hash for demo)
-- =====================================================
INSERT INTO users (username, password, email, role) VALUES
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'somchai@university.ac.th', 'teacher'),
('teacher2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'somying@university.ac.th', 'teacher');

INSERT INTO teachers (user_id, teacher_code, first_name, last_name, first_name_en, last_name_en, position, department_id, phone, office_room) VALUES
(2, 'T001', 'สมชาย', 'วิชาการ', 'Somchai', 'Wichakan', 'ผู้ช่วยศาสตราจารย์', 1, '0812345678', 'SC301'),
(3, 'T002', 'สมหญิง', 'รักเรียน', 'Somying', 'Rakrian', 'อาจารย์', 2, '0823456789', 'SC302');

-- =====================================================
-- Sample Data - Students
-- Password: student123 (same hash for demo)
-- =====================================================
INSERT INTO users (username, password, email, role) VALUES
('student1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student1@university.ac.th', 'student'),
('student2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student2@university.ac.th', 'student'),
('student3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student3@university.ac.th', 'student');

INSERT INTO students (user_id, student_code, first_name, last_name, first_name_en, last_name_en, faculty_id, department_id, year_level, gender, phone) VALUES
(4, '6501001', 'นายก', 'ใจดี', 'Nayok', 'Jaidee', 1, 1, 2, 'male', '0891234567'),
(5, '6501002', 'สายฝน', 'พรมมา', 'Saifon', 'Promma', 1, 1, 2, 'female', '0892345678'),
(6, '6501003', 'วิชัย', 'เก่งกล้า', 'Wichai', 'Kengkla', 1, 2, 1, 'male', '0893456789');

-- =====================================================
-- Sample Data - Courses
-- =====================================================
INSERT INTO courses (course_code, name, name_en, description, credits, teacher_id, department_id, max_students, semester, academic_year) VALUES
('CS101', 'การเขียนโปรแกรมคอมพิวเตอร์', 'Computer Programming', 'พื้นฐานการเขียนโปรแกรมด้วยภาษา Python', 3, 1, 1, 40, 1, '2567'),
('CS201', 'โครงสร้างข้อมูล', 'Data Structure', 'การศึกษาโครงสร้างข้อมูลพื้นฐานและขั้นสูง', 3, 1, 1, 35, 1, '2567'),
('IT101', 'เทคโนโลยีสารสนเทศเบื้องต้น', 'Introduction to IT', 'พื้นฐานเทคโนโลยีสารสนเทศ', 3, 2, 2, 50, 1, '2567'),
('CS301', 'ฐานข้อมูล', 'Database Systems', 'การออกแบบและจัดการฐานข้อมูล', 3, 1, 1, 30, 1, '2567');

-- =====================================================
-- Sample Data - Schedules
-- =====================================================
INSERT INTO schedules (course_id, day_of_week, start_time, end_time, room, building) VALUES
(1, 'mon', '09:00:00', '12:00:00', 'SC301', 'อาคารวิทยาศาสตร์'),
(1, 'wed', '09:00:00', '12:00:00', 'SC301', 'อาคารวิทยาศาสตร์'),
(2, 'tue', '13:00:00', '16:00:00', 'SC302', 'อาคารวิทยาศาสตร์'),
(3, 'thu', '09:00:00', '12:00:00', 'IT101', 'อาคาร IT'),
(4, 'fri', '13:00:00', '16:00:00', 'SC303', 'อาคารวิทยาศาสตร์');

-- =====================================================
-- Sample Data - Enrollments
-- =====================================================
INSERT INTO enrollments (student_id, course_id, status) VALUES
(1, 1, 'enrolled'),
(1, 2, 'enrolled'),
(2, 1, 'enrolled'),
(2, 3, 'enrolled'),
(3, 3, 'enrolled');

-- =====================================================
-- Sample Data - Grades
-- =====================================================
INSERT INTO grades (enrollment_id, midterm_score, final_score, attendance_score, assignment_score, quiz_score, total_score, grade, grade_point) VALUES
(1, 35, 40, 10, 8, 5, 98, 'A', 4.00),
(2, 30, 35, 9, 7, 4, 85, 'B+', 3.50),
(3, 28, 32, 8, 6, 3, 77, 'B', 3.00);

-- =====================================================
-- Sample Data - Attendance
-- =====================================================
INSERT INTO attendance (schedule_id, student_id, attendance_date, status) VALUES
(1, 1, '2024-12-02', 'present'),
(1, 2, '2024-12-02', 'present'),
(1, 1, '2024-12-09', 'present'),
(1, 2, '2024-12-09', 'late'),
(3, 1, '2024-12-03', 'present');
