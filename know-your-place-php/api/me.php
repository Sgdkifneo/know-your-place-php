<?php
/* me.php - tells the page who is logged in (or answers 401 if nobody). */
require __DIR__ . '/helpers.php';

json_out(['user' => user_json(current_user())]);
