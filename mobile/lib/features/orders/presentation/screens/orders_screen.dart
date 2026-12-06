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

bool _isActiveStatus(String status) {
  return status == 'PENDING' ||
      status == 'CONFIRMED' ||
      status == 'PREPARING' ||
      status == 'READY_FOR_PICKUP';
}

class OrdersScreen extends ConsumerWidget {
  const OrdersScreen({super.key});

  Future<void> _showPickupPass(BuildContext context, OrderModel order) async {
    final partnerName =
        order.partner?['business_name']?.toString() ?? 'Restoran';
    final address = order.partner?['address']?.toString() ?? '';

    await showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetContext) => Padding(
        padding: const EdgeInsets.fromLTRB(24, 16, 24, 28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'KARTU PENGAMBILAN (PICKUP PASS)',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w800,
                color: AppTheme.primaryGreen,
                letterSpacing: 0.6,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              partnerName,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            if (address.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                address,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 12, color: AppTheme.mutedText),
              ),
            ],
            const SizedBox(height: 18),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 18, horizontal: 16),
              decoration: BoxDecoration(
                color: const Color(0xFFECFDF5),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFA7F3D0), width: 1.5),
              ),
              child: Column(
                children: [
                  const Text(
                    'Tunjukkan kode ini ke kasir restoran',
                    style: TextStyle(
                      fontSize: 12,
                      color: AppTheme.primaryGreen,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    order.pickupCode ?? '-',
                    style: const TextStyle(
                      fontSize: 30,
                      fontWeight: FontWeight.w900,
                      letterSpacing: 3,
                      color: AppTheme.primaryGreen,
                      fontFamily: 'monospace',
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Text(
              'Order #${order.orderNumber} · Total ${formatRupiah(order.total)} (Bayar di kasir)',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 12, color: AppTheme.mutedText),
            ),
            const SizedBox(height: 18),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () => Navigator.of(sheetContext).pop(),
                child: const Text('Tutup'),
              ),
            ),
          ],
        ),
      ),
    );
  }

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

    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Pesanan Saya'),
          bottom: const TabBar(
            labelColor: AppTheme.primaryGreen,
            unselectedLabelColor: AppTheme.mutedText,
            indicatorColor: AppTheme.primaryGreen,
            labelStyle: TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            tabs: [
              Tab(text: 'Aktif'),
              Tab(text: 'Riwayat'),
            ],
          ),
        ),
        body: orders.when(
          data: (orderList) {
            final activeOrders =
                orderList.where((o) => _isActiveStatus(o.status)).toList();
            final historyOrders =
                orderList.where((o) => !_isActiveStatus(o.status)).toList();

            return TabBarView(
              children: [
                _OrderListTab(
                  orders: activeOrders,
                  emptyTitle: 'Belum ada pesanan aktif',
                  emptySubtitle:
                      'Pesan makanan sisa restoran sekarang dan pantau progresnya di sini.',
                  onRefresh: () => ref.refresh(ordersProvider.future),
                  onPickupPass: (order) => _showPickupPass(context, order),
                  onReview: (order) => _showReviewDialog(context, ref, order),
                  onCancel: (order) async {
                    await ref
                        .read(orderRepositoryProvider)
                        .cancelOrder(order.id);
                    ref.invalidate(ordersProvider);
                  },
                ),
                _OrderListTab(
                  orders: historyOrders,
                  emptyTitle: 'Belum ada riwayat pesanan',
                  emptySubtitle:
                      'Pesanan yang selesai atau dibatalkan akan tercatat di sini.',
                  onRefresh: () => ref.refresh(ordersProvider.future),
                  onPickupPass: (order) => _showPickupPass(context, order),
                  onReview: (order) => _showReviewDialog(context, ref, order),
                  onCancel: (_) async {},
                ),
              ],
            );
          },
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (err, _) => Center(child: Text('Gagal memuat pesanan: $err')),
        ),
      ),
    );
  }
}

class _OrderListTab extends StatelessWidget {
  final List<OrderModel> orders;
  final String emptyTitle;
  final String emptySubtitle;
  final Future<void> Function() onRefresh;
  final void Function(OrderModel order) onPickupPass;
  final void Function(OrderModel order) onReview;
  final Future<void> Function(OrderModel order) onCancel;

  const _OrderListTab({
    required this.orders,
    required this.emptyTitle,
    required this.emptySubtitle,
    required this.onRefresh,
    required this.onPickupPass,
    required this.onReview,
    required this.onCancel,
  });

  @override
  Widget build(BuildContext context) {
    if (orders.isEmpty) {
      return RefreshIndicator(
        onRefresh: onRefresh,
        child: ListView(
          padding: const EdgeInsets.all(32),
          children: [
            const SizedBox(height: 60),
            Icon(
              Icons.receipt_long_outlined,
              size: 56,
              color: Colors.grey.shade400,
            ),
            const SizedBox(height: 12),
            Text(
              emptyTitle,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 6),
            Text(
              emptySubtitle,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 13, color: AppTheme.mutedText),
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
      onRefresh: onRefresh,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: orders.length,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          final order = orders[index];
          final partnerName =
              order.partner?['business_name']?.toString() ?? 'Restoran';
          final (statusLabel, statusBg, statusFg) = _statusStyle(order.status);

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
                  const SizedBox(height: 10),
                  _OrderProgressStepper(status: order.status),
                  const SizedBox(height: 10),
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
                        ElevatedButton.icon(
                          onPressed: () => onPickupPass(order),
                          icon: const Icon(Icons.qr_code_2_rounded, size: 18),
                          label: Text(order.pickupCode!),
                        )
                      else if (order.status == 'PENDING')
                        OutlinedButton(
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppTheme.errorRed,
                            side: const BorderSide(color: Color(0xFFFECDD3)),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          onPressed: () => onCancel(order),
                          child: const Text(
                            'Batalkan',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                        )
                      else if (order.status == 'COMPLETED')
                        OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppTheme.primaryGreen,
                            side: const BorderSide(color: AppTheme.borderStone),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          onPressed: () => onReview(order),
                          icon: const Icon(Icons.star_outline_rounded, size: 16),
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
  }
}

class _OrderProgressStepper extends StatelessWidget {
  final String status;

  const _OrderProgressStepper({required this.status});

  static const _steps = ['Menunggu', 'Konfirmasi', 'Disiapkan', 'Siap Ambil'];

  int _activeIndex() {
    return switch (status) {
      'PENDING' => 0,
      'CONFIRMED' => 1,
      'PREPARING' => 2,
      'READY_FOR_PICKUP' || 'COMPLETED' => 3,
      _ => -1,
    };
  }

  @override
  Widget build(BuildContext context) {
    final active = _activeIndex();
    if (active < 0) return const SizedBox.shrink();

    return Row(
      children: List.generate(_steps.length, (i) {
        final done = i <= active;
        return Expanded(
          child: Row(
            children: [
              Expanded(
                child: Column(
                  children: [
                    Container(
                      height: 4,
                      decoration: BoxDecoration(
                        color: done
                            ? AppTheme.primaryGreen
                            : AppTheme.borderStone,
                        borderRadius: BorderRadius.circular(4),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _steps[i],
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 9.5,
                        fontWeight: done ? FontWeight.w700 : FontWeight.w500,
                        color: done ? AppTheme.primaryGreen : AppTheme.mutedText,
                      ),
                    ),
                  ],
                ),
              ),
              if (i < _steps.length - 1) const SizedBox(width: 4),
            ],
          ),
        );
      }),
    );
  }
}
