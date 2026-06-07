import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import '../layanan/api_service.dart';
import '../model/menu_state.dart';
import '../tema/app_theme.dart';
import 'payment_webview_screen.dart';

class CustomerMenuScreen extends StatefulWidget {
  final String tableNumber;
  final String baseUrl;

  const CustomerMenuScreen({
    super.key,
    required this.tableNumber,
    required this.baseUrl,
  });

  @override
  State<CustomerMenuScreen> createState() => _CustomerMenuScreenState();
}

class _CustomerMenuScreenState extends State<CustomerMenuScreen> {
  List<Category> _categories = [];
  List<Menu> _menus = [];
  List<CartItem> _cartItems = [];
  dynamic _selectedCategoryId = 'semua';
  String _searchQuery = '';
  bool _isLoading = true;

  // Bottom Navigation state
  int _currentTabIndex = 0;
  final TextEditingController _nameController = TextEditingController();
  bool _isProcessing = false;

  @override
  void initState() {
    super.initState();
    _fetchData();
  }

  @override
  void dispose() {
    _nameController.dispose();
    super.dispose();
  }

  Future<void> _fetchData() async {
    setState(() {
      _isLoading = true;
    });

    final categories = await ApiService.fetchCategories();
    final menus = await ApiService.fetchMenus();

    if (mounted) {
      setState(() {
        _categories = categories;
        _menus = menus;
        _isLoading = false;
      });
    }
  }

  int _getItemCartQty(int menuId) {
    return _cartItems
        .where((item) => item.menuId == menuId)
        .fold(0, (sum, item) => sum + item.quantity);
  }

  void _handleAddToCart(Menu menu) {
    final bool isSpicy = RegExp(r'geprek|pedas|rica', caseSensitive: false)
        .hasMatch(menu.namaMenu);
    if (isSpicy) {
      _showSpicinessDialog(menu);
    } else {
      _triggerAddToCart(menu, null);
    }
  }

