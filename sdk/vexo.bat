@echo off
rem Vexo SDK — CLI wrapper (Windows).
rem Makes `vexo run`, `vexo build`, `vexo devices` etc. work from any app root.

php "%~dp0bin\vexo.php" %*
