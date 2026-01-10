<?php
declare(strict_types=1);
/************************************************************************/
/* PowerAccess - htaccess Admin Tool - www.powerscripts.org             */
/*                                                                      */
/* MIT License                                                          */
/*                                                                      */
/* Copyright (c) 2001-2005 PowerScripts (Stefan 'BFG' Kraemer)          */
/* Copyright (c) 2007-2026 PowerScripts (Nico Schubert)                 */
/*                                                                      */
/* Permission is hereby granted, free of charge, to any person          */
/* obtaining a copy of this software and associated documentation       */
/* files (the "Software"), to deal in the Software without              */
/* restriction, including without limitation the rights to use, copy,   */
/* modify, merge, publish, distribute, sublicense, and/or sell copies   */
/* of the Software, and to permit persons to whom the Software is       */
/* furnished to do so, subject to the following conditions:             */
/*                                                                      */
/* The above copyright notice and this permission notice shall be       */
/* included in all copies or substantial portions of the Software.      */
/*                                                                      */
/* THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND,      */
/* EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF   */
/* MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND                */
/* NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS  */
/* BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN   */
/* ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN    */
/* CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE     */
/* SOFTWARE.                                                            */
/************************************************************************/

$version = "2.0.0";

// Session starten für CSRF-Schutz
session_start();

// CSRF-Token generieren wenn nicht vorhanden
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Escape HTML-Ausgaben (XSS-Schutz)
 */
