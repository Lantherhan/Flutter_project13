import 'package:flutter/material.dart';
import '../api_client.dart';
import '../models.dart';
import 'attention_screen.dart';
import 'consultations_screen.dart';
import 'login_screen.dart';
import 'slots_screen.dart';

class HomeScreen extends StatefulWidget {
  final AppUser user;
  const HomeScreen({super.key, required this.user});
  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _index = 0;

  Future<void> _signOut() async {
    String? errorMessage;
    try {
      await ApiClient.logout();
    } on ApiException catch (error) {
      errorMessage = error.message;
    }

    if (!mounted) return;
    if (errorMessage != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Signed out locally. $errorMessage'),
          backgroundColor: Colors.red.shade700,
        ),
      );
    }
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.user;
    final tabs = <(String, IconData, Widget)>[
      (
        u.role == 'faculty' ? 'My slots' : 'Slots',
        Icons.event_available,
        SlotsScreen(user: u)
      ),
      ('Consultations', Icons.list_alt, ConsultationsScreen(user: u)),
      if (u.role == 'faculty')
        ('Needs action', Icons.warning_amber, const AttentionScreen()),
    ];
    return Scaffold(
      appBar: AppBar(
        title: Text(
          '${u.name} (${u.role})',
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
        actions: [
          IconButton(
            tooltip: 'Switch user',
            icon: const Icon(Icons.logout),
            onPressed: _signOut,
          ),
        ],
      ),
      body: IndexedStack(index: _index, children: [for (final t in tabs) t.$3]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: [
          for (final t in tabs)
            NavigationDestination(icon: Icon(t.$2), label: t.$1),
        ],
      ),
    );
  }
}
