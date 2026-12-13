// T6: date helpers for the month grid on My calendar. A month is written "2026-12"

// Every day to show for a month: from the Monday before the 1st to the Sunday after the last day
export function monthDays(month) {
    const [year, number] = month.split("-").map(Number);
    const before = (new Date(year, number - 1, 1).getDay() + 6) % 7; // days before the 1st
    const length = new Date(year, number, 0).getDate();
    const total = Math.ceil((before + length) / 7) * 7;
    return Array.from({ length: total }, (_, i) => {
        const day = new Date(year, number - 1, 1 - before + i);
        return {
            iso: day.toLocaleDateString("en-CA"),
            number: day.getDate(),
            inMonth: day.getMonth() === number - 1,
        };
    });
}

// "2026-12" moved by step months, e.g. addMonths("2026-12", 1) is "2027-01"
export function addMonths(month, step) {
    const [year, number] = month.split("-").map(Number);
    return new Date(year, number - 1 + step, 1).toLocaleDateString("en-CA").slice(0, 7);
}

// "December 2026"
export function monthName(month) {
    const first = new Date(month + "-01T00:00:00");
    return first.toLocaleDateString("en-GB", { month: "long", year: "numeric" });
}
