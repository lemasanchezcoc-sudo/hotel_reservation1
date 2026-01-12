<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['admin']);

// --- 1. FETCH REAL PRICES FROM DATABASE ---
$roomPrices = [];
try {
    $stmtPrice = $pdo->query("SELECT name, price FROM room_types");
    $roomPrices = $stmtPrice->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $roomPrices = [];
}

$defaultPrice = 0; 

// --- 2. HANDLE STATUS UPDATES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['reservation_id'])) {
    $newStatus = $_POST['action'] === 'approve' ? 'approved' : 'cancelled'; 
    $resId = (int)$_POST['reservation_id'];
    
    $updateStmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ?");
    $updateStmt->execute([$newStatus, $resId]);

    flash('message', "Reservation #$resId has been " . ucfirst($newStatus));
    header("Location: analytics.php");
    exit;
}

// --- 3. FETCH AND PROCESS DATA ---
$statusCounts = ['pending' => 0, 'approved' => 0, 'cancelled' => 0];
$totalRevenue = 0;
$allReservations = [];

$stmt = $pdo->query("SELECT * FROM reservations ORDER BY created_at DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    $status = strtolower(trim($row['status'])); 
    if ($status == 'rejected') $status = 'cancelled'; 

    if (array_key_exists($status, $statusCounts)) {
        $statusCounts[$status]++;
    }

    $checkIn = new DateTime($row['check_in']);
    $checkOut = new DateTime($row['check_out']);
    $nights = $checkIn->diff($checkOut)->days;
    if ($nights < 1) $nights = 1; 

    $roomName = $row['room_type'];
    $pricePerNight = $roomPrices[$roomName] ?? $defaultPrice; 
    $totalAmount = $pricePerNight * $nights;

    $row['calculated_amount'] = $totalAmount; 
    $allReservations[] = $row;

    if ($status == 'approved') {
        $totalRevenue += $totalAmount;
    }
}

