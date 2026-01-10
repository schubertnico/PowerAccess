# PowerAccess

**htaccess-Verwaltungstool für Apache-Webserver**

PowerAccess ist ein PHP-basiertes Tool zur einfachen Verwaltung von htaccess-Verzeichnisschutz über eine Weboberfläche.

**Repository:** https://github.com/schubertnico/PowerAccess.git

## Funktionen

- Benutzer anlegen und löschen
- Verzeichnisschutz erstellen, bearbeiten und löschen
- Webbasierte Oberfläche
- PHP 8.4 kompatibel

## Voraussetzungen

- PHP 8.4 oder höher
- Apache Webserver mit mod_rewrite
- Docker (optional, für lokale Entwicklung)

## Installation

### Option 1: Direkte Installation

1. Repository klonen:
   ```bash
   git clone https://github.com/schubertnico/PowerAccess.git
   ```

2. `paccess.php` in ein Verzeichnis direkt unter dem Webroot kopieren.

3. Im Browser aufrufen: `http://deine-domain.de/verzeichnis/paccess.php`

### Option 2: Docker

1. Repository klonen:
   ```bash
   git clone https://github.com/schubertnico/PowerAccess.git
   cd PowerAccess
   ```

2. Container bauen und starten:
   ```bash
   cd .docker
   docker compose build
   docker compose up -d
   ```

3. Im Browser aufrufen: `http://localhost:8084/paccess.php`

## Nutzung

1. **User anlegen:** Zuerst unter "User" Benutzer mit Passwort anlegen.
2. **Verzeichnis schützen:** Unter "Verzeichnisse" zum gewünschten Ordner navigieren und Benutzer auswählen.
3. **Schutz entfernen:** Im geschützten Verzeichnis auf "Verzeichnisschutz löschen" klicken.

**Tipp:** Es empfiehlt sich, zuerst das PowerAccess-Verzeichnis selbst zu schützen.

## Docker-Konfiguration

| Einstellung | Wert |
|-------------|------|
| Port | 8084 |
| PHP-Version | 8.4 |
| Error-Log | `./logs/php-error.log` |

### Docker-Befehle

```bash
# Container bauen
cd .docker && docker compose build

# Container starten
docker compose up -d

# Status prüfen
docker compose ps

# Logs anzeigen
docker compose logs -f

# Container stoppen
docker compose down
```

### Prüfen ob es läuft

1. Container-Status: `docker compose ps` (sollte "healthy" zeigen)
2. Logs prüfen: `docker compose logs` (keine PHP-Fehler)
3. Browser: `http://localhost:8084/paccess.php`

## Entwicklung

### Composer installieren

```bash
composer install
```

### PHPStan ausführen

```bash
composer run phpstan
```

### Rector ausführen (Code-Migration)

```bash
# Dry-Run (nur anzeigen)
composer run rector-dry

# Änderungen anwenden
composer run rector
```

## Änderungen / Migration auf PHP 8.4

Diese Version wurde vollständig auf PHP 8.4 migriert. Folgende Änderungen wurden vorgenommen:

### Sicherheitsfixes

- **XSS-Schutz:** Alle Ausgaben werden mit `htmlspecialchars()` escaped
- **Path Traversal-Schutz:** Pfade werden mit `realpath()` validiert
- **CSRF-Protection:** Alle Formulare enthalten ein CSRF-Token
- **Sichere Passwörter:** `password_hash()` statt unsicherem `crypt()`
- **Input-Validierung:** Benutzernamen werden auf erlaubte Zeichen geprüft
- **Sichere Dateizugriffe:** `file_put_contents()` mit `LOCK_EX` statt `fopen()/fputs()`

### PHP 8.4 Kompatibilität

- `declare(strict_types=1)` aktiviert
- `split()` durch `explode()` ersetzt (entfernt seit PHP 7.0)
- `ereg()` und `ereg_replace()` durch `preg_match()` und `preg_replace()` ersetzt
- Kurze PHP-Tags `<?` durch `<?php` ersetzt
- Alle Array-Keys sind jetzt quotiert (`$_GET['key']` statt `$_GET[key]`)
- Null-Coalescing-Operator `??` für Default-Werte
- Moderne HTML5-Struktur

### Neue Funktionen

- `e()` - Helper-Funktion für sicheres Output-Escaping
- `validateCsrfToken()` - CSRF-Token-Validierung
- `validatePath()` - Sichere Pfadvalidierung
- `getPasswordFilePath()` - Zentrale Passwortdatei-Pfadermittlung
- `getRelativePath()` - Relative Pfadanzeige

### Sonstige Verbesserungen

- Modernes CSS statt veralteter HTML-Attribute
- Bessere Fehlermeldungen
- Bestätigung beim Löschen
- Responsive Design-Grundlagen
- Docker-Unterstützung

## Lizenz

MIT License

Copyright (c) 2001-2005 PowerScripts (Stefan 'BFG' Kraemer)
Copyright (c) 2007-2026 PowerScripts (Nico Schubert)

Siehe [LICENSE](LICENSE) für Details.

## Links

- [PowerScripts Homepage](https://www.powerscripts.org)
- [GitHub Repository](https://github.com/schubertnico/PowerAccess)
