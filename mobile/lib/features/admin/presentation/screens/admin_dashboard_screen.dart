import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/network/api_client.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../auth/domain/auth_notifier.dart';
import '../widgets/admin_charts.dart';

final adminOverviewProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final api = ref.watch(apiClientProvider);
  final res = await api.get('/admin/overview');
  return (res.data['data'] as Map<String, dynamic>?) ?? const {};
});

class AdminDashboardScreen extends ConsumerStatefulWidget {
  const AdminDashboardScreen({super.key});

  @override
  ConsumerState<AdminDashboardScreen> createState() =>
      _AdminDashboardScreenState();
}

class _AdminDashboardScreenState extends ConsumerState<AdminDashboardScreen> {
  int _tabIndex = 0;
  int _previousTabIndex = 0;
  String _partnerFilter = 'ALL';
  String _partnerQuery = '';
  String _orderFilter = 'ALL';

  void _selectTab(int nextIndex) {
    if (nextIndex == _tabIndex) return;
    HapticFeedback.selectionClick();
    setState(() {
      _previousTabIndex = _tabIndex;
      _tabIndex = nextIndex;
    });
  }

  Future<void> _partnerAction(
    int partnerId,
    String partnerName,
    String action,
  ) async {
    if (action == 'reject' || action == 'suspend') {
      final confirm = await showDialog<bool>(
        context: context,
        builder: (dialogCtx) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          title: Text(
            action == 'reject' ? 'Tolak Restoran?' : 'Tangguhkan Restoran?',
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
          content: Text(
            'Konfirmasi tindakan "$action" untuk $partnerName.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogCtx).pop(false),
              child: const Text('Batal'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppTheme.errorRed),
              onPressed: () => Navigator.of(dialogCtx).pop(true),
              child: const Text('Ya, Lanjutkan'),
            ),
          ],
        ),
      );
      if (confirm != true) return;
    }

