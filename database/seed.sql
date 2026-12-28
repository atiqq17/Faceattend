-- FaceAttend test data. Run after schema.sql:
--   mysql -u root -P 3307 faceattend < database/seed.sql
-- Test logins (development only, change before any real use):
--   admin    / Admin@123
--   lecturer / Lecturer@123
--   ahmad, siti, farid, meiling / Student@123

USE faceattend;

INSERT INTO users (id, username, password_hash, full_name, email, role) VALUES
 (1, 'admin',    '$2y$10$PDOQk.mqoDLW4G3AeLHeOu3Z1dhahypFf587CmuC/VUF1cEqc5WWS', 'System Administrator', 'admin@example.com',    'admin'),
 (2, 'lecturer', '$2y$10$wi2OVuJp2nxEm4i7VNQdjuB6zJfAXThfWIOMB1x91em44yYrwa38K', 'Dr. Lecturer',         'lecturer@example.com', 'lecturer'),
 (3, 'ahmad',    '$2y$10$R.50FvmjHIJ6VCVdFH0J..n.oagk3ySd8xsGQ/uRiZVVSOQf7YTgO', 'Ahmad',                'ahmad@example.com',    'student'),
 (4, 'siti',     '$2y$10$R.50FvmjHIJ6VCVdFH0J..n.oagk3ySd8xsGQ/uRiZVVSOQf7YTgO', 'Siti',                 'siti@example.com',     'student'),
 (5, 'farid',    '$2y$10$R.50FvmjHIJ6VCVdFH0J..n.oagk3ySd8xsGQ/uRiZVVSOQf7YTgO', 'Farid',                'farid@example.com',    'student'),
 (6, 'meiling',  '$2y$10$R.50FvmjHIJ6VCVdFH0J..n.oagk3ySd8xsGQ/uRiZVVSOQf7YTgO', 'Mei Ling',             'meiling@example.com',  'student');

INSERT INTO students (id, user_id, student_no, name, email) VALUES
 (1, 3, 'CA23001', 'Ahmad',    'ahmad@example.com'),
 (2, 4, 'CA23002', 'Siti',     'siti@example.com'),
 (3, 5, 'CA23003', 'Farid',    'farid@example.com'),
 (4, 6, 'CA23004', 'Mei Ling', 'meiling@example.com');

INSERT INTO courses (id, code, name) VALUES
 (1, 'CSC101', 'Introduction to Programming');

INSERT INTO classes (id, course_id, name, lecturer_id) VALUES
 (1, 1, 'Class A', 2),
 (2, 1, 'Class B', 2);

INSERT INTO enrolments (class_id, student_id) VALUES
 (1, 1), (1, 2), (1, 3), (1, 4),
 (2, 3);
