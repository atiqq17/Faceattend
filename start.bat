@echo off
rem Starts the FaceAttend face service. Start Apache and MySQL in XAMPP first.
rem Keep this window open while you use FaceAttend.
rem The Python environment lives outside OneDrive, so OneDrive does not sync its many files.
set VENV=%USERPROFILE%\.venvs\faceattend
cd /d "%~dp0face_service"
if not exist "%VENV%\Scripts\python.exe" (
    echo Setting up Python for the first time...
    py -3.11 -m venv "%VENV%" || goto :error
    "%VENV%\Scripts\python.exe" -m pip install -r requirements.txt || goto :error
)
echo Face service running at http://127.0.0.1:5000  (press Ctrl+C to stop)
"%VENV%\Scripts\python.exe" app.py
goto :eof

:error
echo Could not set up Python. Check that Python 3.11 is installed.
pause
