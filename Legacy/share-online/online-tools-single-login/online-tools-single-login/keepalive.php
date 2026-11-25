<?php
/**
 * Stateless keepalive endpoint.
 *
 * Intentionally avoids session and database initialization so it does not
 * refresh application session activity.
 */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: text/plain; charset=UTF-8');
header('HTTP/1.1 204 No Content');
exit;
