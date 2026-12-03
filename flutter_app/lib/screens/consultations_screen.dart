import 'package:flutter/material.dart';
import '../api_client.dart';
import '../models.dart';
import '../ui.dart';

class ConsultationsScreen extends StatefulWidget {
  final AppUser user;
  const ConsultationsScreen({super.key, required this.user});
  @override
  State<ConsultationsScreen> createState() => _ConsultationsScreenState();
}

class _ConsultationsScreenState extends State<ConsultationsScreen> {
  late Future<List<Consultation>> _items = ApiClient.consultations();

  void _reload() => setState(() {
        _items = ApiClient.consultations();
      });

  Future<void> _act(String path, String ok,
      [Map<String, dynamic>? body]) async {
    await guard(context, () => ApiClient.post(path, body), ok: ok);
    _reload();
  }

  Future<void> _reschedule(Consultation c) async {
    List<Slot> open;
    try {
      open = (await ApiClient.slots()).where((s) => s.isOpen).toList();
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.message)));
      }
      return;
    }
    if (!mounted) return;
    final chosen = await showDialog<Slot>(
      context: context,
      builder: (_) => SimpleDialog(
        title: const Text('Choose a new slot'),
        children: open.isEmpty
            ? [
                const Padding(
                    padding: EdgeInsets.all(16),
                    child: Text('No open slots available.'))
              ]
            : [
                for (final s in open)
                  SimpleDialogOption(
                    onPressed: () => Navigator.pop(context, s),
                    child: Text(
                        '${fmtRange(s.start, s.end)}  •  ${s.facultyName}'),
                  ),
              ],
      ),
    );
    if (chosen == null) return;
    await _act('/consultations/${c.id}/reschedule',
        'Rescheduled. Waiting for confirmation.', {'new_slot_id': chosen.id});
  }

  List<Widget> _actions(Consultation c) {
    if (!c.isActive) return [];
    final role = widget.user.role;
    return [
      if (role == 'faculty' && c.status == 'pending')
        TextButton(
            onPressed: () =>
                _act('/consultations/${c.id}/confirm', 'Confirmed.'),
            child: const Text('Confirm')),
      if (role == 'faculty' && c.status == 'confirmed')
        TextButton(
            onPressed: () =>
                _act('/consultations/${c.id}/complete', 'Marked as completed.'),
            child: const Text('Complete')),
      if (role == 'student')
        TextButton(
            onPressed: () => _reschedule(c), child: const Text('Reschedule')),
      if (role == 'student' || role == 'faculty')
        TextButton(
            onPressed: () => _act(
                '/consultations/${c.id}/cancel', 'Cancelled. Slot released.'),
            child: const Text('Cancel')),
    ];
  }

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
              'No consultations yet.',
              () async => _reload(),
            );
          }
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              children: [
                for (final c in items)
                  Card(
                    margin:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    child: Padding(
                      padding: const EdgeInsets.all(12),
                      child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(children: [
                              Icon(Icons.circle,
                                  color: statusColor(c.status), size: 14),
                              const SizedBox(width: 8),
                              Text(c.status.toUpperCase(),
                                  style: const TextStyle(
                                      fontWeight: FontWeight.bold)),
                              const Spacer(),
                              Text('Reminder: ${c.reminderStatus}',
                                  style: const TextStyle(fontSize: 12)),
                            ]),
                            const SizedBox(height: 6),
                            Text(fmtRange(c.start, c.end)),
                            Text(
                                'Faculty: ${c.facultyName}  •  Student: ${c.studentName}'),
                            if ((c.topic ?? '').isNotEmpty)
                              Text('Topic: ${c.topic}'),
                            Wrap(children: _actions(c)),
                          ]),
                    ),
                  ),
              ],
            ),
          );
        },
      );
}
