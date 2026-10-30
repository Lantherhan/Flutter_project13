class AppUser {
  final int id;
  final String name;
  final String role;
  AppUser(this.id, this.name, this.role);
  factory AppUser.fromJson(Map<String, dynamic> j) =>
      AppUser(j['id'], j['name'], j['role']);
}

class Slot {
  final int id;
  final String facultyName;
  final DateTime start;
  final DateTime end;
  final String status;
  Slot(this.id, this.facultyName, this.start, this.end, this.status);
  bool get isOpen => status == 'open';
  factory Slot.fromJson(Map<String, dynamic> j) => Slot(
        j['id'],
        (j['faculty']?['name'] ?? '') as String,
        DateTime.parse(j['starts_at']).toLocal(),
        DateTime.parse(j['ends_at']).toLocal(),
        j['status'],
      );
}

class Consultation {
  final int id;
  final String status;
  final String? topic;
  final String reminderStatus;
  final String facultyName;
  final String studentName;
  final DateTime start;
  final DateTime end;
  Consultation(this.id, this.status, this.topic, this.reminderStatus,
      this.facultyName, this.studentName, this.start, this.end);
  bool get isActive => status == 'pending' || status == 'confirmed';
  factory Consultation.fromJson(Map<String, dynamic> j) => Consultation(
        j['id'],
        j['status'],
        j['topic'],
        j['reminder_status'] ?? 'pending',
        (j['slot']?['faculty']?['name'] ?? '') as String,
        (j['student']?['name'] ?? '') as String,
        DateTime.parse(j['slot']['starts_at']).toLocal(),
        DateTime.parse(j['slot']['ends_at']).toLocal(),
      );
}

String two(int n) => n.toString().padLeft(2, '0');
String fmtDate(DateTime d) =>
    '${d.year}-${two(d.month)}-${two(d.day)} ${two(d.hour)}:${two(d.minute)}';
String fmtRange(DateTime a, DateTime b) =>
    '${fmtDate(a)} – ${two(b.hour)}:${two(b.minute)}';
