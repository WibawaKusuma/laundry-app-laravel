/**
 * Single source of truth untuk klasifikasi durasi & badge kecepatan layanan POS.
 * Selalu berbasis `duration_hours` (mutually exclusive: 0 overlap, 0 data hilang).
 */
export function getSpeedTier(durationHours) {
  const dur = Number(durationHours || 0);
  if (dur > 0 && dur < 24) return 'express';
  if (dur === 24) return 'oneday';
  return 'regular';
}

export function getSpeedBadge(pkg) {
  const dur = Number(pkg?.duration_hours || 0);
  const tier = getSpeedTier(dur);

  if (tier === 'express') {
    return {
      label: `Express ${dur}j`,
      classes: 'bg-amber-50 text-amber-700 border-amber-200/90',
    };
  }
  if (tier === 'oneday') {
    return {
      label: '1 Hari (24j)',
      classes: 'bg-sky-50 text-sky-700 border-sky-200/90',
    };
  }
  if (dur > 0 && dur <= 48) {
    return {
      label: `${dur} Jam`,
      classes: 'bg-slate-100 text-slate-600 border-slate-200',
    };
  }
  if (dur > 48) {
    const days = Math.round(dur / 24);
    return {
      label: `${days} Hari`,
      classes: 'bg-purple-50 text-purple-700 border-purple-200/90',
    };
  }
  return null;
}
