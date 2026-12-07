import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../../core/network/api_client.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../auth/domain/auth_notifier.dart';
import '../../../home/data/food_repository.dart';
import 'barcode_scanner_screen.dart';

final partnerDashboardProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final api = ref.watch(apiClientProvider);
  final results = await Future.wait([
    api.get('/partner/dashboard'),
    api.get('/partner/orders'),
    api.get('/partner/foods'),
    api.get('/partner/profile'),
  ]);
  return {
    'stats': (results[0].data['data'] as Map<String, dynamic>?) ?? const {},
    'orders': ((results[1].data['data'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList(),
    'foods': ((results[2].data['data'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .toList(),
    'profile': (results[3].data['data'] as Map<String, dynamic>?) ?? const {},
  };
});

class PartnerDashboardScreen extends ConsumerStatefulWidget {
  const PartnerDashboardScreen({super.key});

  @override
  ConsumerState<PartnerDashboardScreen> createState() =>
      _PartnerDashboardScreenState();
}

class _PartnerDashboardScreenState
    extends ConsumerState<PartnerDashboardScreen> {
  int _tabIndex = 0;
  int _prevTabIndex = 0;
  String _orderFilter = 'ACTIVE';

  void _selectTab(int next) {
    if (next == _tabIndex) return;
    HapticFeedback.selectionClick();
    setState(() {
      _prevTabIndex = _tabIndex;
      _tabIndex = next;
    });
  }

  String _extractError(DioException e, String fallback) {
    final data = e.response?.data;
    if (data is Map) {
      final errors = data['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) return first.first.toString();
      }
      if (data['message'] != null) return data['message'].toString();
    }
    return fallback;
  }

  Future<void> _updateOrderStatus(
    int orderId,
    String nextStatus, {
    String? confirmTitle,
  }) async {
    if (confirmTitle != null) {
      final ok = await showDialog<bool>(
        context: context,
        builder: (dialogCtx) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          title: Text(
            confirmTitle,
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
          content: const Text(
            'Pesanan akan dibatalkan dan stok makanan otomatis dikembalikan ke katalog.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogCtx).pop(false),
              child: const Text('Batal'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppTheme.errorRed),
              onPressed: () => Navigator.of(dialogCtx).pop(true),
              child: const Text('Ya, Tolak'),
            ),
          ],
        ),
      );
      if (ok != true) return;
    }

    try {
      await ref.read(apiClientProvider).patch(
        '/partner/orders/$orderId/status',
        data: {'status': nextStatus},
      );
      ref.invalidate(partnerDashboardProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Status pesanan diubah ke $nextStatus.')),
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(_extractError(e, 'Gagal mengubah status.'))),
        );
      }
    }
  }

  Future<void> _openBarcodeScanner() async {
    final scannedCode = await Navigator.of(context).push<String>(
      MaterialPageRoute(builder: (_) => const BarcodeScannerScreen()),
    );
    if (scannedCode == null || scannedCode.isEmpty || !mounted) return;

    try {
      final res = await ref.read(apiClientProvider).post(
        '/partner/pickup/scan',
        data: {'pickup_code': scannedCode},
      );
      final orderData = res.data['data'] as Map<String, dynamic>?;
      final orderNo = orderData?['order_number']?.toString() ?? scannedCode;
      final customerName =
          (orderData?['customer'] as Map?)?['name']?.toString() ?? 'Pembeli';
      ref.invalidate(partnerDashboardProvider);
      if (mounted) {
        await showDialog<void>(
          context: context,
          builder: (dialogCtx) => AlertDialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(18),
            ),
            title: const Row(
              children: [
                Icon(Icons.check_circle_rounded, color: AppTheme.primaryGreen),
                SizedBox(width: 8),
                Text(
                  'Pickup Berhasil!',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
              ],
            ),
            content: Text(
              'Pesanan #$orderNo atas nama $customerName sudah terverifikasi dan selesai.',
            ),
            actions: [
              ElevatedButton(
                onPressed: () => Navigator.of(dialogCtx).pop(),
                child: const Text('OK'),
              ),
            ],
          ),
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              _extractError(e, 'Barcode tidak valid atau sudah digunakan.'),
            ),
          ),
        );
      }
    }
  }

  Future<void> _verifyPickupDialog(int orderId, String orderNumber) async {
    final controller = TextEditingController();
    final code = await showDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text(
          'Verifikasi Kode Pickup',
          style: TextStyle(fontWeight: FontWeight.w800),
        ),
        content: TextField(
          controller: controller,
          textCapitalization: TextCapitalization.characters,
          decoration: InputDecoration(
            labelText: 'Kode Pickup #$orderNumber',
            hintText: 'Masukkan 10 karakter kode pembeli',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () =>
                Navigator.of(dialogContext).pop(controller.text.trim()),
            child: const Text('Verifikasi'),
          ),
        ],
      ),
    );
    controller.dispose();

    if (code == null || code.isEmpty) return;

    try {
      await ref.read(apiClientProvider).post(
        '/partner/orders/$orderId/pickup',
        data: {'pickup_code': code},
      );
      ref.invalidate(partnerDashboardProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Pickup terverifikasi! Pesanan selesai & lunas.'),
          ),
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(_extractError(e, 'Kode pickup tidak valid.'))),
        );
      }
    }
  }

  Future<void> _showFoodFormSheet({Map<String, dynamic>? existing}) async {
    final categories = await ref.read(categoriesProvider.future);
    if (!mounted) return;

    final isEdit = existing != null;
    final foodId = (existing?['id'] as num?)?.toInt();
    final existingCatId =
        ((existing?['category'] as Map?)?['id'] as num?)?.toInt();
    final existingImageUrl = existing?['image']?.toString();

    final nameCtrl =
        TextEditingController(text: existing?['name']?.toString() ?? '');
    final descCtrl =
        TextEditingController(text: existing?['description']?.toString() ?? '');
    final origCtrl = TextEditingController(
      text: (existing?['original_price'] ?? 50000).toString(),
    );
    final rescueCtrl = TextEditingController(
      text: (existing?['rescue_price'] ?? 20000).toString(),
    );
    final stockCtrl = TextEditingController(
      text: (existing?['stock'] ?? 5).toString(),
    );
    final startCtrl = TextEditingController(
      text: formatShortTime(existing?['pickup_start']?.toString() ?? '19:00'),
    );
    final endCtrl = TextEditingController(
      text: formatShortTime(existing?['pickup_end']?.toString() ?? '22:30'),
    );
    int? selectedCatId =
        existingCatId ?? (categories.isNotEmpty ? categories.first.id : null);
    XFile? pickedImage;
    bool saving = false;

    final picker = ImagePicker();

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (sheetCtx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> pickPhoto(ImageSource source) async {
            try {
              final img = await picker.pickImage(
                source: source,
                maxWidth: 1200,
                imageQuality: 82,
              );
              if (img != null && ctx.mounted) {
                setSheetState(() => pickedImage = img);
              }
            } catch (e) {
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text('Gagal memilih foto: $e')),
                );
              }
            }
          }

          return Padding(
            padding: EdgeInsets.fromLTRB(
              20,
              16,
              20,
              MediaQuery.of(ctx).viewInsets.bottom + 20,
            ),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    isEdit ? 'Edit Menu Surplus' : 'Tambah Menu Surplus',
                    style: const TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 12),
                  // Photo picker + preview
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFAF9F6),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppTheme.borderStone),
                    ),
                    child: Row(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: SizedBox(
                            width: 68,
                            height: 68,
                            child: pickedImage != null && !kIsWeb
                                ? Image.file(
                                    File(pickedImage!.path),
                                    fit: BoxFit.cover,
                                  )
                                : (existingImageUrl != null &&
                                        existingImageUrl.isNotEmpty)
                                    ? Image.network(
                                        existingImageUrl,
                                        fit: BoxFit.cover,
                                        errorBuilder: (_, _, _) =>
                                            const _FoodThumbPlaceholder(),
                                      )
                                    : const _FoodThumbPlaceholder(),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                pickedImage != null
                                    ? 'Foto baru dipilih'
                                    : 'Foto Makanan (maks 2MB)',
                                style: const TextStyle(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Wrap(
                                spacing: 8,
                                children: [
                                  OutlinedButton.icon(
                                    style: OutlinedButton.styleFrom(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 6,
                                      ),
                                    ),
                                    onPressed: () =>
                                        pickPhoto(ImageSource.gallery),
                                    icon: const Icon(
                                      Icons.photo_library_outlined,
                                      size: 15,
                                    ),
                                    label: const Text(
                                      'Galeri',
                                      style: TextStyle(fontSize: 11.5),
                                    ),
                                  ),
                                  OutlinedButton.icon(
                                    style: OutlinedButton.styleFrom(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 6,
                                      ),
                                    ),
                                    onPressed: () =>
                                        pickPhoto(ImageSource.camera),
                                    icon: const Icon(
                                      Icons.camera_alt_outlined,
                                      size: 15,
                                    ),
                                    label: const Text(
                                      'Kamera',
                                      style: TextStyle(fontSize: 11.5),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: nameCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Nama Paket Surplus',
                      hintText: 'Contoh: Surprise Box Nasi Campur Bali',
                    ),
                  ),
                  const SizedBox(height: 10),
                  if (categories.isNotEmpty)
                    DropdownButtonFormField<int>(
                      initialValue: selectedCatId,
                      decoration: const InputDecoration(labelText: 'Kategori'),
                      items: categories
                          .map(
                            (c) => DropdownMenuItem(
                              value: c.id,
                              child: Text(c.name),
                            ),
                          )
                          .toList(),
                      onChanged: (v) => setSheetState(() => selectedCatId = v),
                    ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: origCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(
                            labelText: 'Harga Asli (Rp)',
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: rescueCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(
                            labelText: 'Harga Diskon (Rp)',
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: stockCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Stok'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: startCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Mulai (HH:mm)',
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: endCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Sampai (HH:mm)',
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: descCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: 'Deskripsi singkat (opsional)',
                    ),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            setSheetState(() => saving = true);
                            try {
                              final fields = <String, dynamic>{
                                'category_id': selectedCatId,
                                'name': nameCtrl.text.trim(),
                                'description': descCtrl.text.trim(),
                                'original_price':
                                    int.tryParse(origCtrl.text.trim()) ?? 0,
                                'rescue_price':
                                    int.tryParse(rescueCtrl.text.trim()) ?? 0,
                                'stock':
                                    int.tryParse(stockCtrl.text.trim()) ?? 1,
                                'pickup_start': startCtrl.text.trim(),
                                'pickup_end': endCtrl.text.trim(),
                              };
                              if (isEdit) {
                                fields['_method'] = 'PUT';
                              }
                              if (pickedImage != null) {
                                fields['image'] = await MultipartFile.fromFile(
                                  pickedImage!.path,
                                  filename: pickedImage!.name,
                                );
                              }

                              final formData = FormData.fromMap(fields);
                              final endpoint = isEdit
                                  ? '/partner/foods/$foodId'
                                  : '/partner/foods';
                              await ref.read(apiClientProvider).post(
                                    endpoint,
                                    data: formData,
                                    options: Options(
                                      contentType: 'multipart/form-data',
                                    ),
                                  );

                              ref.invalidate(partnerDashboardProvider);
                              if (ctx.mounted) Navigator.of(ctx).pop();
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(
                                      isEdit
                                          ? 'Menu surplus berhasil diperbarui!'
                                          : 'Menu surplus berhasil dipublikasikan!',
                                    ),
                                  ),
                                );
                              }
                            } on DioException catch (e) {
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(
                                      _extractError(e, 'Gagal menyimpan menu.'),
                                    ),
                                  ),
                                );
                              }
                            } finally {
                              if (ctx.mounted) {
                                setSheetState(() => saving = false);
                              }
                            }
                          },
                    child: Text(
                      saving
                          ? 'Menyimpan...'
                          : (isEdit ? 'Simpan Perubahan' : 'Publikasikan Menu'),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );

    nameCtrl.dispose();
    descCtrl.dispose();
    origCtrl.dispose();
    rescueCtrl.dispose();
    stockCtrl.dispose();
    startCtrl.dispose();
    endCtrl.dispose();
  }

  Future<void> _restockFood(int foodId, int currentStock) async {
    try {
      await ref.read(apiClientProvider).put(
        '/partner/foods/$foodId',
        data: {'stock': currentStock + 5, 'status': 'AVAILABLE'},
      );
      ref.invalidate(partnerDashboardProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Stok ditambah +5 porsi & dibuka kembali.'),
          ),
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(_extractError(e, 'Gagal menambah stok.'))),
        );
      }
    }
  }

  Future<void> _deleteFood(int foodId, String name) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text('Hapus Menu?'),
        content: Text('Yakin ingin menghapus "$name"?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.errorRed),
            onPressed: () => Navigator.of(dialogCtx).pop(true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    try {
      await ref.read(apiClientProvider).delete('/partner/foods/$foodId');
      ref.invalidate(partnerDashboardProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('"$name" berhasil dihapus.')),
        );
      }
    } on DioException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(_extractError(e, 'Gagal menghapus menu.'))),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final dataAsync = ref.watch(partnerDashboardProvider);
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
                Icons.storefront_rounded,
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
                    'Dashboard Restoran',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  Text(
                    user?.name ?? user?.email ?? 'Mitra FoodRescue',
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
            tooltip: 'Scan Barcode Pickup',
            onPressed: _openBarcodeScanner,
            icon: const Icon(
              Icons.qr_code_scanner_rounded,
              size: 22,
              color: AppTheme.primaryGreen,
            ),
          ),
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: () {
              HapticFeedback.lightImpact();
              ref.invalidate(partnerDashboardProvider);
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
      floatingActionButton: _tabIndex == 1
          ? FloatingActionButton.extended(
              backgroundColor: AppTheme.primaryGreen,
              foregroundColor: Colors.white,
              onPressed: () => _showFoodFormSheet(),
              icon: const Icon(Icons.add_rounded),
              label: const Text(
                'Tambah Menu',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            )
          : null,
      body: dataAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Text('Gagal memuat dashboard restoran'),
              const SizedBox(height: 8),
              ElevatedButton(
                onPressed: () => ref.invalidate(partnerDashboardProvider),
                child: const Text('Coba Lagi'),
              ),
            ],
          ),
        ),
        data: (data) {
          final stats = (data['stats'] as Map<String, dynamic>?) ?? const {};
          final orders =
              (data['orders'] as List<Map<String, dynamic>>?) ?? const [];
          final foods =
              (data['foods'] as List<Map<String, dynamic>>?) ?? const [];
          final profile =
              (data['profile'] as Map<String, dynamic>?) ?? const {};

          final pages = [
            KeyedSubtree(
              key: const ValueKey(0),
              child: _buildOrdersTab(stats, orders),
            ),
            KeyedSubtree(
              key: const ValueKey(1),
              child: _buildFoodsTab(foods),
            ),
            KeyedSubtree(
              key: const ValueKey(2),
              child: _buildStoreProfileTab(profile),
            ),
          ];

          final forward = _tabIndex >= _prevTabIndex;

          return AnimatedSwitcher(
            duration: const Duration(milliseconds: 240),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            transitionBuilder: (child, anim) {
              final incoming = child.key == ValueKey(_tabIndex);
              final begin = incoming
                  ? Offset(forward ? 0.06 : -0.06, 0)
                  : Offset(forward ? -0.06 : 0.06, 0);
              return FadeTransition(
                opacity: anim,
                child: SlideTransition(
                  position: Tween(begin: begin, end: Offset.zero).animate(anim),
                  child: child,
                ),
              );
            },
            child: pages[_tabIndex],
          );
        },
      ),
      bottomNavigationBar: _PartnerAnimatedBottomBar(
        currentIndex: _tabIndex,
        onTap: _selectTab,
      ),
    );
  }

  Widget _buildOrdersTab(
    Map<String, dynamic> stats,
    List<Map<String, dynamic>> orders,
  ) {
    final filtered = orders.where((o) {
      final st = o['status']?.toString() ?? 'PENDING';
      if (_orderFilter == 'ALL') return true;
      if (_orderFilter == 'COMPLETED') return st == 'COMPLETED';
      return st == 'PENDING' ||
          st == 'CONFIRMED' ||
          st == 'PREPARING' ||
          st == 'READY_FOR_PICKUP';
    }).toList();

    return RefreshIndicator(
      onRefresh: () => ref.refresh(partnerDashboardProvider.future),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppTheme.primaryGreen,
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'OMZET HARI INI',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFFA7F3D0),
                    letterSpacing: 0.7,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  formatRupiah((stats['revenue_today'] as num?)?.toInt() ?? 0),
                  style: const TextStyle(
                    fontSize: 26,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    _HeroPill('${stats['orders_today'] ?? 0} order hari ini'),
                    const SizedBox(width: 8),
                    _HeroPill('${stats['food_rescued'] ?? 0} porsi terselamatkan'),
                    const SizedBox(width: 8),
                    _HeroPill('${stats['active_foods'] ?? 0} menu aktif'),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            children: [
              for (final entry in const [
                ('ACTIVE', 'Perlu Diproses'),
                ('ALL', 'Semua'),
                ('COMPLETED', 'Selesai'),
              ])
                ChoiceChip(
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
            ],
          ),
          const SizedBox(height: 10),
          if (filtered.isEmpty)
            Container(
              padding: const EdgeInsets.all(28),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppTheme.borderStone),
              ),
              child: const Text(
                'Belum ada pesanan di kategori ini.',
                textAlign: TextAlign.center,
                style: TextStyle(color: AppTheme.mutedText),
              ),
            )
          else
            ...filtered.map((o) {
              final id = (o['id'] as num?)?.toInt() ?? 0;
              final orderNo = o['order_number']?.toString() ?? '-';
              final status = o['status']?.toString() ?? 'PENDING';
              final paid = o['payment_status']?.toString() == 'PAID';
              final customer = o['customer'] as Map<String, dynamic>?;
              final items = ((o['items'] as List?) ?? const [])
                  .whereType<Map<String, dynamic>>()
                  .toList();

              return Container(
                margin: const EdgeInsets.only(bottom: 10),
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
                            '#$orderNo',
                            style: const TextStyle(
                              fontWeight: FontWeight.w800,
                              fontFamily: 'monospace',
                              fontSize: 12.5,
                            ),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: paid
                                ? const Color(0xFFDCFCE7)
                                : const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            paid ? 'Lunas' : 'Belum Bayar',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              color: paid
                                  ? AppTheme.primaryGreen
                                  : const Color(0xFF92400E),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${customer?['name'] ?? 'Pembeli'} · ${status.replaceAll('_', ' ')}',
                      style: const TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.darkText,
                      ),
                    ),
                    if (items.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      ...items.map(
                        (item) => Text(
                          '• ${item['quantity'] ?? 1}x ${item['food_name'] ?? 'Menu'}',
                          style: const TextStyle(
                            fontSize: 12.5,
                            color: AppTheme.mutedText,
                          ),
                        ),
                      ),
                    ],
                    const SizedBox(height: 10),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          formatRupiah((o['total'] as num?)?.toInt() ?? 0),
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.primaryGreen,
                          ),
                        ),
                        if (status == 'PENDING')
                          Wrap(
                            spacing: 8,
                            children: [
                              OutlinedButton(
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppTheme.errorRed,
                                  side: const BorderSide(
                                    color: Color(0xFFFECDD3),
                                  ),
                                ),
                                onPressed: () => _updateOrderStatus(
                                  id,
                                  'CANCELLED',
                                  confirmTitle: 'Tolak Pesanan #$orderNo?',
                                ),
                                child: const Text('Tolak'),
                              ),
                              ElevatedButton(
                                onPressed: () =>
                                    _updateOrderStatus(id, 'CONFIRMED'),
                                child: const Text('Konfirmasi'),
                              ),
                            ],
                          )
                        else if (status == 'READY_FOR_PICKUP' ||
                            (paid &&
                                (status == 'CONFIRMED' ||
                                    status == 'PREPARING')))
                          Wrap(
                            spacing: 8,
                            children: [
                              ElevatedButton.icon(
                                onPressed: _openBarcodeScanner,
                                icon: const Icon(
                                  Icons.qr_code_scanner_rounded,
                                  size: 16,
                                ),
                                label: const Text('Scan Barcode'),
                              ),
                              if (status == 'CONFIRMED')
                                OutlinedButton(
                                  onPressed: () =>
                                      _updateOrderStatus(id, 'PREPARING'),
                                  child: const Text('Siapkan'),
                                )
                              else if (status == 'PREPARING')
                                OutlinedButton(
                                  onPressed: () => _updateOrderStatus(
                                    id,
                                    'READY_FOR_PICKUP',
                                  ),
                                  child: const Text('Siap Ambil'),
                                )
                              else
                                OutlinedButton(
                                  onPressed: () =>
                                      _verifyPickupDialog(id, orderNo),
                                  child: const Text('Input Kode'),
                                ),
                            ],
                          )
                        else if (status == 'CONFIRMED')
                          ElevatedButton(
                            onPressed: () =>
                                _updateOrderStatus(id, 'PREPARING'),
                            child: const Text('Siapkan'),
                          )
                        else if (status == 'PREPARING')
                          ElevatedButton(
                            onPressed: () =>
                                _updateOrderStatus(id, 'READY_FOR_PICKUP'),
                            child: const Text('Siap Diambil'),
                          ),
                      ],
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildFoodsTab(List<Map<String, dynamic>> foods) {
    return RefreshIndicator(
      onRefresh: () => ref.refresh(partnerDashboardProvider.future),
      child: foods.isEmpty
          ? ListView(
              padding: const EdgeInsets.all(32),
              children: const [
                SizedBox(height: 60),
                Center(
                  child: Text(
                    'Belum ada menu surplus. Tekan "+ Tambah Menu" di bawah.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.mutedText),
                  ),
                ),
              ],
            )
          : ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 88),
              itemCount: foods.length,
              separatorBuilder: (_, _) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final f = foods[index];
                final id = (f['id'] as num?)?.toInt() ?? 0;
                final name = f['name']?.toString() ?? '-';
                final stock = (f['stock'] as num?)?.toInt() ?? 0;
                final status = f['status']?.toString() ?? '';
                final img = f['image']?.toString();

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
                          ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: SizedBox(
                              width: 58,
                              height: 58,
                              child: (img != null && img.isNotEmpty)
                                  ? Image.network(
                                      img,
                                      fit: BoxFit.cover,
                                      errorBuilder: (_, _, _) =>
                                          const _FoodThumbPlaceholder(),
                                    )
                                  : const _FoodThumbPlaceholder(),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Expanded(
                                      child: Text(
                                        name,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w800,
                                          fontSize: 14,
                                        ),
                                      ),
                                    ),
                                    Text(
                                      status,
                                      style: TextStyle(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w800,
                                        color: status == 'AVAILABLE'
                                            ? AppTheme.primaryGreen
                                            : AppTheme.mutedText,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 3),
                                Text(
                                  '${formatRupiah((f['rescue_price'] as num?)?.toInt() ?? 0)} · Sisa $stock porsi',
                                  style: const TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w700,
                                    color: AppTheme.primaryGreen,
                                  ),
                                ),
                                Text(
                                  'Ambil ${formatShortTime(f['pickup_start']?.toString() ?? '')} – ${formatShortTime(f['pickup_end']?.toString() ?? '')}',
                                  style: const TextStyle(
                                    fontSize: 11.5,
                                    color: AppTheme.mutedText,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Wrap(
                        spacing: 8,
                        children: [
                          OutlinedButton.icon(
                            onPressed: () => _showFoodFormSheet(existing: f),
                            icon: const Icon(Icons.edit_outlined, size: 15),
                            label: const Text('Edit & Foto'),
                          ),
                          OutlinedButton.icon(
                            onPressed: () => _restockFood(id, stock),
                            icon: const Icon(Icons.add_box_outlined, size: 15),
                            label: const Text('+5 Stok'),
                          ),
                          OutlinedButton.icon(
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppTheme.errorRed,
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                            ),
                            onPressed: () => _deleteFood(id, name),
                            icon: const Icon(Icons.delete_outline, size: 15),
                            label: const Text('Hapus'),
                          ),
                        ],
                      ),
                    ],
                  ),
                );
              },
            ),
    );
  }

  Widget _buildStoreProfileTab(Map<String, dynamic> profile) {
    final status = profile['status']?.toString() ?? 'PENDING';
    return RefreshIndicator(
      onRefresh: () => ref.refresh(partnerDashboardProvider.future),
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: AppTheme.borderStone),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        profile['business_name']?.toString() ?? 'Restoran Mitra',
                        style: const TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: status == 'APPROVED'
                            ? const Color(0xFFDCFCE7)
                            : const Color(0xFFFEF3C7),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        status,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          color: status == 'APPROVED'
                              ? AppTheme.primaryGreen
                              : const Color(0xFF92400E),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                _InfoRow(
                  icon: Icons.location_on_outlined,
                  label: 'Alamat',
                  value: profile['address']?.toString() ?? '-',
                ),
                const SizedBox(height: 8),
                _InfoRow(
                  icon: Icons.schedule_outlined,
                  label: 'Jam Operasional',
                  value:
                      '${formatShortTime(profile['opening_time']?.toString() ?? '10:00')} – ${formatShortTime(profile['closing_time']?.toString() ?? '22:00')}',
                ),
                const SizedBox(height: 8),
                _InfoRow(
                  icon: Icons.map_outlined,
                  label: 'Google Maps',
                  value: profile['google_maps_url']?.toString() ??
                      'Otomatis dari koordinat',
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 17, color: AppTheme.primaryGreen),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: const TextStyle(
                  fontSize: 11,
                  color: AppTheme.mutedText,
                  fontWeight: FontWeight.w600,
                ),
              ),
              Text(
                value,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.darkText,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _FoodThumbPlaceholder extends StatelessWidget {
  const _FoodThumbPlaceholder();

  @override
  Widget build(BuildContext context) {
    return Container(
      color: const Color(0xFFECFDF5),
      alignment: Alignment.center,
      child: const Icon(
        Icons.fastfood_rounded,
        color: AppTheme.primaryGreen,
        size: 26,
      ),
    );
  }
}

class _HeroPill extends StatelessWidget {
  final String text;

  const _HeroPill(this.text);

  @override
  Widget build(BuildContext context) {
    return Flexible(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.14),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Text(
          text,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontSize: 10.5,
            fontWeight: FontWeight.w700,
            color: Colors.white,
          ),
        ),
      ),
    );
  }
}

class _PartnerAnimatedBottomBar extends StatelessWidget {
  final int currentIndex;
  final ValueChanged<int> onTap;

  const _PartnerAnimatedBottomBar({
    required this.currentIndex,
    required this.onTap,
  });

  static const _items = [
    (Icons.receipt_long_outlined, Icons.receipt_long_rounded, 'Pesanan'),
    (Icons.restaurant_menu_outlined, Icons.restaurant_menu_rounded, 'Menu'),
    (Icons.store_outlined, Icons.store_rounded, 'Profil Toko'),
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
