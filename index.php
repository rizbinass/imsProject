<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

redirect(url(current_user() ? home_page() : 'login.php'));
