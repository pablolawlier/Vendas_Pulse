<?php
require __DIR__.'/security.php';
$currentUser=requireLogin(false);
$csrf=csrfToken();
require __DIR__.'/dashboard.php';
