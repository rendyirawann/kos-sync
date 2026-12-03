import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/models/models.dart';
import '../../data/providers.dart';

/// Detail kos: galeri, info, fasilitas, peraturan, dan pilihan tipe kamar.
class PropertyDetailScreen extends ConsumerWidget {
  const PropertyDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final detail = ref.watch(propertyDetailProvider(slug));

    return detail.when(
      loading: () => Scaffold(
        appBar: AppBar(),
        body: const Center(child: CircularProgressIndicator()),
      ),
      error: (e, _) => Scaffold(
        appBar: AppBar(),
        body: ErrorView(error: e, onRetry: () => ref.invalidate(propertyDetailProvider(slug))),
      ),
      data: (property) => _DetailView(property: property),
    );
  }
}

class _DetailView extends StatelessWidget {
  const _DetailView({required this.property});

  final Property property;

  @override
  Widget build(BuildContext context) {
    final text = Theme.of(context).textTheme;
    final available = property.roomTypes.where((t) => t.availableRooms.isNotEmpty).toList();

    return Scaffold(
      body: CustomScrollView(
        slivers: [
          SliverAppBar(
            pinned: true,
            expandedHeight: context.isExpanded ? 400 : 280,
            backgroundColor: AppColors.brand700,
            foregroundColor: Colors.white,
            title: Text(
              property.name,
              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 17),
            ),
            flexibleSpace: FlexibleSpaceBar(background: _Gallery(photos: property.gallery)),
          ),
          SliverPadding(
            padding: pagePadding(context, maxWidth: 1000),
            sliver: SliverList.list(
              children: [
                Row(
                  children: [
                    StatusBadge(property.gender.label, tone: 'primary', icon: Icons.people_alt_outlined),
                    const SizedBox(width: AppSpacing.sm),
                    StatusBadge(
                      property.availableRooms > 0 ? '${property.availableRooms} kamar kosong' : 'Kamar penuh',
                      tone: property.availableRooms > 0 ? 'success' : 'danger',
                      icon: Icons.meeting_room_outlined,
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.md),
                Text(property.name, style: text.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
                if (property.tagline.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(property.tagline, style: const TextStyle(color: AppColors.slate600)),
                  ),
                const SizedBox(height: AppSpacing.md),
                _AddressTile(property: property),
                if (property.facilities.isNotEmpty) ...[
                  const SizedBox(height: AppSpacing.xl),
                  const SectionTitle('Fasilitas umum'),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [for (final f in property.facilities) FacilityChip(name: f.name, icon: f.icon)],
                  ),
                ],
                if (property.description.isNotEmpty) ...[
                  const SizedBox(height: AppSpacing.xl),
                  const SectionTitle('Tentang kos'),
                  Text(property.description, style: const TextStyle(color: AppColors.slate600, height: 1.6)),
                ],
                const SizedBox(height: AppSpacing.xl),
                SectionTitle(
                  'Pilih tipe kamar',
                  trailing: Text('${property.roomTypes.length} tipe', style: const TextStyle(color: AppColors.slate500)),
                ),
                // Ponsel: 1 kolom; tablet/desktop: 2 kolom.
                ResponsiveWrapGrid(
                  minTileWidth: 420,
                  maxColumns: 2,
                  spacing: AppSpacing.md,
                  children: [for (final type in property.roomTypes) _RoomTypeCard(property: property, type: type)],
                ),
                if (property.rules.isNotEmpty) ...[
                  const SizedBox(height: AppSpacing.lg),
                  const SectionTitle('Peraturan kos'),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(AppSpacing.lg),
                      child: Column(
                        children: [
                          for (final rule in property.rules)
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 5),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Icon(Icons.rule_rounded, size: 18, color: AppColors.amber),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Text(rule, style: const TextStyle(color: AppColors.slate600, height: 1.4)),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 90),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: _BottomBar(property: property, canBook: available.isNotEmpty),
    );
  }
}

class _Gallery extends StatefulWidget {
  const _Gallery({required this.photos});

  final List<Photo> photos;

  @override
  State<_Gallery> createState() => _GalleryState();
}

class _GalleryState extends State<_Gallery> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final photos = widget.photos;
    if (photos.isEmpty) {
      return const NetImage(null);
    }
    final caption = photos[_index].caption;
    return Stack(
      fit: StackFit.expand,
      children: [
        PageView.builder(
          itemCount: photos.length,
          onPageChanged: (i) => setState(() => _index = i),
          itemBuilder: (_, i) => NetImage(photos[i].url),
        ),
        const DecoratedBox(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [Color(0x99000000), Color(0x00000000), Color(0x00000000), Color(0x99000000)],
              stops: [0, 0.3, 0.65, 1],
            ),
          ),
        ),
        Positioned(
          right: 12,
          bottom: 12,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(99)),
            child: Text(
              '${_index + 1}/${photos.length}',
              style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700),
            ),
          ),
        ),
        if (caption != null && caption.isNotEmpty)
          Positioned(
            left: 12,
            right: 70,
            bottom: 14,
            child: Text(
              caption,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(color: Colors.white70, fontSize: 10.5),
            ),
          ),
      ],
    );
  }
}

