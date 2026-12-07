import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/network/api_client.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../shared/models/food_model.dart';
import '../../../../shared/widgets/location_map_preview.dart';
import '../../../favorites/data/favorite_repository.dart';
import '../../../orders/data/order_repository.dart';
import '../../../orders/domain/cart_notifier.dart';
import '../../data/food_repository.dart';

class FoodDetailScreen extends ConsumerStatefulWidget {
  final int foodId;

  const FoodDetailScreen({super.key, required this.foodId});

  @override
  ConsumerState<FoodDetailScreen> createState() => _FoodDetailScreenState();
}

class _FoodDetailScreenState extends ConsumerState<FoodDetailScreen> {
  int _quantity = 1;
  Food? _food;
  bool _loading = true;
  bool _submitting = false;
  bool _isFavorite = false;
  bool _togglingFav = false;
  List<Map<String, dynamic>> _reviews = const [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    try {
      final results = await Future.wait<dynamic>([
        ref.read(foodRepositoryProvider).getFood(widget.foodId),
        ref.read(favoriteRepositoryProvider).getFavorites(),
        ref.read(apiClientProvider).get('/foods/${widget.foodId}/reviews'),
      ]);

      final food = results[0] as Food;
      final favorites = results[1] as List<Food>;
      final reviewRes = results[2];
      final reviewData = (reviewRes.data['data'] as List?) ?? const [];

      if (!mounted) return;
      setState(() {
        _food = food;
        _isFavorite = favorites.any((item) => item.id == food.id);
        _reviews = reviewData.cast<Map<String, dynamic>>();
      });
    } on Object {
      if (!mounted) return;
      setState(() => _food = null);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  static const _mapsChannel = MethodChannel('id.foodrescue/maps');

  Future<void> _openGoogleMaps(FoodPartner partner) async {
    final url = (partner.googleMapsUrl != null &&
            partner.googleMapsUrl!.isNotEmpty)
        ? partner.googleMapsUrl!
        : (partner.latitude != null && partner.longitude != null)
            ? 'https://www.google.com/maps/dir/?api=1&destination=${partner.latitude},${partner.longitude}'
            : 'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('${partner.businessName} ${partner.address ?? 'Bali'}')}';

    try {
      await _mapsChannel.invokeMethod<bool>('openUrl', {'url': url});
    } on Object {
      await Clipboard.setData(ClipboardData(text: url));
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Link Google Maps disalin ke clipboard.'),
        ),
      );
    }
  }

  Future<void> _toggleFavorite() async {
    if (_food == null || _togglingFav) return;
    setState(() => _togglingFav = true);
    try {
      final repo = ref.read(favoriteRepositoryProvider);
      if (_isFavorite) {
        await repo.removeFavorite(_food!.id);
      } else {
        await repo.addFavorite(_food!.id);
      }
      ref.invalidate(favoritesProvider);
      if (!mounted) return;
      setState(() => _isFavorite = !_isFavorite);
    } finally {
      if (mounted) setState(() => _togglingFav = false);
    }
  }

