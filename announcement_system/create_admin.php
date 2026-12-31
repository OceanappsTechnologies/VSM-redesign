<?php
// Run from a terminal: php create_admin.php adminname 'StrongPasswordHere'
require_once __DIR__ . '/config.php';
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Run this script from the command line only.\n"); }
if ($argc !== 3 || strlen($argv[2]) < 8) { fwrite(STDERR, "Usage: php create_admin.php <admin> <password-at-least-10-characters>\n"); exit(1); }
$username = trim($argv[1]);
if ($username === '') { fwrite(STDERR, "Username cannot be empty.\n"); exit(1); }
$stmt = $pdo->prepare('INSERT INTO admins (username,password_hash) VALUES (?,?)');
try { $stmt->execute([$username, password_hash($argv[2], PASSWORD_DEFAULT)]); echo "Admin account created.\n"; }
catch (PDOException $e) { fwrite(STDERR, "Could not create admin. Username may already exist.\n"); exit(1); }
