<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role(['admin']); // Ensures only admins can see this

// --- 1. HANDLE POST ACTIONS (ADD, UPDATE, DELETE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    $uploadDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true); 

    // ACTION: ADD ROOM
    if ($_POST['action'] === 'add_room') {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = (float)$_POST['price'];
        
        $imageName = ''; 
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $imageName = 'room_' . time() . '.' . $fileExt;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
        }

        $stmt = $pdo->prepare("INSERT INTO room_types (name, description, price, image) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $imageName]);
        
        flash('message', "New room type '$name' added!");
        header("Location: index.php");
        exit;
    } 

    // ACTION: UPDATE ROOM
    else if ($_POST['action'] === 'update_room') {
        $id = (int)$_POST['room_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = (float)$_POST['price'];

        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $newImageName = 'room_' . time() . '.' . $fileExt;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newImageName);

            $stmt = $pdo->prepare("UPDATE room_types SET name = ?, description = ?, price = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $newImageName, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE room_types SET name = ?, description = ?, price = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $id]);
        }

        flash('message', "Room '$name' updated successfully.");
        header("Location: index.php");
        exit;
    }

    // ACTION: DELETE ROOM
    else if ($_POST['action'] === 'delete_room') {
        $id = (int)$_POST['room_id'];
        
        // Optional: Remove the image file from the folder to save space
        $stmt = $pdo->prepare("SELECT image FROM room_types WHERE id = ?");
        $stmt->execute([$id]);
        $room = $stmt->fetch();
        if ($room && !empty($room['image'])) {
            @unlink($uploadDir . $room['image']);
        }

        $stmt = $pdo->prepare("DELETE FROM room_types WHERE id = ?");
        $stmt->execute([$id]);

        flash('message', "Room deleted successfully.");
        header("Location: index.php");
        exit;
    }
}

