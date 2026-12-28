#!/usr/bin/env bash
# Login and role checks (thesis TC01, TC02, TC03). Needs Apache and MySQL running and seed.sql loaded.
# Run from Git Bash: bash tests/auth_test.sh
BASE=http://localhost/faceattend
JAR=$(mktemp); fails=0

check() { # name, expected, actual
    if [ "$2" = "$3" ]; then echo "PASS $1"; else echo "FAIL $1 (expected $2, got $3)"; fails=$((fails+1)); fi
}
token() { curl -s -c "$JAR" -b "$JAR" "$BASE/login.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | cut -d'"' -f4; }
login() { # username password -> prints redirect target or http code
    t=$(token)
    curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$JAR" -b "$JAR" \
        --data-urlencode "csrf=$t" --data-urlencode "username=$1" --data-urlencode "password=$2" "$BASE/login.php"
}
code() { curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE$1"; }

rm -f "$JAR"
check "TC02 wrong password stays on login" "200 " "$(login lecturer wrong)"
check "TC01 lecturer goes to dashboard" "302 $BASE/lecturer/index.php" "$(login lecturer Lecturer@123)"
check "lecturer can open dashboard" 200 "$(code /lecturer/index.php)"
check "lecturer cannot open admin page" 403 "$(code /admin/users.php)"

rm -f "$JAR"
check "TC01 student goes to My Attendance" "302 $BASE/student/index.php" "$(login siti Student@123)"
check "TC03 student cannot open lecturer page" 403 "$(code /lecturer/index.php)"
check "TC03 student cannot open admin page" 403 "$(code /admin/users.php)"

check "logout without token is refused" 400 "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -X POST "$BASE/logout.php")"
t=$(curl -s -b "$JAR" "$BASE/student/index.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | cut -d'"' -f4)
curl -s -o /dev/null -b "$JAR" -c "$JAR" --data-urlencode "csrf=$t" "$BASE/logout.php"
check "after logout, pages send you to login" 302 "$(code /student/index.php)"

rm -f "$JAR"
check "TC01 admin goes to Manage users" "302 $BASE/admin/users.php" "$(login admin Admin@123)"
check "not logged in: config.php is blocked" 403 "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/config.php")"

rm -f "$JAR"
echo "$fails failed"; exit $fails
