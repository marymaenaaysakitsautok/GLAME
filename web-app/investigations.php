<?php
require_once __DIR__ . '/auth_helpers.php';
glame_require_role(array('teacher'));
header('Location: teacher.php?tab=investigations');
exit;
