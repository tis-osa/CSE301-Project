// Names for the event statuses (the same values as the state diagram in the report)
export const STATUS_LABEL = {
    DRAFT: "Draft",
    PENDING_APPROVAL: "Waiting for approval",
    OPEN: "Open",
    REJECTED: "Rejected",
    CANCELLED: "Cancelled",
    ARCHIVED: "Archived",
};

// "Mon 1 Dec 2026" from "2026-12-01"
export function formatDate(isoDate) {
    const date = new Date(isoDate + "T00:00:00");
    return date.toLocaleDateString("en-GB", {
        weekday: "short",
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

// One line with date, time and venue, e.g. "Mon 1 Dec 2026 // 12:00–16:00 // Main Hall"
export function formatWhen(event) {
    return `${formatDate(event.date)} // ${event.startTime}–${event.endTime} // ${event.venueName}`;
}

// Today as "2026-12-12" in local time, to compare with event dates
export function todayIso() {
    return new Date().toLocaleDateString("en-CA");
}

// T7: every place is taken (no limit is never full) (FR-13, FR-14)
export function isFull(event) {
    return event.capacity !== null && event.confirmed >= event.capacity;
}
