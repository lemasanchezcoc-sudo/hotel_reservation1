<?php
// 1. THIS PHP BLOCK GOES AT THE VERY TOP
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['customer']); 

$user = current_user();
$user_id = $user['id'];
$user_email = $user['email'];
$user_full_name = $user['name'];
$today = date('Y-m-d');

// --- RESERVATION PROCESSING ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['room_type'])) {
    
    $hotel_id = 1; 

    // Ensure customer exists in your 'customers' table
    $stmtCustCheck = $pdo->prepare("SELECT id FROM customers WHERE id = ?");
    $stmtCustCheck->execute([$user_id]);
    
    if (!$stmtCustCheck->fetch()) {
        $insCust = $pdo->prepare("INSERT INTO customers (id, name, contact) VALUES (?, ?, ?)");
        $insCust->execute([$user_id, $user_full_name, $_POST['phone']]); 
    }

    try {
        // Updated to match your EXACT table columns (customer_name, room_type, etc.)
        $sql = "INSERT INTO reservations 
                (customer_id, hotel_id, customer_name, customer_email, contact_number, room_type, status, check_in, check_out, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        
        $stmt->execute([
            $user_id,           
            $hotel_id,          
            $user_full_name,    
            $user_email,        
            $_POST['phone'],    
            $_POST['room_type'], 
            'Pending',          
            $_POST['check_in'],  
            $_POST['check_out']  
        ]);
        
        flash('success', "Success! Your reservation has been received.");
        header("Location: reservations.php");
        exit(); 

    } catch (PDOException $e) {
        die("Database Error: " . $e->getMessage());
    }
}

// --- FETCH ROOMS FOR THE DISPLAY ---
$stmt = $pdo->query("SELECT * FROM room_types ORDER BY price ASC");
$db_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Grand Horizon | Signature Rooms</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-slate-50" 
      x-data="{ 
        bookingModal: false, selectedRoom: '', 
        checkIn: '', checkOut: '', pricePerNight: 0, today: '<?= $today ?>'
      }">

    <nav class="bg-[#1a1c2e] px-10 py-6 flex justify-between items-center sticky top-0 z-50 shadow-xl">
        <h1 class="text-white font-serif font-bold tracking-widest text-xl">GRAND HORIZON</h1>
        <div class="flex items-center gap-8 text-white text-xs font-black uppercase tracking-widest">
            <a href="reservations.php" class="text-amber-500 hover:text-white transition">My Bookings</a>
            <a href="../auth/logout.php" class="bg-white/10 px-4 py-2 rounded-lg">Logout</a>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-6 py-20 space-y-20">
        <?php foreach ($db_rooms as $room): 
            $imgSource = !empty($room['image']) ? '../assets/uploads/' . htmlspecialchars($room['image']) : 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800'; 
            
            // This fix handles the double quotes in your room names so they don't break the button
            $safeRoomName = htmlspecialchars($room['name'], ENT_QUOTES);
        ?>
            <div class="bg-white rounded-[3rem] p-6 shadow-2xl border border-gray-100 flex flex-col lg:flex-row gap-8 group">
                <div class="lg:w-1/2 h-[350px] overflow-hidden rounded-[2.5rem]">
                    <img src="<?= $imgSource ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                </div>

                <div class="flex-1 py-4 flex flex-col justify-between">
                    <div>
                        <h3 class="text-4xl font-serif font-bold text-gray-900 mb-4"><?= htmlspecialchars($room['name']) ?></h3>
                        <p class="text-gray-500 italic border-l-4 border-amber-500 pl-6 mb-8"><?= htmlspecialchars($room['description']) ?></p>
                    </div>

                    <div class="flex flex-col gap-4">
                        <span class="text-4xl font-black text-slate-900">₱<?= number_format($room['price']) ?> <span class="text-xs text-slate-400">/ Night</span></span>
                        
                        <button @click="bookingModal = true; selectedRoom = '<?= $safeRoomName ?>'; pricePerNight = <?= $room['price'] ?>;" 
                                class="w-full bg-[#1a1c2e] text-amber-500 py-5 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-black hover:text-white transition-all cursor-pointer">
                            Reserve This Room
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </main>

    <div x-show="bookingModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/80 backdrop-blur-md" x-cloak x-transition>
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] overflow-hidden shadow-2xl" @click.away="bookingModal = false">
            <div class="bg-[#1a1c2e] p-6 text-center text-white">
                <h2 class="text-2xl font-serif font-bold" x-text="selectedRoom"></h2>
            </div>
            
            <form action="home.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="room_type" :value="selectedRoom">
                
                <label class="block text-xs font-bold text-slate-400 uppercase">Phone Number</label>
                <input type="text" name="phone" placeholder="09123456789" required class="w-full p-3 bg-slate-50 border rounded-xl">
                
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase">Check-In</label>
                        <input type="date" name="check_in" x-model="checkIn" :min="today" required class="w-full p-3 bg-slate-50 border rounded-xl">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase">Check-Out</label>
                        <input type="date" name="check_out" x-model="checkOut" :min="checkIn ? checkIn : today" required class="w-full p-3 bg-slate-50 border rounded-xl">
                    </div>
                </div>

                <button type="submit" class="w-full bg-amber-500 text-white font-black py-4 rounded-2xl uppercase tracking-widest shadow-xl mt-4">
                    Confirm Reservation
                </button>
            </form>
        </div>
    </div>
</body>
</html>