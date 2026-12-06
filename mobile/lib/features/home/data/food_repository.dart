import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/location/location_provider.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/models/food_model.dart';

class FoodRepository {
  final ApiClient _apiClient;

  FoodRepository({required ApiClient apiClient}) : _apiClient = apiClient;

  Future<List<FoodCategory>> getCategories() async {
    final response = await _apiClient.get('/categories');
    final list = (response.data['data'] as List?) ?? const [];
    return list
        .map((item) => FoodCategory.fromJson(item as Map<String, dynamic>))
        .toList(growable: false);
  }

  Future<List<Food>> getFoods({
    String? search,
    int? categoryId,
    String? sort,
    double? lat,
    double? lng,
    int page = 1,
  }) async {
    final query = <String, dynamic>{
      'page': page,
      'per_page': 30,
    };

    if (search != null && search.trim().isNotEmpty) {
      query['search'] = search.trim();
    }
    if (categoryId != null) query['category_id'] = categoryId;
    if (sort != null && sort.isNotEmpty) query['sort'] = sort;
    if (lat != null && lng != null) {
      query['lat'] = lat;
      query['lng'] = lng;
    }

    final response = await _apiClient.get(
      '/foods',
      queryParameters: query,
    );

    return _extractFoods(response.data['data']);
  }

  Future<Food> getFood(int id) async {
    final response = await _apiClient.get('/foods/$id');
    return Food.fromJson(response.data['data']);
  }

  List<Food> _extractFoods(dynamic data) {
    return (data as List)
        .map((item) => Food.fromJson(item as Map<String, dynamic>))
        .toList(growable: false);
  }
}

final foodRepositoryProvider = Provider((ref) {
  final apiClient = ref.watch(apiClientProvider);
  return FoodRepository(apiClient: apiClient);
});

final categoriesProvider = FutureProvider<List<FoodCategory>>((ref) async {
  return ref.watch(foodRepositoryProvider).getCategories();
});

final foodSearchQueryProvider = StateProvider<String>((ref) => '');
final foodCategoryIdProvider = StateProvider<int?>((ref) => null);
final foodSortProvider = StateProvider<String>((ref) => '');

final foodsProvider = FutureProvider.autoDispose<List<Food>>((ref) async {
  final repo = ref.watch(foodRepositoryProvider);
  final search = ref.watch(foodSearchQueryProvider);
  final categoryId = ref.watch(foodCategoryIdProvider);
  final sort = ref.watch(foodSortProvider);
  final loc = ref.watch(locationProvider);
  return repo.getFoods(
    search: search,
    categoryId: categoryId,
    sort: sort,
    lat: loc.latitude,
    lng: loc.longitude,
  );
});
