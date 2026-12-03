import 'package:flutter/material.dart';
import '../api_client.dart';
import '../models.dart';
import '../ui.dart';

class SlotsScreen extends StatefulWidget {
  final AppUser user;
  const SlotsScreen({super.key, required this.user});
  @override
  State<SlotsScreen> createState() => _SlotsScreenState();
}

class _SlotsScreenState extends State<SlotsScreen> {
  late Future<List<Slot>> _slots = ApiClient.slots();

  void _reload() => setState(() {
        _slots = ApiClient.slots();
      });

  Future<void> _book(Slot s) async {
    final topic = TextEditingController();
    final go = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Request consultation'),
        content: TextField(
          controller: topic,
          maxLength: 120,
          decoration: const InputDecoration(labelText: 'Topic (optional)'),
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Cancel')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Request')),
        ],
      ),
    );
    if (go != true || !mounted) return;
    await guard(context,
        () => ApiClient.post('/slots/${s.id}/book', {'topic': topic.text}),
        ok: 'Request sent. Waiting for faculty confirmation.');
    _reload();
  }

  Future<void> _waitlist(Slot s) async {
    await guard(context, () => ApiClient.post('/slots/${s.id}/waitlist'),
        ok: 'Added to the waiting list.');
    _reload();
  }

  Future<void> _publish() async {
    final date = await showDatePicker(
      context: context,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 90)),
      initialDate: DateTime.now().add(const Duration(days: 1)),
    );
    if (date == null || !mounted) return;
    final from = await showTimePicker(
        context: context,
        initialTime: const TimeOfDay(hour: 9, minute: 0),
        helpText: 'START TIME');
    if (from == null || !mounted) return;
    final to = await showTimePicker(
        context: context,
        initialTime: from.replacing(hour: (from.hour + 1) % 24),
        helpText: 'END TIME');
    if (to == null || !mounted) return;

    final start =
        DateTime(date.year, date.month, date.day, from.hour, from.minute);
    final end = DateTime(date.year, date.month, date.day, to.hour, to.minute);
    await guard(
      context,
      () => ApiClient.post('/slots', {
        'starts_at': start.toUtc().toIso8601String(),
        'ends_at': end.toUtc().toIso8601String(),
      }),
      ok: 'Slot published.',
    );
    _reload();
  }

  @override
  Widget build(BuildContext context) {
    final role = widget.user.role;
    return Scaffold(
      floatingActionButton: role == 'faculty'
          ? FloatingActionButton.extended(
              onPressed: _publish,
              icon: const Icon(Icons.add),
              label: const Text('Publish slot'))
          : null,
      body: FutureBuilder<List<Slot>>(
        future: _slots,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snap.hasError) return ErrorView(snap.error!, _reload);
          final slots = snap.data!;
          if (slots.isEmpty) {
            return refreshableEmptyView(
              context,
              'No slots yet.',
              () async => _reload(),
            );
          }
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.only(bottom: 88),
              children: [
                for (final s in slots)
                  Card(
                    margin:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    child: ListTile(
                      title: Text(fmtRange(s.start, s.end)),
                      subtitle: Text(s.facultyName),
                      leading: Icon(Icons.circle,
                          color: statusColor(s.status), size: 14),
                      trailing: role != 'student'
                          ? Text(s.status)
                          : s.isOpen
                              ? FilledButton(
                                  onPressed: () => _book(s),
                                  child: const Text('Book'))
                              : OutlinedButton(
                                  onPressed: () => _waitlist(s),
                                  child: const Text('Waitlist')),
                    ),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}
