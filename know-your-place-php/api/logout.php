<?php
/* logout.php - forgets the session. */
require __DIR__ . '/helpers.php';
require_method('POST');

$_SESSION = [];          // empty the saved data
session_destroy();       // delete the session itself

json_out(['ok' => true]);
