import 'package:flutter/material.dart';

import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../data/models/models.dart';

/// Kartu kos di daftar Jelajah: foto, gender, sisa kamar, fasilitas, harga mulai.
class PropertyCard extends StatelessWidget {
  const PropertyCard({super.key, required this.property, required this.onTap});

  final Property property;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final text = Theme.of(context).textTheme;
    final available = property.availableRooms;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Stack(
              children: [
                AspectRatio(aspectRatio: 16 / 10, child: NetImage(property.coverUrl)),
                Positioned(
                  left: 12,
                  top: 12,
                  child: _Pill(label: property.gender.label, color: AppColors.brand700, background: Colors.white),
                ),
                Positioned(
                  right: 12,
                  top: 12,
                  child: _Pill(
                    label: available > 0 ? '$available kamar tersedia' : 'Penuh',
                    color: Colors.white,
                    background: available > 0 ? AppColors.success : AppColors.danger,
                  ),
                ),
              ],
            ),
            Padding(
              padding: const EdgeInsets.all(AppSpacing.lg),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(property.name, style: text.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      const Icon(Icons.place_outlined, size: 15, color: AppColors.slate400),
                      const SizedBox(width: 4),
                      Expanded(
                        child: Text(
                          property.fullAddress,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(color: AppColors.slate500, fontSize: 13),
                        ),
                      ),
                    ],
                  ),
                  if (property.facilities.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.md),
                    Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      children: [
                        for (final f in property.facilities.take(2)) FacilityChip(name: f.name, icon: f.icon),
                        if (property.facilities.length > 2)
                          Padding(
                            padding: const EdgeInsets.only(top: 6, left: 2),
                            child: Text(
                              '+${property.facilities.length - 2}',
                              style: const TextStyle(color: AppColors.slate500, fontWeight: FontWeight.w700, fontSize: 12.5),
                            ),
                          ),
                      ],
                    ),
                  ],
                  const SizedBox(height: AppSpacing.md),
                  const Divider(),
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Mulai dari', style: TextStyle(color: AppColors.slate500, fontSize: 12)),
                            Text.rich(
                              TextSpan(
                                children: [
                                  TextSpan(
                                    text: property.minPrice == null ? '-' : Fmt.rupiah(property.minPrice!),
                                    style: const TextStyle(color: AppColors.brand700, fontWeight: FontWeight.w800, fontSize: 18),
                                  ),
                                  const TextSpan(
                                    text: ' /bulan',
                                    style: TextStyle(color: AppColors.slate500, fontSize: 12.5),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(color: AppColors.brand600, borderRadius: BorderRadius.circular(12)),
                        child: const Icon(Icons.arrow_forward_rounded, color: Colors.white, size: 20),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill({required this.label, required this.color, required this.background});

  final String label;
  final Color color;
  final Color background;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
    decoration: BoxDecoration(
      color: background,
      borderRadius: BorderRadius.circular(99),
      boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.12), blurRadius: 8, offset: const Offset(0, 2))],
    ),
    child: Text(
      label,
      style: TextStyle(color: color, fontWeight: FontWeight.w700, fontSize: 12),
    ),
  );
}
