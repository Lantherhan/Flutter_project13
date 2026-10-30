import 'package:flutter/material.dart';
import '../api_client.dart';
import '../models.dart';
import '../ui.dart';
import 'home_screen.dart';

/// Week 13 placeholder sign-in: pick a demo user.
/// Week 14 replaces this with real login (Sanctum token) + role-based access.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});
  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  late Future<List<AppUser>> _users = ApiClient.demoUsers();

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Faculty Consultation Scheduler')),
        body: FutureBuilder<List<AppUser>>(
          future: _users,
          builder: (context, snap) {
            if (snap.connectionState != ConnectionState.done) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snap.hasError) {
              return ErrorView(snap.error!, () => setState(() => _users = ApiClient.demoUsers()));
            }
            return ListView(
              padding: const EdgeInsets.all(12),
              children: [
                const Padding(
                  padding: EdgeInsets.all(8),
                  child: Text('Choose a demo user', style: TextStyle(fontSize: 18)),
                ),
                for (final u in snap.data!)
                  Card(
                    child: ListTile(
                      leading: const Icon(Icons.person),
                      title: Text(u.name),
                      subtitle: Text(u.role),
                      onTap: () {
                        ApiClient.user = u;
                        Navigator.of(context).pushReplacement(
                          MaterialPageRoute(builder: (_) => HomeScreen(user: u)),
                        );
                      },
                    ),
                  ),
              ],
            );
          },
        ),
      );
}
