import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiService {
  // Uses 10.0.2.2 for Android Emulator, localhost for iOS / Web
  static const String baseUrl = 'http://10.0.2.2:8000/api';

  /// Verifies if a scanned table number is valid and exists on the database
  static Future<Map<String, dynamic>> verifyTable(String tableNumber) async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/tables'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 5));

      if (response.statusCode == 200) {
        final Map<String, dynamic> data = json.decode(response.body);
        if (data['success'] == true) {
          final List tables = data['data'] ?? [];
          
          // Check if tableNumber exists in the table list
          final bool exists = tables.any((t) => 
            t['nomor_meja'].toString() == tableNumber || 
            t['id'].toString() == tableNumber
          );

          if (exists) {
            return {
              'success': true,
              'message': 'Meja $tableNumber terverifikasi.',
              'table_number': tableNumber,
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
      // Offline / Connection error fallback
      return {
        'success': false,
        'message': 'Tidak dapat terhubung ke server ($e). Hubungi kasir.',
      };
    }
  }
}