function e(string $string): string
{
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * CSRF-Token validieren
 */
function validateCsrfToken(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sicheren Pfad validieren (Path Traversal Schutz)
 */
function validatePath(string $requestedDir, string $baseDir): ?string
{
    if ($requestedDir === '' || $requestedDir === '0') {
        return $baseDir;
    }

    $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $requestedDir);

    if ($fullPath === false) {
        return null;
    }

    // Prüfen ob Pfad innerhalb des Basisverzeichnisses liegt
    $realBase = realpath($baseDir);
    if ($realBase === false || !str_starts_with($fullPath, $realBase)) {
        return null;
    }

    return $fullPath;
}

/**
 * Passwort-Datei Pfad ermitteln
 */
function getPasswordFilePath(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . '.htpasswd';
}

/**
 * Relativen Pfad für Anzeige ermitteln
 */
function getRelativePath(string $fullPath, string $baseDir): string
{
    $realBase = realpath($baseDir);
    if ($realBase === false) {
        return $fullPath;
    }
    return str_replace($realBase, '..', $fullPath);
}

// Basisverzeichnis ermitteln
// Für Docker: Aktuelles Verzeichnis verwenden (__DIR__)
// Für klassische Installation: Ein Level höher (dirname(__DIR__))
$baseDir = __DIR__;
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PowerAccess</title>
<meta name="author" content="PowerScripts">
<style>
body, table, tr, td, p {
    font-family: Arial, sans-serif;
    font-size: 14px;
    color: #FFFFFF;
}

body {
    background: #000000;
    margin: 0;
    padding: 20px;
}

a {
    color: #00ACFF;
    text-decoration: none;
}

a:hover {
    color: #00ACFF;
    text-decoration: underline;
}

input, button {
    font-family: Arial, sans-serif;
    font-size: 14px;
    color: #FFFFFF;
    background: #000000;
    border: 1px solid #000080;
    padding: 5px 10px;
}

input[type="submit"], button {
    cursor: pointer;
}

input[type="submit"]:hover, button:hover {
    background: #000040;
}

.container {
    max-width: 600px;
    margin: 0 auto;
}

.header {
    background: #000060;
    padding: 15px;
    text-align: center;
    font-size: 1.5em;
}

.nav {
    background: #000040;
    padding: 10px;
    text-align: center;
}

.content {
    background: #000040;
    padding: 20px;
}

.footer {
    background: #000060;
    padding: 10px;
    text-align: right;
    font-size: 0.9em;
}

.error {
    color: #FF6666;
    padding: 10px;
    background: #330000;
    border: 1px solid #660000;
    margin: 10px 0;
}

.success {
    color: #66FF66;
    padding: 10px;
    background: #003300;
    border: 1px solid #006600;
    margin: 10px 0;
}

table.form {
    width: 100%;
    border-collapse: collapse;
}

table.form td {
    padding: 5px;
}
</style>
</head>
<body>

<div class="container">
    <div class="header">PowerAccess</div>

    <div class="nav">
        [ <a href="./paccess.php?page=user">User</a> |
          <a href="./paccess.php?page=dirs">Verzeichnisse</a> |
          <a href="./paccess.php?page=faq">FAQ</a> ]
    </div>

    <div class="content">
<?php

$page = $_GET['page'] ?? 'default';

switch ($page) {
    // ========================================
    // USER MANAGEMENT
    // ========================================
    case "user":
        $message = '';
        $messageType = '';

        // User hinzufügen
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
            if (!validateCsrfToken()) {
                $message = 'Sicherheitsfehler: Ungültiges Token. Bitte Seite neu laden.';
                $messageType = 'error';
            } else {
                $newUser = trim($_POST['user'] ?? '');
                $password1 = $_POST['password1'] ?? '';
                $password2 = $_POST['password2'] ?? '';

                if ($newUser === '' || $newUser === '0' || empty($password1) || empty($password2)) {
                    $message = 'Bitte alle Felder ausfüllen.';
                    $messageType = 'error';
                } elseif ($password1 !== $password2) {
                    $message = 'Die Passwörter stimmen nicht überein.';
                    $messageType = 'error';
                } elseif (!preg_match('/^[a-zA-Z0-9_-]+$/', $newUser)) {
                    $message = 'Benutzername darf nur Buchstaben, Zahlen, Unterstriche und Bindestriche enthalten.';
                    $messageType = 'error';
                } else {
                    $htpasswdFile = getPasswordFilePath();
                    $hashedPassword = password_hash((string) $password2, PASSWORD_DEFAULT);
                    $newLine = $newUser . ':' . $hashedPassword . "\n";

                    $existingUsers = [];
                    if (file_exists($htpasswdFile)) {
                        $lines = file($htpasswdFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                        foreach ($lines as $line) {
                            $parts = explode(':', $line, 2);
                            if (isset($parts[0]) && ($parts[0] !== '' && $parts[0] !== '0')) {
                                $existingUsers[] = $parts[0];
                            }
                        }
                    }

                    if (in_array($newUser, $existingUsers, true)) {
                        $message = 'Benutzer existiert bereits.';
                        $messageType = 'error';
                    } else {
                        $result = file_put_contents($htpasswdFile, $newLine, FILE_APPEND | LOCK_EX);
                        if ($result === false) {
                            $message = 'Fehler: User-Datei konnte nicht geschrieben werden.';
                            $messageType = 'error';
                        } else {
                            $message = 'Benutzer erfolgreich hinzugefügt.';
                            $messageType = 'success';
                        }
                    }
                }
            }
        }

        // User löschen
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
            if (!validateCsrfToken()) {
                $message = 'Sicherheitsfehler: Ungültiges Token. Bitte Seite neu laden.';
                $messageType = 'error';
            } else {
                $delUser = $_POST['deluser'] ?? '';
                $htpasswdFile = getPasswordFilePath();

                if (empty($delUser)) {
                    $message = 'Kein Benutzer zum Löschen ausgewählt.';
                    $messageType = 'error';
                } elseif (!file_exists($htpasswdFile)) {
                    $message = 'Keine User-Datei vorhanden.';
                    $messageType = 'error';
                } else {
                    $lines = file($htpasswdFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                    $newLines = [];
                    $found = false;

                    foreach ($lines as $line) {
                        $parts = explode(':', $line, 2);
                        if ($parts[0] !== $delUser) {
                            $newLines[] = $line;
                        } else {
                            $found = true;
                        }
                    }

                    if (!$found) {
                        $message = 'Benutzer nicht gefunden.';
                        $messageType = 'error';
                    } else {
                        $result = file_put_contents($htpasswdFile, implode("\n", $newLines) . (count($newLines) > 0 ? "\n" : ''), LOCK_EX);
                        if ($result === false) {
                            $message = 'Fehler: User-Datei konnte nicht geschrieben werden.';
                            $messageType = 'error';
                        } else {
                            $message = 'Benutzer erfolgreich gelöscht.';
                            $messageType = 'success';
                        }
                    }
                }
            }
        }

        // Nachricht anzeigen
        if ($message !== '') {
            echo '<div class="' . e($messageType) . '">' . e($message) . '</div>';
        }

        // User löschen Formular
        $htpasswdFile = getPasswordFilePath();
        ?>
        <h3>User löschen</h3>
        <?php if (file_exists($htpasswdFile)): ?>
            <form action="paccess.php?page=user" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="delete_user" value="1">
                <table class="form">
                <?php
                $lines = file($htpasswdFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $parts = explode(':', $line, 2);
                    if (isset($parts[0]) && ($parts[0] !== '' && $parts[0] !== '0')) {
                        $username = $parts[0];
                        ?>
                        <tr>
                            <td><input type="radio" name="deluser" value="<?php echo e($username); ?>" id="user_<?php echo e($username); ?>"></td>
                            <td><label for="user_<?php echo e($username); ?>"><?php echo e($username); ?></label></td>
                        </tr>
                        <?php
                    }
                }
                ?>
                <tr><td colspan="2"><input type="submit" value="User löschen"></td></tr>
                </table>
            </form>
        <?php else: ?>
            <p>Keine User definiert.</p>
        <?php endif; ?>

        <h3>Neuen User hinzufügen</h3>
        <form action="paccess.php?page=user" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="add_user" value="1">
            <table class="form">
                <tr>
                    <td><label for="user">Username:</label></td>
                    <td><input type="text" name="user" id="user" size="25" maxlength="100" required pattern="[a-zA-Z0-9_-]+"></td>
                </tr>
                <tr>
                    <td><label for="password1">Passwort:</label></td>
                    <td><input type="password" name="password1" id="password1" size="25" maxlength="100" required></td>
                </tr>
                <tr>
                    <td><label for="password2">Passwort bestätigen:</label></td>
                    <td><input type="password" name="password2" id="password2" size="25" maxlength="100" required></td>
                </tr>
                <tr>
                    <td colspan="2"><input type="submit" value="User hinzufügen"></td>
                </tr>
            </table>
        </form>
        <p><strong>Hinweis:</strong> Jeder Username darf nur einmal vorkommen.</p>
        <?php
        break;

    // ========================================
    // DIRECTORY PROTECTION
    // ========================================
    case "dirs":
        $message = '';
        $messageType = '';

        $requestedDir = $_GET['dir'] ?? '';
        $dir = validatePath($requestedDir, $baseDir);

        if ($dir === null) {
            $dir = $baseDir;
            $message = 'Ungültiges Verzeichnis. Zeige Basisverzeichnis.';
            $messageType = 'error';
        }

        // Verzeichnisschutz erstellen/bearbeiten
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['safedir']) || isset($_POST['editdir']))) {
            if (!validateCsrfToken()) {
                $message = 'Sicherheitsfehler: Ungültiges Token. Bitte Seite neu laden.';
                $messageType = 'error';
            } else {
                $selectedUsers = $_POST['user'] ?? [];
                $title = $_POST['title'] ?? 'Geschützt von www.powerscripts.org';
                $title = preg_replace('/["\r\n]/', '', $title); // Gefährliche Zeichen entfernen

                if (empty($selectedUsers)) {
                    $message = 'Bitte mindestens einen Benutzer auswählen.';
                    $messageType = 'error';
                } else {
                    $htpasswdPath = getPasswordFilePath();
                    $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';

                    // Validiere ausgewählte Benutzer
                    $validUsers = [];
                    foreach ($selectedUsers as $user) {
                        if (preg_match('/^[a-zA-Z0-9_-]+$/', (string) $user)) {
                            $validUsers[] = $user;
                        }
                    }

                    $htaccessContent = "AuthType Basic\n";
                    $htaccessContent .= "AuthName \"" . $title . "\"\n";
                    $htaccessContent .= "AuthUserFile " . $htpasswdPath . "\n";
                    $htaccessContent .= "require user " . implode(' ', $validUsers) . "\n";

                    $result = file_put_contents($htaccessPath, $htaccessContent, LOCK_EX);
                    if ($result === false) {
                        $message = 'Fehler: .htaccess konnte nicht erstellt werden.';
                        $messageType = 'error';
                    } else {
                        $message = 'Verzeichnisschutz erfolgreich erstellt/aktualisiert.';
                        $messageType = 'success';
                    }
                }
            }
        }

        // Verzeichnisschutz löschen
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['releasedir'])) {
            if (!validateCsrfToken()) {
                $message = 'Sicherheitsfehler: Ungültiges Token. Bitte Seite neu laden.';
                $messageType = 'error';
            } else {
                $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';
                if (file_exists($htaccessPath)) {
                    if (unlink($htaccessPath)) {
                        $message = 'Verzeichnisschutz erfolgreich gelöscht.';
                        $messageType = 'success';
                    } else {
                        $message = 'Fehler: .htaccess konnte nicht gelöscht werden.';
                        $messageType = 'error';
                    }
                }
            }
        }

        // Nachricht anzeigen
        if ($message !== '') {
            echo '<div class="' . e($messageType) . '">' . e($message) . '</div>';
        }

        // Verzeichnis-Navigation anzeigen
        echo '<h3>Verzeichnisse</h3>';
        echo '<p>Aktuell: <strong>' . e(getRelativePath($dir, $baseDir)) . '</strong></p>';

        $handle = opendir($dir);
        if ($handle) {
            while (($entry = readdir($handle)) !== false) {
                if ($entry === '.') {
                    continue;
                }

                $fullEntryPath = $dir . DIRECTORY_SEPARATOR . $entry;

                if ($entry === '..') {
                    $parentDir = dirname($dir);
                    if (str_starts_with($parentDir, realpath($baseDir))) {
                        $relativePath = getRelativePath($parentDir, $baseDir);
                        echo '<a href="./paccess.php?page=dirs&amp;dir=' . e(urlencode($relativePath)) . '">..</a><br>';
                    }
                } elseif (is_dir($fullEntryPath)) {
                    $relativePath = getRelativePath($fullEntryPath, $baseDir);
                    echo '<a href="./paccess.php?page=dirs&amp;dir=' . e(urlencode($relativePath)) . '">' . e($entry) . '</a><br>';
                }
            }
            closedir($handle);
        }

        // Prüfen ob User existieren
        $htpasswdFile = getPasswordFilePath();
        if (!file_exists($htpasswdFile)) {
            echo '<p class="error">Es sind noch keine User angelegt! Bitte zuerst unter "User" Benutzer anlegen.</p>';
            break;
        }

        // User laden
        $availableUsers = [];
        $lines = file($htpasswdFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $parts = explode(':', $line, 2);
            if (isset($parts[0]) && ($parts[0] !== '' && $parts[0] !== '0')) {
                $availableUsers[] = $parts[0];
            }
        }

        $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        $dirRelative = getRelativePath($dir, $baseDir);

        if (!file_exists($htaccessPath)):
            // Verzeichnisschutz erstellen
            ?>
            <h3>Verzeichnisschutz erstellen</h3>
            <form action="paccess.php?page=dirs&amp;dir=<?php echo e(urlencode($dirRelative)); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="safedir" value="1">
                <table class="form">
                    <tr>
                        <td colspan="2">
                            <label for="title">Titel:</label><br>
                            <input type="text" name="title" id="title" size="30" maxlength="50" value="Geschützt von www.powerscripts.org">
                        </td>
                    </tr>
                    <tr><td colspan="2"><strong>Benutzer auswählen:</strong></td></tr>
                    <?php foreach ($availableUsers as $user): ?>
                    <tr>
                        <td><input type="checkbox" name="user[]" value="<?php echo e($user); ?>" id="u_<?php echo e($user); ?>"></td>
                        <td><label for="u_<?php echo e($user); ?>"><?php echo e($user); ?></label></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr><td colspan="2"><input type="submit" value="Verzeichnisschutz erstellen"></td></tr>
                </table>
            </form>
            <?php
        else:
            // Bestehenden Schutz bearbeiten
            $currentUsers = [];
            $authName = '';
            $htaccessContent = file_get_contents($htaccessPath);

            if (preg_match('/require user (.+)$/m', $htaccessContent, $matches)) {
                $currentUsers = preg_split('/\s+/', trim($matches[1]));
            }
            if (preg_match('/AuthName "([^"]+)"/', $htaccessContent, $matches)) {
                $authName = $matches[1];
            }
            ?>
            <h3>Verzeichnisschutz bearbeiten</h3>
            <form action="paccess.php?page=dirs&amp;dir=<?php echo e(urlencode($dirRelative)); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="editdir" value="1">
                <table class="form">
                    <tr>
                        <td colspan="2">
                            <label for="title">Titel:</label><br>
                            <input type="text" name="title" id="title" size="30" maxlength="50" value="<?php echo e($authName); ?>">
                        </td>
                    </tr>
                    <tr><td colspan="2"><strong>Benutzer auswählen:</strong></td></tr>
                    <?php foreach ($availableUsers as $user): ?>
                    <tr>
                        <td><input type="checkbox" name="user[]" value="<?php echo e($user); ?>" id="e_<?php echo e($user); ?>"
                            <?php if (in_array($user, $currentUsers, true)) {
                echo 'checked';
            } ?>></td>
                        <td><label for="e_<?php echo e($user); ?>"><?php echo e($user); ?></label></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr><td colspan="2"><input type="submit" value="Verzeichnisschutz aktualisieren"></td></tr>
                </table>
            </form>

            <h3>Verzeichnisschutz löschen</h3>
            <form action="paccess.php?page=dirs&amp;dir=<?php echo e(urlencode($dirRelative)); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="releasedir" value="1">
                <input type="submit" value="Verzeichnisschutz löschen" onclick="return confirm('Wirklich löschen?');">
            </form>
            <?php
        endif;
        break;

    // ========================================
    // FAQ
    // ========================================
    case "faq":
        ?>
        <h3>FAQ - Häufig gestellte Fragen</h3>
        <ul>
            <li>
                <strong>Was ist PowerAccess?</strong><br>
                PowerAccess ist ein PHP-basiertes Tool, mit dem man online htaccess-Verzeichnisschutz erstellen, bearbeiten und löschen kann.
            </li>
            <li>
                <strong>Wie verwende ich PowerAccess?</strong><br>
                Kopiere die "paccess.php" in ein Verzeichnis direkt unter deinem Hauptverzeichnis auf dem Server.
                Wenn du in "/htdocs" deine Webdateien ablegst, erstelle dort einen Ordner und kopiere die Datei hinein.
                Rufe dann "paccess.php" im Browser auf. Es empfiehlt sich, zuerst einen Verzeichnisschutz über das PowerAccess-Verzeichnis zu legen.
            </li>
            <li>
                <strong>Kann ich das Passwort später noch ändern?</strong><br>
                Nein, es ist nicht möglich das Passwort eines Benutzers nachträglich zu ändern.
                Du kannst den Benutzer löschen und mit neuem Passwort neu hinzufügen.
            </li>
            <li>
                <strong>Welche PHP-Version wird benötigt?</strong><br>
                PowerAccess 2.0 erfordert PHP 8.4 oder höher.
            </li>
        </ul>
        <?php
        break;

    // ========================================
    // DEFAULT / HOME
    // ========================================
    default:
        ?>
        <h3>Willkommen bei PowerAccess</h3>
        <ul>
            <li>Installierte Version: <?php echo e($version); ?></li>
            <li><a href="https://www.powerscripts.org">PowerScripts Homepage</a></li>
            <li><a href="https://github.com/schubertnico/PowerAccess">GitHub Repository</a></li>
        </ul>
        <p>
            PowerAccess ermöglicht die einfache Verwaltung von htaccess-Verzeichnisschutz über eine Weboberfläche.
        </p>
        <?php
        break;
}

?>
    </div>

    <div class="footer">
        PowerAccess &copy; 2001-2026 <a href="https://www.powerscripts.org">PowerScripts</a> |
        <a href="https://github.com/schubertnico/PowerAccess">GitHub</a>
    </div>
</div>

</body>
</html>
