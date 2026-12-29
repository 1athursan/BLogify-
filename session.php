<?php
// Starts the session. Included by db.php, so that every page shares the same
// session storage and cookie settings.

// Keeps sessions in the database, for hosts that don't keep files.
class DatabaseSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {

    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Only a hash is stored, so a leaked table can't be used to log in.
    private function key($id) {
        return hash('sha256', $id);
    }

    public function open($path, $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    private function find($id) {
        $key = $this->key($id);
        $lifetime = (int)ini_get('session.gc_maxlifetime');

        $stmt = $this->conn->prepare("
            SELECT data FROM sessions
            WHERE id = ? AND updated_at > NOW() - INTERVAL ? SECOND
        ");
        $stmt->bind_param("si", $key, $lifetime);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ? $row['data'] : null;
    }

    public function read($id): string|false {
        return $this->find($id) ?? "";
    }

    public function validateId($id): bool {
        return $this->find($id) !== null;
    }

    public function write($id, $data): bool {
        // Visitors who never log in or open a form don't need a row
        if ($data === "") {
            return $this->destroy($id);
        }

        $key = $this->key($id);
        $stmt = $this->conn->prepare("
            INSERT INTO sessions (id, data, updated_at) VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = NOW()
        ");
        $stmt->bind_param("ss", $key, $data);
        $stmt->execute();
        $stmt->close();

        return true;
    }

    public function updateTimestamp($id, $data): bool {
        return $this->write($id, $data);
    }

    public function destroy($id): bool {
        $key = $this->key($id);
        $stmt = $this->conn->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $stmt->close();

        return true;
    }

    public function gc($max_lifetime): int|false {
        $stmt = $this->conn->prepare("DELETE FROM sessions WHERE updated_at < NOW() - INTERVAL ? SECOND");
        $stmt->bind_param("i", $max_lifetime);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();

        return $deleted;
    }
}

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    if (on_vercel()) {
        session_set_save_handler(new DatabaseSessions($conn), true);
    }

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => on_vercel() || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);

    session_start();
}
