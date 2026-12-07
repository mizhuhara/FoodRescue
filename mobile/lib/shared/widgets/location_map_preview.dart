import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Interactive lightweight map preview using Web Mercator raster tiles.
/// Requires no API key and works identically on Android and Web.
class LocationMapPreview extends StatefulWidget {
  final double latitude;
  final double longitude;
  final String label;
  final VoidCallback onOpenMaps;
  final double height;

  const LocationMapPreview({
    super.key,
    required this.latitude,
    required this.longitude,
    required this.label,
    required this.onOpenMaps,
    this.height = 176,
  });

  @override
  State<LocationMapPreview> createState() => _LocationMapPreviewState();
}

class _LocationMapPreviewState extends State<LocationMapPreview> {
  static const double _tileSize = 256.0;
  static const Map<String, String> _tileHeaders = {
    'User-Agent': 'FoodRescueBali/1.0 (https://foodrescue.id)',
  };

  int _zoom = 16;

  void _changeZoom(int delta) {
    final next = (_zoom + delta).clamp(13, 18);
    if (next != _zoom) {
      setState(() => _zoom = next);
    }
  }

  @override
  Widget build(BuildContext context) {
    final n = math.pow(2, _zoom).toDouble();
    final xFloat = (widget.longitude + 180.0) / 360.0 * n;
    final latRad = widget.latitude * math.pi / 180.0;
    final yFloat =
        (1.0 - math.log(math.tan(latRad) + 1.0 / math.cos(latRad)) / math.pi) /
            2.0 *
            n;

    final centerTileX = xFloat.floor();
    final centerTileY = yFloat.floor();
    final dxFrac = xFloat - centerTileX;
    final dyFrac = yFloat - centerTileY;
    final maxTileIndex = n.toInt() - 1;

    return ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: Container(
        height: widget.height,
        decoration: BoxDecoration(
          color: const Color(0xFFE7E5E4),
          border: Border.all(color: AppTheme.borderStone),
          borderRadius: BorderRadius.circular(12),
        ),
        child: LayoutBuilder(
          builder: (context, constraints) {
            final width = constraints.maxWidth;
            final height = constraints.maxHeight;
            final centerX = width / 2;
            final centerY = height / 2;

            final tiles = <Widget>[];
            for (var row = -1; row <= 1; row++) {
              final ty = (centerTileY + row).clamp(0, maxTileIndex);
              for (var col = -1; col <= 1; col++) {
                final tx = (centerTileX + col) % n.toInt();
                final url =
                    'https://tile.openstreetmap.org/$_zoom/$tx/$ty.png';

                tiles.add(
                  Positioned(
                    left: centerX - (dxFrac * _tileSize) + (col * _tileSize),
                    top: centerY - (dyFrac * _tileSize) + (row * _tileSize),
                    width: _tileSize,
                    height: _tileSize,
                    child: Image.network(
                      url,
                      headers: _tileHeaders,
                      fit: BoxFit.cover,
                      gaplessPlayback: true,
                      errorBuilder: (_, _, _) => const ColoredBox(
                        color: Color(0xFFF5F5F4),
                      ),
                    ),
                  ),
                );
              }
            }

            return Stack(
              fit: StackFit.expand,
              children: [
                GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTap: widget.onOpenMaps,
                  child: Stack(
                    children: [
                      ...tiles,
                      // Pin marker anchored right on the exact restaurant coordinates
                      Positioned(
                        left: 16,
                        right: 16,
                        top: centerY - 56,
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.96),
                                borderRadius: BorderRadius.circular(999),
                                border: Border.all(color: AppTheme.borderStone),
                                boxShadow: const [
                                  BoxShadow(
                                    color: Color(0x22000000),
                                    blurRadius: 6,
                                    offset: Offset(0, 2),
                                  ),
                                ],
                              ),
                              child: Text(
                                widget.label,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: AppTheme.darkText,
                                ),
                              ),
                            ),
                            const SizedBox(height: 2),
                            const Icon(
                              Icons.location_on_rounded,
                              color: Color(0xFFDC2626),
                              size: 32,
                              shadows: [
                                Shadow(
                                  color: Color(0x55000000),
                                  blurRadius: 6,
                                  offset: Offset(0, 2),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                // Zoom controls (top-right)
                Positioned(
                  top: 8,
                  right: 8,
                  child: Column(
                    children: [
                      _ZoomButton(
                        icon: Icons.add,
                        onTap: () => _changeZoom(1),
                      ),
                      const SizedBox(height: 4),
                      _ZoomButton(
                        icon: Icons.remove,
                        onTap: () => _changeZoom(-1),
                      ),
                    ],
                  ),
                ),
                // Tap hint pill (bottom-left)
                Positioned(
                  left: 8,
                  bottom: 8,
                  child: GestureDetector(
                    onTap: widget.onOpenMaps,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.94),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: AppTheme.borderStone),
                      ),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.open_in_new_rounded,
                            size: 12,
                            color: AppTheme.primaryGreen,
                          ),
                          SizedBox(width: 4),
                          Text(
                            'Ketuk peta untuk rute Google Maps',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.darkText,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _ZoomButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback onTap;

  const _ZoomButton({required this.icon, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white.withValues(alpha: 0.94),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(8),
        side: const BorderSide(color: AppTheme.borderStone),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: onTap,
        child: SizedBox(
          width: 28,
          height: 28,
          child: Icon(icon, size: 16, color: AppTheme.darkText),
        ),
      ),
    );
  }
}
