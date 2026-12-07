import 'package:flutter/material.dart';

/// Native ISO/IEC 16388 Code 39 scannable barcode painter (zero dependencies).
class PickupBarcode extends StatelessWidget {
  final String code;
  final double height;

  const PickupBarcode({
    super.key,
    required this.code,
    this.height = 76,
  });

  @override
  Widget build(BuildContext context) {
    final normalized = code.toUpperCase().replaceAll(RegExp(r'[^0-9A-Z\-]'), '');
    if (normalized.isEmpty) return const SizedBox.shrink();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE7E5E4)),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          SizedBox(
            width: double.infinity,
            height: height,
            child: CustomPaint(
              painter: _Code39Painter('*$normalized*'),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            normalized,
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w900,
              letterSpacing: 3.5,
              color: Color(0xFF1C1917),
              fontFamily: 'monospace',
            ),
          ),
        ],
      ),
    );
  }
}

class _Code39Painter extends CustomPainter {
  final String data;

  const _Code39Painter(this.data);

  static const Map<String, String> _patterns = {
    '0': '000110100',
    '1': '100100001',
    '2': '001100001',
    '3': '101100000',
    '4': '000110001',
    '5': '100110000',
    '6': '001110000',
    '7': '000100101',
    '8': '100100100',
    '9': '001100100',
    'A': '100001001',
    'B': '001001001',
    'C': '101001000',
    'D': '000011001',
    'E': '100011000',
    'F': '001011000',
    'G': '000001101',
    'H': '100001100',
    'I': '001001100',
    'J': '000011100',
    'K': '100000011',
    'L': '001000011',
    'M': '101000010',
    'N': '000010011',
    'O': '100010010',
    'P': '001010010',
    'Q': '000000111',
    'R': '100000110',
    'S': '001000110',
    'T': '000010110',
    'U': '110000001',
    'V': '011000001',
    'W': '111000000',
    'X': '010010001',
    'Y': '110010000',
    'Z': '011010000',
    '-': '010000101',
    '*': '010010100',
  };

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()..color = const Color(0xFF111827);
    const wideRatio = 2.6;
    const quietUnits = 6.0;

    final chars = data.split('');
    double totalUnits = quietUnits * 2;
    for (var c = 0; c < chars.length; c++) {
      final p = _patterns[chars[c]];
      if (p == null) continue;
      for (var i = 0; i < p.length; i++) {
        totalUnits += p[i] == '1' ? wideRatio : 1.0;
      }
      if (c < chars.length - 1) totalUnits += 1.0;
    }

    final unitWidth = size.width / totalUnits;
    double x = quietUnits * unitWidth;

    for (var c = 0; c < chars.length; c++) {
      final p = _patterns[chars[c]];
      if (p == null) continue;
      for (var i = 0; i < p.length; i++) {
        final w = (p[i] == '1' ? wideRatio : 1.0) * unitWidth;
        if (i.isEven) {
          canvas.drawRect(Rect.fromLTWH(x, 0, w, size.height), paint);
        }
        x += w;
      }
      x += unitWidth; // Inter-character narrow gap
    }
  }

  @override
  bool shouldRepaint(covariant _Code39Painter oldDelegate) =>
      oldDelegate.data != data;
}
