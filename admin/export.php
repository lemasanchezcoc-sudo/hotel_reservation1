<?php
// CRITICAL: Do not put any spaces or lines before this opening tag
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['admin']);

if (isset($_GET['download'])) {
    // 1. Fetch data
    $stmt = $pdo->query("
        SELECT customer_name, room_type, check_in, check_out, status, created_at 
        FROM reservations 
        WHERE status != 'archived'
        ORDER BY created_at DESC
    ");
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Summary Logic
    $counts = ['pending' => 0, 'approved' => 0, 'checked_in' => 0, 'checked_out' => 0, 'cancelled' => 0];
    foreach ($reservations as $row) {
        $s = strtolower($row['status']);
        if (isset($counts[$s])) $counts[$s]++;
    }
    $total = count($reservations);

    // 3. THE "TAG" FIX: Clear the buffer and disable errors for the download
    if (ob_get_length()) ob_end_clean(); 
    error_reporting(0);
    ini_set('display_errors', 0);

    $filename = 'grand_horizon_report_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    
    $out = fopen('php://output', 'w');
    
    // THE ï»¿ FIX: Writing the BOM correctly so Excel recognizes the format
    fwrite($out, "\xEF\xBB\xBF");

    // Header Content
    fputcsv($out, ['GRAND HORIZON - RESERVATIONS SUMMARY']);
    fputcsv($out, ['Report Generated', date('Y-m-d H:i:s')]);
    fputcsv($out, []); 
    fputcsv($out, ['Pending', 'Confirmed', 'In Room', 'Checked Out', 'Cancelled', 'Total Active']);
    fputcsv($out, [$counts['pending'], $counts['approved'], $counts['checked_in'], $counts['checked_out'], $counts['cancelled'], $total]);
    fputcsv($out, []); 

    // Detailed Data
    fputcsv($out, ['Guest Name', 'Room Type', 'Check In', 'Check Out', 'Current Status', 'Booked On']);
    foreach ($reservations as $row) {
        fputcsv($out, [
            $row['customer_name'],
            $row['room_type'],
            $row['check_in'],
            $row['check_out'],
            strtoupper(str_replace('_', ' ', $row['status'])),
            $row['created_at']
        ]);
    }
    
    fclose($out);
    // THE FINAL FIX: Exit immediately so no HTML from below gets added to the CSV
    exit; 
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Export | Grand Horizon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen">
    <div class="bg-white p-12 rounded-[3rem] shadow-xl border border-slate-100 text-center max-w-lg">
        <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-3xl flex items-center justify-center mx-auto mb-6 text-3xl">
            <i class="fas fa-file-excel"></i>
        </div>
        <h1 class="text-2xl font-black text-slate-900 mb-4">Export to Excel</h1>
        <p class="text-slate-500 mb-8 text-sm">Download the current guest list and summary report.</p>
        
        <a href="export.php?download=1" class="bg-slate-900 text-white py-4 px-10 rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-emerald-600 transition shadow-lg inline-block">
            Download Now
        </a>
        
        <div class="mt-6">
            <a href="reservations.php" class="text-slate-400 text-[10px] font-black uppercase hover:text-slate-600 transition">Return to Dashboard</a>
        </div>
    </div>
</body>
</html>