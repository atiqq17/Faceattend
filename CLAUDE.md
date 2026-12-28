# FaceAttend: Student Attendance Management System

## Project
- Final year project, Diploma in Computer Science, Universiti Malaysia Pahang Al-Sultan Abdullah (UMPSA)
- Web-based student attendance management system
- Face recognition is one module of the system, not the whole system
- Research focus: pattern recognition / image recognition / machine learning

## Environment
- Python, VS Code, Windows

## Supervisor requirements
- Include the other modules of a full attendance management system, not only face recognition
- Alert the lecturer when a student is absent 3 classes in a row
- Keep the project implementation-focused
- Write thesis Chapters 1, 2 and 3 at diploma level, not too advanced
- Chapter 1 needs a detailed introduction, problem statement, objectives and scope
- Show the interface design as actual screen designs, not only a table
- Title page: do not put "(FaceAttend)" in brackets. If the name is used, start the title with "FaceAttend: STUDENT ATTENDANCE MANAGEMENT SYSTEM..."

## How to help me
- Use concise, plain language
- Give concrete worked examples with clearly labelled steps
- Use visuals or diagrams where they help
- I may mix Malay and English

## To fill in
- Web framework: plain PHP 8 on XAMPP (no framework), plus a Python 3.11 Flask face service on 127.0.0.1:5000
- Database: MySQL (MariaDB in XAMPP), schema in `database/schema.sql`
- Face recognition library: OpenCV (`opencv-contrib-python`): Haar cascade for detection, LBPH for recognition
- Email: PHPMailer with a Gmail app password (kept only in `web/config.php`, never committed)
- How to run the project: start Apache and MySQL in XAMPP, then start the Flask service (`start.bat`, to be written in build step 4)
- Build plan: see `PLAN.md`
- Client organisation:
