import { addMonths, monthDays, monthName } from "../calendar.js";
import { categoryStyle, todayIso } from "../format.js";

const WEEKDAYS = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

// One event in a day, in its category's colour. Cancelled ones are crossed out and cannot be
// opened (US-05 AC3); a student's waitlisted ones say so (T7)
function Chip({ event, onOpen, delay }) {
    const isOpen = event.status === "OPEN";
    const waiting = event.savedStatus === "WAITLIST" ? " (Waitlist)" : "";
    const label = `${event.startTime} ${event.title}${isOpen ? waiting : " (Cancelled)"}`;
    return (
        <button
            className={"cal-chip " + event.status}
            style={{ ...(isOpen ? categoryStyle(event.category) : {}), "--d": `${delay}ms` }}
            disabled={!isOpen}
            onClick={() => onOpen(event.id)}
            title={label}
        >
            {label}
        </button>
    );
}

// Previous, Today and Next, with the month's name. month is written "2026-12"
export function MonthNav({ title, month, onChange }) {
    const thisMonth = todayIso().slice(0, 7);
    return (
        <div className="page-head">
            <h2>
                {title}: {monthName(month)}
            </h2>
            <div className="actions">
                <button
                    className="btn ghost"
                    onClick={() => onChange(addMonths(month, -1))}
                    aria-label="Previous month"
                >
                    ‹
                </button>
                <button className="btn ghost" onClick={() => onChange(thisMonth)}>
                    Today
                </button>
                <button
                    className="btn ghost"
                    onClick={() => onChange(addMonths(month, 1))}
                    aria-label="Next month"
                >
                    ›
                </button>
            </div>
        </div>
    );
}

// A Monday-first month with each event on its day (T6 My calendar, and Browse's month view)
function MonthGrid({ month, events, onOpen }) {
    const today = todayIso();
    const order = new Map(events.map((event, i) => [event.id, i])); // later chips pop in later
    return (
        <div className="cal-grid" key={month}>
            {WEEKDAYS.map((name) => (
                <div key={name} className="cal-head">
                    {name}
                </div>
            ))}
            {monthDays(month).map((day) => (
                <div
                    key={day.iso}
                    className={`cal-day${day.inMonth ? "" : " out"}${day.iso === today ? " today" : ""}`}
                >
                    <span className="cal-number">{day.number}</span>
                    {events
                        .filter((event) => event.date === day.iso)
                        .map((event) => (
                            <Chip
                                key={event.id}
                                event={event}
                                onOpen={onOpen}
                                delay={order.get(event.id) * 40}
                            />
                        ))}
                </div>
            ))}
        </div>
    );
}

export default MonthGrid;
