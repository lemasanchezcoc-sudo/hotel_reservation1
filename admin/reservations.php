<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['admin']); 

// --- 1. HANDLE ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['action'], $_POST['reservation_id'])) {
        $resId  = (int)$_POST['reservation_id'];
        $action = $_POST['action'];
        
        $statusMap = [
            'approve'   => 'approved',
            'reject'    => 'cancelled',
            'check_in'  => 'checked_in',
            'check_out' => 'checked_out'
        ];

        if (isset($statusMap[$action])) {
            $status = $statusMap[$action];
            $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ?");
            $stmt->execute([$status, $resId]);
            
            $msg = "Reservation #$resId updated.";
            if ($action === 'check_in') $msg = "Guest #$resId is now IN ROOM.";
            if ($action === 'check_out') $msg = "Guest #$resId has CHECKED OUT.";
            
            flash('message', $msg);
        }

        header("Location: reservations.php");
        exit();
    }

    if (isset($_POST['delete_id'])) {
        $resId = (int)$_POST['delete_id'];
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'archived' WHERE id = ?");
        $stmt->execute([$resId]);
        flash('message', "Reservation #$resId archived.");
        header("Location: reservations.php");
        exit();
    }
}

// --- 2. FETCH RESERVATIONS ---
$sql = "SELECT r.* FROM reservations r 
        WHERE r.status != 'archived' 
        ORDER BY FIELD(r.status, 'pending', 'checked_in', 'approved', 'checked_out', 'cancelled'), r.created_at DESC";
$reservations = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Guest Management | Grand Horizon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 flex min-h-screen" x-data="{ showModal: false, targetId: null }">

    <aside class="w-64 bg-slate-900 text-white p-8 hidden md:block">
        <h2 class="text-xl font-black tracking-tighter mb-10 italic">GRAND HORIZON</h2>
        <nav class="space-y-6 text-sm font-bold text-slate-400">
            <a href="index.php" class="block hover:text-white transition uppercase">Rooms</a>
            <a href="analytics.php" class="block hover:text-white transition uppercase">Analytics</a>
            <a href="reservations.php" class="block text-amber-500 uppercase">Reservations</a>
            <a href="../auth/logout.php" class="block text-red-500 mt-20 uppercase">Logout</a>
        </nav>
    </aside>

    <main class="flex-1 p-4 md:p-12 h-screen overflow-y-auto">
        <div class="max-w-6xl mx-auto">
            
            <header class="mb-10 flex justify-between items-end">
                <div>
                    <h1 class="text-3xl font-black text-slate-900">Guest Journey</h1>
                    <p class="text-slate-500 text-sm">Manage arrivals and departures without interruption.</p>
                </div>
                <a href="export.php?download=1" 
                   class="bg-white border border-slate-200 text-slate-600 px-6 py-3 rounded-2xl text-[10px] font-black uppercase hover:bg-slate-50 transition shadow-sm flex items-center gap-2">
                    <i class="fas fa-file-excel text-emerald-600 text-sm"></i>
                    Export to Excel
                </a>
            </header>

            <?php if ($msg = flash('message')): ?>
                <div class="bg-slate-900 text-white p-4 rounded-2xl mb-8 shadow-lg font-bold text-[10px] uppercase tracking-[0.2em] flex items-center gap-3">
                    <i class="fas fa-check-circle text-amber-500"></i> <?= htmlspecialchars($msg) ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="p-6 text-[10px] font-black uppercase text-slate-400 tracking-widest">Guest & Room</th>
                            <th class="p-6 text-[10px] font-black uppercase text-slate-400 tracking-widest">Timeline</th>
                            <th class="p-6 text-[10px] font-black uppercase text-slate-400 tracking-widest text-center">Status</th>
                            <th class="p-6 text-[10px] font-black uppercase text-slate-400 tracking-widest text-right">Operations</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php foreach ($reservations as $res): 
                            $status = strtolower($res['status']);
                        ?>
                        <tr class="hover:bg-slate-50/60 transition group">
                            <td class="p-6">
                                <p class="font-bold text-slate-900"><?= htmlspecialchars($res['customer_name']) ?></p>
                                <p class="text-[9px] font-black text-amber-600 uppercase tracking-widest"><?= htmlspecialchars($res['room_type']) ?></p>
                            </td>
                            <td class="p-6">
                                <p class="text-xs font-bold text-slate-600 italic">
                                    <?= date('M d', strtotime($res['check_in'])) ?> → <?= date('M d', strtotime($res['check_out'])) ?>
                                </p>
                            </td>
                            <td class="p-6 text-center">
                                <?php if ($status === 'checked_in'): ?>
                                    <span class="bg-indigo-600 text-white text-[9px] font-black uppercase px-4 py-1 rounded-full shadow-lg shadow-indigo-100">
                                        <i class="fas fa-key mr-1"></i> In Room
                                    </span>
                                <?php elseif ($status === 'checked_out'): ?>
                                    <span class="bg-slate-100 text-slate-400 text-[9px] font-black uppercase px-4 py-1 rounded-full border border-slate-200">
                                        Finished
                                    </span>
                                <?php elseif ($status === 'approved'): ?>
                                    <span class="bg-emerald-100 text-emerald-600 text-[9px] font-black uppercase px-4 py-1 rounded-full border border-emerald-200">Confirmed</span>
                                <?php elseif ($status === 'pending'): ?>
                                    <span class="bg-amber-100 text-amber-600 text-[9px] font-black uppercase px-4 py-1 rounded-full border border-amber-200 animate-pulse">Pending</span>
                                <?php else: ?>
                                    <span class="bg-rose-50 text-rose-400 text-[9px] font-black uppercase px-4 py-1 rounded-full"><?= $status ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="p-6">
                                <div class="flex justify-end gap-3">
                                    <?php if ($status === 'pending'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="reservation_id" value="<?= $res['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button class="bg-emerald-500 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase hover:bg-emerald-600 transition shadow-sm shadow-emerald-100">Approve</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'approved'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="reservation_id" value="<?= $res['id'] ?>">
                                            <input type="hidden" name="action" value="check_in">
                                            <button class="bg-slate-900 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase hover:bg-indigo-600 transition flex items-center gap-2 shadow-sm">
                                                <i class="fas fa-door-open"></i> Arrival
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'checked_in'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="reservation_id" value="<?= $res['id'] ?>">
                                            <input type="hidden" name="action" value="check_out">
                                            <button class="bg-amber-500 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase hover:bg-amber-600 transition flex items-center gap-2 shadow-sm shadow-amber-100">
                                                <i class="fas fa-receipt"></i> Check-Out
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'checked_out' || $status === 'cancelled'): ?>
                                        <button @click="showModal = true; targetId = <?= $res['id'] ?>" class="text-slate-300 hover:text-rose-500 transition px-2">
                                            <i class="fas fa-box-archive"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-[2.5rem] p-10 max-w-sm w-full text-center shadow-2xl" @click.away="showModal = false">
            <h3 class="text-2xl font-black text-slate-900 mb-2">Archive Record?</h3>
            <p class="text-slate-500 mb-8 text-sm italic">Clear this from the active list.</p>
            <div class="grid grid-cols-2 gap-4">
                <button @click="showModal = false" class="py-4 bg-slate-100 text-slate-600 rounded-2xl font-black text-[10px] uppercase">Cancel</button>
                <form method="POST">
                    <input type="hidden" name="delete_id" :value="targetId">
                    <button type="submit" class="w-full py-4 bg-rose-600 text-white rounded-2xl font-black text-[10px] uppercase">Archive</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>