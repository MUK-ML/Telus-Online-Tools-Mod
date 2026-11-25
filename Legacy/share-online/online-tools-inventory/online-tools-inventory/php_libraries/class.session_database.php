<?php
/**
* @version $Id$
* @package Global
* @subpackage Authentication
* Shared session storage handler backed by MySQL.
*/
defined( '_RUN' ) or die( 'Restricted access' );

class Session_Database implements SessionHandlerInterface {
	/**
	 * @var mysqli
	 */
	private $db;
	/**
	 * @var string
	 */
	private $table;
	/**
	 * @var int
	 */
	private $ttl;

	/**
	 * @param mysqli $db
	 * @param string $table
	 * @param int $ttl
	 */
	public function __construct($db, $table = 'php_session_store', $ttl = 3600) {
		$this->db = $db;
		$this->table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
		$this->ttl = (int)$ttl;
		if ($this->ttl <= 0) {
			$this->ttl = 3600;
		}
	}

	public function open(string $savePath, string $sessionName): bool {
		return true;
	}

	public function close(): bool {
		return true;
	}

	public function read(string $id): string|false {
		$cutoff = time() - $this->ttl;
		$sql = "
			SELECT session_data
			FROM {$this->table}
			WHERE session_id = ?
				AND last_activity >= ?
			LIMIT 1
		";
		$stmt = $this->db->prepare($sql);
		if (!$stmt) {
			return '';
		}
		$stmt->bind_param('si', $id, $cutoff);
		if (!$stmt->execute()) {
			$stmt->close();
			return '';
		}
		$result = $stmt->get_result();
		$row = $result ? $result->fetch_assoc() : null;
		$stmt->close();

		if (!$row || !isset($row['session_data'])) {
			return '';
		}

		return (string)$row['session_data'];
	}

	public function write(string $id, string $data): bool {
		$now = time();
		$sql = "
			INSERT INTO {$this->table} (session_id, session_data, last_activity)
			VALUES (?, ?, ?)
			ON DUPLICATE KEY UPDATE
				session_data = VALUES(session_data),
				last_activity = VALUES(last_activity),
				updated_at = CURRENT_TIMESTAMP
		";
		$stmt = $this->db->prepare($sql);
		if (!$stmt) {
			return false;
		}
		$stmt->bind_param('ssi', $id, $data, $now);
		$ok = $stmt->execute();
		$stmt->close();

		return (bool)$ok;
	}

	public function destroy(string $id): bool {
		$sql = "DELETE FROM {$this->table} WHERE session_id = ?";
		$stmt = $this->db->prepare($sql);
		if (!$stmt) {
			return false;
		}
		$stmt->bind_param('s', $id);
		$ok = $stmt->execute();
		$stmt->close();

		return (bool)$ok;
	}

	public function gc(int $max_lifetime): int|false {
		$cutoff = time() - (int)$max_lifetime;
		$sql = "DELETE FROM {$this->table} WHERE last_activity < ?";
		$stmt = $this->db->prepare($sql);
		if (!$stmt) {
			return false;
		}
		$stmt->bind_param('i', $cutoff);
		$ok = $stmt->execute();
		$stmt->close();

		return (bool)$ok;
	}
}
?>
