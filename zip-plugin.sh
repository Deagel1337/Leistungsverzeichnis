#!/bin/bash

# Arbeitsverzeichnis = Verzeichnis, in dem das Skript liegt
PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_NAME="$(basename "$PLUGIN_DIR")"
ZIP_NAME="${PLUGIN_NAME}.zip"
ZIP_PATH="${PLUGIN_DIR}/${ZIP_NAME}"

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
