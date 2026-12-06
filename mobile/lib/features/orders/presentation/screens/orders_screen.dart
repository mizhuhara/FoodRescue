import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../shared/models/order_model.dart';

import '../../../impact/data/impact_repository.dart';
import '../../data/order_repository.dart';

(String label, Color bg, Color fg) _statusStyle(String status) {
  return switch (status) {
    'PENDING' => (
        'Menunggu Konfirmasi',
        const Color(0xFFFEF3C7),
        const Color(0xFF92400E),
      ),
    'CONFIRMED' => (
        'Dikonfirmasi',
        const Color(0xFFE0F2FE),
        const Color(0xFF075985),
      ),
    'PREPARING' => (
        'Sedang Disiapkan',
        const Color(0xFFE0F2FE),
        const Color(0xFF075985),
      ),
    'READY_FOR_PICKUP' => (
        'Siap Diambil',
        const Color(0xFFDCFCE7),
        AppTheme.primaryGreen,
      ),
    'COMPLETED' => (
        'Selesai',
        const Color(0xFFE7E5E4),
        AppTheme.darkText,
      ),
    'CANCELLED' => (
        'Dibatalkan',
        const Color(0xFFFFE4E6),
        const Color(0xFF9F1239),
      ),
    'EXPIRED' => (
        'Kedaluwarsa',
        const Color(0xFFFFE4E6),
        const Color(0xFF9F1239),
      ),
    _ => (status.replaceAll('_', ' '), const Color(0xFFE7E5E4), AppTheme.darkText),
  };
}

class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  Future<void> _showReviewDialog(
    BuildContext context,
    WidgetRef ref,
    OrderModel order,
  ) async {
    if (order.items.isEmpty) return;

    int rating = 5;
    final commentController = TextEditingController();
    final foodId = order.items.first.foodId;

    final submitted = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          title: const Text(
            'Beri Ulasan',
            style: TextStyle(fontWeight: FontWeight.w800),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Order #${order.orderNumber}',
                style: const TextStyle(fontSize: 12, color: AppTheme.mutedText),
              ),
              const SizedBox(height: 12),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (index) {
                  final star = index + 1;
                  return IconButton(
                    onPressed: () => setState(() => rating = star),
                    icon: Icon(
                      star <= rating
                          ? Icons.star_rounded
                          : Icons.star_border_rounded,
                      color: Colors.amber.shade700,
                      size: 32,
                    ),
                  );
                }),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: commentController,
                maxLines: 3,
                decoration: const InputDecoration(
                  hintText: 'Bagaimana rasa & kualitas makanannya? (opsional)',
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: const Text('Batal'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: const Text('Kirim'),
            ),
          ],
        ),
      ),
    );

    if (submitted != true) {
      commentController.dispose();
      return;
    }

    try {
      await ref.read(orderRepositoryProvider).submitReview(
            orderId: order.id,
            foodId: foodId,
            rating: rating,
            comment: commentController.text,
          );
      ref.invalidate(ordersProvider);
      ref.invalidate(customerImpactProvider);
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Ulasan berhasil dikirim!')),
        );
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal mengirim ulasan: $e')),
        );
      }
    } finally {
      commentController.dispose();
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final orders = ref.watch(ordersProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Pesanan Saya')),
      body: orders.when(
        data: (orderList) {
          if (orderList.isEmpty) {
            return RefreshIndicator(
              onRefresh: () => ref.refresh(ordersProvider.future),
              child: ListView(
                padding: const EdgeInsets.all(32),
                children: [
                  const SizedBox(height: 80),
                  Icon(
                    Icons.receipt_long_outlined,
                    size: 56,
                    color: Colors.grey.shade400,
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Belum ada pesanan',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Jelajahi menu sisa restoran di beranda dan selamatkan makanan hari ini.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 13, color: AppTheme.mutedText),
                  ),
                  const SizedBox(height: 20),
                  Center(
                    child: ElevatedButton(
                      onPressed: () => context.go('/home'),
                      child: const Text('Jelajah Menu'),
                    ),
                  ),
                ],
              ),
            );
          }

          return RefreshIndicator(
            onRefresh: () => ref.refresh(ordersProvider.future),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: orderList.length,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (context, index) {
                final order = orderList[index];
                final partnerName =
                    order.partner?['business_name']?.toString() ?? 'Restoran';
                final (statusLabel, statusBg, statusFg) =
                    _statusStyle(order.status);

                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    partnerName,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w800,
                                      fontSize: 15,
                                      color: AppTheme.darkText,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    '#${order.orderNumber}',
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: AppTheme.mutedText,
                                      fontFamily: 'monospace',
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: statusBg,
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Text(
                                statusLabel,
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: statusFg,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        ...order.items.map(
                          (item) => Padding(
                            padding: const EdgeInsets.only(bottom: 4),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(
                                    '${item.quantity}x ${item.foodName}',
                                    style: const TextStyle(fontSize: 13),
                                  ),
                                ),
                                Text(
                                  formatRupiah(item.subtotal),
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const Divider(height: 22, color: AppTheme.borderStone),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text(
                                  'Total Bayar',
                                  style: TextStyle(
                                    fontSize: 11,
                                    color: AppTheme.mutedText,
                                  ),
                                ),
                                Text(
                                  formatRupiah(order.total),
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                    color: AppTheme.darkText,
                                  ),
                                ),
                              ],
                            ),
                            if (order.status == 'READY_FOR_PICKUP' &&
                                order.pickupCode != null)
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 12,
                                  vertical: 8,
                                ),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFECFDF5),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(
                                    color: const Color(0xFFA7F3D0),
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    const Text(
                                      'KODE PICKUP',
                                      style: TextStyle(
                                        fontSize: 9,
                                        fontWeight: FontWeight.w800,
                                        color: AppTheme.primaryGreen,
                                      ),
                                    ),
                                    Text(
                                      order.pickupCode!,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w800,
                                        fontSize: 15,
                                        letterSpacing: 1.2,
                                        color: AppTheme.primaryGreen,
                                      ),
                                    ),
                                  ],
                                ),
                              )
                            else if (order.status == 'PENDING')
                              OutlinedButton(
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppTheme.errorRed,
                                  side: const BorderSide(
                                    color: Color(0xFFFECDD3),
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                ),
                                onPressed: () async {
                                  await ref
                                      .read(orderRepositoryProvider)
                                      .cancelOrder(order.id);
                                  ref.invalidate(ordersProvider);
                                },
                                child: const Text(
                                  'Batalkan',
                                  style: TextStyle(fontWeight: FontWeight.w700),
                                ),
                              )
                            else if (order.status == 'COMPLETED')
                              OutlinedButton.icon(
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppTheme.primaryGreen,
                                  side: const BorderSide(
                                    color: AppTheme.borderStone,
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                ),
                                onPressed: () =>
                                    _showReviewDialog(context, ref, order),
                                icon: const Icon(
                                  Icons.star_outline_rounded,
                                  size: 16,
                                ),
                                label: const Text(
                                  'Beri Ulasan',
                                  style: TextStyle(fontWeight: FontWeight.w700),
                                ),
                              ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          );
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => Center(child: Text('Gagal memuat pesanan: $err')),
      ),
    );
  }
}
