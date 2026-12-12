<?php

$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '', 2)), '/');
header('Location: ' . $base . '/my/profile', true, 302);
exit;
