const DAY_LABELS = {
    mon: 'Mon',
    tue: 'Tue',
    wed: 'Wed',
    thu: 'Thu',
    fri: 'Fri',
    sat: 'Sat',
    sun: 'Sun',
};

const DAY_ORDER = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

function clockParts(time) {
    const [hRaw, mRaw] = String(time).split(':');
    let hour = Number(hRaw) || 0;
    const minute = Number(mRaw) || 0;
    const suffix = hour >= 12 ? 'PM' : 'AM';
    hour = hour % 12;
    if (hour === 0) {
        hour = 12;
    }

    const clock = minute === 0 ? `${hour}:00` : `${hour}:${String(minute).padStart(2, '0')}`;

    return { clock, suffix };
}

function formatTimeRange(start, end) {
    const startParts = clockParts(start);
    const endParts = clockParts(end);

    if (startParts.suffix === endParts.suffix) {
        return `${startParts.clock}–${endParts.clock} ${endParts.suffix}`;
    }

    return `${startParts.clock} ${startParts.suffix}–${endParts.clock} ${endParts.suffix}`;
}

function formatDaySpan(days) {
    const labels = days.map((day) => DAY_LABELS[day]).filter(Boolean);
    if (labels.length === 1) {
        return labels[0];
    }
    if (labels.length === 2) {
        return `${labels[0]} & ${labels[1]}`;
    }

    return `${labels[0]}–${labels[labels.length - 1]}`;
}

/**
 * @param {Array<{day: string, start: string, end: string}>} slots
 */
/**
 * Map a Date to mon…sun keys used by registration slots.
 * @param {Date} date
 */
export function weekdayKey(date) {
    const map = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    return map[date.getDay()] ?? null;
}

/**
 * @param {Array<{day: string, start: string, end: string}>} slots
 * @returns {Set<string>}
 */
export function availableWeekdayKeys(slots = []) {
    return new Set(
        (Array.isArray(slots) ? slots : [])
            .filter((slot) => slot?.day && DAY_LABELS[slot.day])
            .map((slot) => slot.day),
    );
}

/**
 * @param {Date} date
 * @param {Array<{day: string, start: string, end: string}>} slots
 */
export function isWeekdayAvailable(date, slots = []) {
    const key = weekdayKey(date);
    if (!key) {
        return false;
    }

    return availableWeekdayKeys(slots).has(key);
}

/**
 * First matching slot for a calendar day.
 * @param {Date} date
 * @param {Array<{day: string, start: string, end: string}>} slots
 * @returns {{day: string, start: string, end: string} | null}
 */
export function slotForDate(date, slots = []) {
    const key = weekdayKey(date);
    if (!key) {
        return null;
    }

    return (Array.isArray(slots) ? slots : []).find((slot) => slot?.day === key) ?? null;
}

/**
 * Whether start/end fall inside a registered slot on the same calendar day.
 * @param {string} startsAtLocal datetime-local value
 * @param {string} endsAtLocal datetime-local value
 * @param {Array<{day: string, start: string, end: string}>} slots
 */
/**
 * Next future window matching a registered slot (same local calendar day + clock times).
 * @param {Array<{day: string, start: string, end: string}>} slots
 * @param {Date} [fromDate]
 * @returns {{ startsAt: Date, endsAt: Date, day: string } | null}
 */
export function nextAvailabilityWindow(slots = [], fromDate = new Date()) {
    if (!Array.isArray(slots) || slots.length === 0) {
        return null;
    }

    const normalized = slots.filter((slot) => slot?.day && slot?.start && slot?.end && DAY_LABELS[slot.day]);
    if (normalized.length === 0) {
        return null;
    }

    const origin = new Date(fromDate);
    if (Number.isNaN(origin.getTime())) {
        return null;
    }

    for (let offset = 0; offset < 14; offset += 1) {
        const dayDate = new Date(origin);
        dayDate.setHours(0, 0, 0, 0);
        dayDate.setDate(dayDate.getDate() + offset);
        const day = weekdayKey(dayDate);
        const daySlots = normalized.filter((slot) => slot.day === day);

        for (const slot of daySlots) {
            const [startHour, startMinute] = String(slot.start)
                .split(':')
                .map((part) => Number(part) || 0);
            const [endHour, endMinute] = String(slot.end)
                .split(':')
                .map((part) => Number(part) || 0);

            const startsAt = new Date(dayDate);
            startsAt.setHours(startHour, startMinute, 0, 0);
            const endsAt = new Date(dayDate);
            endsAt.setHours(endHour, endMinute, 0, 0);

            if (endsAt <= startsAt) {
                continue;
            }

            if (startsAt > origin) {
                return { startsAt, endsAt, day };
            }
        }
    }

    return null;
}

export function availabilityCovers(startsAtLocal, endsAtLocal, slots = []) {
    if (!startsAtLocal || !endsAtLocal || !Array.isArray(slots) || slots.length === 0) {
        return false;
    }

    const start = new Date(startsAtLocal);
    const end = new Date(endsAtLocal);
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end <= start) {
        return false;
    }

    if (
        start.getFullYear() !== end.getFullYear() ||
        start.getMonth() !== end.getMonth() ||
        start.getDate() !== end.getDate()
    ) {
        return false;
    }

    const day = weekdayKey(start);
    if (!day) {
        return false;
    }

    const pad = (n) => String(n).padStart(2, '0');
    const startClock = `${pad(start.getHours())}:${pad(start.getMinutes())}`;
    const endClock = `${pad(end.getHours())}:${pad(end.getMinutes())}`;

    return slots.some(
        (slot) => slot?.day === day && startClock >= slot.start && endClock <= slot.end,
    );
}

export function formatAvailabilityRanges(slots = []) {
    const normalized = [...slots]
        .filter((slot) => slot?.day && slot?.start && slot?.end && DAY_LABELS[slot.day])
        .sort((a, b) => DAY_ORDER.indexOf(a.day) - DAY_ORDER.indexOf(b.day));

    if (normalized.length === 0) {
        return '';
    }

    const groups = [];
    let current = null;

    normalized.forEach((slot) => {
        const key = `${slot.start}|${slot.end}`;
        if (!current) {
            current = { days: [slot.day], start: slot.start, end: slot.end, key };
            return;
        }

        const lastDay = current.days[current.days.length - 1];
        const consecutive = DAY_ORDER.indexOf(slot.day) === DAY_ORDER.indexOf(lastDay) + 1;
        if (current.key === key && consecutive) {
            current.days.push(slot.day);
            return;
        }

        groups.push(current);
        current = { days: [slot.day], start: slot.start, end: slot.end, key };
    });

    if (current) {
        groups.push(current);
    }

    return groups
        .map((group) => `${formatDaySpan(group.days)} ${formatTimeRange(group.start, group.end)}`)
        .join('; ');
}

export { DAY_LABELS, DAY_ORDER };