// --- 2. FETCH ROOM DATA ---
$rooms = $pdo->query("SELECT * FROM room_types ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Room Management | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style> [x-cloak] { display: none !important; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen" x-data="{ 
    showAddModal: false, 
    showEditModal: false,
    showDeleteModal: false,
    selectedRoomId: null,
    editRoom: { id: '', name: '', description: '', price: '', image: '' }
}">

    <aside class="w-64 bg-slate-900 text-white p-8 hidden md:block flex-shrink-0">
        <h2 class="text-xl font-black tracking-tighter mb-10 italic">GRAND HORIZON</h2>
        <nav class="space-y-6 text-sm font-bold text-slate-400">
            <a href="index.php" class="block text-amber-500">ROOMS</a>
            <a href="analytics.php" class="block hover:text-white transition">ANALYTICS</a>
            <a href="reservations.php" class="block hover:text-white transition">RESERVATIONS</a>
            <a href="../auth/logout.php" class="block text-red-500 mt-20">LOGOUT</a>
        </nav>
    </aside>

    <main class="flex-1 p-4 md:p-12 h-screen overflow-y-auto">
        <div class="max-w-6xl mx-auto">
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-900 mb-2">Room Management</h1>
                    <p class="text-slate-500">Manage your hotel's inventory and pricing.</p>
                </div>
                <button @click="showAddModal = true" class="bg-slate-900 text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-800 transition shadow-lg shadow-slate-200">
                    <i class="fas fa-plus mr-2"></i> Add Room Type
                </button>
            </div>

            <?php if ($msg = flash('message')): ?>
                <div class="bg-emerald-500 text-white p-4 rounded-2xl mb-8 shadow-lg flex items-center gap-3">
                    <i class="fas fa-check-circle text-xl"></i>
                    <span class="font-bold"><?= htmlspecialchars($msg) ?></span>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($rooms as $room): ?>
                    <div class="bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden group flex flex-col">
                        <div class="h-56 bg-slate-100 relative overflow-hidden">
                            <?php if (!empty($room['image'])): ?>
                                <img src="../assets/uploads/<?= htmlspecialchars($room['image']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-slate-300">
                                    <i class="fas fa-image text-5xl"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="absolute top-4 right-4 flex gap-2">
                                <button @click="editRoom = <?= htmlspecialchars(json_encode($room)); ?>; showEditModal = true" 
                                        class="bg-white/90 backdrop-blur text-slate-900 w-10 h-10 rounded-full shadow-lg flex items-center justify-center hover:bg-amber-500 hover:text-white transition">
                                    <i class="fas fa-pen text-sm"></i>
                                </button>
                                <button @click="selectedRoomId = <?= $room['id']; ?>; showDeleteModal = true" 
                                        class="bg-white/90 backdrop-blur text-red-600 w-10 h-10 rounded-full shadow-lg flex items-center justify-center hover:bg-red-600 hover:text-white transition">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div class="p-8 flex-1 flex flex-col">
                            <h4 class="text-xl font-black text-slate-900 leading-tight mb-4"><?= htmlspecialchars($room['name']); ?></h4>
                            <p class="text-slate-500 text-sm mb-6 line-clamp-3 flex-1 italic">
                                "<?= htmlspecialchars($room['description']); ?>"
                            </p>
                            <div class="pt-6 border-t border-slate-50 flex justify-between items-end">
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Price per night</p>
                                    <p class="text-2xl font-black text-slate-900">₱<?= number_format($room['price'], 2); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <div x-show="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-[3rem] p-10 max-w-lg w-full shadow-2xl" @click.away="showAddModal = false">
            <h3 class="text-2xl font-black text-slate-900 mb-6">Create New Room</h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-5">
                <input type="hidden" name="action" value="add_room">
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Room Name</label>
                    <input type="text" name="name" class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-amber-500 outline-none font-bold" required>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Description</label>
                    <textarea name="description" rows="3" class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-amber-500 outline-none font-bold"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Price (₱)</label>
                        <input type="number" step="0.01" name="price" class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-amber-500 outline-none font-bold" required>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Photo</label>
                        <input type="file" name="image" accept="image/*" class="text-xs text-slate-500 mt-3">
                    </div>
                </div>
                <div class="flex gap-4 pt-4">
                    <button type="button" @click="showAddModal = false" class="flex-1 py-4 bg-slate-100 text-slate-600 rounded-2xl font-black text-xs uppercase tracking-widest">Cancel</button>
                    <button type="submit" class="flex-1 py-4 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-widest">Save Room</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-[3rem] p-10 max-w-lg w-full shadow-2xl" @click.away="showEditModal = false">
            <h3 class="text-2xl font-black text-slate-900 mb-6">Edit Room Type</h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-5">
                <input type="hidden" name="action" value="update_room">
                <input type="hidden" name="room_id" :value="editRoom.id">
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Room Name</label>
                    <input type="text" name="name" :value="editRoom.name" class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-amber-500 outline-none font-bold" required>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Description</label>
                    <textarea name="description" rows="3" x-text="editRoom.description" class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-amber-500 outline-none font-bold"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Price (₱)</label>
                        <input type="number" step="0.01" name="price" :value="editRoom.price" class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-amber-500 outline-none font-bold" required>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Update Photo</label>
                        <input type="file" name="image" accept="image/*" class="text-xs text-slate-500 mt-3">
                    </div>
                </div>
                <div class="flex gap-4 pt-4">
                    <button type="button" @click="showEditModal = false" class="flex-1 py-4 bg-slate-100 text-slate-600 rounded-2xl font-black text-xs uppercase tracking-widest">Cancel</button>
                    <button type="submit" class="flex-1 py-4 bg-amber-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest">Update</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-[2rem] p-8 max-w-sm w-full shadow-2xl text-center">
            <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
            <h3 class="text-xl font-black text-slate-900 mb-2">Delete Room?</h3>
            <p class="text-slate-500 mb-6">This action cannot be undone. Are you sure?</p>
            <form method="POST">
                <input type="hidden" name="action" value="delete_room">
                <input type="hidden" name="room_id" :value="selectedRoomId">
                <div class="flex gap-3">
                    <button type="button" @click="showDeleteModal = false" class="flex-1 py-3 bg-slate-100 text-slate-600 rounded-xl font-bold">No, Keep it</button>
                    <button type="submit" class="flex-1 py-3 bg-red-600 text-white rounded-xl font-bold">Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>