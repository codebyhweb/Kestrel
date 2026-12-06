@echo off
rem Kestrel SDK — CLI wrapper (Windows).
rem Makes `kestrel run`, `kestrel build`, `kestrel devices` etc. work from any app root.

php "%~dp0bin\kestrel.php" %*
