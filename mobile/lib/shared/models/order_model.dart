class OrderItemModel {
  final int foodId;
  final String foodName;
  final int quantity;
  final int unitPrice;
  final int subtotal;

  OrderItemModel({
    required this.foodId,
    required this.foodName,
    required this.quantity,
    required this.unitPrice,
    required this.subtotal,
  });

  factory OrderItemModel.fromJson(Map<String, dynamic> json) {
    final nestedFood = json['food'];
    final resolvedName = json['food_name']?.toString() ??
        (nestedFood is Map ? nestedFood['name']?.toString() : null) ??
        'Menu';

    return OrderItemModel(
      foodId: (json['food_id'] as num?)?.toInt() ?? 0,
      foodName: resolvedName,
      quantity: (json['quantity'] as num?)?.toInt() ?? 1,
      unitPrice: (json['unit_price'] as num?)?.toInt() ?? 0,
      subtotal: (json['subtotal'] as num?)?.toInt() ?? 0,
    );
  }
}

class OrderModel {
  final int id;
  final String orderNumber;
  final String status;
  final String paymentStatus;
  final String? paymentMethod;
  final String? snapToken;
  final String? paymentUrl;
  final DateTime? paidAt;
  final int total;
  final String? pickupCode;
  final DateTime? pickupCompletedAt;
  final DateTime createdAt;
  final List<OrderItemModel> items;
  final Map<String, dynamic>? partner;

  OrderModel({
    required this.id,
    required this.orderNumber,
    required this.status,
    this.paymentStatus = 'PENDING',
    this.paymentMethod,
    this.snapToken,
    this.paymentUrl,
    this.paidAt,
    required this.total,
    this.pickupCode,
    this.pickupCompletedAt,
    required this.createdAt,
    required this.items,
    this.partner,
  });

  factory OrderModel.fromJson(Map<String, dynamic> json) {
    final rawItems = (json['items'] as List?) ?? const [];
    final rawPartner = json['partner'];

    return OrderModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      orderNumber: json['order_number']?.toString() ?? '-',
      status: json['status']?.toString() ?? 'PENDING',
      paymentStatus: json['payment_status']?.toString() ?? 'PENDING',
      paymentMethod: json['payment_method']?.toString(),
      snapToken: json['snap_token']?.toString(),
      paymentUrl: json['payment_url']?.toString(),
      paidAt: json['paid_at'] != null
          ? DateTime.tryParse(json['paid_at'].toString())
          : null,
      total: (json['total'] as num?)?.toInt() ?? 0,
      pickupCode: json['pickup_code']?.toString(),
      pickupCompletedAt: json['pickup_completed_at'] != null
          ? DateTime.tryParse(json['pickup_completed_at'].toString())
          : null,
      createdAt: json['created_at'] != null
          ? (DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now())
          : DateTime.now(),
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map(OrderItemModel.fromJson)
          .toList(growable: false),
      partner: rawPartner is Map<String, dynamic> ? rawPartner : null,
    );
  }
}