    try {
      await ref.read(apiClientProvider).patch('/admin/partners/$partnerId/$action');
      ref.invalidate(adminOverviewProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('$partnerName berhasil diperbarui ($action).')),
        );
      }
    } on DioException catch (e) {
      final msg = (e.response?.data is Map)
          ? (e.response?.data['message']?.toString() ?? 'Gagal memproses.')
          : 'Koneksi bermasalah.';
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final overview = ref.watch(adminOverviewProvider);
    final user = ref.watch(currentUserProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF9F6),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: AppTheme.primaryGreen,
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(
                Icons.shield_outlined,
                color: Colors.white,
                size: 18,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Super Admin',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -0.2,
                    ),
                  ),
                  Text(
                    user?.email ?? 'admin@foodrescue.test',
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppTheme.mutedText,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: () {
              HapticFeedback.lightImpact();
              ref.invalidate(adminOverviewProvider);
            },
            icon: const Icon(Icons.refresh_rounded, size: 21),
          ),
          IconButton(
            tooltip: 'Keluar',
            onPressed: () => ref.read(authNotifierProvider.notifier).logout(),
            icon: const Icon(
              Icons.logout_rounded,
              size: 20,
              color: AppTheme.errorRed,
            ),
          ),
        ],
      ),
      body: overview.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(
                  Icons.cloud_off_rounded,
                  size: 44,
                  color: AppTheme.mutedText,
                ),
                const SizedBox(height: 10),
                const Text(
                  'Gagal memuat data Super Admin',
                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                ),
                const SizedBox(height: 4),
                Text(
                  '$err',
                  textAlign: TextAlign.center,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, color: AppTheme.mutedText),
                ),
                const SizedBox(height: 14),
                ElevatedButton.icon(
                  onPressed: () => ref.invalidate(adminOverviewProvider),
                  icon: const Icon(Icons.refresh_rounded, size: 18),
                  label: const Text('Coba Lagi'),
                ),
              ],
            ),
          ),
        ),
        data: (data) {
          final stats = (data['stats'] as Map<String, dynamic>?) ?? const {};
          final partners = ((data['partners'] as List?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .toList();
          final orders = ((data['orders'] as List?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .toList();
          final categories = ((data['categories'] as List?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .toList();
          final dailyChart = ((data['daily_chart'] as List?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .toList();
          final statusBreakdown =
              (data['status_breakdown'] as Map<String, dynamic>?) ?? const {};

          final pages = [
            KeyedSubtree(
              key: const ValueKey(0),
              child: _buildOverviewTab(
                stats: stats,
                dailyChart: dailyChart,
                statusBreakdown: statusBreakdown,
                categories: categories,
              ),
            ),
            KeyedSubtree(
              key: const ValueKey(1),
              child: _buildPartnersTab(partners),
            ),
            KeyedSubtree(
              key: const ValueKey(2),
              child: _buildOrdersTab(orders),
            ),
          ];

          final slideForward = _tabIndex >= _previousTabIndex;

          return AnimatedSwitcher(
            duration: const Duration(milliseconds: 260),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            transitionBuilder: (child, animation) {
              final isIncoming = child.key == ValueKey(_tabIndex);
              final beginOffset = isIncoming
                  ? Offset(slideForward ? 0.06 : -0.06, 0)
                  : Offset(slideForward ? -0.06 : 0.06, 0);
              return FadeTransition(
                opacity: animation,
                child: SlideTransition(
                  position: Tween<Offset>(
                    begin: beginOffset,
                    end: Offset.zero,
                  ).animate(animation),
                  child: child,
                ),
              );
            },
            child: pages[_tabIndex],
          );
        },
      ),
      bottomNavigationBar: _AdminAnimatedBottomBar(
        currentIndex: _tabIndex,
        onTap: _selectTab,
      ),
    );
  }

  Widget _buildOverviewTab({
    required Map<String, dynamic> stats,
    required List<Map<String, dynamic>> dailyChart,
    required Map<String, dynamic> statusBreakdown,
    required List<Map<String, dynamic>> categories,
  }) {
    final pendingCount = (stats['pending_partners'] as num?)?.toInt() ?? 0;
    final approvedCount = (stats['approved_partners'] as num?)?.toInt() ?? 0;
    final totalUsers = (stats['total_users'] as num?)?.toInt() ?? 0;
    final totalOrders = (stats['total_orders'] as num?)?.toInt() ?? 0;
    final revenue = (stats['completed_revenue'] as num?)?.toInt() ?? 0;

    return RefreshIndicator(
      onRefresh: () => ref.refresh(adminOverviewProvider.future),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          // Executive Hero Revenue Card
          _FadeSlideIn(
            delayMs: 0,
            child: Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: AppTheme.primaryGreen,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: const Color(0xFF166534)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'TOTAL OMZET SELESAI',
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFFA7F3D0),
                          letterSpacing: 0.8,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: const Text(
                          'Bali Platform',
                          style: TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  TweenAnimationBuilder<int>(
                    tween: IntTween(begin: 0, end: revenue),
                    duration: const Duration(milliseconds: 780),
                    curve: Curves.easeOutCubic,
                    builder: (_, val, _) => Text(
                      formatRupiah(val),
                      style: const TextStyle(
                        fontSize: 30,
                        fontWeight: FontWeight.w900,
                        color: Colors.white,
                        letterSpacing: -0.6,
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      _HeroSubStat(
                        icon: Icons.storefront_rounded,
                        label: '$approvedCount Mitra',
                      ),
                      const SizedBox(width: 14),
                      _HeroSubStat(
                        icon: Icons.receipt_long_rounded,
                        label: '$totalOrders Order',
                      ),
                      const SizedBox(width: 14),
                      _HeroSubStat(
                        icon: Icons.people_alt_rounded,
                        label: '$totalUsers User',
                      ),
                    ],
                  ),
                  if (pendingCount > 0) ...[
                    const SizedBox(height: 14),
                    GestureDetector(
                      onTap: () {
                        setState(() => _partnerFilter = 'PENDING');
                        _selectTab(1);
                      },
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 8,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEF3C7),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.notifications_active_rounded,
                              size: 16,
                              color: Color(0xFF92400E),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                '$pendingCount restoran menunggu verifikasi',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: Color(0xFF92400E),
                                ),
                              ),
                            ),
                            const Icon(
                              Icons.arrow_forward_ios_rounded,
                              size: 12,
                              color: Color(0xFF92400E),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
          const SizedBox(height: 14),
          // 7-Day Interactive Animated Bar Chart
          _FadeSlideIn(
            delayMs: 90,
            child: AdminWeeklyBarChart(dailyData: dailyChart),
          ),
          const SizedBox(height: 14),
          // Animated Interactive Donut Chart
          _FadeSlideIn(
            delayMs: 180,
            child: AdminOrderDonutChart(
              completed: (statusBreakdown['completed'] as num?)?.toInt() ?? 0,
              active: (statusBreakdown['active'] as num?)?.toInt() ?? 0,
              cancelled: (statusBreakdown['cancelled'] as num?)?.toInt() ?? 0,
            ),
          ),
          const SizedBox(height: 16),
          // Categories breakdown
          _FadeSlideIn(
            delayMs: 260,
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: AppTheme.borderStone),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Kategori Menu Aktif',
                    style: TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.darkText,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: categories.map((cat) {
                      return Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 11,
                          vertical: 6,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFAF9F6),
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(color: AppTheme.borderStone),
                        ),
                        child: Text(
                          '${cat['name']} · ${cat['foods_count'] ?? 0}',
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.darkText,
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPartnersTab(List<Map<String, dynamic>> partners) {
    final filtered = partners.where((p) {
      final status = p['status']?.toString() ?? 'PENDING';
      if (_partnerFilter != 'ALL' && status != _partnerFilter) return false;
      if (_partnerQuery.trim().isNotEmpty) {
        final q = _partnerQuery.toLowerCase();
        final name = (p['business_name']?.toString() ?? '').toLowerCase();
        final addr = (p['address']?.toString() ?? '').toLowerCase();
        return name.contains(q) || addr.contains(q);
      }
      return true;
    }).toList();

    return RefreshIndicator(
      onRefresh: () => ref.refresh(adminOverviewProvider.future),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: TextField(
              onChanged: (v) => setState(() => _partnerQuery = v),
              decoration: InputDecoration(
                hintText: 'Cari nama restoran atau alamat Bali...',
                prefixIcon: const Icon(Icons.search_rounded, size: 20),
                isDense: true,
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppTheme.borderStone),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppTheme.borderStone),
                ),
              ),
            ),
          ),
          SizedBox(
            height: 36,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                for (final entry in const [
                  ('ALL', 'Semua'),
                  ('PENDING', 'Pending'),
                  ('APPROVED', 'Aktif'),
                  ('SUSPENDED', 'Suspend'),
                ])
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(entry.$2),
                      selected: _partnerFilter == entry.$1,
                      selectedColor: AppTheme.primaryGreen,
                      labelStyle: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: _partnerFilter == entry.$1
                            ? Colors.white
                            : AppTheme.darkText,
                      ),
                      onSelected: (_) {
                        HapticFeedback.selectionClick();
                        setState(() => _partnerFilter = entry.$1);
                      },
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: filtered.isEmpty
                ? const Center(
                    child: Text(
                      'Tidak ada restoran sesuai filter.',
                      style: TextStyle(color: AppTheme.mutedText),
                    ),
                  )
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                    itemCount: filtered.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final p = filtered[index];
                      final id = (p['id'] as num?)?.toInt() ?? 0;
                      final name = p['business_name']?.toString() ?? '-';
                      final status = p['status']?.toString() ?? 'PENDING';
                      final initial =
                          name.isNotEmpty ? name[0].toUpperCase() : 'R';

                      return Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: AppTheme.borderStone),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Container(
                                  width: 40,
                                  height: 40,
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFECFDF5),
                                    borderRadius: BorderRadius.circular(11),
                                  ),
                                  alignment: Alignment.center,
                                  child: Text(
                                    initial,
                                    style: const TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w900,
                                      color: AppTheme.primaryGreen,
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        name,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w800,
                                          fontSize: 14,
                                        ),
                                      ),
                                      if (p['address'] != null)
                                        Text(
                                          p['address'].toString(),
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            fontSize: 11.5,
                                            color: AppTheme.mutedText,
                                          ),
                                        ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 8),
                                _StatusChip(status: status),
                              ],
                            ),
                            if (status == 'PENDING' || status == 'APPROVED') ...[
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  if (status == 'PENDING') ...[
                                    Expanded(
                                      child: ElevatedButton(
                                        onPressed: () =>
                                            _partnerAction(id, name, 'approve'),
                                        child: const Text('Setujui'),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: OutlinedButton(
                                        onPressed: () =>
                                            _partnerAction(id, name, 'reject'),
                                        child: const Text('Tolak'),
                                      ),
                                    ),
                                  ] else
                                    OutlinedButton.icon(
                                      style: OutlinedButton.styleFrom(
                                        foregroundColor: AppTheme.errorRed,
                                        side: const BorderSide(
                                          color: Color(0xFFFECDD3),
                                        ),
                                      ),
                                      onPressed: () =>
                                          _partnerAction(id, name, 'suspend'),
                                      icon: const Icon(
                                        Icons.block_rounded,
                                        size: 15,
                                      ),
                                      label: const Text('Tangguhkan'),
                                    ),
                                ],
                              ),
                            ],
                          ],
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }

  Widget _buildOrdersTab(List<Map<String, dynamic>> orders) {
    final filtered = orders.where((o) {
      final st = o['status']?.toString() ?? 'PENDING';
      if (_orderFilter == 'ALL') return true;
      if (_orderFilter == 'COMPLETED') return st == 'COMPLETED';
      if (_orderFilter == 'ACTIVE') {
        return st == 'PENDING' ||
            st == 'CONFIRMED' ||
            st == 'PREPARING' ||
            st == 'READY_FOR_PICKUP';
      }
      return st == 'CANCELLED' || st == 'EXPIRED';
    }).toList();

    return RefreshIndicator(
      onRefresh: () => ref.refresh(adminOverviewProvider.future),
      child: Column(
        children: [
          const SizedBox(height: 10),
          SizedBox(
            height: 36,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                for (final entry in const [
                  ('ALL', 'Semua'),
                  ('ACTIVE', 'Aktif'),
                  ('COMPLETED', 'Selesai'),
                  ('CANCELLED', 'Batal/Exp'),
                ])
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(entry.$2),
                      selected: _orderFilter == entry.$1,
                      selectedColor: AppTheme.primaryGreen,
                      labelStyle: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: _orderFilter == entry.$1
                            ? Colors.white
                            : AppTheme.darkText,
                      ),
                      onSelected: (_) {
                        HapticFeedback.selectionClick();
                        setState(() => _orderFilter = entry.$1);
                      },
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: filtered.isEmpty
                ? const Center(
                    child: Text(
                      'Belum ada pesanan di kategori ini.',
                      style: TextStyle(color: AppTheme.mutedText),
                    ),
                  )
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                    itemCount: filtered.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final o = filtered[index];
                      final partner = o['partner'] as Map<String, dynamic>?;
                      final customer = o['customer'] as Map<String, dynamic>?;
                      final paid = o['payment_status']?.toString() == 'PAID';

                      return Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: AppTheme.borderStone),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    '#${o['order_number'] ?? '-'}',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w800,
                                      fontFamily: 'monospace',
                                      fontSize: 12.5,
                                    ),
                                  ),
                                ),
                                _StatusChip(
                                  status: o['status']?.toString() ?? 'PENDING',
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              partner?['business_name']?.toString() ?? 'Restoran',
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.darkText,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  'Pembeli: ${customer?['name'] ?? '-'}',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: AppTheme.mutedText,
                                  ),
                                ),
                                Text(
                                  '${formatRupiah((o['total'] as num?)?.toInt() ?? 0)} · ${paid ? 'Lunas' : 'Belum Bayar'}',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w800,
                                    color: paid
                                        ? AppTheme.primaryGreen
                                        : AppTheme.darkText,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}

