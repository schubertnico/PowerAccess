# PowerAccess

**htaccess-Verwaltungstool für Apache-Webserver**

PowerAccess ist ein PHP-basiertes Tool zur einfachen Verwaltung von htaccess-Verzeichnisschutz über eine Weboberfläche. Mit PowerAccess können Webmaster ohne technische Kenntnisse Verzeichnisse auf ihrem Webserver mit einem Passwortschutz versehen, Benutzer verwalten und Zugriffsrechte flexibel anpassen.

**Repository:** https://github.com/schubertnico/PowerAccess.git

---

## Funktionen

### Benutzerverwaltung

- **Benutzer anlegen:** Erstelle neue Benutzer mit Benutzername und Passwort. Die Passwörter werden sicher mit `password_hash()` (bcrypt) verschlüsselt und in einer `.htpasswd`-Datei gespeichert.
- **Benutzer löschen:** Entferne nicht mehr benötigte Benutzer aus dem System. Die Änderungen werden sofort wirksam.
- **Passwort-Validierung:** Bei der Erstellung eines neuen Benutzers muss das Passwort zur Bestätigung zweimal eingegeben werden.
- **Benutzername-Validierung:** Benutzernamen dürfen nur Buchstaben (a-z, A-Z), Zahlen (0-9), Unterstriche (_) und Bindestriche (-) enthalten.
- **Duplikat-Prüfung:** Das System verhindert das Anlegen von Benutzern mit bereits existierenden Benutzernamen.

### Verzeichnisschutz

- **Verzeichnisnavigation:** Durchsuche die Verzeichnisstruktur deines Webservers über eine intuitive Oberfläche. Navigiere durch Ordner, um das gewünschte Verzeichnis zu finden.
- **Schutz erstellen:** Wähle ein Verzeichnis aus und bestimme, welche Benutzer Zugriff erhalten sollen. PowerAccess erstellt automatisch eine `.htaccess`-Datei mit den entsprechenden Einstellungen.
- **Schutz bearbeiten:** Ändere nachträglich die Zugriffsrechte für ein geschütztes Verzeichnis. Füge Benutzer hinzu oder entferne sie.
- **Schutz löschen:** Entferne den Passwortschutz von einem Verzeichnis, indem die `.htaccess`-Datei gelöscht wird.
- **Benutzerdefinierter Titel:** Lege einen eigenen Titel für den Login-Dialog fest, der dem Besucher angezeigt wird (z.B. "Geschützter Bereich" oder "Admin-Login").
- **Mehrfachauswahl:** Erlaube mehreren Benutzern gleichzeitig den Zugriff auf ein Verzeichnis.

### Sicherheit

- **XSS-Schutz:** Alle Benutzereingaben werden vor der Ausgabe escaped, um Cross-Site-Scripting-Angriffe zu verhindern.
- **CSRF-Schutz:** Jedes Formular enthält ein CSRF-Token, das bei der Verarbeitung validiert wird. Dies verhindert Cross-Site-Request-Forgery-Angriffe.
- **Path Traversal-Schutz:** Pfade werden mit `realpath()` validiert, um zu verhindern, dass Angreifer auf Verzeichnisse außerhalb des erlaubten Bereichs zugreifen.
- **Sichere Passwort-Speicherung:** Passwörter werden mit dem modernen `password_hash()`-Algorithmus (bcrypt) verschlüsselt, nicht mit dem veralteten `crypt()`.
- **Datei-Locking:** Dateizugriffe verwenden `LOCK_EX`, um Race Conditions bei gleichzeitigen Zugriffen zu vermeiden.

### Benutzeroberfläche

- **Responsive Design:** Die Oberfläche passt sich verschiedenen Bildschirmgrößen an.
- **Übersichtliche Navigation:** Schneller Wechsel zwischen Benutzerverwaltung, Verzeichnisschutz und FAQ.
- **Statusmeldungen:** Erfolgs- und Fehlermeldungen informieren über den Status jeder Aktion.
- **Bestätigungsdialoge:** Kritische Aktionen wie das Löschen von Schutzeinstellungen erfordern eine Bestätigung.
- **Modernes Design:** Dunkles Farbschema mit klarer Struktur und guter Lesbarkeit.

---

## Voraussetzungen

- **PHP 8.4** oder höher
- **Apache Webserver** mit aktiviertem `mod_rewrite` und `mod_auth_basic`
- **Schreibrechte** für das Verzeichnis, in dem PowerAccess liegt (für `.htpasswd`)
- **Schreibrechte** für Verzeichnisse, die geschützt werden sollen (für `.htaccess`)
- **Docker** (optional, für lokale Entwicklung)

---

## Installation

### Option 1: Direkte Installation auf dem Webserver

1. Repository klonen oder ZIP herunterladen:
   ```bash
   git clone https://github.com/schubertnico/PowerAccess.git
   ```

