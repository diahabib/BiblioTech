#!/bin/bash

# Script de démarrage pour BiblioTech avec Docker
echo "🚀 Démarrage de BiblioTech avec Docker..."

# Vérifier si Docker est installé
if ! command -v docker &> /dev/null; then
    echo "❌ Docker n'est pas installé. Veuillez installer Docker Desktop ou Docker Engine."
    exit 1
fi

# Vérifier si Docker Compose est installé
if ! command -v docker compose &> /dev/null; then
    echo "❌ Docker Compose n'est pas installé. Veuillez installer Docker Compose."
    exit 1
fi

# Arrêter les conteneurs existants
echo "🛑 Arrêt des conteneurs existants..."
docker compose down

# Supprimer les volumes existants (optionnel - décommentez si vous voulez repartir de zéro)
# echo "🗑️  Suppression des volumes existants..."
# docker compose down -v

# Construire et démarrer les conteneurs
echo "🔨 Construction et démarrage des conteneurs..."
docker compose up --build -d

# Attendre que MySQL soit prêt
echo "⏳ Attente que MySQL soit prêt..."
sleep 30

# Vérifier le statut des conteneurs
echo "📊 Statut des conteneurs :"
docker compose ps

# Afficher les informations d'accès
echo ""
echo "🎉 BiblioTech est maintenant accessible !"
echo ""
echo "📱 Application principale : http://localhost:8080"
echo "🗄️  phpMyAdmin : http://localhost:8081"
echo "   - Utilisateur : bibliotech_user"
echo "   - Mot de passe : bibliotech_password"
echo ""
echo "🔐 Compte administrateur par défaut :"
echo "   - Email : admin@bibliotech.com"
echo "   - Mot de passe : admin123"
echo ""
echo "📁 Base de données :"
echo "   - Host : localhost:3306"
echo "   - Base : bibliotech"
echo "   - Utilisateur : bibliotech_user"
echo "   - Mot de passe : bibliotech_password"
echo ""
echo "🛠️  Commandes utiles :"
echo "   - Voir les logs : docker compose logs -f"
echo "   - Arrêter : docker compose down"
echo "   - Redémarrer : docker compose restart"
echo "   - Reconstruire : docker compose up --build -d"
echo ""
echo "✨ Bon développement avec BiblioTech !"
