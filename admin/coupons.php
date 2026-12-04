<?php
// Promotional coupon system has been retired per project requirements.
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

flash('info', 'The coupon system has been removed from the platform.');
redirect('admin/events.php');
