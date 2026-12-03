import 'package:flutter/material.dart';
import '../api_client.dart';
import '../models.dart';
import '../ui.dart';

/// Permanent failure path: reminders that could not be delivered and need a human.
class AttentionScreen extends StatefulWidget {
  const AttentionScreen({super.key});
  @override
  State<AttentionScreen> createState() => _AttentionScreenState();
}

class _AttentionScreenState extends State<AttentionScreen> {
  late Future<List<Consultation>> _items = ApiClient.attention();
  void _reload() => setState(() {
        _items = ApiClient.attention();
      });

  @override
  Widget build(BuildContext context) => FutureBuilder<List<Consultation>>(
        future: _items,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snap.hasError) return ErrorView(snap.error!, _reload);
          final items = snap.data!;
          if (items.isEmpty) {
            return refreshableEmptyView(
              context,
              'Nothing needs action.',
              () async => _reload(),
            );
          }
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              children: [
                for (final c in items)
                  Card(
                    child: ListTile(
                      leading:
                          const Icon(Icons.warning_amber, color: Colors.red),
                      title: Text('Reminder failed for ${c.studentName}'),
                      subtitle: Text(
                        '${fmtRange(c.start, c.end)}  •  ${c.facultyName}\nPlease contact the student manually.',
                      ),
                      isThreeLine: true,
                    ),
                  ),
              ],
            ),
          );
        },
      );
}
