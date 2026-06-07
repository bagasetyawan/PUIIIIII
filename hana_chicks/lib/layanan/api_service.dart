import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../model/menu_state.dart';

class ApiService {
  static const String _defaultUrl = 'https://skirt-smirk-imbecile.ngrok-free.dev/api';
  static const String _urlKey = 'server_base_url';

  /// Fetch list of categories
  static Future<List<Category>> fetchCategories() async {
    try {
      final base = await getBaseUrl();
      final response = await http.get(Uri.parse('$base/categories')).timeout(const Duration(seconds: 5));
      if (response.statusCode == 200) {
        final Map<String, dynamic> body = json.decode(response.body);
        if (body['success'] == true) {
          final List list = body['data'] ?? [];
          return list.map((item) => Category.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// Fetch list of menus
  static Future<List<Menu>> fetchMenus() async {
    try {
      final base = await getBaseUrl();
      final response = await http.get(Uri.parse('$base/menus')).timeout(const Duration(seconds: 5));
      if (response.statusCode == 200) {
        final Map<String, dynamic> body = json.decode(response.body);
        if (body['success'] == true) {
          final List list = body['data'] ?? [];
          return list.map((item) => Menu.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// Gets the currently saved base URL
  static Future<String> getBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_urlKey) ?? _defaultUrl;
  }

  /// Sets the base URL (useful for configuring ngrok URL at runtime)
  static Future<void> setBaseUrl(String newUrl) async {
    final prefs = await SharedPreferences.getInstance();
    String url = newUrl.trim();
    if (url.endsWith('/')) {
      url = url.substring(0, url.length - 1);
    }
    if (!url.endsWith('/api') && !url.contains('/api/')) {
      url = '$url/api';
    }
    await prefs.setString(_urlKey, url);
  }

  /// Verifies if a scanned table number is valid and exists on the database
  static Future<Map<String, dynamic>> verifyTable(String tableNumber) async {
    try {
      final base = await getBaseUrl();
      final response = await http.get(
        Uri.parse('$base/tables'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 5));

      if (response.statusCode == 200) {
        final Map<String, dynamic> data = json.decode(response.body);
        if (data['success'] == true) {
          final List tables = data['data'] ?? [];
          
          // Check if tableNumber exists in the table list (checking both table_number and nomor_meja)
          final bool exists = tables.any((t) => 
            t['table_number'].toString() == tableNumber || 
            t['nomor_meja'].toString() == tableNumber || 
            t['id'].toString() == tableNumber
          );

          if (exists) {
            return {
              'success': true,
              'message': 'Meja $tableNumber terverifikasi.',
              'table_number': tableNumber,
              'base_url': base,
            };
          } else {
            return {
              'success': false,
              'message': 'Nomor meja $tableNumber tidak terdaftar di sistem.',
            };
          }
        }
      }
      return {
        'success': false,
        'message': 'Gagal memverifikasi meja. Status server: ${response.statusCode}',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Tidak dapat terhubung ke server ($e).',
      };
    }
  }
}
