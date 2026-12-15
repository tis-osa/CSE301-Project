import { useEffect, useState } from "react";
import { api } from "../api.js";
import Clock from "../components/Clock.jsx";
import { categoryStyle, formatDate, todayIso } from "../format.js";

const ROLE_NAME = { student: "Student", organizer: "Organizer", admin: "Admin" };

// Open events between two dates ("" = no limit), from the search API
function useEvents(from, to) {
    const [events, setEvents] = useState(null);
    useEffect(() => {
        api.searchEvents({ from, to })
            .then((result) => setEvents(result.events))
            .catch(() => setEvents([]));
    }, [from, to]);
    return events;
}

function isNow(event) {
    const time = new Date().toTimeString().slice(0, 5);
    return event.startTime <= time && time < event.endTime;
}

// The clock, and today's events under it with their times in the category colour
function Today({ onBrowse }) {
    const today = todayIso();
    const events = useEvents(today, today);
    return (
        <div className="card today enter" style={{ animationDelay: "120ms" }}>
            <Clock events={events || []} />
            <h2>Today · {formatDate(today)}</h2>
            {events && events.length === 0 && <p className="meta">No events today.</p>}
            {(events || []).map((e) => (
                <button key={e.id} className="list-row" onClick={onBrowse}>
                    <span className="time" style={categoryStyle(e.category)}>
                        {e.startTime}–{e.endTime}
                    </span>
                    <b>{e.title}</b>
                    <span className="meta">{e.venueName}</span>
                    {isNow(e) && <span className="pill OPEN">Now</span>}
                </button>
            ))}
        </div>
    );
}

// The next 3 events after today (today's are under the clock)
function ComingUp({ onBrowse }) {
    const events = useEvents("", "");
    const later = (events || []).filter((e) => e.date > todayIso()).slice(0, 3);
    return (
        <div className="upnext space">
            <h2>Coming up next</h2>
            {later.map((e) => (
                <button key={e.id} className="list-row" onClick={onBrowse}>
                    <span
                        className="dot"
                        style={{ background: categoryStyle(e.category).background }}
                    />
                    <span>
                        <b>{e.title}</b>
                        <br />
                        <span className="meta">
                            {formatDate(e.date)} · {e.startTime}
                        </span>
                    </span>
                </button>
            ))}
        </div>
    );
}

// US-01 AC1: each role's start page, with the welcome text from the API
function RoleHome({ user, onBrowse }) {
    const [page, setPage] = useState(null);
    const [error, setError] = useState("");
    useEffect(() => {
        api.roleHome(user.role)
            .then(setPage)
            .catch((err) => setError(err.message));
    }, [user.role]);
    return (
        <section className="page">
            <div className="hero">
                <div className="enter">
                    <p className="role-badge">{ROLE_NAME[user.role]} view</p>
                    <h1>{page ? page.welcome : "Loading…"}</h1>
                    {page && <p className="lead">{page.next}</p>}
                    {error && (
                        <p className="error" role="alert">
                            {error}
                        </p>
                    )}
                    <div className="actions">
                        <button className="btn primary" onClick={onBrowse}>
                            Browse events
                        </button>
                    </div>
                    <ComingUp onBrowse={onBrowse} />
                </div>
                <Today onBrowse={onBrowse} />
            </div>
        </section>
    );
}

export default RoleHome;