  void _triggerAddToCart(Menu menu, int? level) {
    final String itemId = level != null ? '${menu.id}-lvl$level' : '${menu.id}';
    final String itemName =
        level != null ? '${menu.namaMenu} [Lvl $level]' : menu.namaMenu;

    final int inCartQty = _getItemCartQty(menu.id);
    if (inCartQty + 1 > menu.stok) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Stok menu ini tidak mencukupi.'),
          backgroundColor: Colors.orangeAccent,
        ),
      );
      return;
    }

    setState(() {
      final existingIndex = _cartItems.indexWhere((item) => item.id == itemId);
      if (existingIndex != -1) {
        _cartItems[existingIndex].quantity += 1;
      } else {
        _cartItems.add(CartItem(
          id: itemId,
          menuId: menu.id,
          namaMenu: itemName,
          harga: menu.harga,
          quantity: 1,
          notes: level != null ? 'Level $level' : '',
        ));
      }
    });

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('$itemName ditambahkan ke keranjang.'),
        duration: const Duration(seconds: 1),
        backgroundColor: AppTheme.primaryColor,
      ),
    );
  }

  void _updateCartQty(String itemId, int qty) {
    setState(() {
      final index = _cartItems.indexWhere((item) => item.id == itemId);
      if (index != -1) {
        if (qty <= 0) {
          _cartItems.removeAt(index);
        } else {
          final cartItem = _cartItems[index];
          final menu = _menus.firstWhere((m) => m.id == cartItem.menuId);
          final int inCartTotal = _getItemCartQty(menu.id) - cartItem.quantity + qty;
          if (inCartTotal > menu.stok) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                content: Text('Stok menu ini tidak mencukupi.'),
                backgroundColor: Colors.orangeAccent,
              ),
            );
            return;
          }
          _cartItems[index].quantity = qty;
        }
      }
    });
  }

  void _showSpicinessDialog(Menu menu) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        backgroundColor: AppTheme.surfaceColor,
        title: const Text(
          'Pilih Tingkat Kepedasan',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: Color(0xFF1F2937)),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: List.generate(5, (index) {
            final int level = index + 1;
            return ListTile(
              title: Text('🌶️ Level $level',
                  style: const TextStyle(fontWeight: FontWeight.w600, color: Color(0xFF4B5563))),
              onTap: () {
                Navigator.pop(context);
                _triggerAddToCart(menu, level);
              },
            );
          }),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal', style: TextStyle(color: Colors.grey)),
          )
        ],
      ),
    );
  }

  Future<void> _handleCheckout() async {
    final name = _nameController.text.trim();
    if (name.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Masukkan nama Anda terlebih dahulu.'),
          backgroundColor: Colors.orangeAccent,
        ),
      );
      return;
    }

    if (_cartItems.isEmpty) return;

    setState(() {
      _isProcessing = true;
    });

    final int totalHarga =
        _cartItems.fold(0, (sum, item) => sum + item.subtotal);

    try {
      // 1. Create order in Laravel database
      final List orderItems = _cartItems.map((item) {
        return {
          'menu_id': item.menuId,
          'jumlah': item.quantity,
          'harga': item.harga,
          'notes': item.notes.isNotEmpty ? item.notes : null,
        };
      }).toList();

      final Map<String, dynamic> orderPayload = {
        'customer_name': name,
        'table_number': int.parse(widget.tableNumber),
        'order_source': 'customer',
        'order_type': 'makan_tempat',
        'total_harga': totalHarga,
        'payment_status': 'pending',
        'items': orderItems,
      };

      final response = await http.post(
        Uri.parse('${widget.baseUrl}/orders'),
        headers: {'Content-Type': 'application/json'},
        body: json.encode(orderPayload),
      );

      final Map<String, dynamic> result = json.decode(response.body);
      if (response.statusCode != 201 || result['success'] != true) {
        throw Exception(result['message'] ?? 'Gagal membuat pesanan');
      }

      final createdOrder = result['data'];
      final int orderId = createdOrder['id'];

      // 2. Generate Midtrans Snap Token
      final Map<String, dynamic> tokenPayload = {
        'amount': totalHarga,
        'order_id': 'CUST-$orderId-${DateTime.now().millisecondsSinceEpoch}',
        'customer_name': name,
        'customer_email': 'customer@hanachicks.com',
        'customer_phone': '08000000000',
        'items': _cartItems.map((item) {
          return {
            'id': item.id,
            'name': item.namaMenu,
            'price': item.harga,
            'quantity': item.quantity,
          };
        }).toList(),
      };

      final tokenResponse = await http.post(
        Uri.parse('${widget.baseUrl}/payments/generate-token'),
        headers: {'Content-Type': 'application/json'},
        body: json.encode(tokenPayload),
      );

      final Map<String, dynamic> tokenResult = json.decode(tokenResponse.body);
      if (tokenResponse.statusCode != 200 || tokenResult['success'] != true) {
        throw Exception(
            tokenResult['message'] ?? 'Gagal membuat token pembayaran');
      }

      final String snapToken = tokenResult['snap_token'];
      final String transactionId = tokenResult['transaction_id'];

      setState(() {
        _isProcessing = false;
        _cartItems.clear(); // Clear local cart upon successful token generation
      });

      // 3. Navigate to Payment Webview
      if (mounted) {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => PaymentWebViewScreen(
              orderId: orderId,
              customerName: name,
              tableNumber: widget.tableNumber,
              snapToken: snapToken,
              transactionId: transactionId,
              totalAmount: totalHarga,
              baseUrl: widget.baseUrl,
              cartItems: _cartItems, // Passes empty list or we could keep the reference
            ),
          ),
        );
      }
    } catch (e) {
      setState(() {
        _isProcessing = false;
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Eror: $e'),
            backgroundColor: Colors.redAccent,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    // Assets URL
    String baseAssetUrl = widget.baseUrl;
    if (baseAssetUrl.endsWith('/api')) {
      baseAssetUrl = baseAssetUrl.substring(0, baseAssetUrl.length - 4);
    }

    final int totalCartItems =
        _cartItems.fold(0, (sum, item) => sum + item.quantity);

    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppTheme.surfaceColor,
        elevation: 1,
        title: Row(
          children: [
            Image.asset(
              'assets/images/logo-hanachicks.png',
              height: 36,
              errorBuilder: (context, error, stackTrace) =>
                  const Icon(Icons.restaurant, color: AppTheme.primaryColor),
            ),
            const SizedBox(width: 8),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'HANA CHICKS',
                  style: TextStyle(fontWeight: FontWeight.w900, fontSize: 16, color: Color(0xFF1F2937)),
                ),
                Container(
                  margin: const EdgeInsets.only(top: 1),
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                  decoration: BoxDecoration(
                    color: AppTheme.primaryColor.withOpacity(0.1),
                    border: Border.all(color: AppTheme.primaryColor, width: 0.5),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    'Meja ${widget.tableNumber}',
                    style: const TextStyle(
                        fontSize: 9,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primaryColor),
                  ),
                )
              ],
            )
          ],
        ),
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppTheme.primaryColor))
          : _isProcessing
              ? Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: const [
                      CircularProgressIndicator(color: AppTheme.primaryColor),
                      SizedBox(height: 16),
                      Text('Memproses Pesanan Anda...',
                          style: TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF1F2937))),
                    ],
                  ),
                )
              : IndexedStack(
                  index: _currentTabIndex,
                  children: [
                    _buildCatalogTab(baseAssetUrl),
                    _buildCartTab(),
                  ],
                ),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentTabIndex,
        selectedItemColor: AppTheme.primaryColor,
        unselectedItemColor: const Color(0xFF9CA3AF),
        backgroundColor: AppTheme.surfaceColor,
        onTap: (index) {
          setState(() {
            _currentTabIndex = index;
          });
        },
        items: [
          const BottomNavigationBarItem(
            icon: Icon(Icons.restaurant_menu),
            label: 'Menu Utama',
          ),
          BottomNavigationBarItem(
            icon: Stack(
              alignment: Alignment.center,
              children: [
                const Icon(Icons.shopping_cart),
                if (totalCartItems > 0)
                  Positioned(
                    right: 0,
                    top: 0,
                    child: Container(
                      padding: const EdgeInsets.all(2),
                      decoration: const BoxDecoration(
                          color: Colors.red, shape: BoxShape.circle),
                      constraints: const BoxConstraints(
                        minWidth: 14,
                        minHeight: 14,
                      ),
                      child: Text(
                        '$totalCartItems',
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 8,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
                    ),
                  )
              ],
            ),
            label: 'Keranjang',
          ),
        ],
      ),
    );
  }

  Widget _buildCatalogTab(String baseAssetUrl) {
    final filteredMenus = _menus.where((menu) {
      final matchCat = _selectedCategoryId == 'semua' ||
          menu.kategoriId == _selectedCategoryId;
      final matchSearch =
          menu.namaMenu.toLowerCase().contains(_searchQuery.toLowerCase());
      return matchCat && matchSearch && menu.status == 'available';
    }).toList();

    return Column(
      children: [
        // Search Input
        Padding(
          padding: const EdgeInsets.all(12.0),
          child: TextField(
            onChanged: (val) {
              setState(() {
                _searchQuery = val;
              });
            },
            style: const TextStyle(color: Color(0xFF1F2937), fontSize: 13),
            decoration: InputDecoration(
              hintText: 'Cari menu favorit Anda...',
              hintStyle: const TextStyle(color: Color(0xFF9CA3AF), fontSize: 13),
              prefixIcon: const Icon(Icons.search, color: Color(0xFF9CA3AF), size: 18),
              filled: true,
              fillColor: AppTheme.surfaceColor,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey[200]!),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey[200]!),
              ),
              contentPadding: const EdgeInsets.symmetric(horizontal: 12),
            ),
          ),
        ),

        // Categories Scroll
        SizedBox(
          height: 38,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12),
            children: [
              Padding(
                padding: const EdgeInsets.only(right: 8.0),
                child: ChoiceChip(
                  label: const Text('Semua'),
                  selected: _selectedCategoryId == 'semua',
                  selectedColor: AppTheme.primaryColor,
                  backgroundColor: AppTheme.surfaceColor,
                  labelStyle: TextStyle(
                    color: _selectedCategoryId == 'semua'
                        ? Colors.white
                        : const Color(0xFF4B5563),
                    fontWeight: FontWeight.bold,
                    fontSize: 12,
                  ),
                  onSelected: (_) {
                    setState(() {
                      _selectedCategoryId = 'semua';
                    });
                  },
                ),
              ),
              ..._categories.map((cat) {
                final isSelected = _selectedCategoryId == cat.id;
                return Padding(
                  padding: const EdgeInsets.only(right: 8.0),
                  child: ChoiceChip(
                    label: Text(cat.namaKategori),
                    selected: isSelected,
                    selectedColor: AppTheme.primaryColor,
                    backgroundColor: AppTheme.surfaceColor,
                    labelStyle: TextStyle(
                      color: isSelected ? Colors.white : const Color(0xFF4B5563),
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                    ),
                    onSelected: (_) {
                      setState(() {
                        _selectedCategoryId = cat.id;
                      });
                    },
                  ),
                );
              }).toList(),
            ],
          ),
        ),

        const SizedBox(height: 10),

        // Compact Grid View
        Expanded(
          child: filteredMenus.isEmpty
              ? const Center(
                  child: Text(
                    'Tidak ada menu yang cocok.',
                    style: TextStyle(color: Color(0xFF9CA3AF), fontSize: 13),
                  ),
                )
              : GridView.builder(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 2,
                    childAspectRatio: 1.15, // Wider and extremely compact
                    crossAxisSpacing: 8,
                    mainAxisSpacing: 8,
                  ),
                  itemCount: filteredMenus.length,
                  itemBuilder: (context, idx) {
                    final menu = filteredMenus[idx];
                    final int inCartQty = _getItemCartQty(menu.id);

                    // Find representation in cart
                    final cartItemIndex = _cartItems
                        .indexWhere((ci) => ci.menuId == menu.id);
                    final String cartItemId = cartItemIndex != -1
                        ? _cartItems[cartItemIndex].id
                        : '${menu.id}';

                    return Container(
                      decoration: BoxDecoration(
                        color: AppTheme.surfaceColor,
                        borderRadius: BorderRadius.circular(10),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.04),
                            blurRadius: 4,
                            offset: const Offset(0, 2),
                          )
                        ],
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          // Small Menu Image
                          Container(
                            height: 75,
                            width: double.infinity,
                            decoration: const BoxDecoration(
                              color: Color(0xFFF3F4F6),
                              borderRadius: BorderRadius.vertical(top: Radius.circular(10)),
                            ),
                            child: ClipRRect(
                              borderRadius: const BorderRadius.vertical(top: Radius.circular(10)),
                              child: menu.gambar != null
                                  ? Image.network(
                                      '$baseAssetUrl/${menu.gambar}',
                                      fit: BoxFit.cover,
                                      errorBuilder: (context, error, stackTrace) =>
                                          const Center(child: Text('🍽️', style: TextStyle(fontSize: 22))),
                                    )
                                  : const Center(
                                      child: Text('🍽️', style: TextStyle(fontSize: 22)),
                                    ),
                            ),
                          ),
                          // Compact Details
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 8.0, vertical: 6.0),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  menu.namaMenu,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF1F2937)),
                                ),
                                const SizedBox(height: 1),
                                Text(
                                  'Rp ${menu.harga.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}',
                                  style: const TextStyle(
                                      fontSize: 11,
                                      color: AppTheme.primaryColor,
                                      fontWeight: FontWeight.w800),
                                ),
                                const SizedBox(height: 4),
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    // Stock label
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                                      decoration: BoxDecoration(
                                        color: menu.stok > 0
                                            ? const Color(0xFF10B981).withOpacity(0.1)
                                            : Colors.red.withOpacity(0.1),
                                        border: Border.all(
                                          color: menu.stok > 0
                                              ? const Color(0xFF10B981)
                                              : Colors.red,
                                          width: 0.5,
                                        ),
                                        borderRadius: BorderRadius.circular(4),
                                      ),
                                      child: Text(
                                        menu.stok > 0 ? 'Stok: ${menu.stok}' : 'Habis',
                                        style: TextStyle(
                                          fontSize: 7.5,
                                          fontWeight: FontWeight.bold,
                                          color: menu.stok > 0
                                              ? const Color(0xFF10B981)
                                              : Colors.red,
                                        ),
                                      ),
                                    ),
                                    // Add to Cart
                                    if (menu.stok > 0)
                                      inCartQty > 0
                                          ? Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                GestureDetector(
                                                  onTap: () => _updateCartQty(cartItemId, inCartQty - 1),
                                                  child: Container(
                                                    padding: const EdgeInsets.all(2),
                                                    decoration: BoxDecoration(
                                                      border: Border.all(color: AppTheme.primaryColor, width: 1),
                                                      shape: BoxShape.circle,
                                                    ),
                                                    child: const Icon(Icons.remove, size: 9, color: AppTheme.primaryColor),
                                                  ),
                                                ),
                                                Padding(
                                                  padding: const EdgeInsets.symmetric(horizontal: 4),
                                                  child: Text(
                                                    '$inCartQty',
                                                    style: const TextStyle(
                                                        fontWeight: FontWeight.bold,
                                                        fontSize: 10,
                                                        color: Color(0xFF1F2937)),
                                                  ),
                                                ),
                                                GestureDetector(
                                                  onTap: () => _updateCartQty(cartItemId, inCartQty + 1),
                                                  child: Container(
                                                    padding: const EdgeInsets.all(2),
                                                    decoration: BoxDecoration(
                                                      border: Border.all(color: AppTheme.primaryColor, width: 1),
                                                      shape: BoxShape.circle,
                                                    ),
                                                    child: const Icon(Icons.add, size: 9, color: AppTheme.primaryColor),
                                                  ),
                                                ),
                                              ],
                                            )
                                          : InkWell(
                                              onTap: () => _handleAddToCart(menu),
                                              child: Container(
                                                padding: const EdgeInsets.all(4),
                                                decoration: const BoxDecoration(
                                                  color: AppTheme.primaryColor,
                                                  shape: BoxShape.circle,
                                                ),
                                                child: const Icon(Icons.add, size: 11, color: Colors.white),
                                              ),
                                            ),
                                  ],
                                )
                              ],
                            ),
                          )
                        ],
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _buildCartTab() {
    final int total = _cartItems.fold(0, (sum, item) => sum + item.subtotal);

    if (_cartItems.isEmpty) {
      return const Center(
        child: Text(
          'Keranjang belanja Anda kosong.',
          style: TextStyle(
            color: Color(0xFF4B5563),
            fontSize: 14,
            fontWeight: FontWeight.w500,
          ),
        ),
      );
    }

    return Column(
      children: [
        Expanded(
          child: ListView.builder(
            padding: const EdgeInsets.all(12),
            itemCount: _cartItems.length,
            itemBuilder: (context, idx) {
              final item = _cartItems[idx];
              return Card(
                color: AppTheme.surfaceColor,
                elevation: 1,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                margin: const EdgeInsets.only(bottom: 8),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 12.0, vertical: 10.0),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.namaMenu,
                              style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13,
                                  color: Color(0xFF1F2937)),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'Rp ${item.harga.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}',
                              style: const TextStyle(
                                  fontSize: 11,
                                  color: Color(0xFF4B5563)),
                            )
                          ],
                        ),
                      ),
                      // Qty controls
                      Row(
                        children: [
                          IconButton(
                            icon: const Icon(Icons.remove_circle_outline,
                                color: AppTheme.primaryColor, size: 20),
                            onPressed: () => _updateCartQty(item.id, item.quantity - 1),
                          ),
                          Text('${item.quantity}',
                              style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13,
                                  color: Color(0xFF1F2937))),
                          IconButton(
                            icon: const Icon(Icons.add_circle_outline,
                                color: AppTheme.primaryColor, size: 20),
                            onPressed: () => _updateCartQty(item.id, item.quantity + 1),
                          ),
                        ],
                      ),
                      const SizedBox(width: 4),
                      Text(
                        'Rp ${item.subtotal.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}',
                        style: const TextStyle(
                            fontWeight: FontWeight.w800,
                            fontSize: 12,
                            color: AppTheme.primaryColor),
                      )
                    ],
                  ),
                ),
              );
            },
          ),
        ),

        // Checkout Form panel
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppTheme.surfaceColor,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(16)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.05),
                blurRadius: 10,
                offset: const Offset(0, -2),
              )
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Total
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Total Pembayaran',
                      style: TextStyle(
                          fontWeight: FontWeight.w500,
                          fontSize: 13,
                          color: Color(0xFF4B5563))),
                  Text(
                    'Rp ${total.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}',
                    style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                        color: AppTheme.primaryColor),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              // Name Field
              TextField(
                controller: _nameController,
                style: const TextStyle(color: Color(0xFF1F2937), fontSize: 13),
                decoration: InputDecoration(
                  hintText: 'Nama Pelanggan (misal: Budi)',
                  hintStyle: const TextStyle(color: Color(0xFF9CA3AF), fontSize: 13),
                  filled: true,
                  fillColor: const Color(0xFFF3F4F6),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: BorderSide.none,
                  ),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                ),
              ),
              const SizedBox(height: 12),
              // Checkout Button
              ElevatedButton(
                onPressed: _handleCheckout,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryColor,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10)),
                ),
                child: const Text(
                  'Proses Pembayaran (Midtrans)',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                ),
              ),
            ],
          ),
        )
      ],
    );
  }
}
