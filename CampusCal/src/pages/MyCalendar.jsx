import { useEffect, useState } from "react";
import { api } from "../api.js";
import MonthGrid, { MonthNav } from "../components/MonthGrid.jsx";
import { todayIso } from "../format.js";

// US-04: the events this student saved, on a month calendar
function MyCalendar({ onOpenEvent }) {
    const [month, setMonth] = useState(todayIso().slice(0, 7));
    const [events, setEvents] = useState([]);
    const [error, setError] = useState("");
    useEffect(() => {
        api.myCalendar()
            .then(setEvents)
            .catch((err) => setError(err.message));
    }, []);
    return (
        <section className="page">
            <MonthNav title="My calendar" month={month} onChange={setMonth} />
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
