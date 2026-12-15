import { useState } from "react";
import EventCard from "../components/EventCard.jsx";
import FilterBar from "../components/FilterBar.jsx";
import MonthGrid, { MonthNav } from "../components/MonthGrid.jsx";
import { todayIso } from "../format.js";
import { useBrowse } from "../hooks/useBrowse.js";

const VIEWS = [
    ["cards", "Cards"],
    ["month", "Month"],
];

// Cards (the T2 grid) or Month (a calendar of the same results)
function ViewSwitch({ view, onChange }) {
    return (
        <div className="seg" role="group" aria-label="View">
            {VIEWS.map(([id, label]) => (
                <button key={id} aria-pressed={view === id} onClick={() => onChange(id)}>
                    {label}
                </button>
            ))}
        </div>
    );
}

function EventGrid({ events, onOpen }) {
    return (
        <div className="grid">
            {events.map((event) => (
                <EventCard key={event.id} event={event} onOpen={onOpen} />
            ))}
        </div>
    );
}

// AC2: nothing matched, so say so and suggest the next upcoming events
function NoResults({ upcoming, onOpen }) {
    return (
        <>
            <p className="notice" role="status">
                No events found. Try different filters.
            </p>
            {upcoming.length > 0 && (
                <>
                    <h3>Coming up next</h3>
                    <EventGrid events={upcoming} onOpen={onOpen} />
                </>
            )}
        </>
    );
}

// US-02: browse approved events, filter them and open one, as cards or on a month calendar
function Browse({ onOpenEvent }) {
    const { filters, setFilters, result, error, search, clear } = useBrowse();
    const [view, setView] = useState("cards");
    const [month, setMonth] = useState(todayIso().slice(0, 7));
    const isMonth = view === "month" && result && result.events.length > 0;
    return (
        <section className="page">
            <div className="page-head">
                <h2>Browse events</h2>
                <ViewSwitch view={view} onChange={setView} />
            </div>
            <FilterBar filters={filters} onChange={setFilters} onSearch={search} onClear={clear} />
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {!result && !error && <p>Loading…</p>}
            {isMonth && (
                <>
                    <MonthNav title="Events" month={month} onChange={setMonth} />
                    <MonthGrid month={month} events={result.events} onOpen={onOpenEvent} />
                </>
            )}
            {!isMonth && result && result.events.length > 0 && (
                <EventGrid events={result.events} onOpen={onOpenEvent} />
            )}
            {result && result.events.length === 0 && (
                <NoResults upcoming={result.upcoming} onOpen={onOpenEvent} />
            )}
        </section>
    );
}

export default Browse;
