# Anticipater KI Wartung für Shopware

Shopware 6 Plugin, das einen Wartungs-Sync für den Anticipater Workspace erstellt:

- anonymisiertes Datenbank-Backup als JSONL
- Projektdateien als ZIP ohne `media`, `public/media`, `files/media`, `var/cache`, `var/log`, `.git`, `.env`, `vendor` und `node_modules`
- Upload an den Anticipater Workspace per signiertem Bearer Token
- Manifest mit Startkommando für den lokalen Testserver

## Installation

```bash
mkdir -p custom/plugins
cp -R integrations/shopware/AnticipaterAiMaintenance custom/plugins/AnticipaterAiMaintenance
bin/console plugin:refresh
bin/console plugin:install --activate AnticipaterAiMaintenance
```

## Sync starten

```bash
ANTICIPATER_AI_ENDPOINT="https://anticipater.com/api/shopware-workspace/sync" \
ANTICIPATER_AI_TOKEN="workspace-token" \
bin/console anticipater:workspace:sync
```

Der Workspace erhält nur anonymisierte Datenbankwerte und Projektdateien ohne Media. Danach startet die KI eine isolierte Shopware Testumgebung und arbeitet gegen diesen Stand.
