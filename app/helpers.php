<?php
// fonctions communes a tout le code (Mendrika + Mandresy). e() accepte aussi les nombres
// (les vues de Mandresy affichent des codes, des totaux...)
function e(mixed $texte): string {
    return htmlspecialchars((string) ($texte ?? ''), ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_lire(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valide(?string $recu): bool {
    $attendu = $_SESSION['csrf'] ?? '';
    $ok = $attendu !== '' && is_string($recu) && hash_equals($attendu, $recu);
    if ($ok) {
        unset($_SESSION['csrf']);
    }
    return $ok;
}

function ancien(array $donnees, string $champ, string $defaut = ''): string {
    return e((string) ($donnees[$champ] ?? $defaut));
}