class _HeroSubStat extends StatelessWidget {
  final IconData icon;
  final String label;

  const _HeroSubStat({required this.icon, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: const Color(0xFFA7F3D0)),
        const SizedBox(width: 5),
        Text(
          label,
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: Colors.white,
          ),
        ),
      ],
    );
  }
}

class _AdminAnimatedBottomBar extends StatelessWidget {
  final int currentIndex;
  final ValueChanged<int> onTap;

  const _AdminAnimatedBottomBar({
    required this.currentIndex,
    required this.onTap,
  });

  static const _items = [
    (Icons.insights_outlined, Icons.insights_rounded, 'Ringkasan'),
    (Icons.storefront_outlined, Icons.storefront_rounded, 'Restoran'),
    (Icons.receipt_long_outlined, Icons.receipt_long_rounded, 'Pesanan'),
  ];

  @override
  Widget build(BuildContext context) {
    final alignmentX = -1.0 + (currentIndex * (2.0 / (_items.length - 1)));

    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: AppTheme.borderStone)),
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 66,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            child: Stack(
              children: [
                // Smooth sliding emerald pill indicator
                AnimatedAlign(
                  duration: const Duration(milliseconds: 280),
                  curve: Curves.easeOutCubic,
                  alignment: Alignment(alignmentX, 0),
                  child: FractionallySizedBox(
                    widthFactor: 1 / _items.length,
                    heightFactor: 1,
                    child: Container(
                      margin: const EdgeInsets.symmetric(horizontal: 6),
                      decoration: BoxDecoration(
                        color: const Color(0xFFECFDF5),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFA7F3D0)),
                      ),
                    ),
                  ),
                ),
                Row(
                  children: List.generate(_items.length, (i) {
                    final (icon, activeIcon, label) = _items[i];
                    final selected = i == currentIndex;
                    return Expanded(
                      child: GestureDetector(
                        behavior: HitTestBehavior.opaque,
                        onTap: () => onTap(i),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            AnimatedScale(
                              scale: selected ? 1.14 : 1.0,
                              duration: const Duration(milliseconds: 240),
                              curve: Curves.easeOutBack,
                              child: Icon(
                                selected ? activeIcon : icon,
                                size: 22,
                                color: selected
                                    ? AppTheme.primaryGreen
                                    : AppTheme.mutedText,
                              ),
                            ),
                            const SizedBox(height: 3),
                            AnimatedDefaultTextStyle(
                              duration: const Duration(milliseconds: 220),
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: selected
                                    ? FontWeight.w800
                                    : FontWeight.w500,
                                color: selected
                                    ? AppTheme.primaryGreen
                                    : AppTheme.mutedText,
                              ),
                              child: Text(label),
                            ),
                          ],
                        ),
                      ),
                    );
                  }),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _FadeSlideIn extends StatefulWidget {
  final Widget child;
  final int delayMs;

  const _FadeSlideIn({required this.child, required this.delayMs});

  @override
  State<_FadeSlideIn> createState() => _FadeSlideInState();
}