2. Das Verzeichnis `PowerAccess` (oder nur die `paccess.php`) als eigenen Ordner direkt in dein Webverzeichnis hochladen, z. B. nach `htdocs/PowerAccess/`. PowerAccess verwaltet alle Verzeichnisse ab dem Ordner darüber, bei dieser Ablage also die ganze Website samt dem PowerAccess-Ordner selbst. Ein anderes Basisverzeichnis lässt sich über die Umgebungsvariable `PA_BASE_DIR` festlegen.

3. Stelle sicher, dass das Verzeichnis Schreibrechte hat:
   ```bash
   chmod 755 /pfad/zu/PowerAccess
   ```

4. Im Browser aufrufen: `http://deine-domain.de/PowerAccess/paccess.php`

5. **Wichtig:** Schütze das PowerAccess-Verzeichnis selbst mit einem Passwort, um unbefugten Zugriff zu verhindern!

### Option 2: Docker (empfohlen für Entwicklung)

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

4. Container stoppen:
   ```bash
   docker compose down
   ```

---

## Nutzung

### Schritt 1: Benutzer anlegen

1. Öffne PowerAccess im Browser
2. Klicke auf **"User"** in der Navigation
3. Gib einen Benutzernamen ein (nur Buchstaben, Zahlen, _ und -)
4. Gib ein Passwort ein und bestätige es
5. Klicke auf **"User hinzufügen"**

### Schritt 2: Verzeichnis schützen

1. Klicke auf **"Verzeichnisse"** in der Navigation
2. Navigiere zum gewünschten Verzeichnis (klicke auf Ordnernamen)
3. Wähle die Benutzer aus, die Zugriff haben sollen
4. Optional: Passe den Titel des Login-Dialogs an
5. Klicke auf **"Verzeichnisschutz erstellen"**

### Schritt 3: Schutz verwalten

- **Bearbeiten:** Navigiere zum geschützten Verzeichnis und ändere die Benutzerauswahl
- **Löschen:** Klicke auf "Verzeichnisschutz löschen" und bestätige

### Tipps

- Schütze das PowerAccess-Verzeichnis selbst als erstes!
- Ein Verzeichnisschutz gilt auch für alle Unterverzeichnisse
- Zum Ändern eines Passworts: Benutzer löschen und neu anlegen

---

## Docker-Konfiguration

| Einstellung | Wert |
|-------------|------|
| Container-Name | `poweraccess-php84` |
| Port | `8084` |
| PHP-Version | `8.4` |
| Webserver | Apache 2.4 |
| Error-Log | `./logs/php-error.log` |
| Basisverzeichnis | `PA_BASE_DIR=/var/www/html` (das Repository, darin z. B. `testdir/`) |

### Docker-Befehle

```bash
# In das Docker-Verzeichnis wechseln
cd .docker

# Container bauen
docker compose build

# Container starten (im Hintergrund)
docker compose up -d

# Status prüfen
docker compose ps

# Logs anzeigen (live)
docker compose logs -f

# Container stoppen
docker compose down

# Container neu starten
docker compose restart
```

### Prüfen ob es läuft

1. **Container-Status:** `docker compose ps`
   - Status sollte "Up" und "healthy" zeigen
2. **Logs prüfen:** `docker compose logs`
   - Keine PHP-Fehler sichtbar
3. **Browser-Test:** `http://localhost:8084/paccess.php`
   - PowerAccess-Startseite wird angezeigt

---

## Entwicklung

### Composer-Abhängigkeiten installieren

```bash
composer install
```

### PHPStan ausführen (Statische Code-Analyse)

```bash
composer run phpstan
```

PHPStan analysiert den Code auf potenzielle Fehler und Typ-Probleme. Das Projekt ist auf Level 6 konfiguriert.

### Rector ausführen (Automatische Code-Migration)

```bash
# Dry-Run: Zeigt Änderungen an, ohne sie anzuwenden
composer run rector-dry

# Änderungen anwenden
composer run rector
```

Rector modernisiert den Code automatisch für PHP 8.4.

---

## Technische Details

### Dateistruktur

```
PowerAccess/
├── .docker/
│   ├── Dockerfile          # PHP 8.4 Apache Container
│   └── docker-compose.yml  # Docker Compose Konfiguration
├── logs/
│   └── .gitkeep            # PHP Error Logs (im Container)
├── paccess.php             # Hauptanwendung
├── composer.json           # PHP-Abhängigkeiten
├── phpstan.neon            # PHPStan-Konfiguration
├── rector.php              # Rector-Konfiguration
├── LICENSE                 # MIT-Lizenz
├── README.md               # Diese Dokumentation
└── readme.html             # HTML-Dokumentation
```

### Generierte Dateien

Diese Dateien werden von PowerAccess zur Laufzeit erstellt:

