import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../shared/models/food_model.dart';

class FavoriteRepository {
  final ApiClient _apiClient;

  FavoriteRepository({required ApiClient apiClient}) : _apiClient = apiClient;

  Future<List<Food>> getFavorites() async {
    final response = await _apiClient.get('/favorites');
    final list = (response.data['data'] as List?) ?? const [];
    return list
        .map((item) => Food.fromJson(item as Map<String, dynamic>))
        .toList(growable: false);
  }

  Future<void> addFavorite(int foodId) async {
    await _apiClient.post('/foods/$foodId/favorite');
  }

  Future<void> removeFavorite(int foodId) async {
    await _apiClient.delete('/foods/$foodId/favorite');
  }
}

final favoriteRepositoryProvider = Provider<FavoriteRepository>((ref) {
  return FavoriteRepository(apiClient: ref.watch(apiClientProvider));
});

final favoritesProvider = FutureProvider.autoDispose<List<Food>>((ref) async {
  return ref.watch(favoriteRepositoryProvider).getFavorites();
});
