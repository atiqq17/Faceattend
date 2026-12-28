#!/usr/bin/env bash
# Admin pages (thesis TC04, FR03 to FR05). Needs Apache and MySQL running and seed.sql loaded.
# Adds test rows named TST..., then deletes them at the end.
# Run from Git Bash: bash tests/admin_test.sh
BASE=http://localhost/faceattend
SQL="/c/xampp/mysql/bin/mysql.exe -uroot -h127.0.0.1 -P3307 -N faceattend"
JAR=$(mktemp); fails=0

check() { if [ "$2" = "$3" ]; then echo "PASS $1"; else echo "FAIL $1 (expected $2, got $3)"; fails=$((fails+1)); fi; }
token() { curl -s -b "$JAR" -c "$JAR" "$BASE$1" | grep -o 'name="csrf" value="[^"]*"' | head -1 | cut -d'"' -f4; }
post() { # path, then key=value pairs. Prints the HTTP code.
    local path=$1; shift; local args=(--data-urlencode "csrf=$(token "$path")")
    for kv in "$@"; do args+=(--data-urlencode "$kv"); done
    curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "${args[@]}" "$BASE$path"
}
page() { curl -s -b "$JAR" "$BASE$1"; }
q() { $SQL -e "$1"; }
cleanup() {
    q "DELETE e FROM enrolments e JOIN students s ON s.id = e.student_id WHERE s.student_no LIKE 'TST%';
       DELETE FROM classes WHERE name LIKE 'TST%';
       DELETE FROM courses WHERE code LIKE 'TST%';
       DELETE FROM students WHERE student_no LIKE 'TST%';
       DELETE FROM users WHERE username LIKE 'tst_%';"
}
cleanup

post /login.php username=admin password=Admin@123 >/dev/null

# FR03 users
check "add lecturer account" 302 "$(post /admin/users.php id=0 username=tst_lect full_name='TST Lecturer' email=tst@example.com role=lecturer password=Secret123)"
check "lecturer saved with hashed password" 1 "$(q "SELECT COUNT(*) FROM users WHERE username='tst_lect' AND role='lecturer' AND password_hash LIKE '\$2y\$%'")"
check "duplicate username is refused" 1 "$(post /admin/users.php id=0 username=tst_lect full_name=X role=lecturer password=Secret123 >/dev/null; q "SELECT COUNT(*) FROM users WHERE username='tst_lect'")"
check "short password is refused" 0 "$(post /admin/users.php id=0 username=tst_short full_name=X role=lecturer password=abc >/dev/null; q "SELECT COUNT(*) FROM users WHERE username='tst_short'")"
check "a student account cannot be made on Manage users" 0 "$(post /admin/users.php id=0 username=tst_stu2 full_name=X role=student password=Secret123 >/dev/null; q "SELECT COUNT(*) FROM users WHERE username='tst_stu2'")"
ADMIN_ID=$(q "SELECT id FROM users WHERE username='admin'")
post /admin/users.php action=delete id=$ADMIN_ID >/dev/null
check "admin cannot delete own account" 1 "$(q "SELECT COUNT(*) FROM users WHERE username='admin'")"

# FR04 student, course, class (TC04)
check "add student" 302 "$(post /admin/academics.php id=0 student_no=tst001 name='TST Student' email=tst.s@example.com username=tst_stu password=Secret123)"
check "student record and login account both saved" 1 "$(q "SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id WHERE s.student_no='TST001' AND u.username='tst_stu' AND u.role='student'")"
check "duplicate student number adds nothing" 1 "$(post /admin/academics.php id=0 student_no=TST001 name=Y username=tst_stu3 password=Secret123 >/dev/null; q "SELECT (SELECT COUNT(*) FROM students WHERE student_no='TST001') + (SELECT COUNT(*) FROM users WHERE username='tst_stu3')")"
check "add course" 302 "$(post /admin/courses.php id=0 code=tst200 name='TST Course')"
COURSE=$(q "SELECT id FROM courses WHERE code='TST200'")
LECT=$(q "SELECT id FROM users WHERE username='tst_lect'")
check "add class" 302 "$(post /admin/classes.php id=0 course_id=$COURSE name='TST Class' lecturer_id=$LECT)"
CLASS=$(q "SELECT id FROM classes WHERE name='TST Class'")
check "class cannot be given to a student account" 0 "$(post /admin/classes.php id=0 course_id=$COURSE name='TST Bad' lecturer_id=$(q "SELECT id FROM users WHERE username='siti'") >/dev/null; q "SELECT COUNT(*) FROM classes WHERE name='TST Bad'")"

# FR05 enrolment
STU=$(q "SELECT id FROM students WHERE student_no='TST001'")
post /admin/enrolments.php class_id=$CLASS "student_ids[]=$STU" >/dev/null
post /admin/enrolments.php class_id=$CLASS "student_ids[]=$STU" >/dev/null
check "enrol student (twice gives one row)" 1 "$(q "SELECT COUNT(*) FROM enrolments WHERE class_id=$CLASS AND student_id=$STU")"
shows() { page "$1" | grep -q "$2" && echo yes || echo no; }
check "TC04 student list shows the student" yes "$(shows /admin/academics.php TST001)"
check "TC04 course list shows the course" yes "$(shows /admin/courses.php TST200)"
check "TC04 class list shows the class" yes "$(shows /admin/classes.php 'TST Class')"
check "TC04 enrolment list shows the student" yes "$(shows "/admin/enrolments.php?class_id=$CLASS" TST001)"

post /admin/users.php action=delete id=$LECT >/dev/null
check "lecturer with a class is not deleted" 1 "$(q "SELECT COUNT(*) FROM users WHERE id=$LECT")"
post /admin/enrolments.php action=remove class_id=$CLASS "student_ids[]=$STU" >/dev/null
check "remove student from class" 0 "$(q "SELECT COUNT(*) FROM enrolments WHERE class_id=$CLASS")"

# Other roles
rm -f "$JAR"; post /login.php username=lecturer password=Lecturer@123 >/dev/null
check "lecturer cannot open admin pages" 403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/admin/academics.php")"
check "lecturer cannot post to admin pages" 403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" --data 'id=0&code=TSTX&name=X' "$BASE/admin/courses.php")"

cleanup; rm -f "$JAR"
echo "$fails failed"; exit $fails
