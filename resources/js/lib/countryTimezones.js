import map from '../../data/geo/country-timezones.json';

const PRIMARY = map.primary ?? {};
const MULTI_ZONE = new Set(map.multi_zone ?? []);

/** @type {Record<string, string[]>} */
const REGION_PREFIXES = {
    'United States': ['America'],
    'United States Minor Outlying Islands': ['Pacific', 'America'],
    Canada: ['America'],
    Australia: ['Australia'],
    Russia: ['Europe', 'Asia'],
    Brazil: ['America'],
    Mexico: ['America'],
    Indonesia: ['Asia'],
    Kazakhstan: ['Asia'],
    Chile: ['America'],
    Greenland: ['America', 'Atlantic'],
    Portugal: ['Europe', 'Atlantic'],
    Spain: ['Europe', 'Atlantic'],
    Micronesia: ['Pacific'],
    'Democratic Republic of the Congo': ['Africa'],
};

/** Exact city overrides when IANA city names differ from our city list. */
const CITY_ALIASES = {
    'United States|New York City': 'America/New_York',
    'United States|New York County': 'America/New_York',
    'United States|Washington, D.C.': 'America/New_York',
    'Canada|Toronto': 'America/Toronto',
    'Canada|Vancouver': 'America/Vancouver',
    'Australia|Sydney': 'Australia/Sydney',
    'Australia|Melbourne': 'Australia/Melbourne',
};

let cachedZones = null;

function supportedTimezones() {
    if (cachedZones) {
        return cachedZones;
    }

    try {
        if (typeof Intl !== 'undefined' && typeof Intl.supportedValuesOf === 'function') {
            cachedZones = Intl.supportedValuesOf('timeZone');
            return cachedZones;
        }
    } catch {
        // Fall through.
    }

    cachedZones = Object.values(CITY_ALIASES);
    return cachedZones;
}

export function isMultiZoneCountry(country) {
    return MULTI_ZONE.has(country);
}

/**
 * Mapped primary zone when present (including multi-zone countries that have a default).
 */
export function primaryTimezoneForCountry(country) {
    if (!country) {
        return null;
    }

    return PRIMARY[country] || null;
}

export function browserTimezone() {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    } catch {
        return '';
    }
}

function normalizeCitySlug(city) {
    return city
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\s+(City|County)$/i, '')
        .replace(/[^A-Za-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');
}

/**
 * Match a city name to an IANA timezone for multi-zone (and other) countries.
 */
export function timezoneFromCity(country, city) {
    if (!country || !city) {
        return null;
    }

    const alias = CITY_ALIASES[`${country}|${city}`];
    if (alias) {
        return alias;
    }

    const slug = normalizeCitySlug(city);
    if (!slug) {
        return null;
    }

    const zones = supportedTimezones();
    const prefixes = REGION_PREFIXES[country] ?? null;
    const candidates = [];

    for (const zone of zones) {
        const cityPart = zone.includes('/') ? zone.slice(zone.lastIndexOf('/') + 1) : zone;
        if (cityPart !== slug) {
            continue;
        }

        if (prefixes && !prefixes.some((prefix) => zone.startsWith(`${prefix}/`))) {
            continue;
        }

        candidates.push(zone);
    }

    if (candidates.length === 1) {
        return candidates[0];
    }

    if (candidates.length > 1 && prefixes) {
        const preferred = candidates.find((zone) => zone.startsWith(`${prefixes[0]}/`));
        return preferred || candidates[0];
    }

    return candidates[0] || null;
}

/**
 * Resolve timezone: city match → country primary → browser.
 */
export function resolveTimezoneForCountry(country, city = '') {
    const fromCity = timezoneFromCity(country, city);
    if (fromCity) {
        return fromCity;
    }

    return primaryTimezoneForCountry(country) || browserTimezone() || '';
}

/**
 * Short timezone tag for UI labels (e.g. PKT, GST, GMT+4).
 */
export function timezoneShortLabel(iana, fallback = 'local') {
    if (!iana) {
        return fallback;
    }

    try {
        const parts = new Intl.DateTimeFormat('en-US', {
            timeZone: iana,
            timeZoneName: 'short',
        }).formatToParts(new Date());
        const shortName = parts.find((part) => part.type === 'timeZoneName')?.value;

        if (shortName) {
            return shortName;
        }
    } catch {
        // Fall through to IANA city segment.
    }

    const city = iana.split('/').pop();

    return city || fallback;
}
