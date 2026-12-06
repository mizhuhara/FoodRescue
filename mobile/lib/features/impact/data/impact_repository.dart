import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';

class CustomerImpact {
  final int foodRescued;
  final int ordersCompleted;
  final int totalSpent;
  final double avgRating;

  const CustomerImpact({
    required this.foodRescued,
    required this.ordersCompleted,
    required this.totalSpent,
    required this.avgRating,
  });

  double get estimatedCo2Kg => foodRescued * 2.5;

  factory CustomerImpact.fromJson(Map<String, dynamic> json) {
    return CustomerImpact(
      foodRescued: (json['food_rescued'] as num?)?.toInt() ?? 0,
      ordersCompleted: (json['orders_completed'] as num?)?.toInt() ?? 0,
      totalSpent: (json['total_spent'] as num?)?.toInt() ?? 0,
      avgRating: (json['avg_rating'] as num?)?.toDouble() ?? 0,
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
