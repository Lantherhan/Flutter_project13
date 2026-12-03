import 'package:flutter/material.dart';
import 'api_client.dart';

/// Runs an action and shows success / error as a SnackBar. Returns true on success.
Future<bool> guard(BuildContext context, Future<void> Function() action,
    {String? ok}) async {
  final messenger = ScaffoldMessenger.of(context);
  try {
    await action();
    if (ok != null) messenger.showSnackBar(SnackBar(content: Text(ok)));
    return true;
  } on ApiException catch (e) {
    messenger.showSnackBar(SnackBar(
      content: Text(e.message),
      backgroundColor: Colors.red.shade700,
    ));
    return false;
  }
}

class ErrorView extends StatelessWidget {
  final Object error;
  final VoidCallback onRetry;
  const ErrorView(this.error, this.onRetry, {super.key});
  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.cloud_off, size: 48),
            const SizedBox(height: 12),
            Text('$error', textAlign: TextAlign.center),
            const SizedBox(height: 12),
            FilledButton(onPressed: onRetry, child: const Text('Retry')),
          ]),
        ),
      );
}

Widget refreshableEmptyView(
  BuildContext context,
  String message,
  Future<void> Function() onRefresh,
) =>
    RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          SizedBox(height: MediaQuery.of(context).size.height * 0.35),
          Center(child: Text(message)),
          const SizedBox(height: 120),
        ],
      ),
    );

Color statusColor(String s) => switch (s) {
      'confirmed' || 'completed' || 'open' => Colors.green,
      'pending' || 'booked' => Colors.orange,
      'cancelled' => Colors.red,
      _ => Colors.grey,
    };
