class Category {
  final int id;
  final String namaKategori;

  Category({
    required this.id,
    required this.namaKategori,
  });

  factory Category.fromJson(Map<String, dynamic> json) {
    return Category(
      id: json['id'],
      namaKategori: json['nama_kategori'] ?? '',
    );
  }
}

class Menu {
  final int id;
  final int kategoriId;
  final String namaMenu;
  final int harga;
  final int stok;
  final String status;
  final String? gambar;
  final Category? kategori;

  Menu({
    required this.id,
    required this.kategoriId,
    required this.namaMenu,
    required this.harga,
    required this.stok,
    required this.status,
    this.gambar,
    this.kategori,
  });

  factory Menu.fromJson(Map<String, dynamic> json) {
    return Menu(
      id: json['id'],
      kategoriId: json['kategori_id'] is String
          ? int.parse(json['kategori_id'])
          : json['kategori_id'] ?? 0,
      namaMenu: json['nama_menu'] ?? '',
      harga: json['harga'] is String
          ? double.parse(json['harga']).round()
          : (json['harga'] ?? 0),
      stok: json['stok'] is String
          ? int.parse(json['stok'])
          : json['stok'] ?? 0,
      status: json['status'] ?? 'available',
      gambar: json['gambar'],
      kategori: json['kategori'] != null
          ? Category.fromJson(json['kategori'])
          : null,
    );
  }
}

class CartItem {
  final String id; // can be 'menuId-lvlX' or 'menuId'
  final int menuId;
  final String namaMenu;
  final int harga;
  int quantity;
  final String notes;

  CartItem({
    required this.id,
    required this.menuId,
    required this.namaMenu,
    required this.harga,
    required this.quantity,
    required this.notes,
  });

  int get subtotal => harga * quantity;
}
