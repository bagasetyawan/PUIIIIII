import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:webview_flutter/webview_flutter.dart';
import '../model/menu_state.dart';
import '../tema/app_theme.dart';
import 'order_success_screen.dart';

class PaymentWebViewScreen extends StatefulWidget {
  final int orderId;
  final String customerName;
  final String tableNumber;
  final String snapToken;
  final String transactionId;
  final int totalAmount;
  final String baseUrl;
  final List<CartItem> cartItems;

  const PaymentWebViewScreen({
    super.key,
    required this.orderId,
    required this.customerName,
    required this.tableNumber,
    required this.snapToken,
    required this.transactionId,
    required this.totalAmount,
    required this.baseUrl,
    required this.cartItems,
  });

  @override
  State<PaymentWebViewScreen> createState() => _PaymentWebViewScreenState();
}

class _PaymentWebViewScreenState extends State<PaymentWebViewScreen> {
  late final WebViewController _controller;
  Timer? _statusTimer;
  bool _isPageLoading = true;
  int _secondsElapsed = 0;

  @override
  void initState() {
    super.initState();

    // 1. Initialize WebView Controller
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          onPageStarted: (String url) {
            setState(() {
              _isPageLoading = true;
            });
          },
          onPageFinished: (String url) {
            setState(() {
              _isPageLoading = false;
            });
          },
          onNavigationRequest: (NavigationRequest request) {
            return NavigationDecision.navigate;
          },
        ),
      )
      ..loadRequest(
        Uri.parse('https://app.sandbox.midtrans.com/snap/v2/vtweb/${widget.snapToken}'),
      );

    // 2. Start Background Status Polling
    _startStatusPolling();
  }

  @override
  void dispose() {
    _statusTimer?.cancel();
    super.dispose();
  }

  void _startStatusPolling() {
    _statusTimer = Timer.periodic(const Duration(seconds: 3), (timer) async {
      _secondsElapsed += 3;

      // Timeout after 5 minutes
      if (_secondsElapsed >= 300) {
        _statusTimer?.cancel();
        _showTimeoutMessage();
        return;
      }

      try {
        final response = await http.get(
          Uri.parse('${widget.baseUrl}/payments/check-status/${widget.orderId}'),
        );

        if (response.statusCode == 200) {
          final Map<String, dynamic> result = json.decode(response.body);
          if (result['success'] == true) {
            final paymentData = result['data'];
            final String paymentStatus = paymentData['payment_status'] ?? '';
            final String orderStatus = paymentData['order_status'] ?? '';

            // Check if lunas / paid / settled / capture
            if (orderStatus == 'lunas' ||
                paymentStatus == 'settlement' ||
                paymentStatus == 'capture') {
              _statusTimer?.cancel();
              _showSuccessScreen();
            }
          }
        }
      } catch (e) {
        // Silent catch for polling errors
      }
    });
  }

  void _showTimeoutMessage() {
    if (!mounted) return;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        backgroundColor: AppTheme.surfaceColor,
        title: const Text(
          'Waktu Pembayaran Habis',
          style: TextStyle(color: Color(0xFF1F2937), fontWeight: FontWeight.bold, fontSize: 16),
        ),
        content: const Text(
          'Waktu tunggu status pembayaran telah habis. Jika Anda telah membayar, silakan tunjukkan bukti bayar ke Kasir.',
          style: TextStyle(color: Color(0xFF4B5563)),
        ),
        actions: [
          ElevatedButton(
            onPressed: () {
              Navigator.of(context).popUntil((route) => route.isFirst);
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
            ),
            child: const Text('Kembali ke Beranda'),
          )
        ],
      ),
    );
  }

  void _showSuccessScreen() {
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(
        builder: (context) => OrderSuccessScreen(
          orderId: widget.orderId,
          customerName: widget.customerName,
          tableNumber: widget.tableNumber,
          totalAmount: widget.totalAmount,
          cartItems: widget.cartItems,
        ),
      ),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppTheme.surfaceColor,
        title: const Text(
          'Metode Pembayaran',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: Color(0xFF1F2937)),
        ),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Color(0xFF1F2937)),
          onPressed: () {
            Navigator.pop(context);
          },
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.close, color: Color(0xFF1F2937)),
            onPressed: () {
              // Ask confirmation
              showDialog(
                context: context,
                builder: (context) => AlertDialog(
                  backgroundColor: AppTheme.surfaceColor,
                  title: const Text(
                    'Batal Pembayaran?',
                    style: TextStyle(color: Color(0xFF1F2937), fontWeight: FontWeight.bold, fontSize: 16),
                  ),
                  content: const Text(
                    'Apakah Anda yakin ingin membatalkan proses pembayaran? Pesanan Anda akan disimpan sebagai pending.',
                    style: TextStyle(color: Color(0xFF4B5563)),
                  ),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.pop(context),
                      child: const Text(
                        'Lanjutkan Bayar',
                        style: TextStyle(color: AppTheme.primaryColor),
                      ),
                    ),
                    ElevatedButton(
                      onPressed: () {
                        Navigator.pop(context); // Close dialog
                        Navigator.of(context).popUntil((route) => route.isFirst); // Go home
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.red,
                        foregroundColor: Colors.white,
                      ),
                      child: const Text('Ya, Batal'),
                    )
                  ],
                ),
              );
            },
          )
        ],
      ),
      body: Stack(
        children: [
          WebViewWidget(controller: _controller),
          if (_isPageLoading)
            const Center(
              child: CircularProgressIndicator(color: AppTheme.primaryColor),
            ),
        ],
      ),
    );
  }
}
