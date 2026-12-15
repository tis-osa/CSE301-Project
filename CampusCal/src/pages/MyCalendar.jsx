import { useEffect, useState } from "react";
import { api } from "../api.js";
import { addMonths, monthDays, monthName } from "../calendar.js";
import { todayIso } from "../format.js";

const WEEKDAYS = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

// One saved event in a day. Cancelled ones are crossed out and cannot be opened (US-05 AC3)
function Chip({ event, onOpen }) {
    const isOpen = event.status === "OPEN";
    const waiting = event.savedStatus === "WAITLIST" ? " (Waitlist)" : ""; // T7
    const label = `${event.startTime} ${event.title}${isOpen ? waiting : " (Cancelled)"}`;
    return (
        <button
            className={"cal-chip " + event.status}
            disabled={!isOpen}
            onClick={() => onOpen(event.id)}
            title={label}
        >
            {label}
        </button>
    );
}

function MonthGrid({ month, events, onOpen }) {
    const today = todayIso();
    return (
        <div className="cal-grid">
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
                            <Chip key={event.id} event={event} onOpen={onOpen} />
                        ))}
                </div>
            ))}
        </div>
    );
}

// US-04: the events this student saved, on a month calendar
function MyCalendar({ onOpenEvent }) {
    const thisMonth = todayIso().slice(0, 7);
    const [month, setMonth] = useState(thisMonth);
    const [events, setEvents] = useState([]);
    const [error, setError] = useState("");
    useEffect(() => {
        api.myCalendar()
            .then(setEvents)
            .catch((err) => setError(err.message));
    }, []);
    return (
        <section className="page">
            <div className="page-head">
                <h2>My calendar: {monthName(month)}</h2>
                <div className="actions">
                    <button
                        className="btn ghost"
                        onClick={() => setMonth(addMonths(month, -1))}
                        aria-label="Previous month"
                    >
                        ‹
                    </button>
                    <button className="btn ghost" onClick={() => setMonth(thisMonth)}>
                        Today
                    </button>
                    <button
                        className="btn ghost"
                        onClick={() => setMonth(addMonths(month, 1))}
                        aria-label="Next month"
                    >
                        ›
                    </button>
                </div>
            </div>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            <MonthGrid month={month} events={events} onOpen={onOpenEvent} />
        </section>
    );
}

export default MyCalendar;
