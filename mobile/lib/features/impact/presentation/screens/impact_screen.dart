import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../data/impact_repository.dart';

class ImpactScreen extends ConsumerWidget {
  const ImpactScreen({super.key});

  static const _channel = MethodChannel('id.foodrescue/maps');

  Future<void> _shareImpact(BuildContext context, CustomerImpact impact) async {
    final text =
        '🌿 Saya sudah menyelamatkan ${impact.foodRescued} porsi makanan di FoodRescue Bali '
        '(Level ${impact.level}), hemat ${formatRupiah(impact.moneySaved)}, dan mencegah '
        '${impact.co2SavedKg.toStringAsFixed(1)} kg emisi CO₂! Yuk ikut selamatkan makanan enak menjelang tutup.';

    try {
      await _channel.invokeMethod<bool>('shareText', {'text': text});
    } on Object {
      await Clipboard.setData(ClipboardData(text: text));
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Teks dampak disalin ke clipboard!')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final impactAsync = ref.watch(customerImpactProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Dampak Penyelamatan')),
      body: impactAsync.when(
        data: (impact) => RefreshIndicator(
          onRefresh: () => ref.refresh(customerImpactProvider.future),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              // Level & Progress Hero Card
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: AppTheme.primaryGreen,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            impact.level.toUpperCase(),
                            style: const TextStyle(
                              color: Color(0xFF92400E),
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.4,
                            ),
                          ),
                        ),
                        Text(
                          '${impact.foodRescued} / ${impact.nextLevelTarget} porsi',
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Text(
                      formatRupiah(impact.moneySaved),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 28,
                        fontWeight: FontWeight.w900,
                        letterSpacing: -0.5,
                      ),
                    ),
                    const Text(
                      'Total uang yang berhasil Anda hemat',
                      style: TextStyle(color: Colors.white70, fontSize: 12.5),
                    ),
                    const SizedBox(height: 14),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: LinearProgressIndicator(
                        value: impact.progressRatio,
                        minHeight: 7,
                        backgroundColor: Colors.white.withValues(alpha: 0.2),
                        valueColor: const AlwaysStoppedAnimation<Color>(
                          Color(0xFFFBBF24),
                        ),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Selamatkan ${(impact.nextLevelTarget - impact.foodRescued).clamp(0, impact.nextLevelTarget)} porsi lagi untuk naik level.',
                      style: const TextStyle(color: Colors.white70, fontSize: 11),
                    ),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFFBBF24),
                          foregroundColor: const Color(0xFF1C1917),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                        ),
                        onPressed: () => _shareImpact(context, impact),
                        icon: const Icon(Icons.share_rounded, size: 17),
                        label: const Text(
                          'Bagikan Dampak & Hemat Saya',
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // 2x2 Environmental & Order Stats
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 2,
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: 1.35,
                children: [
                  _StatCard(
                    icon: Icons.rice_bowl_outlined,
                    label: 'Porsi Diselamatkan',
                    value: '${impact.foodRescued} porsi',
                  ),
                  _StatCard(
                    icon: Icons.eco_outlined,
                    label: 'Emisi CO₂ Dicegah',
                    value: '${impact.co2SavedKg.toStringAsFixed(1)} kg',
                  ),
                  _StatCard(
                    icon: Icons.water_drop_outlined,
                    label: 'Jejak Air Dihemat',
                    value: '${impact.waterSavedLiters} L',
                  ),
                  _StatCard(
                    icon: Icons.shopping_bag_outlined,
                    label: 'Pesanan Selesai',
                    value: '${impact.ordersCompleted}',
                  ),
                ],
              ),
              const SizedBox(height: 18),

              // Community Impact Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppTheme.borderStone),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(
                          Icons.public_rounded,
                          size: 18,
                          color: AppTheme.primaryGreen,
                        ),
                        SizedBox(width: 6),
                        Text(
                          'Dampak Komunitas FoodRescue Bali',
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.darkText,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: _MiniMetric(
                            value: '${impact.community.totalPortionsRescued}',
                            label: 'Porsi Selamat',
                          ),
                        ),
                        Expanded(
                          child: _MiniMetric(
                            value:
                                '${impact.community.totalCo2SavedKg.toStringAsFixed(0)} kg',
                            label: 'CO₂ Dicegah',
                          ),
                        ),
                        Expanded(
                          child: _MiniMetric(
                            value: '${impact.community.totalPartners}',
                            label: 'Restoran Mitra',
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
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Gagal memuat dampak: $err',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 13, color: AppTheme.mutedText),
                ),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () => ref.invalidate(customerImpactProvider),
                  child: const Text('Coba Lagi'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _MiniMetric extends StatelessWidget {
  final String value;
  final String label;

  const _MiniMetric({required this.value, required this.label});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          value,
          style: const TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w800,
            color: AppTheme.primaryGreen,
          ),
        ),
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: AppTheme.mutedText),
        ),
      ],
    );
  }
}

class _StatCard extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _StatCard({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.borderStone),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Container(
            padding: const EdgeInsets.all(7),
            decoration: BoxDecoration(
              color: const Color(0xFFECFDF5),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: AppTheme.primaryGreen, size: 18),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                value,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.darkText,
                ),
              ),
              Text(
                label,
                style: const TextStyle(fontSize: 11, color: AppTheme.mutedText),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
