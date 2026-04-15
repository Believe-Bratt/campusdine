<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="container mx-auto px-6 py-8">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-6 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Menu Management</h1>
            <p class="text-gray-600 mt-1">Curate your menu with beautiful images and clear pricing.</p>
        </div>
        <button onclick="$('#addModal').removeClass('hidden')"
            class="bg-orange-600 hover:bg-orange-700 text-white px-8 py-3.5 rounded-2xl font-bold shadow-lg shadow-orange-200 transition-all transform hover:-translate-y-1 flex items-center gap-3">
            <i class="fas fa-plus"></i>
            Add New Item
        </button>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div
            class="mb-8 px-6 py-4 rounded-2xl bg-green-50 border border-green-100 text-green-700 font-bold flex items-center gap-3 anim-modal">
            <i class="fas fa-check-circle"></i>
            <?php
            $msgs = ['added' => 'Great! Your item has been added to the menu.', 'updated' => 'Item updated successfully!', 'deleted' => 'Item has been removed from your menu.'];
            echo $msgs[$_GET['success']] ?? 'Operation successful!';
            ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
        <?php
        $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.vendor_id = ? ORDER BY p.created_at DESC");
        $stmt->execute([$vendor_id]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as $item):
            ?>
            <div
                class="bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-hidden hover:shadow-2xl transition-all duration-500 group">
                <div class="h-56 bg-gray-50 relative overflow-hidden">
                    <?php if ($item['image']): ?>
                        <img src="../<?php echo $item['image']; ?>"
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-gray-200">
                            <i class="fas fa-utensils text-5xl"></i>
                        </div>
                    <?php endif; ?>
                    <div class="absolute top-5 left-5">
                        <span
                            class="bg-white/90 backdrop-blur-md px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest text-gray-700 shadow-sm">
                            <?php echo htmlspecialchars($item['category_name'] ?? 'Uncategorized'); ?>
                        </span>
                    </div>
                    <div class="absolute top-5 right-5">
                        <span
                            class="px-4 py-1.5 rounded-xl text-xs font-bold border-2 <?php echo $item['is_available'] ? 'bg-green-500/90 text-white border-transparent' : 'bg-red-500/90 text-white border-transparent'; ?> shadow-lg">
                            <?php echo $item['is_available'] ? 'Available' : 'Sold Out'; ?>
                        </span>
                    </div>
                </div>
                <div class="p-8">
                    <div class="flex justify-between items-start mb-4">
                        <h5
                            class="text-xl font-black text-gray-800 tracking-tight leading-tight group-hover:text-orange-600 transition-colors">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </h5>
                    </div>
                    <p class="text-gray-400 text-sm font-medium mb-6 line-clamp-2 h-10">
                        <?php echo htmlspecialchars($item['description']); ?>
                    </p>
                    <div class="flex items-center justify-between mb-8">
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 text-center">Price
                            </p>
                            <p class="text-2xl font-black text-gray-900">GH₵<?php echo number_format($item['price'], 2); ?>
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button
                                onclick="openEdit(<?php echo $item['id']; ?>, '<?php echo addslashes($item['name']); ?>', '<?php echo addslashes($item['description']); ?>', <?php echo $item['price']; ?>, <?php echo (int) ($item['category_id'] ?? 0); ?>, <?php echo (int) $item['is_available']; ?>)"
                                class="w-12 h-12 flex items-center justify-center bg-orange-50 text-orange-600 rounded-2xl hover:bg-orange-600 hover:text-white transition-all transform hover:scale-110 shadow-sm">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="menu_actions.php?action=delete&id=<?php echo $item['id']; ?>"
                                onclick="return confirm('Remove this item from your menu?')"
                                class="w-12 h-12 flex items-center justify-center bg-red-50 text-red-500 rounded-2xl hover:bg-red-500 hover:text-white transition-all transform hover:scale-110 shadow-sm">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($products)): ?>
            <div
                class="col-span-full text-center py-32 bg-white rounded-[3rem] border-2 border-dashed border-gray-100 flex flex-col items-center">
                <div
                    class="w-24 h-24 rounded-full bg-orange-50 text-orange-500 flex items-center justify-center text-5xl mb-8">
                    <i class="fas fa-utensils"></i>
                </div>
                <h5 class="text-3xl font-black text-gray-800 mb-3 tracking-tight">Your menu is empty</h5>
                <p class="text-gray-400 font-medium mb-10 max-w-sm">Start adding some delicious items to attract customers
                    and grow your business.</p>
                <button onclick="$('#addModal').removeClass('hidden')"
                    class="orange-gradient text-white px-10 py-4 rounded-2xl font-bold shadow-xl hover:shadow-orange-200 transition-all transform hover:-translate-y-1">
                    Add My First Item
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modals -->
    <div id="addModal"
        class="hidden fixed inset-0 bg-black/60 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-[2.5rem] w-full max-w-xl shadow-2xl overflow-hidden anim-modal">
            <div class="p-10 border-b border-gray-50 flex justify-between items-center">
                <div>
                    <h4 class="text-2xl font-black text-gray-800 tracking-tight">Add New Item</h4>
                    <p class="text-gray-400 text-sm font-medium">Fill in the details for your new menu item.</p>
                </div>
                <button onclick="$('#addModal').addClass('hidden')"
                    class="w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-400 rounded-full hover:bg-red-50 hover:text-red-500 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="menu_actions.php?action=add" method="POST" enctype="multipart/form-data"
                class="p-10 space-y-8">
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Item
                            Name</label>
                        <input type="text" name="name" required placeholder="e.g. Grilled Chicken Salad"
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium">
                    </div>
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Price
                                (GH₵)</label>
                            <input type="number" step="0.01" name="price" required placeholder="0.00"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium font-mono text-lg">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Category</label>
                            <select name="category_id"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium appearance-none">
                                <option value="">Select Category</option>
                                <?php
                                $cstmt = $pdo->prepare("SELECT * FROM categories WHERE vendor_id = ?");
                                $cstmt->execute([$vendor_id]);
                                while ($cat = $cstmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='{$cat['id']}'>{$cat['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Description</label>
                        <textarea name="description" rows="3" placeholder="Describe the ingredients and taste..."
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Cover
                            Image</label>
                        <div class="relative group">
                            <input type="file" name="image"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div
                                class="border-2 border-dashed border-gray-200 rounded-2xl p-8 text-center group-hover:border-orange-500 transition-colors">
                                <i class="fas fa-image text-3xl text-gray-300 mb-3 group-hover:text-orange-500"></i>
                                <p class="text-sm font-bold text-gray-400 group-hover:text-orange-600">Click to upload
                                    or drag & drop</p>
                                <p class="text-[10px] text-gray-300 uppercase tracking-widest mt-1">PNG, JPG up to 10MB
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="submit"
                    class="w-full orange-gradient text-white font-black py-5 rounded-[2rem] shadow-xl hover:shadow-orange-200 transition-all transform hover:-translate-y-1 text-lg">
                    Add to Menu
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal"
        class="hidden fixed inset-0 bg-black/60 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-[2.5rem] w-full max-w-xl shadow-2xl overflow-hidden anim-modal">
            <div class="p-10 border-b border-gray-50 flex justify-between items-center">
                <div>
                    <h4 class="text-2xl font-black text-gray-800 tracking-tight">Edit Item</h4>
                    <p class="text-gray-400 text-sm font-medium">Update your item's details and availability.</p>
                </div>
                <button onclick="$('#editModal').addClass('hidden')"
                    class="w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-400 rounded-full hover:bg-red-50 hover:text-red-500 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="menu_actions.php?action=edit" method="POST" enctype="multipart/form-data"
                class="p-10 space-y-8">
                <input type="hidden" name="id" id="edit_id">
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Item
                            Name</label>
                        <input type="text" name="name" id="edit_name" required
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium">
                    </div>
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Price
                                (GH₵)</label>
                            <input type="number" step="0.01" name="price" id="edit_price" required
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium font-mono text-lg">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Category</label>
                            <select name="category_id" id="edit_category"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium appearance-none">
                                <option value="">Select Category</option>
                                <?php
                                $cstmt2 = $pdo->prepare("SELECT * FROM categories WHERE vendor_id = ?");
                                $cstmt2->execute([$vendor_id]);
                                while ($cat2 = $cstmt2->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='{$cat2['id']}'>{$cat2['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Description</label>
                        <textarea name="description" id="edit_description" rows="3"
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-orange-100 focus:border-orange-500 outline-none transition-all font-medium"></textarea>
                    </div>
                    <div class="flex items-center gap-4 bg-gray-50 p-6 rounded-2xl border border-gray-100">
                        <div class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_available" id="edit_available" value="1"
                                class="sr-only peer">
                            <div
                                class="w-14 h-8 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-orange-600 shadow-inner">
                            </div>
                        </div>
                        <span class="text-sm font-black text-gray-700 uppercase tracking-widest">Available for
                            Ordering</span>
                    </div>
                    <div>
                        <label class="block text-sm font-black text-gray-700 uppercase tracking-widest mb-3">Change
                            Image</label>
                        <input type="file" name="image"
                            class="w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-full file:border-0 file:text-sm file:font-black file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 transition-all cursor-pointer">
                    </div>
                </div>
                <button type="submit"
                    class="w-full orange-gradient text-white font-black py-5 rounded-[2rem] shadow-xl hover:shadow-orange-200 transition-all transform hover:-translate-y-1 text-lg">
                    Save Changes
                </button>
            </form>
        </div>
    </div>
    </main>

    <style>
        .anim-modal {
            animation: slideUp 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
        }

        @keyframes slideUp {
            from {
                transform: translateY(40px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>

    <script>
        function openEdit(id, name, description, price, category_id, is_available) {
            $('#edit_id').val(id);
            $('#edit_name').val(name);
            $('#edit_description').val(description);
            $('#edit_price').val(price);
            $('#edit_category').val(category_id || '');
            $('#edit_available').prop('checked', is_available == 1);
            $('#editModal').removeClass('hidden');
        }
        // Close modals on escape key
        $(document).keyup(function (e) { if (e.key === "Escape") { $('#addModal, #editModal').addClass('hidden'); } });
        // Close modals on clicking outside
        $(document).mousedown(function (e) { if ($(e.target).is('#addModal, #editModal')) { $('#addModal, #editModal').addClass('hidden'); } });
    </script>

</div>
<?php include 'includes/footer.php'; ?>