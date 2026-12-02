<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

if (!is_post()) { redirect(''); }
csrf_require();
session_wipe();                                  // destroys the server session and expires the cookie
session_start();
flash_set('notice', 'You have been logged out.');
redirect('login');
