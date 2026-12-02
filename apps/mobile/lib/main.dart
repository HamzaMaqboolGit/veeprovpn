import 'package:flutter/material.dart';

void main() => runApp(const VeeproApp());

class VeeproApp extends StatefulWidget {
  const VeeproApp({super.key});
  @override State<VeeproApp> createState() => _VeeproAppState();
}

class _VeeproAppState extends State<VeeproApp> {
  bool dark = true, connected = false;
  int tab = 0;
  Color get navy => dark ? const Color(0xff0d1b2e) : const Color(0xfff7faff);
  Color get ink => dark ? Colors.white : const Color(0xff14243a);
  @override
  Widget build(BuildContext context) => MaterialApp(
    debugShowCheckedModeBanner: false,
    theme: ThemeData(useMaterial3: true, colorSchemeSeed: const Color(0xff2478ed)),
    home: Scaffold(backgroundColor: navy, body: SafeArea(child: Column(children: [
      _header(), Expanded(child: _body()), _bottomNav(),
    ]))),
  );

  Widget _header() => Padding(padding: const EdgeInsets.fromLTRB(18, 16, 18, 10), child: Row(children: [
    Container(width: 44, height: 44, decoration: BoxDecoration(color: const Color(0xff123d78), borderRadius: BorderRadius.circular(14)), child: const Center(child: Text('V', style: TextStyle(color: Colors.white, fontSize: 25, fontWeight: FontWeight.w900)))),
    const SizedBox(width: 10), Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('VEEPRO VPN', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)), Text('Secure Browser Proxy', style: TextStyle(color: Colors.white54, fontSize: 11))])),
    Container(padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 9), decoration: BoxDecoration(color: dark ? const Color(0xff123f2a) : const Color(0xffe9fff0), border: Border.all(color: const Color(0xff31b96b)), borderRadius: BorderRadius.circular(24)), child: const Row(children: [Icon(Icons.circle, size: 9, color: Colors.orange), SizedBox(width: 7), Text('Free', style: TextStyle(color: Color(0xffb7f7c9), fontWeight: FontWeight.bold))])),
    IconButton(onPressed: () => setState(() => dark = !dark), icon: Icon(dark ? Icons.light_mode_outlined : Icons.dark_mode_outlined, color: ink)),
  ]));

  Widget _body() {
    if (tab == 4) return _profile();
    if (tab == 3) return Center(child: Text('Plans and upgrades', style: TextStyle(color: ink, fontSize: 22, fontWeight: FontWeight.bold)));
    return SingleChildScrollView(padding: const EdgeInsets.fromLTRB(18, 8, 18, 18), child: Column(children: [_connection(), const SizedBox(height: 16), _location(), const SizedBox(height: 14), Row(children: [_metric('Downloaded', Icons.download), _metric('Uploaded', Icons.upload), _metric('Connections', Icons.wifi), _metric('Duration', Icons.access_time)]), const SizedBox(height: 16), _feedbackPrompt()]));
  }

  Widget _connection() => Container(padding: const EdgeInsets.fromLTRB(8, 12, 8, 16), decoration: BoxDecoration(color: dark ? const Color(0xff101f35) : Colors.white, borderRadius: BorderRadius.circular(20), border: Border.all(color: dark ? const Color(0xff1c3858) : const Color(0xffdce8f5))), child: Column(children: [
    SizedBox(height: 190, child: Stack(alignment: Alignment.center, children: [for (final size in [180.0, 156.0, 140.0]) Container(width: size, height: size, decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: const Color(0xff2764a5).withOpacity(.35), width: 7))), SizedBox(width: 122, height: 122, child: ElevatedButton(onPressed: () => setState(() => connected = !connected), style: ElevatedButton.styleFrom(shape: const CircleBorder(), backgroundColor: const Color(0xff142642), foregroundColor: Colors.white, elevation: 0), child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [const Icon(Icons.power_settings_new, size: 34), const SizedBox(height: 8), Text(connected ? 'Connected' : 'Connect', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16))]))) ])),
    const SizedBox(height: 4), Row(mainAxisAlignment: MainAxisAlignment.center, children: [Icon(Icons.circle, size: 13, color: connected ? Colors.green : Colors.orange), const SizedBox(width: 7), Text(connected ? 'Connected' : 'Not connected', style: TextStyle(color: Colors.white70)), const SizedBox(width: 18), const Icon(Icons.lock_outline, size: 19, color: Colors.white70), const SizedBox(width: 6), const Text('Setup required', style: TextStyle(color: Colors.white70))]),
  ]));

  Widget _location() => Container(padding: const EdgeInsets.all(14), decoration: BoxDecoration(color: dark ? const Color(0xff172943) : Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: dark ? const Color(0xff2d4b70) : const Color(0xffdce8f5))), child: Row(children: [Container(width: 42, height: 42, decoration: BoxDecoration(color: dark ? const Color(0xff243d60) : const Color(0xffeef5fc), shape: BoxShape.circle), child: Icon(Icons.public, color: ink)), const SizedBox(width: 12), Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('Best location (Auto)', style: TextStyle(color: ink, fontWeight: FontWeight.bold, fontSize: 16)), Text('Automatically selected from configuration', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(color: ink.withOpacity(.6), fontSize: 12))])), OutlinedButton(onPressed: () {}, child: const Text('Change'))]));

  Widget _metric(String label, IconData icon) => Expanded(child: Container(margin: const EdgeInsets.only(right: 6), padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 3), decoration: BoxDecoration(color: dark ? const Color(0xff172943) : Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: dark ? const Color(0xff2d4b70) : const Color(0xffdce8f5))), child: Column(children: [Icon(icon, color: const Color(0xff68b5ff), size: 23), const SizedBox(height: 7), Text(label, textAlign: TextAlign.center, style: const TextStyle(color: Colors.white70, fontSize: 10)), const SizedBox(height: 5), const Text('—', style: TextStyle(color: Colors.white70, fontWeight: FontWeight.bold))])));

  Widget _feedbackPrompt() => Container(padding: const EdgeInsets.all(16), decoration: BoxDecoration(color: dark ? const Color(0xff172943) : Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: dark ? const Color(0xff2d4b70) : const Color(0xffdce8f5))), child: Column(children: [Text('Is ZERO Proxy working well?', style: TextStyle(color: ink, fontWeight: FontWeight.bold, fontSize: 16)), const SizedBox(height: 5), Text('Your feedback helps us improve.', style: TextStyle(color: ink.withOpacity(.65))), const SizedBox(height: 14), Row(children: [Expanded(child: OutlinedButton(onPressed: _thanks, child: const Text('👍 Yes, great!'))), const SizedBox(width: 8), Expanded(child: ElevatedButton(onPressed: _feedbackForm, child: const Text('👎 No, fix it')))])]));

  Widget _profile() => SingleChildScrollView(padding: const EdgeInsets.all(18), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [Text('Profile', style: TextStyle(color: ink, fontSize: 26, fontWeight: FontWeight.w900)), const SizedBox(height: 8), Text('Manage your account and support', style: TextStyle(color: ink.withOpacity(.65))), const SizedBox(height: 18), _profileAction('Report a problem', Icons.flag_outlined), _profileAction('Send feedback', Icons.chat_bubble_outline), _profileAction('Rate us on Chrome', Icons.star_outline), _profileAction('Contact support', Icons.headset_mic_outlined)]));
  Widget _profileAction(String title, IconData icon) => ListTile(onTap: _feedbackForm, leading: Icon(icon, color: ink), title: Text(title, style: TextStyle(color: ink, fontWeight: FontWeight.w600)), trailing: Icon(Icons.chevron_right, color: ink));
  Widget _bottomNav() => Container(padding: const EdgeInsets.fromLTRB(8, 6, 8, 8), decoration: BoxDecoration(color: dark ? const Color(0xff101c2d) : Colors.white, border: Border(top: BorderSide(color: dark ? const Color(0xff253b58) : const Color(0xffdce8f5)))), child: Row(mainAxisAlignment: MainAxisAlignment.spaceAround, children: [_navItem('Home', Icons.home_outlined, 0), _navItem('Locations', Icons.location_on_outlined, 1), _navItem('Usage', Icons.speed, 2), _navItem('Plan', Icons.auto_awesome, 3), _navItem('Profile', Icons.person_outline, 4)]));
  Widget _navItem(String title, IconData icon, int index) => InkWell(onTap: () => setState(() => tab = index), child: Padding(padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5), child: Column(mainAxisSize: MainAxisSize.min, children: [Icon(icon, color: tab == index ? const Color(0xff6dbbff) : ink.withOpacity(.55), size: 22), Text(title, style: TextStyle(color: tab == index ? ink : ink.withOpacity(.55), fontSize: 10))])));
  void _thanks() => ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Thanks for your feedback!')));
  void _feedbackForm() => showDialog(context: context, builder: (context) => AlertDialog(title: const Text('Send feedback'), content: const TextField(maxLines: 4, decoration: InputDecoration(hintText: 'How can we help?')), actions: [TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')), FilledButton(onPressed: () { Navigator.pop(context); _thanks(); }, child: const Text('Send'))]));
}