class _AddressTile extends StatelessWidget {
  const _AddressTile({required this.property});

  final Property property;

  @override
  Widget build(BuildContext context) => Card(
    child: ListTile(
      leading: Container(
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(color: AppColors.brand50, borderRadius: BorderRadius.circular(10)),
        child: const Icon(Icons.place_rounded, color: AppColors.brand600),
      ),
      title: Text(property.fullAddress, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
      subtitle: property.mapsUrl == null ? null : const Text('Buka di peta', style: TextStyle(color: AppColors.brand600)),
      trailing: property.mapsUrl == null ? null : const Icon(Icons.open_in_new_rounded, size: 18),
      onTap: property.mapsUrl == null ? null : () => openExternal(context, property.mapsUrl),
    ),
  );
}

class _RoomTypeCard extends StatelessWidget {
  const _RoomTypeCard({required this.property, required this.type});

  final Property property;
  final RoomType type;

  @override
  Widget build(BuildContext context) {
    final free = type.availableRooms.length;
    final cover = type.images.isNotEmpty ? type.images.first.url : property.coverUrl;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                ClipRRect(borderRadius: BorderRadius.circular(12), child: NetImage(cover, width: 92, height: 92)),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(type.name, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5)),
                      const SizedBox(height: 4),
                      Wrap(
                        spacing: 10,
                        children: [
                          if (type.size != null && type.size!.isNotEmpty) _Meta(Icons.straighten_rounded, type.size!),
                          _Meta(Icons.person_outline_rounded, '${type.capacity} orang'),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        Fmt.rupiah(type.priceMonthly),
                        style: const TextStyle(color: AppColors.brand700, fontWeight: FontWeight.w800, fontSize: 17),
                      ),
                      Text(
                        type.deposit > 0 ? 'per bulan · deposit ${Fmt.rupiah(type.deposit)}' : 'per bulan',
                        style: const TextStyle(color: AppColors.slate500, fontSize: 12),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (type.facilities.isNotEmpty) ...[
              const SizedBox(height: AppSpacing.md),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [for (final f in type.facilities) FacilityChip(name: f.name, icon: f.icon)],
              ),
            ],
            const SizedBox(height: AppSpacing.md),
            Row(
              children: [
                Expanded(
                  child: Text(
                    free > 0 ? '$free dari ${type.roomsCount} kamar kosong' : 'Semua kamar terisi',
                    style: TextStyle(color: free > 0 ? AppColors.success : AppColors.danger, fontWeight: FontWeight.w700, fontSize: 13),
                  ),
                ),
                FilledButton(
                  style: FilledButton.styleFrom(minimumSize: const Size(0, 42), padding: const EdgeInsets.symmetric(horizontal: 18)),
                  onPressed: free == 0 ? null : () => context.push('/kos/${property.slug}/sewa?tipe=${type.id}'),
                  child: const Text('Pilih kamar'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Meta extends StatelessWidget {
  const _Meta(this.icon, this.label);

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      Icon(icon, size: 14, color: AppColors.slate400),
      const SizedBox(width: 3),
      Text(label, style: const TextStyle(color: AppColors.slate500, fontSize: 12.5)),
    ],
  );
}

class _BottomBar extends StatelessWidget {
  const _BottomBar({required this.property, required this.canBook});

  final Property property;
  final bool canBook;

  @override
  Widget build(BuildContext context) => Container(
    padding: pagePadding(
      context,
      maxWidth: 1000,
      vertical: 0,
    ).copyWith(top: AppSpacing.md, bottom: AppSpacing.md + MediaQuery.paddingOf(context).bottom),
    decoration: const BoxDecoration(
      color: Colors.white,
      border: Border(top: BorderSide(color: AppColors.slate200)),
    ),
    child: Row(
      children: [
        if (property.whatsappUrl != null) ...[
          SizedBox(
            width: 54,
            height: 52,
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(padding: EdgeInsets.zero, foregroundColor: AppColors.whatsapp),
              onPressed: () => openExternal(context, property.whatsappUrl),
              child: const Icon(Icons.chat_rounded),
            ),
          ),
          const SizedBox(width: AppSpacing.md),
        ],
        Expanded(
          child: FilledButton.icon(
            onPressed: canBook ? () => context.push('/kos/${property.slug}/sewa') : null,
            icon: const Icon(Icons.edit_calendar_rounded),
            label: Text(canBook ? 'Ajukan sewa' : 'Kamar penuh'),
          ),
        ),
      ],
    ),
  );
}
