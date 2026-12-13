<?php
declare(strict_types=1);

/**
 * T6, US-05 AC1: sends the 24-hour reminders. Hostinger runs it every 15 minutes
 * (hPanel > Advanced > Cron Jobs). To try it locally: php api/cron/reminders.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404); // only the server's cron job may run this, never a browser
    exit();
}
require __DIR__ . '/../src/bootstrap.php';

$sent = (new NotificationService())->sendDueReminders();
echo date('Y-m-d H:i') . " reminders sent: $sent\n";