  Future<void> _placeOrder() async {
    if (_food == null || _submitting) return;
    setState(() => _submitting = true);
    try {
      final repo = ref.read(orderRepositoryProvider);
      final order =
          await repo.createOrder(foodId: _food!.id, quantity: _quantity);
      ref.invalidate(ordersProvider);
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: const Text('Pesanan Berhasil Dibuat'),
          content: Text(
            'Order #${order.orderNumber} sudah masuk ke restoran. Tunggu konfirmasi & kode pickup di halaman Pesanan.',
          ),
          actions: [
            ElevatedButton(
              onPressed: () => Navigator.of(dialogContext).pop(),
              child: const Text('Lihat Pesanan'),
            ),
          ],
        ),
      );
      if (mounted) context.go('/orders');
    } on DioException catch (e) {
      final serverMsg = (e.response?.data is Map)
          ? (e.response?.data['message']?.toString() ?? 'Pesanan tidak dapat diproses.')
          : 'Koneksi bermasalah. Coba lagi.';
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(serverMsg)),
      );
      _loadData();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal membuat pesanan: $e')),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }
    if (_food == null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Detail Makanan')),
        body: const Center(child: Text('Makanan tidak ditemukan')),
      );
    }

    final food = _food!;
    final savingsPerItem = (food.originalPrice - food.rescuePrice).clamp(0, food.originalPrice);
    final totalPrice = food.rescuePrice * _quantity;

    return Scaffold(
      body: CustomScrollView(
        slivers: [
          SliverAppBar(
            expandedHeight: 230,
            pinned: true,
            backgroundColor: Colors.white,
            leading: Padding(
              padding: const EdgeInsets.all(8),
              child: Material(
                color: Colors.white.withValues(alpha: 0.92),
                shape: const CircleBorder(),
                child: IconButton(
                  icon: const Icon(Icons.arrow_back, size: 20),
                  onPressed: () => context.pop(),
                ),
              ),
            ),
            actions: [
              Padding(
                padding: const EdgeInsets.all(8),
                child: Material(
                  color: Colors.white.withValues(alpha: 0.92),
                  shape: const CircleBorder(),
                  child: IconButton(
                    onPressed: _togglingFav ? null : _toggleFavorite,
                    icon: Icon(
                      _isFavorite ? Icons.favorite : Icons.favorite_border,
                      color: _isFavorite ? AppTheme.discountRose : AppTheme.darkText,
                      size: 20,
                    ),
                  ),
                ),
              ),
            ],
            flexibleSpace: FlexibleSpaceBar(
              background: Stack(
                fit: StackFit.expand,
                children: [
                  if (food.image != null && food.image!.isNotEmpty)
                    Image.network(
                      food.image!,
                      fit: BoxFit.cover,
                      cacheWidth: 900,
                      errorBuilder: (_, _, _) => _heroPlaceholder(food),
                    )
                  else
                    _heroPlaceholder(food),
                  Positioned(
                    bottom: 12,
                    left: 16,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: AppTheme.discountRose,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'Hemat ${food.discountPercent}%',
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      _Pill(
                        icon: Icons.schedule,
                        text:
                            'Ambil ${formatShortTime(food.pickupStart)} – ${formatShortTime(food.pickupEnd)}',
                        bg: const Color(0xFFFFFBEB),
                        fg: const Color(0xFF92400E),
                        border: const Color(0xFFFDE68A),
                      ),
                      _Pill(
                        icon: Icons.inventory_2_outlined,
                        text: 'Sisa ${food.stock} porsi',
                        bg: const Color(0xFFECFDF5),
                        fg: AppTheme.primaryGreen,
                        border: const Color(0xFFA7F3D0),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    food.name,
                    style: const TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.darkText,
                      letterSpacing: -0.3,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.baseline,
                    textBaseline: TextBaseline.alphabetic,
                    children: [
                      Text(
                        formatRupiah(food.rescuePrice),
                        style: const TextStyle(
                          fontSize: 24,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.primaryGreen,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        formatRupiah(food.originalPrice),
                        style: const TextStyle(
                          fontSize: 14,
                          color: Color(0xFFA8A29E),
                          decoration: TextDecoration.lineThrough,
                        ),
                      ),
                    ],
                  ),
                  if (savingsPerItem > 0) ...[
                    const SizedBox(height: 2),
                    Text(
                      'Anda hemat ${formatRupiah(savingsPerItem)} per porsi',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primaryGreen,
                      ),
                    ),
                  ],
                  if (food.description.isNotEmpty) ...[
                    const SizedBox(height: 14),
                    Text(
                      food.description,
                      style: const TextStyle(
                        fontSize: 14,
                        color: AppTheme.mutedText,
                        height: 1.5,
                      ),
                    ),
                  ],
                  if (food.partner != null) ...[
                    const SizedBox(height: 18),
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: AppTheme.borderStone),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            children: [
                              Container(
                                width: 42,
                                height: 42,
                                decoration: BoxDecoration(
                                  color: const Color(0xFFECFDF5),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: const Icon(
                                  Icons.storefront_rounded,
                                  color: AppTheme.primaryGreen,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      food.partner!.businessName,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w700,
                                        fontSize: 14,
                                      ),
                                    ),
                                    if (food.partner!.address != null)
                                      Text(
                                        food.partner!.address!,
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          fontSize: 12,
                                          color: AppTheme.mutedText,
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          if (food.partner!.latitude != null &&
                              food.partner!.longitude != null) ...[
                            LocationMapPreview(
                              latitude: food.partner!.latitude!,
                              longitude: food.partner!.longitude!,
                              label: food.partner!.businessName,
                              onOpenMaps: () => _openGoogleMaps(food.partner!),
                            ),
                            const SizedBox(height: 10),
                          ],
                          OutlinedButton.icon(
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppTheme.primaryGreen,
                              backgroundColor: const Color(0xFFECFDF5),
                              side: const BorderSide(color: Color(0xFFA7F3D0)),
                              padding: const EdgeInsets.symmetric(vertical: 10),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                              ),
                            ),
                            onPressed: () => _openGoogleMaps(food.partner!),
                            icon: const Icon(Icons.map_outlined, size: 18),
                            label: const Text(
                              'Buka Lokasi di Google Maps',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 22),
                  const Text(
                    'Ulasan Pembeli',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 8),
                  if (_reviews.isEmpty)
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppTheme.borderStone),
                      ),
                      child: const Text(
                        'Belum ada ulasan untuk menu ini.',
                        style: TextStyle(fontSize: 13, color: AppTheme.mutedText),
                      ),
                    )
                  else
                    ..._reviews.map((review) {
                      final userName =
                          (review['user'] as Map?)?['name']?.toString() ??
                              'Pembeli';
                      final rating = (review['rating'] as num?)?.toInt() ?? 0;
                      final comment = review['comment']?.toString() ?? '';
                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: AppTheme.borderStone),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    userName,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                      fontSize: 13,
                                    ),
                                  ),
                                ),
                                Icon(
                                  Icons.star_rounded,
                                  size: 16,
                                  color: Colors.amber.shade700,
                                ),
                                const SizedBox(width: 2),
                                Text(
                                  '$rating/5',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                    fontSize: 12,
                                  ),
                                ),
                              ],
                            ),
                            if (comment.isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(
                                comment,
                                style: const TextStyle(
                                  fontSize: 13,
                                  color: AppTheme.mutedText,
                                ),
                              ),
                            ],
                          ],
                        ),
                      );
                    }),
                  const SizedBox(height: 24),
                ],
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Container(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(top: BorderSide(color: AppTheme.borderStone)),
          ),
          child: Row(
            children: [
              Container(
                decoration: BoxDecoration(
                  border: Border.all(color: AppTheme.borderStone),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  children: [
                    IconButton(
                      visualDensity: VisualDensity.compact,
                      icon: const Icon(Icons.remove, size: 18),
                      onPressed: _quantity > 1
                          ? () => setState(() => _quantity--)
                          : null,
                    ),
                    Text(
                      '$_quantity',
                      style: const TextStyle(
                        fontWeight: FontWeight.w800,
                        fontSize: 15,
                      ),
                    ),
                    IconButton(
                      visualDensity: VisualDensity.compact,
                      icon: const Icon(Icons.add, size: 18),
                      onPressed: _quantity < food.stock
                          ? () => setState(() => _quantity++)
                          : null,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              OutlinedButton(
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppTheme.primaryGreen,
                  side: const BorderSide(color: AppTheme.primaryGreen),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 14,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                onPressed: () {
                  final switched = ref
                      .read(cartProvider.notifier)
                      .addFood(food, quantity: _quantity);
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text(
                        switched
                            ? 'Keranjang diperbarui untuk ${food.partner?.businessName ?? 'restoran ini'}.'
                            : '${food.name} ditambahkan ke keranjang.',
                      ),
                      action: SnackBarAction(
                        label: 'Lihat',
                        onPressed: () => context.push('/cart'),
                      ),
                    ),
                  );
                },
                child: const Icon(Icons.add_shopping_cart_rounded, size: 19),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: ElevatedButton(
                  onPressed: _submitting ? null : _placeOrder,
                  child: _submitting
                      ? const SizedBox(
                          height: 18,
                          width: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : Text('Pesan · ${formatRupiah(totalPrice)}'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _heroPlaceholder(Food food) {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFFD1FAE5), Color(0xFFFEF3C7)],
        ),
      ),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.restaurant_menu_rounded,
              size: 42,
              color: AppTheme.primaryGreen,
            ),
            const SizedBox(height: 8),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: Text(
                food.name,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  fontSize: 18,
                  color: AppTheme.primaryGreen,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  final IconData icon;
  final String text;
  final Color bg;
  final Color fg;
  final Color border;

  const _Pill({
    required this.icon,
    required this.text,
    required this.bg,
    required this.fg,
    required this.border,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: border),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: fg),
          const SizedBox(width: 5),
          Text(
            text,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: fg,
            ),
          ),
        ],
      ),
    );
  }
}