$totalResCount = count($allReservations);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Analytics | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50 flex min-h-screen" x-data="{ 
    showModal: false, 
    filter: 'all',
    allData: <?= htmlspecialchars(json_encode($allReservations)) ?>,
    get filteredData() {
        if (this.filter === 'all') return this.allData;
        return this.allData.filter(r => {
            let s = r.status.toLowerCase().trim();
            if (s === 'rejected') s = 'cancelled';
            return s === this.filter;
        });
    }
}">

    <aside class="w-64 bg-slate-900 text-white p-8 hidden md:block flex-shrink-0">
        <h2 class="text-xl font-black tracking-tighter mb-10 italic">GRAND HORIZON</h2>
        <nav class="space-y-6 text-sm font-bold text-slate-400">
            <a href="index.php" class="block hover:text-white transition">ROOMS</a>
            <a href="analytics.php" class="block text-amber-500">ANALYTICS</a>
            <a href="reservations.php" class="block hover:text-white transition">RESERVATIONS</a>
            <div class="pt-10 border-t border-slate-800">
                <a href="../auth/logout.php" class="block text-red-500">LOGOUT</a>
            </div>
        </nav>
    </aside>

    <main class="flex-1 p-4 md:p-12 h-screen overflow-y-auto">
        <div class="max-w-6xl mx-auto">
            <header class="mb-10">
                <h1 class="text-3xl font-black text-slate-900 mb-2">Performance Analytics</h1>
                <p class="text-slate-500">Track revenue, stay trends, and booking statuses.</p>
            </header>

            <?php if ($msg = flash('message')): ?>
                <div class="bg-emerald-500 text-white p-4 rounded-2xl mb-8 shadow-lg flex items-center gap-3">
                    <i class="fas fa-check-circle text-xl"></i>
                    <span class="font-bold"><?= htmlspecialchars($msg) ?></span>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                
                <div class="bg-slate-900 text-white rounded-[2.5rem] p-8 shadow-xl shadow-slate-200">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Total Revenue</p>
                    <div class="text-3xl font-black">₱<?= number_format($totalRevenue); ?></div>
                    <div class="mt-4 inline-flex items-center text-[10px] bg-emerald-500/20 text-emerald-400 px-2 py-1 rounded-lg font-bold">
                        <i class="fas fa-chart-line mr-1"></i> Live DB
                    </div>
                </div>

                <div @click="filter = 'all'; showModal = true" class="bg-white border border-slate-100 rounded-[2.5rem] p-8 shadow-xl shadow-slate-200/50 cursor-pointer hover:border-amber-500 transition">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Total Bookings</p>
                    <div class="text-3xl font-black text-slate-900"><?= $totalResCount; ?></div>
                    <p class="text-xs text-amber-600 font-bold mt-2">View List <i class="fas fa-chevron-right ml-1 text-[8px]"></i></p>
                </div>

                <div @click="filter = 'approved'; showModal = true" class="bg-white border border-slate-100 rounded-[2.5rem] p-8 shadow-xl shadow-slate-200/50 cursor-pointer hover:border-emerald-500 transition">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Approved</p>
                    <div class="text-3xl font-black text-slate-900"><?= $statusCounts['approved']; ?></div>
                    <p class="text-xs text-emerald-600 font-bold mt-2">Successful stays</p>
                </div>

                <div @click="filter = 'pending'; showModal = true" class="bg-white border border-slate-100 rounded-[2.5rem] p-8 shadow-xl shadow-slate-200/50 cursor-pointer hover:border-amber-500 transition animate-pulse">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Action Required</p>
                    <div class="text-3xl font-black text-amber-600"><?= $statusCounts['pending']; ?></div>
                    <p class="text-xs text-slate-400 font-bold mt-2 italic">Needs Approval</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <div class="bg-white p-10 rounded-[2.5rem] shadow-xl shadow-slate-200/50 border border-slate-100">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-8">Status Distribution</h3>
                    <div class="h-[300px]"><canvas id="pieChart"></canvas></div>
                </div>
                
                <div class="bg-white p-10 rounded-[2.5rem] shadow-xl shadow-slate-200/50 border border-slate-100">
                    <div class="flex justify-between items-center mb-8">
                        <h3 class="text-xs font-black uppercase tracking-widest text-slate-400">Revenue Projections</h3>
                    </div>
                    <div class="h-[300px]"><canvas id="predictiveChart"></canvas></div>
                </div>
            </div>
        </div>
    </main>

    <div x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-[3rem] p-8 max-w-5xl w-full shadow-2xl max-h-[85vh] flex flex-col" @click.away="showModal = false">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-black text-slate-900 capitalize" x-text="filter + ' Reservations'"></h3>
                <button @click="showModal = false" class="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center hover:bg-rose-500 hover:text-white transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="overflow-y-auto flex-1 pr-2">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-slate-100">
                            <th class="py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Guest</th>
                            <th class="py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Room Type</th>
                            <th class="py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Total Price</th>
                            <th class="py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <template x-for="res in filteredData" :key="res.id">
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-5">
                                    <p class="font-bold text-slate-900" x-text="res.customer_name || res.customer_email"></p>
                                    <p class="text-[10px] text-slate-400" x-text="res.check_in + ' to ' + res.check_out"></p>
                                </td>
                                <td class="py-5">
                                    <span class="text-sm font-medium text-slate-600" x-text="res.room_type"></span>
                                </td>
                                <td class="py-5 text-center">
                                    <p class="font-black text-slate-900">₱<span x-text="Number(res.calculated_amount).toLocaleString()"></span></p>
                                </td>
                                <td class="py-5">
                                    <div class="flex justify-center gap-2">
                                        <template x-if="res.status.toLowerCase() === 'pending'">
                                            <div class="flex gap-2">
                                                <form method="POST">
                                                    <input type="hidden" name="reservation_id" :value="res.id">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button class="bg-emerald-100 text-emerald-600 px-3 py-1 rounded-lg text-[10px] font-black uppercase hover:bg-emerald-600 hover:text-white">Approve</button>
                                                </form>
                                                <form method="POST">
                                                    <input type="hidden" name="reservation_id" :value="res.id">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button class="bg-rose-100 text-rose-600 px-3 py-1 rounded-lg text-[10px] font-black uppercase hover:bg-rose-600 hover:text-white">Cancel</button>
                                                </form>
                                            </div>
                                        </template>
                                        <template x-if="res.status.toLowerCase() !== 'pending'">
                                            <span class="text-[10px] font-black uppercase text-slate-300" x-text="res.status"></span>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<script>
// --- Chart Logic ---
const statusData = {
    pending: <?= $statusCounts['pending']; ?>,
    approved: <?= $statusCounts['approved']; ?>,
    cancelled: <?= $statusCounts['cancelled']; ?>
};

new Chart(document.getElementById('pieChart'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Approved', 'Cancelled'],
        datasets: [{
            data: [statusData.pending, statusData.approved, statusData.cancelled],
            backgroundColor: ['#f59e0b', '#10b981', '#ef4444'],
            borderWidth: 0,
            hoverOffset: 20
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false, 
        cutout: '70%',
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, font: { weight: 'bold' } } } } 
    }
});

new Chart(document.getElementById('predictiveChart'), {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul (Proj)'],
        datasets: [
            { 
                label: 'Actual Revenue', 
                data: [15000, 25000, 20000, 35000, 42000, 50000, null], 
                borderColor: '#0f172a', 
                backgroundColor: 'rgba(15, 23, 42, 0.05)',
                fill: true,
                tension: 0.4,
                borderWidth: 4,
                pointRadius: 0
            },
            { 
                label: 'Prediction', 
                data: [null, null, null, null, null, 50000, 65000], 
                borderColor: '#f59e0b', 
                borderDash: [10, 5], 
                pointBackgroundColor: '#f59e0b',
                pointRadius: 6,
                tension: 0.4
            }
        ]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { grid: { display: false }, ticks: { font: { weight: 'bold' } } },
            x: { grid: { display: false }, ticks: { font: { weight: 'bold' } } }
        }
    }
});
</script>
</body>
</html>