
@echo off
cd /d "C:\Users\katyj\IT14CODE\TriShift-Tricycle-Unit-Rental-System"

"C:\xampp\newPHP\php-8.6.0-nts-Win32-vs18-x64\php.exe" artisan schedule:run >> storage\logs\scheduler.log 2>&1
