export type UnitPreference = 'metric' | 'imperial';

const imperialRegions = new Set(['US', 'LR', 'MM']);

/**
 * Get the browser's detected IANA timezone, if it is available.
 */
export function detectedTimezone(): string | null {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || null;
    } catch {
        return null;
    }
}

/**
 * Suggest a unit preference from the browser's locale.
 */
export function suggestedUnitPreference(): UnitPreference {
    if (typeof navigator === 'undefined') {
        return 'metric';
    }

    try {
        const locale = new Intl.Locale(navigator.language);
        const region = locale.region ?? navigator.language.split('-')[1];

        return region && imperialRegions.has(region.toUpperCase())
            ? 'imperial'
            : 'metric';
    } catch {
        return 'metric';
    }
}

/**
 * Resolve a stored unit preference, falling back to the browser locale.
 */
export function resolveUnitPreference(
    stored: string | null | undefined,
): UnitPreference {
    return stored === 'metric' || stored === 'imperial'
        ? stored
        : suggestedUnitPreference();
}

/**
 * Resolve a stored timezone, falling back to the browser and then UTC.
 */
export function resolveTimezone(stored: string | null | undefined): string {
    return stored || detectedTimezone() || 'UTC';
}
