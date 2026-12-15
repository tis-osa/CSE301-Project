import { useEffect, useState } from "react";
import { api } from "../api.js";
import { monthName } from "../calendar.js";
import CalendarBar from "../components/CalendarBar.jsx";
import EventDialog from "../components/EventDialog.jsx";
import MonthGrid from "../components/MonthGrid.jsx";
import { todayIso } from "../format.js";

// US-04: the events this student saved, on a month calendar. Clicking one opens its pop-up
function MyCalendar({ user, onEdit }) {
    const [month, setMonth] = useState({ value: todayIso().slice(0, 7), slide: "fade" });
    const [events, setEvents] = useState([]);
    const [openId, setOpenId] = useState(null);
    const [error, setError] = useState("");
    const load = () =>
        api
            .myCalendar()
            .then(setEvents)
            .catch((err) => setError(err.message));
    useEffect(() => {
        load();
    }, []);
    const close = (changed) => {
        setOpenId(null);
        if (changed) load();
    };
    return (
        <section className="page">
            <CalendarBar
                title={`My calendar: ${monthName(month.value)}`}
                month={month.value}
                onMove={(value, slide) => setMonth({ value, slide })}
            />
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            <MonthGrid month={month.value} events={events} onOpen={setOpenId} slide={month.slide} />
            {openId && <EventDialog eventId={openId} user={user} onClose={close} onEdit={onEdit} />}
        </section>
    );
}

export default MyCalendar;
