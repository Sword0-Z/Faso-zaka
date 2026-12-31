@echo off
REM =============================================================================
REM FasoZaka — Remise à zéro complète (plateforme vierge)
REM Supprime la base, la recrée à partir du schéma et des triggers, vide les
REM fichiers téléversés et rouvre l'assistant d'installation.
REM ATTENTION : toutes les données (comptes, biens, paiements, journal) sont perdues.
REM Usage : double-cliquer, ou  database\reinitialiser.bat  depuis la racine du projet.
REM =============================================================================
setlocal
set "RACINE=%~dp0.."
set "MYSQL=C:\wamp64\bin\mariadb\mariadb11.4.9\bin\mariadb.exe"
set "PORT=3307"

if not exist "%MYSQL%" (
  echo Client MariaDB introuvable : %MYSQL%
  echo Modifiez la variable MYSQL en haut de ce fichier.
  exit /b 1
)

set /p CONFIRMATION=Toutes les donnees FasoZaka seront effacees. Taper OUI pour continuer :
if /i not "%CONFIRMATION%"=="OUI" (
  echo Annule.
  exit /b 0
)

"%MYSQL%" -h127.0.0.1 -P%PORT% -uroot -e "DROP DATABASE IF EXISTS fasozaka; CREATE DATABASE fasozaka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || exit /b 1
"%MYSQL%" -h127.0.0.1 -P%PORT% -uroot fasozaka < "%RACINE%\database\fasozaka_schema.sql" || exit /b 1
"%MYSQL%" -h127.0.0.1 -P%PORT% -uroot fasozaka --delimiter=$$ < "%RACINE%\database\fasozaka_triggers_cli.sql" || exit /b 1

del /q "%RACINE%\uploads\biens\*.*" "%RACINE%\uploads\equipe\*.*" "%RACINE%\uploads\videos\*.*" 2>nul
del /q "%RACINE%\storage\installation.verrou" "%RACINE%\storage\logs\*.log" 2>nul

echo.
echo Plateforme remise a zero. Ouvrez le site : l'assistant d'installation s'affiche.
endlocal
