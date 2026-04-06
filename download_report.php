<?php
// download_report.php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!in_array($_SESSION['role'], ['admin', 'staff', 'trainer'], true)) {
    header('Location: farmer_dashboard.php');
    exit();
}

$type = $_GET['type'] ?? 'adoption';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Different report types
switch ($type) {
    case 'adoption':
        // Adoption Rates Report
        fputcsv($output, ['Practice', 'Adopted Count', 'Total Tracked', 'Adoption Percentage']);

        $adoption_query = $pdo->query('
            SELECT p.name,
                   COUNT(CASE WHEN ar.adoption_status = "Adopted" THEN 1 END) as adopted_count,
                   COUNT(ar.id) as total_count
            FROM practices p
            LEFT JOIN adoption_records ar ON p.id = ar.practice_id
            GROUP BY p.id
        ')->fetchAll();

        if (empty($adoption_query)) {
            fputcsv($output, ['No adoption data available']);
        } else {
            foreach ($adoption_query as $row) {
                $percent = $row['total_count'] > 0 ? round(($row['adopted_count'] / $row['total_count']) * 100, 2) : 0;
                fputcsv($output, [
                    $row['name'],
                    $row['adopted_count'],
                    $row['total_count'],
                    $percent . '%'
                ]);
            }
        }
        break;

    case 'impact':
        // Impact Metrics Report
        fputcsv($output, ['Farmer Name', 'Training Title', 'Visit Date', 'Yield Estimate (kg)', 'Income Increase ($)', 'Food Security Status']);

        $impact_query = $pdo->query('
            SELECT f.name as farmer_name, t.title as training_title, fl.visit_date,
                   im.yield_estimate, im.income_increase, im.food_security_status
            FROM impact_metrics im
            JOIN followups fl ON im.followup_id = fl.id
            JOIN farmers f ON fl.farmer_id = f.id
            LEFT JOIN enrollment e ON f.id = e.farmer_id
            LEFT JOIN trainings t ON e.training_id = t.id
            ORDER BY fl.visit_date DESC
        ')->fetchAll();

        if (empty($impact_query)) {
            fputcsv($output, ['No impact data available']);
        } else {
            foreach ($impact_query as $row) {
                fputcsv($output, [
                    $row['farmer_name'],
                    $row['training_title'] ?? 'N/A',
                    $row['visit_date'],
                    $row['yield_estimate'] ?? 'N/A',
                    $row['income_increase'] ?? 'N/A',
                    $row['food_security_status'] ?? 'N/A'
                ]);
            }
        }
        break;

    case 'demographics':
        // Demographics Report
        fputcsv($output, ['Farmer Name', 'Gender', 'Age', 'Location', 'Contact', 'Crop Grown', 'Joined Date']);

        $demographics_query = $pdo->query('
            SELECT name, gender, age, location, contact, crop_grown, joined_at
            FROM farmers
            ORDER BY joined_at DESC
        ')->fetchAll();

        if (empty($demographics_query)) {
            fputcsv($output, ['No farmer data available']);
        } else {
            foreach ($demographics_query as $row) {
                fputcsv($output, [
                    $row['name'],
                    $row['gender'] ?? 'N/A',
                    $row['age'] ?? 'N/A',
                    $row['location'] ?? 'N/A',
                    $row['contact'] ?? 'N/A',
                    $row['crop_grown'] ?? 'N/A',
                    $row['joined_at']
                ]);
            }
        }
        break;

    case 'trainings':
        // Training Programs Report
        fputcsv($output, ['Training Title', 'Description', 'Start Date', 'End Date', 'Trainer', 'Location', 'Enrolled Farmers']);

        $training_query = $pdo->query('
            SELECT t.title, t.description, t.start_date, t.end_date, t.trainer_name, t.location,
                   COUNT(e.farmer_id) as enrolled_count
            FROM trainings t
            LEFT JOIN enrollment e ON t.id = e.training_id
            GROUP BY t.id
            ORDER BY t.start_date DESC
        ')->fetchAll();

        if (empty($training_query)) {
            fputcsv($output, ['No training data available']);
        } else {
            foreach ($training_query as $row) {
                fputcsv($output, [
                    $row['title'],
                    $row['description'] ?? 'N/A',
                    $row['start_date'],
                    $row['end_date'],
                    $row['trainer_name'] ?? 'N/A',
                    $row['location'] ?? 'N/A',
                    $row['enrolled_count']
                ]);
            }
        }
        break;

    default:
        fputcsv($output, ['Error', 'Invalid report type requested']);
        break;
}

fclose($output);
exit();
?>
