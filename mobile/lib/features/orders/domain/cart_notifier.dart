import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../shared/models/food_model.dart';

class CartItem {
  final Food food;
  final int quantity;

  const CartItem({required this.food, required this.quantity});

  int get subtotal => food.rescuePrice * quantity;
  int get savings =>
      ((food.originalPrice - food.rescuePrice).clamp(0, food.originalPrice)) *
      quantity;

  CartItem copyWith({int? quantity}) {
    return CartItem(food: food, quantity: quantity ?? this.quantity);
  }
}

class CartState {
  final List<CartItem> items;

  const CartState({this.items = const []});

  bool get isEmpty => items.isEmpty;
  bool get isNotEmpty => items.isNotEmpty;
  int get totalItems => items.fold(0, (sum, i) => sum + i.quantity);
  int get totalPrice => items.fold(0, (sum, i) => sum + i.subtotal);
  int get totalSavings => items.fold(0, (sum, i) => sum + i.savings);
  FoodPartner? get partner =>
      items.isNotEmpty ? items.first.food.partner : null;
}

class CartNotifier extends StateNotifier<CartState> {
  CartNotifier() : super(const CartState());

  /// Returns true if cart was reset because food belongs to a different restaurant.
  bool addFood(Food food, {int quantity = 1}) {
    final current = state.items;
    var switchedPartner = false;
    var base = current;

    if (current.isNotEmpty &&
        current.first.food.partner?.id != food.partner?.id) {
      base = const [];
      switchedPartner = true;
    }

    final existingIdx = base.indexWhere((i) => i.food.id == food.id);
    if (existingIdx >= 0) {
      final updated = [...base];
      final nextQty =
          (updated[existingIdx].quantity + quantity).clamp(1, food.stock);
      updated[existingIdx] = updated[existingIdx].copyWith(quantity: nextQty);
      state = CartState(items: updated);
    } else {
      state = CartState(
        items: [
          ...base,
          CartItem(food: food, quantity: quantity.clamp(1, food.stock)),
        ],
      );
    }

    return switchedPartner;
  }

  void updateQuantity(int foodId, int quantity) {
    if (quantity <= 0) {
      removeFood(foodId);
      return;
    }
    state = CartState(
      items: state.items
          .map((item) => item.food.id == foodId
              ? item.copyWith(quantity: quantity.clamp(1, item.food.stock))
              : item)
          .toList(growable: false),
    );
  }

  void removeFood(int foodId) {
    state = CartState(
      items: state.items
          .where((item) => item.food.id != foodId)
          .toList(growable: false),
    );
  }

  void clear() {
    state = const CartState();
  }
}

final cartProvider = StateNotifierProvider<CartNotifier, CartState>((ref) {
  return CartNotifier();
});
