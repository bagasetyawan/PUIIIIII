import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../layanan/api_service.dart';
import '../tema/app_theme.dart';
import 'customer_menu_screen.dart';

class ScannerScreen extends StatefulWidget {
  const ScannerScreen({super.key});

  @override
  State<ScannerScreen> createState() => _ScannerScreenState();
}

class _ScannerScreenState extends State<ScannerScreen> with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  final MobileScannerController _scannerController = MobileScannerController();
  bool _isFlashOn = false;
  bool _isLoading = false;
  bool _isScanned = false;
  final TextEditingController _tableInputController = TextEditingController();
  final TextEditingController _urlInputController = TextEditingController();
  String _currentBaseUrl = '';

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 2),
    )..repeat(reverse: true);
    _loadCurrentBaseUrl();
  }

  Future<void> _loadCurrentBaseUrl() async {
    final url = await ApiService.getBaseUrl();
    setState(() {
      _currentBaseUrl = url;
    });
  }

  @override
  void dispose() {
    _animationController.dispose();
    _scannerController.dispose();
    _tableInputController.dispose();
    _urlInputController.dispose();
    super.dispose();
  }

  Future<void> _handleTableVerification(String tableNumber) async {
    if (_isLoading) return;
    
    setState(() {
      _isLoading = true;
    });

    final result = await ApiService.verifyTable(tableNumber);

    setState(() {
      _isLoading = false;
    });

    if (mounted) {
      if (result['success'] == true) {
        _showSuccessDialog(result['table_number'], result['base_url']);
      } else {
        _showErrorDialog(result['message']);
      }
    }
  }

  void _showSuccessDialog(String tableNumber, String baseUrl) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        backgroundColor: AppTheme.surfaceColor,
        title: Row(
          children: const [
            Icon(Icons.check_circle, color: Color(0xFF10B981), size: 28),
            SizedBox(width: 8),
            Text(
              'Meja Terverifikasi',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18, color: Color(0xFF1F2937)),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Anda terdeteksi berada di Meja $tableNumber.',
              style: const TextStyle(fontSize: 15, color: Color(0xFF4B5563)),
            ),
            const SizedBox(height: 12),
            const Text(
              'Aplikasi akan mengalihkan Anda untuk memuat menu makanan.',
              style: TextStyle(fontSize: 14, color: Color(0xFF6B7280)),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(context);
              setState(() {
                _isScanned = false;
              });
            },
            child: const Text('Kembali', style: TextStyle(color: Color(0xFF6B7280))),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.pop(context);
              setState(() {
                _isScanned = false;
              });
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => CustomerMenuScreen(
                    tableNumber: tableNumber,
                    baseUrl: baseUrl,
                  ),
                ),
              );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
            ),
            child: const Text('Buka Menu & Pesan'),
          ),
        ],
      ),
    );
  }

  void _showErrorDialog(String errorMessage) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        backgroundColor: AppTheme.surfaceColor,
        title: Row(
          children: const [
            Icon(Icons.error_outline, color: Color(0xFFEF4444), size: 28),
            SizedBox(width: 8),
            Text(
              'Pemberitahuan',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18, color: Color(0xFF1F2937)),
            ),
          ],
        ),
        content: Text(
          errorMessage,
          style: const TextStyle(fontSize: 15, color: Color(0xFF4B5563)),
        ),
        actions: [
          ElevatedButton(
            onPressed: () {
              Navigator.pop(context);
              setState(() {
                _isScanned = false;
              });
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFEF4444),
              foregroundColor: Colors.white,
            ),
            child: const Text('Tutup'),
          ),
        ],
      ),
    );
  }

  void _showSettingsDialog() {
    _urlInputController.text = _currentBaseUrl;
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        backgroundColor: AppTheme.surfaceColor,
        title: Row(
          children: const [
            Icon(Icons.settings, color: AppTheme.primaryColor, size: 26),
            SizedBox(width: 8),
            Text(
              'Pengaturan Server',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18, color: Color(0xFF1F2937)),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Masukkan URL Ngrok Server Back-end:',
              style: TextStyle(fontSize: 14, color: Color(0xFF4B5563)),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _urlInputController,
              style: const TextStyle(color: Color(0xFF1F2937), fontSize: 13),
              decoration: InputDecoration(
                hintText: 'https://xxxx.ngrok-free.app',
                hintStyle: const TextStyle(color: Color(0xFF9CA3AF), fontSize: 13),
                filled: true,
                fillColor: const Color(0xFFF3F4F6),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                  borderSide: BorderSide.none,
                ),
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal', style: TextStyle(color: Color(0xFF6B7280))),
          ),
          ElevatedButton(
            onPressed: () async {
              String inputUrl = _urlInputController.text.trim();
              if (inputUrl.isNotEmpty) {
                final navigator = Navigator.of(context);
                final scaffoldMessenger = ScaffoldMessenger.of(context);
                await ApiService.setBaseUrl(inputUrl);
                await _loadCurrentBaseUrl();
                if (mounted) {
                  navigator.pop();
                  scaffoldMessenger.showSnackBar(
                    SnackBar(
                      content: Text('Server URL berhasil diubah ke: $_currentBaseUrl'),
                      backgroundColor: AppTheme.primaryColor,
                    ),
                  );
                }
              }
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
            ),
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        centerTitle: true,
        title: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Image.asset(
              'assets/images/logo-hanachicks.png',
              height: 36,
              errorBuilder: (context, error, stackTrace) => Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: AppTheme.primaryColor,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(Icons.restaurant, color: Colors.white, size: 20),
              ),
            ),
            const SizedBox(width: 10),
            const Text(
              'Hana Chicks',
              style: TextStyle(
                fontWeight: FontWeight.w900,
                fontSize: 20,
                letterSpacing: 1.2,
                color: Color(0xFF1F2937),
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.settings, color: Color(0xFF4B5563)),
            onPressed: _showSettingsDialog,
          ),
        ],
      ),
      body: Stack(
        children: [
          SingleChildScrollView(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  const SizedBox(height: 10),
                  const Text(
                    'Selamat Datang!',
                    style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: Color(0xFF1F2937)),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Silakan memindai QR Code yang tertera di meja Anda untuk mulai memesan.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 14, color: Color(0xFF4B5563)),
                  ),
                  const SizedBox(height: 30),

                  // Viewfinder Scanner Container
                  Center(
                    child: Stack(
                      children: [
                        Container(
                          width: 280,
                          height: 280,
                          decoration: BoxDecoration(
                            color: Colors.black,
                            borderRadius: BorderRadius.circular(24),
                            border: Border.all(color: Colors.black12, width: 2),
                          ),
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(22),
                            child: Stack(
                              children: [
                                MobileScanner(
                                  controller: _scannerController,
                                  onDetect: (capture) {
                                    final List<Barcode> barcodes = capture.barcodes;
                                    if (barcodes.isNotEmpty && !_isScanned) {
                                      final String? rawVal = barcodes.first.rawValue;
                                      if (rawVal != null) {
                                        setState(() {
                                          _isScanned = true;
                                        });
                                        String tableNum = rawVal;
                                        if (rawVal.contains('table=')) {
                                          final uri = Uri.parse(rawVal);
                                          tableNum = uri.queryParameters['table'] ?? rawVal;
                                        }
                                        _handleTableVerification(tableNum);
                                      }
                                    }
                                  },
                                ),
                                AnimatedBuilder(
                                  animation: _animationController,
                                  builder: (context, child) {
                                    return Positioned(
                                      top: _animationController.value * 270 + 5,
                                      left: 10,
                                      right: 10,
                                      child: Container(
                                        height: 3,
                                        decoration: BoxDecoration(
                                          boxShadow: [
                                            BoxShadow(
                                              color: AppTheme.primaryColor.withOpacity(0.8),
                                              blurRadius: 10,
                                              spreadRadius: 2,
                                            ),
                                          ],
                                          color: AppTheme.primaryColor,
                                        ),
                                      ),
                                    );
                                  },
                                ),
                              ],
                            ),
                          ),
                        ),
                        ..._buildBorders(),
                      ],
                    ),
                  ),

                  const SizedBox(height: 30),

                  // Control Panel
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      IconButton(
                        icon: Icon(
                          _isFlashOn ? Icons.flash_on : Icons.flash_off,
                          color: _isFlashOn ? AppTheme.primaryColor : Color(0xFF4B5563),
                        ),
                        iconSize: 28,
                        onPressed: () {
                          _scannerController.toggleTorch();
                          setState(() {
                            _isFlashOn = !_isFlashOn;
                          });
                        },
                        style: IconButton.styleFrom(
                          backgroundColor: AppTheme.surfaceColor,
                          padding: const EdgeInsets.all(12),
                          shadowColor: Colors.black.withOpacity(0.1),
                          elevation: 2,
                        ),
                      ),
                      const SizedBox(width: 16),
                      ElevatedButton.icon(
                        onPressed: () => _handleTableVerification('1'), // Simulated Table 1
                        icon: const Icon(Icons.camera_alt),
                        label: const Text('Simulasi Pindai Meja 1'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryColor,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ],
                  ),

                  const SizedBox(height: 30),

                  // Manual Table Input (Backup Option)
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppTheme.surfaceColor,
                      borderRadius: BorderRadius.circular(16),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withOpacity(0.04),
                          blurRadius: 6,
                          offset: const Offset(0, 3),
                        )
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Kendala Scan QR Code?',
                          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: Color(0xFF1F2937)),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Masukkan nomor meja manual dari stiker meja Anda.',
                          style: TextStyle(fontSize: 12, color: Color(0xFF6B7280)),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: _tableInputController,
                                keyboardType: TextInputType.number,
                                style: const TextStyle(color: Color(0xFF1F2937), fontSize: 13),
                                decoration: InputDecoration(
                                  hintText: 'No. Meja (contoh: 3)',
                                  hintStyle: const TextStyle(color: Color(0xFF9CA3AF), fontSize: 13),
                                  filled: true,
                                  fillColor: const Color(0xFFF3F4F6),
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(8),
                                    borderSide: BorderSide.none,
                                  ),
                                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                ),
                              ),
                            ),
                            const SizedBox(width: 10),
                            ElevatedButton(
                              onPressed: () {
                                if (_tableInputController.text.trim().isNotEmpty) {
                                  _handleTableVerification(_tableInputController.text.trim());
                                }
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppTheme.primaryColor,
                                foregroundColor: Colors.white,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                              ),
                              child: const Text('Kirim', style: TextStyle(fontWeight: FontWeight.bold)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (_isLoading)
            Positioned.fill(
              child: Container(
                color: Colors.black26,
                child: Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: const [
                      CircularProgressIndicator(color: AppTheme.primaryColor),
                      SizedBox(height: 16),
                      Text(
                        'Menghubungkan ke Server...',
                        style: TextStyle(fontWeight: FontWeight.bold, color: Colors.white),
                      ),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  List<Widget> _buildBorders() {
    const double borderSize = 24.0;
    const double borderWidth = 4.0;
    const Color borderColor = AppTheme.primaryColor;

    return [
      Positioned(top: 0, left: 0, child: Container(width: borderSize, height: borderWidth, color: borderColor)),
      Positioned(top: 0, left: 0, child: Container(width: borderWidth, height: borderSize, color: borderColor)),
      Positioned(top: 0, right: 0, child: Container(width: borderSize, height: borderWidth, color: borderColor)),
      Positioned(top: 0, right: 0, child: Container(width: borderWidth, height: borderSize, color: borderColor)),
      Positioned(bottom: 0, left: 0, child: Container(width: borderSize, height: borderWidth, color: borderColor)),
      Positioned(bottom: 0, left: 0, child: Container(width: borderWidth, height: borderSize, color: borderColor)),
      Positioned(bottom: 0, right: 0, child: Container(width: borderSize, height: borderWidth, color: borderColor)),
      Positioned(bottom: 0, right: 0, child: Container(width: borderWidth, height: borderSize, color: borderColor)),
    ];
  }
}
