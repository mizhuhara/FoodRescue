import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../shared/models/food_model.dart';
import '../../data/food_repository.dart';

class CategoryIconRow extends ConsumerWidget {
  const CategoryIconRow({super.key});

  IconData _iconFor(String? slug, String name) {
    final s = '${slug ?? ''} $name'.toLowerCase();
    if (s.contains('seafood') || s.contains('grill')) {
      return Icons.set_meal_rounded;
    }
    if (s.contains('roti') || s.contains('kue') || s.contains('bakery')) {
      return Icons.bakery_dining_rounded;
    }
    if (s.contains('cafe') || s.contains('kopi') || s.contains('western')) {
      return Icons.local_cafe_rounded;
    }
    if (s.contains('manisan') || s.contains('dessert')) {
      return Icons.cake_rounded;
    }
    if (s.contains('camilan') || s.contains('snack')) {
      return Icons.cookie_rounded;
    }
    return Icons.rice_bowl_rounded;
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final categoriesAsync = ref.watch(categoriesProvider);
    final selectedId = ref.watch(foodCategoryIdProvider);

    return categoriesAsync.when(
      data: (categories) {
        if (categories.isEmpty) return const SizedBox.shrink();
        return SizedBox(
          height: 86,
          child: ListView.separated(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
            scrollDirection: Axis.horizontal,
            itemCount: categories.length + 1,
            separatorBuilder: (_, _) => const SizedBox(width: 12),
            itemBuilder: (context, index) {
              final isAll = index == 0;
              final cat = isAll ? null : categories[index - 1];
              final isSelected =
                  isAll ? selectedId == null : selectedId == cat!.id;
              final label = isAll ? 'Semua' : cat!.name;
              final icon = isAll
                  ? Icons.grid_view_rounded
                  : _iconFor(cat!.slug, cat.name);

              return GestureDetector(
                onTap: () {
                  ref.read(foodCategoryIdProvider.notifier).state =
                      isAll ? null : cat!.id;
                },
                child: SizedBox(
                  width: 64,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      AnimatedContainer(
                        duration: const Duration(milliseconds: 180),
                        width: 48,
                        height: 48,
                        decoration: BoxDecoration(
                          color: isSelected
                              ? AppTheme.primaryGreen
                              : Colors.white,
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: isSelected
                                ? AppTheme.primaryGreen
                                : AppTheme.borderStone,
                          ),
                        ),
                        child: Icon(
                          icon,
                          size: 22,
                          color: isSelected
                              ? Colors.white
                              : AppTheme.primaryGreen,
                        ),
                      ),
                      const SizedBox(height: 5),
                      Text(
                        label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight:
                              isSelected ? FontWeight.w800 : FontWeight.w600,
                          color: isSelected
                              ? AppTheme.primaryGreen
                              : AppTheme.mutedText,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        );
      },
      loading: () => const SizedBox.shrink(),
      error: (_, _) => const SizedBox.shrink(),
    );
  }
}

class FlashRescueStrip extends StatelessWidget {
  final List<Food> foods;

  const FlashRescueStrip({super.key, required this.foods});

  @override
  Widget build(BuildContext context) {
    final urgent = foods.where((f) => f.stock <= 5).take(6).toList();
    if (urgent.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                decoration: BoxDecoration(
                  color: AppTheme.discountRose,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: const Text(
                  '⚡ FLASH',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              const Text(
                'Segera Habis Menjelang Tutup',
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.darkText,
                ),
              ),
            ],
          ),
        ),
        SizedBox(
          height: 88,
          child: ListView.separated(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            scrollDirection: Axis.horizontal,
            itemCount: urgent.length,
            separatorBuilder: (_, _) => const SizedBox(width: 10),
            itemBuilder: (context, index) {
              final food = urgent[index];
              return InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () => context.push('/food/${food.id}'),
                child: Container(
                  width: 224,
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFF1F2),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFFECDD3)),
                  ),
                  child: Row(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: SizedBox(
                          width: 56,
                          height: 56,
                          child: (food.image != null && food.image!.isNotEmpty)
                              ? Image.network(
                                  food.image!,
                                  fit: BoxFit.cover,
                                  cacheWidth: 160,
                                  errorBuilder: (_, _, _) => Container(
                                    color: const Color(0xFFFFE4E6),
                                    child: const Icon(
                                      Icons.local_fire_department_rounded,
                                      color: AppTheme.discountRose,
                                    ),
                                  ),
                                )
                              : Container(
                                  color: const Color(0xFFFFE4E6),
                                  child: const Icon(
                                    Icons.local_fire_department_rounded,
                                    color: AppTheme.discountRose,
                                  ),
                                ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Sisa ${food.stock} · -${food.discountPercent}%',
                              style: const TextStyle(
                                fontSize: 10.5,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.discountRose,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              food.name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.darkText,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${formatRupiah(food.rescuePrice)} · ${formatShortTime(food.pickupEnd)}',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.primaryGreen,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }
}

class PartnerSpotlightStrip extends ConsumerWidget {
  final List<Food> foods;

  const PartnerSpotlightStrip({super.key, required this.foods});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final activeSearch = ref.watch(foodSearchQueryProvider);
    final seen = <int, (FoodPartner partner, String? photo)>{};

    for (final food in foods) {
      final partner = food.partner;
      if (partner == null) continue;
      if (!seen.containsKey(partner.id)) {
        seen[partner.id] = (partner, food.image);
      } else if (seen[partner.id]!.$2 == null && food.image != null) {
        seen[partner.id] = (partner, food.image);
      }
    }

    final partners = seen.values.take(10).toList(growable: false);
    if (partners.length <= 1) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Restoran Mitra Pilihan',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.darkText,
                ),
              ),
              if (activeSearch.isNotEmpty)
                GestureDetector(
                  onTap: () {
                    ref.read(foodSearchQueryProvider.notifier).state = '';
                  },
                  child: const Text(
                    'Reset',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.primaryGreen,
                    ),
                  ),
                ),
            ],
          ),
        ),
        SizedBox(
          height: 82,
          child: ListView.separated(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            scrollDirection: Axis.horizontal,
            itemCount: partners.length,
            separatorBuilder: (_, _) => const SizedBox(width: 10),
            itemBuilder: (context, index) {
              final (partner, photo) = partners[index];
              final isSelected = activeSearch.toLowerCase() ==
                  partner.businessName.toLowerCase();

              return InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () {
                  ref.read(foodSearchQueryProvider.notifier).state =
                      isSelected ? '' : partner.businessName;
                },
                child: Container(
                  width: 196,
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color:
                        isSelected ? const Color(0xFFECFDF5) : Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: isSelected
                          ? AppTheme.primaryGreen
                          : AppTheme.borderStone,
                    ),
                  ),
                  child: Row(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: SizedBox(
                          width: 48,
                          height: 48,
                          child: (photo != null && photo.isNotEmpty)
                              ? Image.network(
                                  photo,
                                  fit: BoxFit.cover,
                                  cacheWidth: 160,
                                  errorBuilder: (_, _, _) =>
                                      _initialsBox(partner.businessName),
                                )
                              : _initialsBox(partner.businessName),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              partner.businessName,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.darkText,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              partner.address ?? 'Bali',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 10.5,
                                color: AppTheme.mutedText,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _initialsBox(String name) {
    final initials =
        name.length >= 2 ? name.substring(0, 2).toUpperCase() : 'FR';
    return Container(
      color: AppTheme.primaryGreen,
      alignment: Alignment.center,
      child: Text(
        initials,
        style: const TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w800,
          fontSize: 14,
        ),
      ),
    );
  }
}
