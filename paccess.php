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

$version = "2.0.1";

/**
 * Markierungen des Abschnitts, den PowerAccess in einer .htaccess verwaltet.
 * Alles außerhalb davon (etwa Rewrite-Regeln) bleibt unangetastet.
 */
const PA_BLOCK_START = '# BEGIN PowerAccess';
const PA_BLOCK_END = '# END PowerAccess';

// Session starten für CSRF-Schutz
session_start();

// CSRF-Token generieren wenn nicht vorhanden
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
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
    return is_string($token) && is_string($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Basisverzeichnis: Von hier an abwärts lassen sich Verzeichnisse schützen.
 *
 * Vorgabe ist das Verzeichnis über PowerAccess. Bei der empfohlenen Ablage
 * (z. B. htdocs/poweraccess/paccess.php) ist das das Webverzeichnis, und
 * das PowerAccess-Verzeichnis selbst erscheint darin als Unterordner. Ein
 * anderes Verzeichnis lässt sich über die Umgebungsvariable PA_BASE_DIR
 * festlegen, so im Docker-Container.
 */
function getBaseDir(): ?string
{
    $configured = getenv('PA_BASE_DIR');
    $base = is_string($configured) && $configured !== '' ? $configured : dirname(__DIR__);
    $real = realpath($base);

    return $real !== false && is_dir($real) ? $real : null;
}

/**
 * Liegt $path im Basisverzeichnis oder ist es selbst?
 */
function isInsideBase(string $path, string $realBase): bool
{
    return $path === $realBase || str_starts_with($path, rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
}

/**
 * Sicheren Pfad validieren (Path Traversal Schutz)
 *
 * $requestedDir ist relativ zum Basisverzeichnis, z. B. "" oder
 * "downloads/presse". Ergebnis ist der echte Pfad oder null, wenn er nicht
 * existiert, kein Verzeichnis ist oder außerhalb der Basis liegt.
 */
function validatePath(string $requestedDir, string $realBase): ?string
{
    if ($requestedDir === '') {
        return $realBase;
    }
    if (str_contains($requestedDir, "\0")) {
        return null;
    }

    $fullPath = realpath($realBase . DIRECTORY_SEPARATOR . $requestedDir);

    if ($fullPath === false || !is_dir($fullPath) || !isInsideBase($fullPath, $realBase)) {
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
 * Pfad relativ zum Basisverzeichnis, mit "/" getrennt: "" für die Basis,
 * "downloads/presse" für einen Unterordner. So steht er auch in den Adressen.
 */
function getRelativePath(string $fullPath, string $realBase): string
{
    if ($fullPath === $realBase || !isInsideBase($fullPath, $realBase)) {
        return '';
    }
    $relative = substr($fullPath, strlen(rtrim($realBase, DIRECTORY_SEPARATOR)) + 1);

    return str_replace(DIRECTORY_SEPARATOR, '/', $relative);
}

/**
 * Pfad zur Anzeige: "/" für die Basis, "/downloads/presse" darunter.
 */
function getDisplayPath(string $fullPath, string $realBase): string
{
    return '/' . getRelativePath($fullPath, $realBase);
}

/**
 * Benutzernamen aus der .htpasswd.
 *
 * @return list<string>
 */
function getUsers(): array
{
    $htpasswdFile = getPasswordFilePath();
    if (!file_exists($htpasswdFile)) {
        return [];
    }
    $users = [];
    foreach (file($htpasswdFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $name = explode(':', $line, 2)[0];
        if ($name !== '' && $name !== '0') {
            $users[] = $name;
        }
    }

    return $users;
}

/**
 * Zerlegt den Inhalt einer .htaccess in den Abschnitt von PowerAccess und
 * den Rest.
 *
 * Dateien aus PowerAccess bis 2.0.0 kennen noch keine Markierungen. Ihre
 * vier Zeilen (AuthType, AuthName, AuthUserFile, require user) werden als
 * Abschnitt erkannt, wenn AuthUserFile und require user vorkommen.
 *
 * @return array{block: ?string, rest: string}
 */
function splitHtaccess(string $content): array
{
    $content = str_replace("\r\n", "\n", $content);
    $pattern = '/^' . preg_quote(PA_BLOCK_START, '/') . '\n.*?^' . preg_quote(PA_BLOCK_END, '/') . '\n?/ms';
    if (preg_match($pattern, $content, $match) === 1) {
        return ['block' => $match[0], 'rest' => str_replace($match[0], '', $content)];
    }

    $legacy = '/^[ \t]*(AuthType|AuthName|AuthUserFile|require[ \t]+user)\b.*\n?/mi';
    if (preg_match('/^[ \t]*AuthUserFile\b/mi', $content) === 1 && preg_match('/^[ \t]*require[ \t]+user\b/mi', $content) === 1) {
        preg_match_all($legacy, $content, $lines);
        return ['block' => implode('', $lines[0]), 'rest' => (string) preg_replace($legacy, '', $content)];
    }

    return ['block' => null, 'rest' => $content];
}

/**
 * Der Schutz eines Verzeichnisses: Titel und Benutzer, oder null, wenn
 * PowerAccess dort keinen Schutz eingerichtet hat.
 *
 * @return array{title: string, users: list<string>, other: bool}|null
 */
function readProtection(string $htaccessPath): ?array
{
    if (!is_file($htaccessPath)) {
        return null;
    }
    $parts = splitHtaccess((string) file_get_contents($htaccessPath));
    if ($parts['block'] === null) {
        return null;
    }
    $title = '';
    $users = [];
    if (preg_match('/^[ \t]*AuthName[ \t]+"([^"]*)"/mi', $parts['block'], $match) === 1) {
        $title = $match[1];
    }
    if (preg_match('/^[ \t]*require[ \t]+user[ \t]+(.+)$/mi', $parts['block'], $match) === 1) {
        $users = array_values(array_filter(preg_split('/\s+/', trim($match[1])) ?: [], static fn (string $u): bool => $u !== ''));
    }

    return ['title' => $title, 'users' => $users, 'other' => trim($parts['rest']) !== ''];
}

/**
 * Schreibt den Abschnitt von PowerAccess in die .htaccess und lässt den Rest
 * der Datei stehen.
 *
 * @param list<string> $users
 */
function writeProtection(string $htaccessPath, string $title, array $users): bool
{
    $existing = is_file($htaccessPath) ? (string) file_get_contents($htaccessPath) : '';
    $rest = rtrim(splitHtaccess($existing)['rest']);

    $block = PA_BLOCK_START . "\n"
        . "AuthType Basic\n"
        . 'AuthName "' . $title . "\"\n"
        . 'AuthUserFile "' . getPasswordFilePath() . "\"\n"
        . 'require user ' . implode(' ', $users) . "\n"
        . PA_BLOCK_END . "\n";

    // Der Schutz steht vorn, eigene Regeln folgen wie bisher.
    $content = $block . ($rest !== '' ? "\n" . $rest . "\n" : '');

    return file_put_contents($htaccessPath, $content, LOCK_EX) !== false;
}

/**
 * Entfernt nur den Abschnitt von PowerAccess. Bleibt nichts übrig, wird die
 * Datei gelöscht.
 */
function removeProtection(string $htaccessPath): bool
{
    if (!is_file($htaccessPath)) {
        return true;
    }
    $rest = trim(splitHtaccess((string) file_get_contents($htaccessPath))['rest']);
    if ($rest === '') {
        return unlink($htaccessPath);
    }

    return file_put_contents($htaccessPath, $rest . "\n", LOCK_EX) !== false;
}

$baseDir = getBaseDir();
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

.protected {
    color: #66FF66;
    font-size: 0.85em;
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
                $newUser = is_string($_POST['user'] ?? null) ? trim($_POST['user']) : '';
                $password1 = is_string($_POST['password1'] ?? null) ? $_POST['password1'] : '';
                $password2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';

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
                $delUser = is_string($_POST['deluser'] ?? null) ? $_POST['deluser'] : '';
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

        if ($baseDir === null) {
            echo '<div class="error">' . e('Das Basisverzeichnis lässt sich nicht lesen. Bitte PA_BASE_DIR bzw. die Ablage von PowerAccess prüfen.') . '</div>';
            break;
        }

        $requestedDir = $_GET['dir'] ?? '';
        $dir = validatePath(is_string($requestedDir) ? trim($requestedDir, '/') : '', $baseDir);
        $dirValid = $dir !== null;

        // Ungültiger Pfad: nur anzeigen, nie schreiben. Bis 2.0.0 fiel das
        // Script hier auf das Basisverzeichnis zurück und legte den Schutz
        // (oder das Löschen) dort an.
        if (!$dirValid) {
            $dir = $baseDir;
            $message = 'Ungültiges Verzeichnis. Zeige Basisverzeichnis.';
            $messageType = 'error';
        }

        $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        $availableUsers = getUsers();

        // Verzeichnisschutz erstellen/bearbeiten
        if ($dirValid && $_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['safedir']) || isset($_POST['editdir']))) {
            if (!validateCsrfToken()) {
                $message = 'Sicherheitsfehler: Ungültiges Token. Bitte Seite neu laden.';
                $messageType = 'error';
            } else {
                $selectedUsers = $_POST['user'] ?? [];
                $title = $_POST['title'] ?? '';
                // Anführungszeichen, Backslash und Zeilenumbrüche würden die
                // AuthName-Zeile aufbrechen.
                $title = is_string($title) ? trim((string) preg_replace('/["\\\\\r\n]/', '', $title)) : '';
                if ($title === '') {
                    $title = 'Geschützt von www.powerscripts.org';
                }
                $title = mb_substr($title, 0, 50);

                // Nur vorhandene Benutzer übernehmen
                $validUsers = [];
                foreach (is_array($selectedUsers) ? $selectedUsers : [] as $user) {
                    if (is_string($user) && in_array($user, $availableUsers, true) && !in_array($user, $validUsers, true)) {
                        $validUsers[] = $user;
                    }
                }

                if ($validUsers === []) {
                    $message = 'Bitte mindestens einen Benutzer auswählen.';
                    $messageType = 'error';
                } elseif (!writeProtection($htaccessPath, $title, $validUsers)) {
                    $message = 'Fehler: .htaccess konnte nicht geschrieben werden.';
                    $messageType = 'error';
                } else {
                    $message = 'Verzeichnisschutz für ' . getDisplayPath($dir, $baseDir) . ' erfolgreich erstellt/aktualisiert.';
                    $messageType = 'success';
                }
            }
        }

        // Verzeichnisschutz löschen
        if ($dirValid && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['releasedir'])) {
            if (!validateCsrfToken()) {
                $message = 'Sicherheitsfehler: Ungültiges Token. Bitte Seite neu laden.';
                $messageType = 'error';
            } elseif (readProtection($htaccessPath) === null) {
                $message = 'Für dieses Verzeichnis ist kein Schutz eingerichtet.';
                $messageType = 'error';
            } elseif (removeProtection($htaccessPath)) {
                $message = 'Verzeichnisschutz für ' . getDisplayPath($dir, $baseDir) . ' erfolgreich gelöscht.';
                $messageType = 'success';
            } else {
                $message = 'Fehler: .htaccess konnte nicht geändert werden.';
                $messageType = 'error';
            }
        }

        // Nachricht anzeigen
        if ($message !== '') {
            echo '<div class="' . e($messageType) . '">' . e($message) . '</div>';
        }

        // Verzeichnis-Navigation anzeigen
        echo '<h3>Verzeichnisse</h3>';
        echo '<p>Aktuell: <strong>' . e(getDisplayPath($dir, $baseDir)) . '</strong></p>';

        if ($dir !== $baseDir) {
            $parentRelative = getRelativePath(dirname($dir), $baseDir);
            echo '<a href="./paccess.php?page=dirs&amp;dir=' . e(rawurlencode($parentRelative)) . '">.. (eine Ebene höher)</a><br>';
        }

        // Unterverzeichnisse alphabetisch; versteckte (.git usw.) bleiben außen vor
        $subDirs = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry !== '' && $entry[0] !== '.' && is_dir($dir . DIRECTORY_SEPARATOR . $entry)) {
                $subDirs[] = $entry;
            }
        }
        natcasesort($subDirs);
        foreach ($subDirs as $entry) {
            $fullEntryPath = $dir . DIRECTORY_SEPARATOR . $entry;
            $relativePath = getRelativePath($fullEntryPath, $baseDir);
            $protected = readProtection($fullEntryPath . DIRECTORY_SEPARATOR . '.htaccess') !== null;
            echo '<a href="./paccess.php?page=dirs&amp;dir=' . e(rawurlencode($relativePath)) . '">' . e($entry) . '</a>'
                . ($protected ? ' <span class="protected">geschützt</span>' : '') . '<br>';
        }
        if ($subDirs === []) {
            echo '<p>Keine Unterverzeichnisse.</p>';
        }

        // Prüfen ob User existieren
        if ($availableUsers === []) {
            echo '<p class="error">Es sind noch keine User angelegt! Bitte zuerst unter "User" Benutzer anlegen.</p>';
            break;
        }

        $protection = readProtection($htaccessPath);
        $formAction = 'paccess.php?page=dirs&dir=' . rawurlencode(getRelativePath($dir, $baseDir));

        if ($protection === null):
            // Verzeichnisschutz erstellen
            ?>
            <h3>Verzeichnisschutz erstellen für <?php echo e(getDisplayPath($dir, $baseDir)); ?></h3>
            <?php if (is_file($htaccessPath)): ?>
            <p>Die vorhandene .htaccess bleibt erhalten, PowerAccess ergänzt nur seinen eigenen Abschnitt.</p>
            <?php endif; ?>
            <form action="<?php echo e($formAction); ?>" method="post">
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
            ?>
            <h3>Verzeichnisschutz bearbeiten für <?php echo e(getDisplayPath($dir, $baseDir)); ?></h3>
            <?php if ($protection['other']): ?>
            <p>Die .htaccess enthält weitere Regeln. PowerAccess ändert und löscht nur seinen eigenen Abschnitt.</p>
            <?php endif; ?>
            <form action="<?php echo e($formAction); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="editdir" value="1">
                <table class="form">
                    <tr>
                        <td colspan="2">
                            <label for="title">Titel:</label><br>
                            <input type="text" name="title" id="title" size="30" maxlength="50" value="<?php echo e($protection['title']); ?>">
                        </td>
                    </tr>
                    <tr><td colspan="2"><strong>Benutzer auswählen:</strong></td></tr>
                    <?php foreach ($availableUsers as $user): ?>
                    <tr>
                        <td><input type="checkbox" name="user[]" value="<?php echo e($user); ?>" id="e_<?php echo e($user); ?>"<?php echo in_array($user, $protection['users'], true) ? ' checked' : ''; ?>></td>
                        <td><label for="e_<?php echo e($user); ?>"><?php echo e($user); ?></label></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr><td colspan="2"><input type="submit" value="Verzeichnisschutz aktualisieren"></td></tr>
                </table>
            </form>

            <h3>Verzeichnisschutz löschen</h3>
            <form action="<?php echo e($formAction); ?>" method="post">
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
                <strong>Welche Verzeichnisse kann ich schützen?</strong><br>
                Alle Verzeichnisse in dem Ordner, in dem das PowerAccess-Verzeichnis liegt, und darunter, also bei der
                empfohlenen Ablage die ganze Website samt PowerAccess selbst. Eine vorhandene .htaccess bleibt erhalten:
                PowerAccess schreibt nur einen eigenen, markierten Abschnitt und entfernt beim Löschen auch nur diesen.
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
