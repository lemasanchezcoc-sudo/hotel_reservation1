<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['customer']); 

$user = current_user();
$user_id = $user['id'];

// Fetch reservations joining with room_types to get the daily price
$sql = "SELECT r.*, rt.price as daily_price 
        FROM reservations r
        JOIN room_types rt ON r.room_type = rt.name
        WHERE r.customer_id = ? 
        ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$my_reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>My Bookings | Grand Horizon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-slate-50">

    <nav class="bg-[#1a1c2e] px-10 py-6 flex justify-between items-center sticky top-0 z-50 shadow-xl">
        <h1 class="text-white font-serif font-bold tracking-widest text-xl">GRAND HORIZON</h1>
        <div class="flex items-center gap-8 text-white text-xs font-black uppercase tracking-widest">
            <a href="home.php" class="text-amber-500 hover:text-white transition">Back to Rooms</a>
            <a href="../auth/logout.php" class="bg-white/10 px-4 py-2 rounded-lg">Logout</a>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-6 py-12">
        <div class="mb-10">
            <h2 class="text-3xl font-serif font-bold text-slate-900">My Reservations</h2>
            <p class="text-slate-500">View your calculated stay totals below.</p>
        </div>

        <?php if (empty($my_reservations)): ?>
            <?php else: ?>
            <div class="grid gap-6">
                <?php foreach ($my_reservations as $res): 
                    // --- CALCULATION LOGIC ---
                    $check_in = new DateTime($res['check_in']);
                    $check_out = new DateTime($res['check_out']);
                    $interval = $check_in->diff($check_out);
                    $nights = $interval->days;
                    
                    // If check-in and check-out are same day, charge for 1 night
                    if ($nights <= 0) { $nights = 1; }
                    
                    $total_amount = $res['daily_price'] * $nights;
                ?>
                    <div class="bg-white rounded-3xl p-8 shadow-md border border-slate-100 flex flex-col md:flex-row justify-between items-center gap-6">
                        <div class="space-y-2">
                            <span class="text-[10px] font-black text-amber-500 uppercase tracking-[0.2em]">Booking #<?= $res['id'] ?></span>
                            <h3 class="text-xl font-bold text-slate-900"><?= htmlspecialchars($res['room_type']) ?></h3>
                            <div class="flex gap-4 text-sm text-slate-500">
                                <span><i class="far fa-calendar-alt mr-1"></i> <?= $res['check_in'] ?></span>
                                <span>to</span>
                                <span><i class="far fa-calendar-check mr-1"></i> <?= $res['check_out'] ?></span>
                                <span class="bg-slate-100 px-2 py-0.5 rounded text-slate-700 font-bold"><?= $nights ?> Night(s)</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-8">
                            <div class="text-right">
                                <span class="block text-[10px] font-black text-slate-400 uppercase">Status</span>
                                <span class="px-4 py-1 rounded-full text-[11px] font-black uppercase tracking-wider 
                                    <?= $res['status'] === 'Pending' ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700' ?>">
                                    <?= $res['status'] ?>
                                </span>
                            </div>
                            <div class="text-right border-l pl-8">
                                <span class="block text-[10px] font-black text-slate-400 uppercase">Total Amount</span>
                                <span class="text-xl font-black text-slate-900">₱<?= number_format($total_amount) ?></span>
                                <span class="block text-[9px] text-slate-400 tracking-tighter">₱<?= number_format($res['daily_price']) ?> x <?= $nights ?> nights</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>