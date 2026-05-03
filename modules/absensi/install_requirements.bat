@echo off
echo Menginstal library Python yang diperlukan...
echo.

REM Cek apakah Python tersedia
python --version 2>NUL
if %ERRORLEVEL% NEQ 0 (
    echo Python tidak ditemukan. Silakan instal Python terlebih dahulu.
    echo Download Python di: https://www.python.org/downloads/
    pause
    exit /b 1
)

echo Python ditemukan. Melanjutkan instalasi...
echo.

REM Instal library yang diperlukan
echo Menginstal face_recognition...
pip install face_recognition
if %ERRORLEVEL% NEQ 0 (
    echo Gagal menginstal face_recognition.
    pause
    exit /b 1
)

echo.
echo Menginstal mysql-connector-python...
pip install mysql-connector-python
if %ERRORLEVEL% NEQ 0 (
    echo Gagal menginstal mysql-connector-python.
    pause
    exit /b 1
)

echo.
echo Menginstal numpy...
pip install numpy
if %ERRORLEVEL% NEQ 0 (
    echo Gagal menginstal numpy.
    pause
    exit /b 1
)

echo.
echo Semua library berhasil diinstal!
echo.
echo Silakan refresh halaman setup_python.php untuk melihat status instalasi.
pause