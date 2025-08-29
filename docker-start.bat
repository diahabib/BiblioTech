@echo off
chcp 65001 >nul
echo 🚀 Démarrage de BiblioTech avec Docker...

REM Vérifier si Docker est installé
docker --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ Docker n'est pas installé. Veuillez installer Docker Desktop.
    pause
    exit /b 1
)

REM Vérifier si Docker Compose est installé
docker-compose --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ Docker Compose n'est pas installé. Veuillez installer Docker Compose.
    pause
    exit /b 1
)

REM Arrêter les conteneurs existants
echo 🛑 Arrêt des conteneurs existants...
docker-compose down

REM Construire et démarrer les conteneurs
echo 🔨 Construction et démarrage des conteneurs...
docker-compose up --build -d

REM Attendre que MySQL soit prêt
echo ⏳ Attente que MySQL soit prêt...
timeout /t 30 /nobreak >nul

REM Vérifier le statut des conteneurs
echo 📊 Statut des conteneurs :
docker-compose ps

REM Afficher les informations d'accès
echo.
echo 🎉 BiblioTech est maintenant accessible !
echo.
echo 📱 Application principale : http://localhost:8080
echo 🗄️  phpMyAdmin : http://localhost:8081
echo    - Utilisateur : bibliotech_user
echo    - Mot de passe : bibliotech_password
echo.
echo 🔐 Compte administrateur par défaut :
echo    - Email : admin@bibliotech.com
echo    - Mot de passe : admin123
echo.
echo 📁 Base de données :
echo    - Host : localhost:3306
echo    - Base : bibliotech
echo    - Utilisateur : bibliotech_user
echo    - Mot de passe : bibliotech_password
echo.
echo 🛠️  Commandes utiles :
echo    - Voir les logs : docker-compose logs -f
echo    - Arrêter : docker-compose down
echo    - Redémarrer : docker-compose restart
echo    - Reconstruire : docker-compose up --build -d
echo.
echo ✨ Bon développement avec BiblioTech !
pause
