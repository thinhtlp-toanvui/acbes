@echo off
rem Chay thu website tren Windows bang PHP va MySQL cua XAMPP.
rem Neu XAMPP nam o thu muc khac, sua dong duoi day.
setlocal
set "XAMPP=C:\xampp"
cd /d "%~dp0"

if not exist "%XAMPP%\php\php.exe" goto no_xampp
if not exist "%XAMPP%\mysql\bin\mysqld.exe" goto no_xampp

"%XAMPP%\mysql\bin\mysqladmin.exe" -u root ping >nul 2>&1
if not errorlevel 1 goto mysql_ready
echo Dang bat MySQL...
start "MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
set /a TRIES=0

:wait_mysql
set /a TRIES+=1
if %TRIES% gtr 30 goto no_mysql
ping -n 2 127.0.0.1 >nul
"%XAMPP%\mysql\bin\mysqladmin.exe" -u root ping >nul 2>&1
if errorlevel 1 goto wait_mysql

:mysql_ready
"%XAMPP%\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS acbes CHARACTER SET utf8mb4"
if errorlevel 1 goto no_mysql

echo.
echo Website: http://localhost:8000
echo Quan tri: http://localhost:8000/admin
echo Lan dau, trang cai dat se hien ra. Hay nhap:
echo   Ten co so du lieu: acbes
echo   Ten dang nhap MySQL: root
echo   Mat khau MySQL: de trong
echo.
echo Giu cua so nay mo khi dang xem website. Nhan Ctrl+C de tat.
echo.
start "" http://localhost:8000
"%XAMPP%\php\php.exe" -d extension=gd -d upload_max_filesize=12M -d post_max_size=100M -S localhost:8000 -t public public/router.php
pause
exit /b

:no_xampp
echo Khong tim thay XAMPP trong %XAMPP%.
echo Tai va cai XAMPP (ban PHP 8.2) tai https://www.apachefriends.org roi chay lai tep nay.
pause
exit /b 1

:no_mysql
echo Khong ket noi duoc MySQL bang tai khoan root khong mat khau.
echo Hay mo XAMPP Control Panel, bam Start o dong MySQL, roi chay lai tep nay.
echo Neu root co mat khau, hay tu tao co so du lieu theo huong dan trong README.md.
pause
exit /b 1
