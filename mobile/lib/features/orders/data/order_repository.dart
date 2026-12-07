import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../shared/models/order_model.dart';

class OrderRepository {
  final ApiClient _apiClient;

  OrderRepository({required ApiClient apiClient}) : _apiClient = apiClient;

  Future<List<OrderModel>> getOrders() async {
    try {
      final response = await _apiClient.get('/orders');
      return _parseOrders(response.data);
    } on Object {
      // Retry once for transient dev-server chunk truncation
      final response = await _apiClient.get('/orders');
      return _parseOrders(response.data);
    }
  }

  List<OrderModel> _parseOrders(dynamic payload) {
    final list = (payload is Map ? payload['data'] : null) as List? ?? const [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(OrderModel.fromJson)
        .toList(growable: false);
  }

  Future<OrderModel> createOrder({
    required int foodId,
    required int quantity,
  }) async {
    return createOrderItems([
      {'food_id': foodId, 'quantity': quantity},
    ]);
  }

  Future<OrderModel> createOrderItems(List<Map<String, int>> items) async {
    final response = await _apiClient.post(
      '/orders',
      data: {'items': items},
    );
    return OrderModel.fromJson(response.data['data']);
  }

  Future<OrderModel> cancelOrder(int id) async {
    final response = await _apiClient.post('/orders/$id/cancel');
    return OrderModel.fromJson(response.data['data']);
  }

  Future<Map<String, dynamic>> createMidtransPayment(int id) async {
    final response = await _apiClient.post('/orders/$id/pay');
    return (response.data['data'] as Map<String, dynamic>?) ?? const {};
  }

  Future<OrderModel> syncMidtransPayment(int id) async {
    final response = await _apiClient.post('/orders/$id/payment-sync');
    return OrderModel.fromJson(response.data['data']);
  }

  Future<void> submitReview({
    required int orderId,
    required int foodId,
    required int rating,
    String? comment,
  }) async {
    await _apiClient.post(
      '/orders/$orderId/review',
      data: {
        'food_id': foodId,
        'rating': rating,
        if (comment != null && comment.trim().isNotEmpty)
          'comment': comment.trim(),
      },
    );
  }
}

final orderRepositoryProvider = Provider((ref) {
  return OrderRepository(apiClient: ref.watch(apiClientProvider));
});

final ordersProvider = FutureProvider.autoDispose<List<OrderModel>>((ref) async {
  return ref.watch(orderRepositoryProvider).getOrders();
});
