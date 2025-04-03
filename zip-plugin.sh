#!/bin/bash

# Arbeitsverzeichnis = Verzeichnis, in dem das Skript liegt
PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_NAME="$(basename "$PLUGIN_DIR")"
ZIP_NAME="${PLUGIN_NAME}.zip"
ZIP_PATH="${PLUGIN_DIR}/${ZIP_NAME}"

# Docker-Container-Name und Zielpfad im Container
DOCKER_CONTAINER_NAME="workpress-wordpress-1" # Ersetze dies mit dem Namen deines Docker-Containers
WP_PLUGIN_PATH="/var/www/html/wp-content/plugins"

# Alte ZIP löschen, falls vorhanden
if [ -f "$ZIP_PATH" ]; then
    echo "🗑️  Lösche existierende ZIP: $ZIP_NAME"
    rm "$ZIP_PATH"
fi

# In Plugin-Verzeichnis wechseln
cd "$PLUGIN_DIR" || exit 1

# Inhalt (nicht den Ordner selbst) zippen
zip -r "$ZIP_NAME" . -x "$ZIP_NAME" -x "zip-plugin.sh"

echo "✅ ZIP erstellt: $ZIP_PATH"

# Überprüfen, ob der Plugin-Ordner im Container existiert
echo "📂 Überprüfe, ob der Plugin-Ordner im Container existiert..."
docker exec "$DOCKER_CONTAINER_NAME" bash -c "[ -d '$WP_PLUGIN_PATH/$PLUGIN_NAME' ] && rm -rf '$WP_PLUGIN_PATH/$PLUGIN_NAME'"
echo "Alter Inhalt wurde gelöscht" 
docker exec "$DOCKER_CONTAINER_NAME" bash -c "[ -d '$WP_PLUGIN_PATH' ] || mkdir -p '$WP_PLUGIN_PATH'"

# ZIP in den Docker-Container kopieren
echo "📦 Verschiebe ZIP in den Docker-Container: $DOCKER_CONTAINER_NAME"
docker cp "$ZIP_PATH" "$DOCKER_CONTAINER_NAME:$WP_PLUGIN_PATH"

# Optional: ZIP im Container entpacken
echo "📂 Entpacke ZIP im Plugins-Ordner des Containers"
docker exec "$DOCKER_CONTAINER_NAME" bash -c "cd $WP_PLUGIN_PATH && unzip -o $ZIP_NAME && rm $ZIP_NAME"

echo "✅ Plugin wurde in den WordPress-Plugins-Ordner verschoben und entpackt."