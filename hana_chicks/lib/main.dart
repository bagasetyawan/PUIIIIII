import 'package:flutter/material.dart';
import 'layar/scanner_screen.dart';
import 'tema/app_theme.dart';

void main() {
  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Hana Chicks',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      home: const ScannerScreen(),
    );
  }
}
