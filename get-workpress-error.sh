#!/bin/bash

DOCKER_CONTAINER_NAME="workpress-wordpress-1" # Name des Docker-Containers
WP_DEBUG_LOG_PATH="/var/www/html/wp-content/debug.log" # Pfad zur debug.log-Datei im Container

# Überprüfen, ob die Datei debug.log existiert
echo "📂 Überprüfe, ob die Datei $WP_DEBUG_LOG_PATH im Container existiert..."
docker exec "$DOCKER_CONTAINER_NAME" bash -c "[ -f '$WP_DEBUG_LOG_PATH' ]"

if [ $? -eq 0 ]; then
    echo "📄 Fehlerprotokoll gefunden. Inhalt der Datei:"
    docker exec "$DOCKER_CONTAINER_NAME" bash -c "cat '$WP_DEBUG_LOG_PATH'"
else
    echo "❌ Fehlerprotokoll nicht gefunden. Stelle sicher, dass WP_DEBUG und WP_DEBUG_LOG in der wp-config.php aktiviert sind."
fi