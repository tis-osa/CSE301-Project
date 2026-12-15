import { monthDays } from "../calendar.js";
import { categoryStyle, todayIso } from "../format.js";

const WEEKDAYS = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];

// One event in a day, in its category's colour. Cancelled ones are crossed out and cannot be
// opened (US-05 AC3); a student's waitlisted ones say so (T7)
function Chip({ event, onOpen, delay }) {
    const isOpen = event.status === "OPEN";
    const waiting = event.savedStatus === "WAITLIST" ? " (Waitlist)" : "";
    const label = `${event.startTime} ${event.title}${isOpen ? waiting : " (Cancelled)"}`;
    return (
        <button
            className={"chip " + event.status}
            style={{ ...(isOpen ? categoryStyle(event.category) : {}), "--d": `${delay}ms` }}
            disabled={!isOpen}
            onClick={() => onOpen(event.id)}
            title={label}
        >
            {label}
        </button>
    );
}

// A Monday-first month with each event on its day (Browse and My calendar).
// slide is "slide-next" or "slide-prev" after moving month, so the grid slides in
function MonthGrid({ month, events, onOpen, slide = "fade" }) {
    const today = todayIso();
    const order = new Map(events.map((event, i) => [event.id, i])); // later chips pop in later
    const cells = monthDays(month).map((day, i) => {
        const kind = !day.inMonth ? " out" : i % 7 >= 5 ? " we" : "";
        return (
            <div key={day.iso} className={`cell${kind}${day.iso === today ? " today" : ""}`}>
                <span className="n">{String(day.number).padStart(2, "0")}</span>
                {events
                    .filter((event) => event.date === day.iso)
                    .map((event) => (
                        <Chip
                            key={event.id}
                            event={event}
                            onOpen={onOpen}
                            delay={order.get(event.id) * 45}
                        />
                    ))}
            </div>
        );
    });
    return (
        <div className={slide} key={month + slide}>
            <div className="dow">
                {WEEKDAYS.map((name) => (
                    <div key={name}>
                        <span className="l">{name}</span>
                        <span className="s">{name.slice(0, 3)}</span>
                    </div>
                ))}
            </div>
            <div className="days">{cells}</div>
        </div>
    );
}

export default MonthGrid;
