String formatRupiah(int amount) {
  final s = amount.toString();
  final buf = StringBuffer();
  for (int i = 0; i < s.length; i++) {
    buf.write(s[i]);
    final remaining = s.length - i - 1;
    if (remaining > 0 && remaining % 3 == 0) {
      buf.write('.');
    }
  }
  return 'Rp${buf.toString()}';
}

String formatShortTime(String raw) {
  return raw.length >= 5 ? raw.substring(0, 5) : raw;
}
