import type { LucideIcon } from 'lucide-react';
import {
    Armchair,
    Coffee,
    Monitor,
    PenLine,
    Sparkles,
    Sun,
    Video,
    VolumeX,
    Wifi,
} from 'lucide-react';
import { cn } from '@/lib/utils';

// Explicit map (rather than importing every lucide icon) keeps the bundle small.
const icons: Record<string, LucideIcon> = {
    armchair: Armchair,
    coffee: Coffee,
    monitor: Monitor,
    'pen-line': PenLine,
    sun: Sun,
    video: Video,
    'volume-x': VolumeX,
    wifi: Wifi,
};

export default function AmenityIcon({
    icon,
    className,
}: {
    icon: string;
    className?: string;
}) {
    const Icon = icons[icon] ?? Sparkles;

    return <Icon aria-hidden className={cn('size-4', className)} />;
}