class _FadeSlideInState extends State<_FadeSlideIn> {
  bool _visible = false;

  @override
  void initState() {
    super.initState();
    Future<void>.delayed(Duration(milliseconds: widget.delayMs), () {
      if (mounted) setState(() => _visible = true);
    });
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedOpacity(
      opacity: _visible ? 1 : 0,
      duration: const Duration(milliseconds: 380),
      curve: Curves.easeOutCubic,
      child: AnimatedSlide(
        offset: _visible ? Offset.zero : const Offset(0, 0.04),
        duration: const Duration(milliseconds: 380),
        curve: Curves.easeOutCubic,
        child: widget.child,
      ),
    );
  }
}

class _StatusChip extends StatelessWidget {
  final String status;

  const _StatusChip({required this.status});

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (status) {
      'APPROVED' || 'COMPLETED' || 'READY_FOR_PICKUP' => (
          const Color(0xFFDCFCE7),
          AppTheme.primaryGreen,
        ),
      'PENDING' => (const Color(0xFFFEF3C7), const Color(0xFF92400E)),
      'REJECTED' || 'SUSPENDED' || 'CANCELLED' || 'EXPIRED' => (
          const Color(0xFFFFE4E6),
          const Color(0xFF9F1239),
        ),
      _ => (const Color(0xFFE0F2FE), const Color(0xFF075985)),
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        status.replaceAll('_', ' '),
        style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: fg),
      ),
    );
  }
}
