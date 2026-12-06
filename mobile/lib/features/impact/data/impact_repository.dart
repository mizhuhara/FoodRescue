import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';

int _toInt(dynamic value, [int fallback = 0]) {
  if (value is num) return value.toInt();
  if (value is String) {
    return int.tryParse(value) ?? double.tryParse(value)?.toInt() ?? fallback;
  }
  return fallback;
}

double _toDouble(dynamic value, [double fallback = 0]) {
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value) ?? fallback;
  return fallback;
}

class CommunityImpact {
  final int totalPortionsRescued;
  final double totalCo2SavedKg;
  final int totalPartners;

  const CommunityImpact({
    required this.totalPortionsRescued,
    required this.totalCo2SavedKg,
    required this.totalPartners,
  });

  factory CommunityImpact.fromJson(Map<String, dynamic> json) {
    return CommunityImpact(
      totalPortionsRescued: _toInt(json['total_portions_rescued']),
      totalCo2SavedKg: _toDouble(json['total_co2_saved_kg']),
      totalPartners: _toInt(json['total_partners']),
    );
  }
}

class CustomerImpact {
  final int foodRescued;
  final int ordersCompleted;
  final int totalSpent;
  final int moneySaved;
  final double co2SavedKg;
  final int waterSavedLiters;
  final double avgRating;
  final String level;
  final int nextLevelTarget;
  final CommunityImpact community;

  const CustomerImpact({
    required this.foodRescued,
    required this.ordersCompleted,
    required this.totalSpent,
    required this.moneySaved,
    required this.co2SavedKg,
    required this.waterSavedLiters,
    required this.avgRating,
    required this.level,
    required this.nextLevelTarget,
    required this.community,
  });

  double get progressRatio =>
      (foodRescued / (nextLevelTarget <= 0 ? 1 : nextLevelTarget))
          .clamp(0.0, 1.0);

  factory CustomerImpact.fromJson(Map<String, dynamic> json) {
    final food = _toInt(json['food_rescued']);
    final communityRaw = json['community'];

    return CustomerImpact(
      foodRescued: food,
      ordersCompleted: _toInt(json['orders_completed']),
      totalSpent: _toInt(json['total_spent']),
      moneySaved: _toInt(json['money_saved']),
      co2SavedKg: _toDouble(json['co2_saved_kg'], food * 2.5),
      waterSavedLiters: _toInt(json['water_saved_liters'], food * 1000),
      avgRating: _toDouble(json['avg_rating']),
      level: json['level']?.toString() ?? 'Penyelamat Pangan',
      nextLevelTarget: _toInt(json['next_level_target'], 5),
      community: communityRaw is Map<String, dynamic>
          ? CommunityImpact.fromJson(communityRaw)
          : const CommunityImpact(
              totalPortionsRescued: 0,
              totalCo2SavedKg: 0,
              totalPartners: 0,
            ),
    );
  }
}

class ImpactRepository {
  final ApiClient _apiClient;

  ImpactRepository({required ApiClient apiClient}) : _apiClient = apiClient;

  Future<CustomerImpact> getCustomerImpact() async {
    final response = await _apiClient.get('/impact');
    return CustomerImpact.fromJson(
      (response.data['data'] as Map<String, dynamic>?) ?? const {},
    );
  }
}

final impactRepositoryProvider = Provider<ImpactRepository>((ref) {
  return ImpactRepository(apiClient: ref.watch(apiClientProvider));
});

final customerImpactProvider =
    FutureProvider.autoDispose<CustomerImpact>((ref) async {
  return ref.watch(impactRepositoryProvider).getCustomerImpact();
});
