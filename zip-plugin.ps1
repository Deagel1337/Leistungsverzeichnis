# zip-plugin.ps1

# Speicherort: im Ordner "Leistungsverzeichnis"

# Aktuelles Verzeichnis = Plugin-Stamm
$pluginDir = Get-Location
$pluginName = Split-Path $pluginDir -Leaf
$zipName = "$pluginName.zip"
$zipPath = Join-Path $pluginDir $zipName

# Alte ZIP löschen, falls vorhanden
if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}

# Alle Inhalte des Ordners zippen (aber nicht den Ordner selbst)
Compress-Archive -Path "$pluginDir\*" -DestinationPath $zipPath -Force

Write-Host "✅ ZIP-Datei erstellt: $zipPath"