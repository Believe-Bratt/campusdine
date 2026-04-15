<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="container mx-auto px-6 py-8">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-6 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Earnings Overview</h1>
            <p class="text-gray-600 mt-1">Track your revenue, platform fees, and payout history.</p>
        </div>
        <button
            class="bg-gray-900 text-white px-8 py-3.5 rounded-2xl font-bold text-sm hover:bg-orange-600 transition-all transform hover:-translate-y-1 shadow-lg shadow-gray-200 flex items-center gap-3">
            <i class="fas fa-file-invoice-dollar"></i>
            Request Payout
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Revenue Card -->
        <div
            class="lg:col-span-2 bg-orange-600 rounded-[3rem] p-12 text-white shadow-2xl shadow-orange-100 relative overflow-hidden group">
            <div
                class="absolute -right-20 -bottom-20 w-80 h-80 bg-white opacity-10 rounded-full blur-3xl group-hover:scale-125 transition-transform duration-1000">
            </div>
            <div class="absolute left-10 top-10 w-20 h-20 bg-white opacity-5 rounded-full blur-2xl"></div>

            <div class="relative z-10 flex flex-col h-full justify-between">
                <div>
                    <p class="text-orange-100 font-black uppercase tracking-[0.2em] text-xs mb-4">Total Net Revenue</p>
                    <?php
                    $stmt = $pdo->prepare("SELECT SUM(total_amount - commission_amount) FROM orders WHERE vendor_id = ? AND status = 'delivered'");
                    $stmt->execute([$vendor_id]);
                    $total_rev = $stmt->fetchColumn() ?: 0;
                    ?>
                    <h3 class="text-7xl font-black mb-12 tracking-tighter">
                        <span
                            class="text-3xl font-bold opacity-80 mr-2 italic">GH₵</span><?php echo number_format($total_rev, 2); ?>
                    </h3>
                </div>

                <div class="flex flex-wrap gap-6">
                    <div
                        class="bg-white/10 backdrop-blur-xl px-8 py-5 rounded-3xl border border-white/10 flex items-center gap-4">
                        <div class="w-12 h-12 bg-white/20 rounded-2xl flex items-center justify-center text-xl">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div>
                            <p class="text-[10px] text-orange-200 font-black uppercase tracking-widest">Successful
                                Orders</p>
                            <p class="text-2xl font-black italic">
                                <?php
                                $ostmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE vendor_id = ? AND status = 'delivered'");
                                $ostmt->execute([$vendor_id]);
                                echo $ostmt->fetchColumn();
                                ?>
                            </p>
                        </div>
                    </div>
                    <div
                        class="bg-white/10 backdrop-blur-xl px-8 py-5 rounded-3xl border border-white/10 flex items-center gap-4">
                        <div class="w-12 h-12 bg-white/20 rounded-2xl flex items-center justify-center text-xl">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <p class="text-[10px] text-orange-200 font-black uppercase tracking-widest">Avg. per Order
                            </p>
                            <?php
                            $avg = $total_rev > 0 ? $total_rev / max(1, $ostmt->fetchColumn() ?: 1) : 0;
                            ?>
                            <p class="text-2xl font-black italic">GH₵<?php echo number_format($avg, 2); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Commission Card -->
        <div
            class="bg-gray-900 rounded-[3rem] p-12 text-white shadow-2xl shadow-gray-200 relative overflow-hidden group">
            <div class="relative z-10 flex flex-col h-full justify-between">
                <div>
                    <p class="text-gray-500 font-black uppercase tracking-[0.2em] text-xs mb-4">Platform Fees (10%)</p>
                    <?php
                    $stmt = $pdo->prepare("SELECT SUM(commission_amount) FROM orders WHERE vendor_id = ? AND status = 'delivered'");
                    $stmt->execute([$vendor_id]);
                    $total_comm = $stmt->fetchColumn() ?: 0;
                    ?>
                    <h3 class="text-5xl font-black mb-8 tracking-tighter text-orange-500">
                        <span
                            class="text-2xl font-bold opacity-50 mr-1 italic">GH₵</span><?php echo number_format($total_comm, 2); ?>
                    </h3>
                </div>

                <div class="mt-auto">
                    <div class="p-6 bg-white/5 rounded-[1.5rem] border border-white/5">
                        <p class="text-gray-400 text-sm font-medium leading-relaxed">
                            <i class="fas fa-info-circle text-orange-500 mr-2"></i>
                            The system automatically deducts a small fee to keep Campus Dine running smoothly for
                            everyone.
                        </p>
                    </div>
                </div>
            </div>
            <div
                class="absolute -right-10 -top-10 w-48 h-48 bg-orange-600 opacity-10 rounded-full blur-3xl group-hover:scale-150 transition-transform duration-1000">
            </div>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="bg-white rounded-[3rem] shadow-sm border border-gray-100 p-10 overflow-hidden">
        <div class="flex items-center justify-between mb-10">
            <div>
                <h4 class="text-2xl font-black text-gray-800 tracking-tight">Payout History</h4>
                <p class="text-gray-400 font-medium">Detailed breakdown of all completed deliveries.</p>
            </div>
            <div class="flex items-center gap-2">
                <button
                    class="w-10 h-10 rounded-xl bg-gray-50 text-gray-400 hover:bg-orange-50 hover:text-orange-600 transition-all flex items-center justify-center">
                    <i class="fas fa-download text-sm"></i>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] border-b border-gray-50">
                        <th class="pb-6 pl-4">Transaction ID</th>
                        <th class="pb-6">Gross Amount</th>
                        <th class="pb-6">Platform Fee</th>
                        <th class="pb-6">Net Payout</th>
                        <th class="pb-6">Settlement Date</th>
                        <th class="pb-6 pr-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM orders WHERE vendor_id = ? AND status = 'delivered' ORDER BY created_at DESC");
                    $stmt->execute([$vendor_id]);
                    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($transactions as $tx):
                        ?>
                        <tr class="group hover:bg-gray-50/50 transition-colors">
                            <td class="py-6 pl-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-10 h-10 rounded-xl bg-gray-100 text-gray-500 flex items-center justify-center group-hover:bg-orange-600 group-hover:text-white transition-all">
                                        <i class="fas fa-receipt text-xs"></i>
                                    </div>
                                    <span class="font-black text-gray-800">#ORD-<?php echo $tx['id']; ?></span>
                                </div>
                            </td>
                            <td class="py-6 font-bold text-gray-500 italic">
                                GH₵<?php echo number_format($tx['total_amount'], 2); ?></td>
                            <td class="py-6 font-bold text-red-400">
                                -GH₵<?php echo number_format($tx['commission_amount'], 2); ?></td>
                            <td class="py-6">
                                <span class="bg-green-50 text-green-600 px-4 py-2 rounded-xl font-black text-sm italic">
                                    GH₵<?php echo number_format($tx['total_amount'] - $tx['commission_amount'], 2); ?>
                                </span>
                            </td>
                            <td class="py-6">
                                <span class="text-sm font-bold text-gray-400">
                                    <?php echo date('M d, Y', strtotime($tx['created_at'])); ?>
                                </span>
                            </td>
                            <td class="py-6 pr-4 text-right">
                                <span
                                    class="text-[10px] font-black uppercase tracking-widest text-green-500 bg-green-50 px-3 py-1 rounded-lg border border-green-100">
                                    Settled
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($transactions)): ?>
                <div class="text-center py-20 flex flex-col items-center">
                    <div
                        class="w-20 h-20 bg-gray-50 text-gray-300 rounded-full flex items-center justify-center text-3xl mb-6">
                        <i class="fas fa-money-check-alt"></i>
                    </div>
                    <h5 class="text-xl font-black text-gray-800 mb-2">No transactions yet</h5>
                    <p class="text-gray-400 font-medium max-w-xs">Once you start completing orders, your payment history
                        will appear here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>