- `.htpasswd` - Enthält die verschlüsselten Benutzer-Passwörter
- `.htaccess` - Wird in geschützten Verzeichnissen erstellt. PowerAccess schreibt dort nur einen eigenen Abschnitt zwischen `# BEGIN PowerAccess` und `# END PowerAccess`; vorhandene Regeln (etwa Rewrite-Regeln) bleiben erhalten. Dateien aus Version 2.0.0 und älter werden erkannt und beim nächsten Speichern umgestellt.

### Sicherheitsfunktionen im Code

| Funktion | Beschreibung |
|----------|--------------|
| `e()` | Escaped HTML-Ausgaben (XSS-Schutz) |
| `validateCsrfToken()` | Validiert CSRF-Tokens |
| `getBaseDir()` | Ermittelt das Basisverzeichnis (Ordner über PowerAccess oder `PA_BASE_DIR`) |
| `validatePath()` | Prüft Pfade auf Path Traversal; nur das Basisverzeichnis und darunter |
| `getPasswordFilePath()` | Gibt den Pfad zur .htpasswd zurück |
| `getRelativePath()` | Pfad relativ zum Basisverzeichnis für Adressen und Anzeige |
| `readProtection()`, `writeProtection()`, `removeProtection()` | Lesen, Schreiben und Entfernen nur des PowerAccess-Abschnitts einer .htaccess |

---

## Version 2.0.1

Fehlerbehebung für die Verzeichnisverwaltung von 2.0.0.

- **Unterordner wieder erreichbar:** Die Verweise auf Unterverzeichnisse lauteten `../ordner` und wurden von der eigenen Pfadprüfung abgelehnt; jeder Klick endete mit „Ungültiges Verzeichnis“.
- **Schutz landet im richtigen Ordner:** Bei einem abgelehnten Pfad schrieb 2.0.0 die `.htaccess` stillschweigend in den PowerAccess-Ordner (und „Verzeichnisschutz löschen“ entfernte dort den Schutz). Jetzt wird bei einem ungültigen Pfad nichts geschrieben oder gelöscht.
- **Basisverzeichnis wie in 1.x:** Verwaltet wird wieder der Ordner über PowerAccess, also bei der empfohlenen Ablage die ganze Website. Einstellbar über `PA_BASE_DIR`.
- **Vorhandene .htaccess bleibt erhalten:** PowerAccess ändert und löscht nur noch seinen eigenen, markierten Abschnitt.
- **Pfadprüfung verschärft:** Ein Nachbarordner wie `/var/www/html2` gilt nicht mehr als Teil von `/var/www/html`.
- **Übersicht:** Unterordner alphabetisch, versteckte Ordner ausgeblendet, geschützte Ordner markiert.
- **Robustere Formulare:** Nur vorhandene Benutzer werden übernommen, manipulierte Eingaben führen zu einer Meldung statt zu einem Fehler 500.

---

## Änderungen / Migration auf PHP 8.4

Diese Version wurde vollständig auf PHP 8.4 migriert. Folgende Änderungen wurden vorgenommen:

### Sicherheitsfixes

- **XSS-Schutz:** Alle Ausgaben werden mit `htmlspecialchars()` escaped
- **Path Traversal-Schutz:** Pfade werden mit `realpath()` validiert
- **CSRF-Protection:** Alle Formulare enthalten ein CSRF-Token
- **Sichere Passwörter:** `password_hash()` statt unsicherem `crypt()`
- **Input-Validierung:** Benutzernamen werden auf erlaubte Zeichen geprüft
- **Sichere Dateizugriffe:** `file_put_contents()` mit `LOCK_EX`

### PHP 8.4 Kompatibilität

- `declare(strict_types=1)` aktiviert
- `split()` durch `explode()` ersetzt
- `ereg()` und `ereg_replace()` durch `preg_match()` und `preg_replace()` ersetzt
- `strpos() === 0` durch `str_starts_with()` ersetzt
- Kurze PHP-Tags `<?` durch `<?php` ersetzt
- Alle Array-Keys sind jetzt quotiert
- Null-Coalescing-Operator `??` für Default-Werte
- Moderne HTML5-Struktur

### Verbesserungen

- Modernes CSS statt veralteter HTML-Attribute
- Bessere Fehlermeldungen mit farblicher Hervorhebung
- Bestätigungsdialog beim Löschen
- Responsive Design-Grundlagen
- Docker-Unterstützung für einfache Entwicklung
- PHPStan und Rector für Code-Qualität

---

## Lizenz

MIT License

Copyright (c) 2001-2005 PowerScripts (Stefan 'BFG' Kraemer)
Copyright (c) 2007-2026 PowerScripts (Nico Schubert)

Siehe [LICENSE](LICENSE) für den vollständigen Lizenztext.

---

## Links

- [PowerScripts Homepage](https://www.powerscripts.org)
- [GitHub Repository](https://github.com/schubertnico/PowerAccess)
