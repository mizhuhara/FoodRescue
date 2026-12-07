import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';

class AdminWeeklyBarChart extends StatefulWidget {
  final List<Map<String, dynamic>> dailyData;

  const AdminWeeklyBarChart({super.key, required this.dailyData});

  @override
  State<AdminWeeklyBarChart> createState() => _AdminWeeklyBarChartState();
}

class _AdminWeeklyBarChartState extends State<AdminWeeklyBarChart> {
  bool _showRevenue = false;
  int _selectedIndex = -1;
  bool _animatedIn = false;

  @override
  void initState() {
    super.initState();
    _selectedIndex =
        widget.dailyData.isNotEmpty ? widget.dailyData.length - 1 : -1;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) setState(() => _animatedIn = true);
    });
  }

  @override
  Widget build(BuildContext context) {
    if (widget.dailyData.isEmpty) return const SizedBox.shrink();

    final values = widget.dailyData
        .map((d) => _showRevenue
            ? ((d['revenue'] as num?)?.toDouble() ?? 0)
            : ((d['orders'] as num?)?.toDouble() ?? 0))
        .toList();
    final maxVal = values.fold<double>(0, math.max);
    final safeMax = maxVal <= 0 ? 1.0 : maxVal;

    final selected =
        (_selectedIndex >= 0 && _selectedIndex < widget.dailyData.length)
            ? widget.dailyData[_selectedIndex]
            : widget.dailyData.last;

    return Container(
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
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Tren 7 Hari Terakhir',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.darkText,
                        letterSpacing: -0.2,
                      ),
                    ),
                    SizedBox(height: 2),
                    Text(
                      'Ketuk batang untuk inspeksi harian',
                      style: TextStyle(fontSize: 11.5, color: AppTheme.mutedText),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.all(3),
                decoration: BoxDecoration(
                  color: const Color(0xFFF5F5F4),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppTheme.borderStone),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    _ModePill(
                      label: 'Order',
                      active: !_showRevenue,
                      onTap: () {
                        HapticFeedback.selectionClick();
                        setState(() => _showRevenue = false);
                      },
                    ),
                    _ModePill(
                      label: 'Omzet',
                      active: _showRevenue,
                      onTap: () {
                        HapticFeedback.selectionClick();
                        setState(() => _showRevenue = true);
                      },
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          AnimatedSwitcher(
            duration: const Duration(milliseconds: 220),
            transitionBuilder: (child, anim) => FadeTransition(
              opacity: anim,
              child: SlideTransition(
                position: Tween<Offset>(
                  begin: const Offset(0, 0.12),
                  end: Offset.zero,
                ).animate(anim),
                child: child,
              ),
            ),
            child: Container(
              key: ValueKey('detail_${_selectedIndex}_$_showRevenue'),
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              decoration: BoxDecoration(
                color: const Color(0xFFFAF9F6),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.borderStone),
              ),
              child: Row(
                children: [
                  Container(
                    width: 8,
                    height: 8,
                    decoration: const BoxDecoration(
                      color: AppTheme.primaryGreen,
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '${selected['label']}, ${selected['date']}',
                    style: const TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.darkText,
                    ),
                  ),
                  const Spacer(),
                  Text(
                    '${selected['orders'] ?? 0} order',
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.mutedText,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 3,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFDCFCE7),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      formatRupiah((selected['revenue'] as num?)?.toInt() ?? 0),
                      style: const TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.primaryGreen,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          SizedBox(
            height: 162,
            child: Stack(
              children: [
                // Subtle horizontal reference gridlines
                Positioned.fill(
                  bottom: 24,
                  top: 18,
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: List.generate(
                      4,
                      (_) => const Divider(
                        height: 1,
                        thickness: 1,
                        color: Color(0xFFF5F5F4),
                      ),
                    ),
                  ),
                ),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: List.generate(widget.dailyData.length, (i) {
                    final item = widget.dailyData[i];
                    final val = values[i];
                    final isSelected = i == _selectedIndex;
                    final ratio =
                        _animatedIn ? (val / safeMax).clamp(0.0, 1.0) : 0.0;
                    final barHeight = math.max(10.0, ratio * 112.0);
                    final shortLabel = _showRevenue
                        ? (val >= 1000
                            ? '${(val / 1000).round()}k'
                            : '${val.round()}')
                        : '${val.round()}';

                    return Expanded(
                      child: GestureDetector(
                        behavior: HitTestBehavior.opaque,
                        onTap: () {
                          HapticFeedback.selectionClick();
                          setState(() => _selectedIndex = i);
                        },
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            AnimatedDefaultTextStyle(
                              duration: const Duration(milliseconds: 200),
                              style: TextStyle(
                                fontSize: 10.5,
                                fontWeight: isSelected
                                    ? FontWeight.w800
                                    : FontWeight.w600,
                                color: isSelected
                                    ? AppTheme.primaryGreen
                                    : AppTheme.mutedText,
                              ),
                              child: Text(shortLabel),
                            ),
                            const SizedBox(height: 5),
                            AnimatedContainer(
                              duration: Duration(milliseconds: 420 + (i * 50)),
                              curve: Curves.easeOutCubic,
                              width: isSelected ? 28 : 20,
                              height: barHeight,
                              decoration: BoxDecoration(
                                color: isSelected
                                    ? AppTheme.primaryGreen
                                    : const Color(0xFFA7F3D0),
                                borderRadius: BorderRadius.circular(8),
                                border: isSelected
                                    ? Border.all(
                                        color: const Color(0xFF052E16),
                                        width: 1,
                                      )
                                    : null,
                              ),
                            ),
                            const SizedBox(height: 7),
                            AnimatedDefaultTextStyle(
                              duration: const Duration(milliseconds: 200),
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: isSelected
                                    ? FontWeight.w800
                                    : FontWeight.w500,
                                color: isSelected
                                    ? AppTheme.darkText
                                    : AppTheme.mutedText,
                              ),
                              child: Text(item['label']?.toString() ?? ''),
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
        ],
      ),
    );
  }
}

class _ModePill extends StatelessWidget {
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _ModePill({
    required this.label,
    required this.active,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
        decoration: BoxDecoration(
          color: active ? AppTheme.primaryGreen : Colors.transparent,
          borderRadius: BorderRadius.circular(7),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: active ? Colors.white : AppTheme.mutedText,
          ),
        ),
      ),
    );
  }
}

class AdminOrderDonutChart extends StatefulWidget {
  final int completed;
  final int active;
  final int cancelled;

  const AdminOrderDonutChart({
    super.key,
    required this.completed,
    required this.active,
    required this.cancelled,
  });

  @override
  State<AdminOrderDonutChart> createState() => _AdminOrderDonutChartState();
}

class _AdminOrderDonutChartState extends State<AdminOrderDonutChart> {
  int? _focusedSegment;

  @override
  Widget build(BuildContext context) {
    final total = widget.completed + widget.active + widget.cancelled;
    final segments = [
      ('Selesai', widget.completed, AppTheme.primaryGreen),
      ('Aktif', widget.active, const Color(0xFFD97706)),
      ('Batal / Exp', widget.cancelled, const Color(0xFFE11D48)),
    ];

    final centerNumber =
        _focusedSegment != null ? segments[_focusedSegment!].$2 : total;
    final centerCaption =
        _focusedSegment != null ? segments[_focusedSegment!].$1 : 'Total Order';

    return Container(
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
            'Distribusi Status Pesanan',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: AppTheme.darkText,
              letterSpacing: -0.2,
            ),
          ),
          const SizedBox(height: 2),
          const Text(
            'Ketuk status untuk menyorot porsi transaksi',
            style: TextStyle(fontSize: 11.5, color: AppTheme.mutedText),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              SizedBox(
                width: 124,
                height: 124,
                child: TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0, end: 1),
                  duration: const Duration(milliseconds: 820),
                  curve: Curves.easeOutCubic,
                  builder: (context, progress, _) {
                    return CustomPaint(
                      painter: _DonutPainter(
                        values: [
                          widget.completed.toDouble(),
                          widget.active.toDouble(),
                          widget.cancelled.toDouble(),
                        ],
                        colors: const [
                          AppTheme.primaryGreen,
                          Color(0xFFD97706),
                          Color(0xFFE11D48),
                        ],
                        progress: progress,
                        focusedIndex: _focusedSegment,
                      ),
                      child: Center(
                        child: AnimatedSwitcher(
                          duration: const Duration(milliseconds: 200),
                          child: Column(
                            key: ValueKey('donut_center_${_focusedSegment}_$centerNumber'),
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                '$centerNumber',
                                style: const TextStyle(
                                  fontSize: 24,
                                  fontWeight: FontWeight.w900,
                                  color: AppTheme.darkText,
                                ),
                              ),
                              Text(
                                centerCaption,
                                style: const TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w600,
                                  color: AppTheme.mutedText,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ),
              const SizedBox(width: 18),
              Expanded(
                child: Column(
                  children: List.generate(segments.length, (i) {
                    final (label, count, color) = segments[i];
                    final pct =
                        total > 0 ? ((count / total) * 100).round() : 0;
                    final focused = _focusedSegment == i;

                    return GestureDetector(
                      onTap: () {
                        HapticFeedback.selectionClick();
                        setState(
                          () => _focusedSegment = focused ? null : i,
                        );
                      },
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 200),
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 8,
                        ),
                        decoration: BoxDecoration(
                          color: focused
                              ? color.withValues(alpha: 0.08)
                              : const Color(0xFFFAF9F6),
                          borderRadius: BorderRadius.circular(11),
                          border: Border.all(
                            color: focused ? color : AppTheme.borderStone,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 10,
                              height: 10,
                              decoration: BoxDecoration(
                                color: color,
                                shape: BoxShape.circle,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                label,
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: AppTheme.darkText,
                                ),
                              ),
                            ),
                            Text(
                              '$count ($pct%)',
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.darkText,
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  }),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _DonutPainter extends CustomPainter {
  final List<double> values;
  final List<Color> colors;
  final double progress;
  final int? focusedIndex;

  const _DonutPainter({
    required this.values,
    required this.colors,
    required this.progress,
    required this.focusedIndex,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = (math.min(size.width, size.height) / 2) - 10;
    final rect = Rect.fromCircle(center: center, radius: radius);

    final trackPaint = Paint()
      ..color = const Color(0xFFE7E5E4)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 14;
    canvas.drawCircle(center, radius, trackPaint);

    final total = values.fold<double>(0, (a, b) => a + b);
    if (total <= 0) return;

    var startAngle = -math.pi / 2;
    for (var i = 0; i < values.length; i++) {
      if (values[i] <= 0) continue;
      final sweep = (values[i] / total) * (2 * math.pi) * progress;
      final isFocused = focusedIndex == i;
      final paint = Paint()
        ..color = (focusedIndex != null && !isFocused)
            ? colors[i].withValues(alpha: 0.35)
            : colors[i]
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.butt
        ..strokeWidth = isFocused ? 18 : 14;
      canvas.drawArc(rect, startAngle, sweep, false, paint);
      startAngle += sweep;
    }
  }

  @override
  bool shouldRepaint(covariant _DonutPainter oldDelegate) {
    return oldDelegate.progress != progress ||
        oldDelegate.focusedIndex != focusedIndex ||
        oldDelegate.values != values;
  }
}
