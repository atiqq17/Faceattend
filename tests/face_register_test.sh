#!/usr/bin/env bash
# Register Face page through PHP to the face service (FR06, TC05 without a real face).
# Needs Apache, MySQL and the face service (start.bat) running.
# Run from Git Bash: bash tests/face_register_test.sh
BASE=http://localhost/faceattend
PY="$USERPROFILE/.venvs/faceattend/Scripts/python.exe"
JAR=$(mktemp); TMP=$(cygpath -m "$(mktemp -d)"); fails=0   # Windows-style path, so python.exe can read it

check() { if [ "$2" = "$3" ]; then echo "PASS $1"; else echo "FAIL $1 (expected $2, got $3)"; fails=$((fails+1)); fi; }
token() { curl -s -b "$JAR" -c "$JAR" "$BASE$1" | grep -o 'name="csrf" value="[^"]*"\|const csrf = "[^"]*"' | head -1 | grep -o '[0-f]\{64\}'; }
call() { # action, student_id, [image file] -> prints the JSON reply
    local t; t=$(token /admin/register_face.php)
    local args=(-F "csrf=$t" -F "action=$1" -F "student_id=$2")
    [ -n "$3" ] && args+=(-F "image=@$3;type=image/jpeg")
    curl -s -b "$JAR" -c "$JAR" "${args[@]}" "$BASE/admin/register_face.php"
}

$PY -c "import sys, cv2, numpy as np; cv2.imwrite(sys.argv[1], np.full((480, 640, 3), 200, np.uint8))" "$TMP/blank.jpg"
printf 'not a picture' > "$TMP/text.jpg"

curl -s -o /dev/null -b "$JAR" -c "$JAR" "$BASE/login.php"
t=$(curl -s -b "$JAR" -c "$JAR" "$BASE/login.php" | grep -o 'name="csrf" value="[^"]*"' | cut -d'"' -f4)
curl -s -o /dev/null -b "$JAR" -c "$JAR" --data-urlencode "csrf=$t" -d username=admin -d password=Admin@123 "$BASE/login.php"

check "page opens for admin" 200 "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/admin/register_face.php")"
check "picture without a face is refused" yes "$(call capture 1 "$TMP/blank.jpg" | grep -q 'No face' && echo yes)"
check "a file that is not a picture is refused" yes "$(call capture 1 "$TMP/text.jpg" | grep -q 'could not be read' && echo yes)"
check "unknown student is refused" yes "$(call capture 999999 "$TMP/blank.jpg" | grep -q 'Choose a student' && echo yes)"
check "train answers through PHP" yes "$(call train 1 | grep -q 'Model trained' && echo yes)"
check "request without the form token is refused" 400 "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -F action=train -F student_id=1 "$BASE/admin/register_face.php")"

rm -f "$JAR"
t=$(curl -s -b "$JAR" -c "$JAR" "$BASE/login.php" | grep -o 'name="csrf" value="[^"]*"' | cut -d'"' -f4)
curl -s -o /dev/null -b "$JAR" -c "$JAR" --data-urlencode "csrf=$t" -d username=lecturer -d password=Lecturer@123 "$BASE/login.php"
check "lecturer cannot open Register Face" 403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/admin/register_face.php")"

rm -rf "$JAR" "$TMP"
echo "$fails failed"; exit $fails
