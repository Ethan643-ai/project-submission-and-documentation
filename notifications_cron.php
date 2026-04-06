<?php
// notifications_cron.php
// This script should be run periodically (e.g., daily) to generate system notifications

require_once 'config/database.php';
require_once 'includes/notifications.php';

// Run periodic notification checks
echo "Running notification system checks...\n";

// Check for upcoming trainings (notify 3 days in advance)
echo "Checking for upcoming trainings...\n";
notify_upcoming_trainings();

// Check for overdue follow-ups
echo "Checking for overdue follow-ups...\n";
notify_overdue_followups();

// Check for low adoption rates
echo "Checking for low adoption rates...\n";
notify_low_adoption_rates();

echo "Notification checks completed.\n";
?>