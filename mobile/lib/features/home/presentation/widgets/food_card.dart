import 'package:flutter/material.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../shared/models/food_model.dart';

class FoodCard extends StatelessWidget {
  final Food food;
  final VoidCallback? onTap;

  const FoodCard({
    super.key,
    required this.food,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isLowStock = food.stock <= 5;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: _FoodImage(
                image: food.image,
                categoryName: food.category?.name,
                categorySlug: food.category?.slug,
                discountPercent: food.discountPercent,
                stock: food.stock,
                isLowStock: isLowStock,
                distanceKm: food.distanceKm,
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(11, 10, 11, 10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      if (food.partner != null)
                        Expanded(
                          child: Text(
                            food.partner!.businessName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.primaryGreen,
                            ),
                          ),
                        ),
                      if (food.avgRating != null) ...[
                        const SizedBox(width: 4),
                        Icon(
                          Icons.star_rounded,
                          size: 13,
                          color: Colors.amber.shade700,
                        ),
                        const SizedBox(width: 1),
                        Text(
                          food.avgRating!.toStringAsFixed(1),
                          style: const TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.darkText,
                          ),
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    food.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.darkText,
                    ),
                  ),
                  const SizedBox(height: 5),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.baseline,
                    textBaseline: TextBaseline.alphabetic,
                    children: [
                      Text(
                        formatRupiah(food.rescuePrice),
                        style: const TextStyle(
                          color: AppTheme.darkText,
                          fontWeight: FontWeight.w800,
                          fontSize: 14.5,
                        ),
                      ),
                      const SizedBox(width: 5),
                      Flexible(
                        child: Text(
                          formatRupiah(food.originalPrice),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Color(0xFFA8A29E),
                            decoration: TextDecoration.lineThrough,
                            fontSize: 10.5,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 7),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 7,
                      vertical: 3.5,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFFBEB),
                      borderRadius: BorderRadius.circular(7),
                      border: Border.all(color: const Color(0xFFFDE68A)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          Icons.schedule_rounded,
                          size: 12,
                          color: Color(0xFF92400E),
                        ),
                        const SizedBox(width: 4),
                        Flexible(
                          child: Text(
                            '${formatShortTime(food.pickupStart)}–${formatShortTime(food.pickupEnd)}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF92400E),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _FoodImage extends StatelessWidget {
  final String? image;
  final String? categoryName;
  final String? categorySlug;
  final int discountPercent;
  final int stock;
  final bool isLowStock;
  final double? distanceKm;

  const _FoodImage({
    this.image,
    this.categoryName,
    this.categorySlug,
    required this.discountPercent,
    required this.stock,
    required this.isLowStock,
    this.distanceKm,
  });

  (List<Color> colors, Color iconColor, IconData icon) _categoryVisual() {
    final slug = (categorySlug ?? categoryName ?? '').toLowerCase();
    if (slug.contains('roti') || slug.contains('kue') || slug.contains('bakery')) {
      return (
        const [Color(0xFFFEF3C7), Color(0xFFFFEDD5)],
        const Color(0xFFB45309),
        Icons.bakery_dining_rounded,
      );
    }
    if (slug.contains('manisan') || slug.contains('dessert')) {
      return (
        const [Color(0xFFFFE4E6), Color(0xFFFCE7F3)],
        const Color(0xFFBE123C),
        Icons.cake_rounded,
      );
    }
    if (slug.contains('camilan') || slug.contains('snack')) {
      return (
        const [Color(0xFFFEF9C3), Color(0xFFFEF3C7)],
        const Color(0xFFA16207),
        Icons.cookie_rounded,
      );
    }
    return (
      const [Color(0xFFD1FAE5), Color(0xFFECFDF5)],
      AppTheme.primaryGreen,
      Icons.rice_bowl_rounded,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        if (image == null || image!.isEmpty)
          _buildPlaceholder()
        else
          Image.network(
            image!,
            fit: BoxFit.cover,
            cacheWidth: 480,
            errorBuilder: (_, _, _) => _buildPlaceholder(),
            loadingBuilder: (_, child, progress) {
              if (progress == null) return child;
              return const Center(
                child: CircularProgressIndicator(strokeWidth: 2),
              );
            },
          ),
        Positioned(
          top: 8,
          left: 8,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
            decoration: BoxDecoration(
              color: AppTheme.discountRose,
              borderRadius: BorderRadius.circular(6),
            ),
            child: Text(
              '-$discountPercent%',
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                fontSize: 10.5,
              ),
            ),
          ),
        ),
        Positioned(
          top: 8,
          right: 8,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
            decoration: BoxDecoration(
              color: isLowStock
                  ? const Color(0xFFD97706)
                  : AppTheme.darkText.withValues(alpha: 0.78),
              borderRadius: BorderRadius.circular(6),
            ),
            child: Text(
              'Sisa $stock',
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w700,
                fontSize: 10,
              ),
            ),
          ),
        ),
        if (distanceKm != null)
          Positioned(
            bottom: 8,
            left: 8,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
              decoration: BoxDecoration(
                color: AppTheme.primaryGreen.withValues(alpha: 0.92),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                '${distanceKm!.toStringAsFixed(1)} km',
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                  fontSize: 10,
                ),
              ),
            ),
          ),
      ],
    );
  }

  Widget _buildPlaceholder() {
    final (colors, iconColor, icon) = _categoryVisual();
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: colors,
        ),
      ),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.78),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, size: 26, color: iconColor),
            ),
            if (categoryName != null && categoryName!.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                categoryName!,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 10.5,
                  fontWeight: FontWeight.w700,
                  color: iconColor,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
