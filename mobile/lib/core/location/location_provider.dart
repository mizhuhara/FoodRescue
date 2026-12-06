import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';

class UserLocationState {
  final double? latitude;
  final double? longitude;
  final String label;
  final bool isLoading;

  const UserLocationState({
    this.latitude,
    this.longitude,
    this.label = 'Denpasar, Bali',
    this.isLoading = false,
  });

  bool get hasCoordinates => latitude != null && longitude != null;

  UserLocationState copyWith({
    double? latitude,
    double? longitude,
    String? label,
    bool? isLoading,
  }) {
    return UserLocationState(
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      label: label ?? this.label,
      isLoading: isLoading ?? this.isLoading,
    );
  }
}

class LocationNotifier extends StateNotifier<UserLocationState> {
  // Default to central Denpasar, Bali so distance badges work immediately even before GPS fix
  LocationNotifier()
      : super(
          const UserLocationState(
            latitude: -8.6705,
            longitude: 115.2126,
            label: 'Denpasar, Bali (Default)',
          ),
        );

  Future<void> detectCurrentLocation() async {
    state = state.copyWith(isLoading: true);
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        state = state.copyWith(
          isLoading: false,
          label: 'GPS tidak aktif · Denpasar',
        );
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }

      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        state = state.copyWith(
          isLoading: false,
          label: 'Izin GPS ditolak · Denpasar',
        );
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.medium,
        timeLimit: const Duration(seconds: 8),
      );

      state = UserLocationState(
        latitude: pos.latitude,
        longitude: pos.longitude,
        label:
            'Lokasi GPS (${pos.latitude.toStringAsFixed(3)}, ${pos.longitude.toStringAsFixed(3)})',
        isLoading: false,
      );
    } on Object {
      state = state.copyWith(
        isLoading: false,
        label: 'Denpasar, Bali (Default)',
      );
    }
  }
}

final locationProvider =
    StateNotifierProvider<LocationNotifier, UserLocationState>((ref) {
  return LocationNotifier();
});
