import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../shared/models/order_model.dart';
import '../../../../shared/widgets/pickup_barcode.dart';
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

  static const _platformChannel = MethodChannel('id.foodrescue/maps');

  Future<void> _payWithMidtrans(
    BuildContext context,
    WidgetRef ref,
    OrderModel order,
  ) async {
    try {
      final data =
          await ref.read(orderRepositoryProvider).createMidtransPayment(order.id);
      final paymentUrl = data['payment_url']?.toString() ?? '';
      if (paymentUrl.isEmpty) {
        throw Exception('URL pembayaran Midtrans tidak tersedia.');
      }

      try {
        await _platformChannel.invokeMethod<bool>('openPayment', {
          'url': paymentUrl,
          'title': 'Bayar #${order.orderNumber}',
        });
        if (context.mounted) {
          await _syncMidtransPayment(context, ref, order);
        }
        return;
      } on Object {
        await Clipboard.setData(ClipboardData(text: paymentUrl));
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Link Midtrans disalin. Buka di browser untuk membayar.'),
            ),
          );
        }
      }
      ref.invalidate(ordersProvider);
    } on DioException catch (e) {
      final msg = (e.response?.data is Map)
          ? (e.response?.data['message']?.toString() ?? 'Gagal memulai Midtrans.')
          : 'Gagal terhubung ke server pembayaran.';
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal memulai pembayaran: $e')),
        );
      }
    }
  }

  Future<void> _syncMidtransPayment(
    BuildContext context,
    WidgetRef ref,
    OrderModel order,
  ) async {
    try {
      final updated =
          await ref.read(orderRepositoryProvider).syncMidtransPayment(order.id);
      ref.invalidate(ordersProvider);
      if (!context.mounted) return;
      final msg = updated.paymentStatus == 'PAID'
          ? 'Pembayaran lunas! Pesanan dikonfirmasi.'
          : 'Status pembayaran: ${updated.paymentStatus}';
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
    } on DioException catch (e) {
      final msg = (e.response?.data is Map)
          ? (e.response?.data['message']?.toString() ?? 'Gagal cek status bayar.')
          : 'Koneksi bermasalah.';
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      }
    }
  }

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
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFECFDF5),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFA7F3D0), width: 1.5),
              ),
              child: Column(
                children: [
                  const Text(
                    'Tunjukkan barcode ini untuk di-scan kasir restoran',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 12,
                      color: AppTheme.primaryGreen,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 12),
                  PickupBarcode(code: order.pickupCode ?? ''),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Text(
              'Order #${order.orderNumber} · Total ${formatRupiah(order.total)} (${order.paymentStatus == 'PAID' ? 'Lunas' : 'Bayar di kasir / Midtrans'})',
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
                  onPay: (order) => _payWithMidtrans(context, ref, order),
                  onSyncPayment: (order) =>
                      _syncMidtransPayment(context, ref, order),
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
                  onPay: (_) async {},
                  onSyncPayment: (_) async {},
                  onCancel: (_) async {},
                ),
              ],
            );
          },
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (err, _) => Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.wifi_off_rounded,
                    size: 44,
                    color: AppTheme.mutedText,
                  ),
                  const SizedBox(height: 10),
                  const Text(
                    'Gagal memuat pesanan',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '$err',
                    textAlign: TextAlign.center,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppTheme.mutedText,
                    ),
                  ),
                  const SizedBox(height: 14),
                  ElevatedButton.icon(
                    onPressed: () => ref.invalidate(ordersProvider),
                    icon: const Icon(Icons.refresh_rounded, size: 18),
                    label: const Text('Coba Lagi'),
                  ),
                ],
              ),
            ),
          ),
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
  final Future<void> Function(OrderModel order) onPay;
  final Future<void> Function(OrderModel order) onSyncPayment;
  final Future<void> Function(OrderModel order) onCancel;

  const _OrderListTab({
    required this.orders,
    required this.emptyTitle,
    required this.emptySubtitle,
    required this.onRefresh,
    required this.onPickupPass,
    required this.onReview,
    required this.onPay,
    required this.onSyncPayment,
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
                              '#${order.orderNumber} · ${order.paymentStatus == 'PAID' ? 'Lunas' : 'Belum Bayar'}',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: order.paymentStatus == 'PAID'
                                    ? FontWeight.w700
                                    : FontWeight.w500,
                                color: order.paymentStatus == 'PAID'
                                    ? AppTheme.primaryGreen
                                    : AppTheme.mutedText,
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
                      if (_isActiveStatus(order.status) &&
                          order.pickupCode != null &&
                          (order.paymentStatus == 'PAID' ||
                              order.status == 'READY_FOR_PICKUP'))
                        ElevatedButton.icon(
                          onPressed: () => onPickupPass(order),
                          icon: const Icon(Icons.qr_code_2_rounded, size: 18),
                          label: const Text(
                            'Barcode Pickup',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        )
                      else if (order.status == 'PENDING')
                        Wrap(
                          spacing: 8,
                          children: [
                            if (order.paymentStatus != 'PAID')
                              ElevatedButton.icon(
                                style: ElevatedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 8,
                                  ),
                                ),
                                onPressed: () => onPay(order),
                                icon: const Icon(Icons.payment_rounded, size: 16),
                                label: const Text(
                                  'Bayar',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            if (order.paymentStatus != 'PAID' &&
                                order.snapToken != null)
                              OutlinedButton(
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppTheme.primaryGreen,
                                  side: const BorderSide(
                                    color: AppTheme.borderStone,
                                  ),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 8,
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                ),
                                onPressed: () => onSyncPayment(order),
                                child: const Text(
                                  'Cek Bayar',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            OutlinedButton(
                              style: OutlinedButton.styleFrom(
                                foregroundColor: AppTheme.errorRed,
                                side: const BorderSide(color: Color(0xFFFECDD3)),
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 8,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(10),
                                ),
                              ),
                              onPressed: () => onCancel(order),
                              child: const Text(
                                'Batal',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ],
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
