import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../shared/models/order_model.dart';

class OrderRepository {
  final ApiClient _apiClient;

  OrderRepository({required ApiClient apiClient}) : _apiClient = apiClient;

  Future<List<OrderModel>> getOrders() async {
    final response = await _apiClient.get('/orders');
    return (response.data['data'] as List)
        .map((item) => OrderModel.fromJson(item))
        .toList();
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
