import { addMonths } from "../calendar.js";
import { todayIso } from "../format.js";

// The bar above the calendar: ‹ Today › on the left, the title in the middle, and anything
// passed as children (Browse's Month | List switch) on the right
function CalendarBar({ title, month, onMove, isMonth = true, children }) {
    const move = (step) => onMove(addMonths(month, step), step > 0 ? "slide-next" : "slide-prev");
    return (
        <div className="cal-bar">
            <div className="grp">
                <button
                    className="tb"
                    onClick={() => move(-1)}
                    disabled={!isMonth}
                    aria-label="Previous month"
                >
                    ‹
                </button>
                <button
                    className="tb"
                    onClick={() => onMove(todayIso().slice(0, 7), "fade")}
                    disabled={!isMonth}
                >
                    Today
                </button>
                <button
                    className="tb"
                    onClick={() => move(1)}
                    disabled={!isMonth}
                    aria-label="Next month"
                >
                    ›
                </button>
            </div>
            <h1 className="cal-title">{title}</h1>
            {children ?? <span />}
        </div>
    );
}

export default CalendarBar;
