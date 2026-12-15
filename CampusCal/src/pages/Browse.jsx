import { useEffect, useState } from "react";
import { api } from "../api.js";
import { monthName } from "../calendar.js";
import CalendarBar from "../components/CalendarBar.jsx";
import EventDialog from "../components/EventDialog.jsx";
import MonthGrid from "../components/MonthGrid.jsx";
import { CATEGORY_COLOUR, categoryStyle, formatDate, todayIso } from "../format.js";

const CATEGORIES = Object.keys(CATEGORY_COLOUR);
const NO_FILTERS = { q: "", from: "", to: "", hidden: [] };

// Every upcoming open event, loaded once. Filtering happens in the browser, so it is instant
function useEvents() {
    const [events, setEvents] = useState(null);
    const [error, setError] = useState("");
    const load = () =>
        api
            .searchEvents({})
            .then((result) => setEvents(result.events))
            .catch((err) => setError(err.message));
    useEffect(() => {
        load();
    }, []);
    return { events, error, reload: load };
}

// US-02 AC1: keyword, date range and categories
function applyFilters(events, f) {
    const q = f.q.trim().toLowerCase();
    return events.filter(
        (e) =>
            !f.hidden.includes(e.category) &&
            (!q || `${e.title} ${e.description} ${e.venueName}`.toLowerCase().includes(q)) &&
            (!f.from || e.date >= f.from) &&
            (!f.to || e.date <= f.to),
    );
}

function CategoryToggles({ hidden, onChange }) {
    const toggle = (name) =>
        onChange(hidden.includes(name) ? hidden.filter((c) => c !== name) : [...hidden, name]);
    return (
        <>
            <h2>Categories</h2>
            <div className="cats">
                {CATEGORIES.map((name) => (
                    <button
                        key={name}
                        className={hidden.includes(name) ? "cat off" : "cat"}
                        style={categoryStyle(name)}
                        aria-pressed={!hidden.includes(name)}
                        onClick={() => toggle(name)}
                    >
                        {name}
                        <span className="box">{hidden.includes(name) ? "" : "✓"}</span>
                    </button>
                ))}
            </div>
            <div className="small">
                <button onClick={() => onChange([])}>Show all</button>
                <button onClick={() => onChange(CATEGORIES)}>Hide all</button>
            </div>
        </>
    );
}

function Sidebar({ filters, onChange }) {
    const set = (key) => (e) => onChange({ ...filters, [key]: e.target.value });
    return (
        <aside className="side">
            <input
                type="search"
                placeholder="Search events…"
                maxLength={100}
                aria-label="Search events by keyword"
                value={filters.q}
                onChange={set("q")}
            />
            <h2>Dates</h2>
            <label>
                From
                <input type="date" value={filters.from} onChange={set("from")} />
            </label>
            <label>
                To
                <input type="date" value={filters.to} onChange={set("to")} />
            </label>
            <CategoryToggles
                hidden={filters.hidden}
                onChange={(hidden) => onChange({ ...filters, hidden })}
            />
        </aside>
    );
}

function Rows({ events, onOpen }) {
    const days = [...new Set(events.map((e) => e.date))];
    return days.map((day) => (
        <div key={day}>
            <h3>{formatDate(day)}</h3>
            {events
                .filter((e) => e.date === day)
                .map((e) => (
                    <button key={e.id} className="list-row" onClick={() => onOpen(e.id)}>
                        <span className="t">
                            {e.startTime}–{e.endTime}
                        </span>
                        <span
                            className="dot"
                            style={{ background: categoryStyle(e.category).background }}
                        />
                        <b>{e.title}</b>
                        <span className="meta">{e.venueName}</span>
                    </button>
                ))}
        </div>
    ));
}

// List view. AC2: when nothing matches, say so and suggest the next 3 events
function ListView({ events, all, onOpen }) {
    return (
        <div className="list fade">
            {events.length > 0 ? (
                <Rows events={events} onOpen={onOpen} />
            ) : (
                <>
                    <div className="empty" role="status">
                        No events found. Try a different search or show more categories.
                    </div>
                    <h3>Coming up next</h3>
                    <Rows events={all.slice(0, 3)} onOpen={onOpen} />
                </>
            )}
        </div>
    );
}

function ViewSwitch({ view, onChange }) {
    return (
        <div className="grp" role="group" aria-label="View">
            {["month", "list"].map((id) => (
                <button
                    key={id}
                    className={view === id ? "tb on" : "tb"}
                    onClick={() => onChange(id)}
                >
                    {id === "month" ? "Month" : "List"}
                </button>
            ))}
        </div>
    );
}

// US-02: browse approved events on a month calendar or as a list, filter them, and open one
function Browse({ user, onEdit }) {
    const { events, error, reload } = useEvents();
    const [filters, setFilters] = useState(NO_FILTERS);
    const [view, setView] = useState("month");
    const [month, setMonth] = useState({ value: todayIso().slice(0, 7), slide: "fade" });
    const [openId, setOpenId] = useState(null);
    const shown = events ? applyFilters(events, filters) : [];
    const isMonth = view === "month" && shown.length > 0;
    const close = (changed) => {
        setOpenId(null);
        if (changed) reload();
    };
    return (
        <div className="cal-wrap">
            <Sidebar filters={filters} onChange={setFilters} />
            <section>
                <CalendarBar
                    title={isMonth ? monthName(month.value) : "Upcoming events"}
                    month={month.value}
                    onMove={(value, slide) => setMonth({ value, slide })}
                    isMonth={isMonth}
                >
                    <ViewSwitch view={view} onChange={setView} />
                </CalendarBar>
                {error && (
                    <p className="error" role="alert">
                        {error}
                    </p>
                )}
                {!events && !error && <p className="list">Loading…</p>}
                {events && isMonth && (
                    <MonthGrid
                        month={month.value}
                        events={shown}
                        onOpen={setOpenId}
                        slide={month.slide}
                    />
                )}
                {events && !isMonth && <ListView events={shown} all={events} onOpen={setOpenId} />}
            </section>
            {openId && <EventDialog eventId={openId} user={user} onClose={close} onEdit={onEdit} />}
        </div>
    );
}

export default Browse;
