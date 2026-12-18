<?php
// ============================================================
// models/PasswordResetModel.php
// Manages secure password reset tokens with automatic expiry
// ============================================================

class PasswordResetModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Creates and stores a SHA-256 hash of a 64-char crypto token, valid for 1 hour.
     * Returns the raw token to be emailed; the DB only stores its hash.
     * Deletes any previous pending tokens for this email.
     */
    public function createToken(string $email): string {
        $del = $this->db->prepare("DELETE FROM `password_resets_tbl` WHERE `email` = ?");
        $del->execute([$email]);

        $token     = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $now       = date('Y-m-d H:i:s');
        $expires   = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("
            INSERT INTO `password_resets_tbl` (`email`, `token`, `created_at`, `expires_at`)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$email, $tokenHash, $now, $expires]);

        return $token;
    }

    /**
     * Verifies if token exists and is not expired (matches hashed token).
     */
    public function verifyToken(string $token): ?array {
        if (empty($token) || strlen($token) !== 64 || !ctype_xdigit($token)) return null;
        $tokenHash = hash('sha256', $token);
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            SELECT * FROM `password_resets_tbl` 
            WHERE `token` = ? AND `expires_at` > ? 
            LIMIT 1
        ");
        $stmt->execute([$tokenHash, $now]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Removes token once successfully consumed.
     */
    public function deleteToken(string $token): void {
        $tokenHash = hash('sha256', $token);
        $stmt = $this->db->prepare("DELETE FROM `password_resets_tbl` WHERE `token` = ?");
        $stmt->execute([$tokenHash]);
    }

    /**
     * Cleanup expired tokens.
     */
    public function deleteExpired(): void {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("DELETE FROM `password_resets_tbl` WHERE `expires_at` <= ?");
        $stmt->execute([$now]);
    }
}
