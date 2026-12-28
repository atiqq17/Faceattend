# FaceAttend build plan

This plan follows the design in the thesis (Chapter 3), so the finished system matches what the examiners have read. Change the thesis if the system must change, not the other way round.

## 1. Stack (from thesis Table 3.8)

| Part | Tool |
|---|---|
| Web server and database | XAMPP: Apache, PHP 8, MySQL (MariaDB) |
| Pages | HTML, CSS, JavaScript (camera through `getUserMedia`) |
| Face service | Python 3.11, OpenCV (`opencv-contrib-python` for LBPH), Flask |
| Email | PHPMailer with an SMTP account |
| Editor | VS Code |

The Flask service listens on `127.0.0.1:5000` only, so nothing outside the laptop can reach it.

## 2. Folder structure

```
faceattend/
  web/                      PHP app, served by XAMPP (htdocs/faceattend)
    config.php              database and SMTP settings
    includes/               db.php, auth.php, layout.php, alerts.php
    admin/                  users, students, courses, classes, enrol, register_face
    lecturer/               dashboard, session, records, report
    student/                my_attendance
    api/                    recognise.php, close_session.php (called by JavaScript)
    assets/                 css, js
  face_service/             Python service
    app.py                  Flask: /faces, /train, /recognise
    faces.py                detection, saving and LBPH training
    test_faces.py           unit tests
    data/faces/<student_id>/   the ten images of each student (protected folder)
    data/model.yml          trained LBPH model
  database/
    schema.sql              the nine tables
    seed.sql                one admin, one lecturer, sample students
  docs/                     thesis and slides (already here)
  PLAN.md
```

## 3. Database (thesis Table 3.6)

Nine tables: `users`, `students`, `courses`, `classes`, `enrolments`, `sessions`, `attendance`, `alerts`, `face_data`.

Rules to put in the schema, not only in PHP:
- `attendance` has `UNIQUE (session_id, student_id)`, so one record per student per session (FR09).
- `attendance.status` is Present, Late, Absent or Excused. `attendance.method` is face or manual.
- `sessions.status` is open or closed.
- `users.password_hash` uses `password_hash()` from PHP (NFR Security).

## 4. How the camera, PHP and Python talk (thesis Figure 3.2)

1. The lecturer opens a session. The page starts the webcam.
2. JavaScript sends one frame every 1 to 2 seconds to `api/recognise.php` (`session_id` plus the image).
3. PHP forwards the image to Flask `POST /recognise`.
4. Flask detects the face with a Haar cascade, runs LBPH, and returns `{student_id, confidence}` or `{unknown}`. A confidence above the limit means unknown. The thesis cites a limit of 74 from the UMP paper. Tune it on your own photos.
5. PHP checks the rules: the student is enrolled in the class and has no record in this session yet. It saves Present, or Late if the time is after the late time.
6. PHP returns the name and status. The page shows it and updates the student list.

## 5. Build order

Each step ends with something you can run and check. Do them in this order, because each one needs the one before it.

| Step | Build | Done when | Covers |
|---|---|---|---|
| 1 | XAMPP running, `schema.sql`, `seed.sql`, `config.php`, `db.php` | The tables exist and PHP can read a user | database |
| 2 | Login, logout, role menu, page guard | A student cannot open a lecturer page (TC03) | FR01, FR02 |
| 3 | Admin: users, students, courses, classes, enrol | Data saved and listed (TC04) | FR03 to FR05 |
| 4 | Face registration page and `faces.py` training | Ten images saved, model file trained | FR06 |
| 5 | Flask `/recognise` tested alone with a photo | Correct ID for a registered face, unknown for a stranger | FR08 |
| 6 | Attendance session: open, camera loop, save Present or Late, close with Absent | One full class run by hand | FR07 to FR10 |
| 7 | Records page with manual correction and remark | Status changed and remark saved | FR11 |
| 8 | Absence alert check on close, dashboard alerts, mark as read | The five examples in thesis Table 3.5 give the right answer | FR15, FR16 |
| 9 | Email on new alert (PHPMailer) | Lecturer receives the email | FR17 |
| 10 | Report with percentage, CSV export, student My Attendance page | Numbers match a hand count | FR12 to FR14 |
| 11 | Testing and fixes: the test cases in Table 3.9, the face recognition form (Table 3.10), UAT (Table 3.11) | Results ready for thesis Chapter 4 | all |

Steps 1 to 3 are plain PHP and are the safest start. Step 5 is the risky part, so do it early and alone before you build the session page on top of it.

## 6. The three-absence rule (code it exactly like thesis Figure 3.7)

After a session is closed, for each enrolled student: take the last three closed sessions of the class. If there are three, and the student is Absent in all three, and no unread alert exists for this student and class, save an alert and send the email. Excused, Late and Present all break the run. Write the five examples in Table 3.5 as five small test cases before you write the function.

## 7. Risks

- **Recognition accuracy.** Light and face angle change the result. Take the ten images in the same room where the class will be, and keep a face-registration tip on the screen.
- **Camera needs `localhost` or HTTPS.** `getUserMedia` works on `http://localhost` only. Open the system as `localhost`, not as the laptop's IP address.
- **Two programs to start.** XAMPP and the Flask service must both run. Add one `start.bat` that starts the Flask service, and write it in the "How to run" line of `CLAUDE.md`.
- **Privacy.** Keep `face_service/data/` outside `web/`, so the images cannot be opened from a browser. Get a consent note from the students who test it.
- **Scope.** Do not add deep learning, a mobile app or a QR fallback. The thesis says they are out of scope.

## 8. Decisions (agreed 2026-12-28)

1. Stack: follow the thesis, PHP with a Python face service.
2. Email: a Gmail account with an app password, through PHPMailer. Keep the app password in `config.php` only, and never commit it.
3. Timeline: no near deadline. Build step by step and test each step before the next one.

Installed on the laptop: XAMPP (`C:\xampp`), Python 3.11.9, git.
