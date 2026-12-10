import EventCard from "../components/EventCard.jsx";
import FilterBar from "../components/FilterBar.jsx";
import { useBrowse } from "../hooks/useBrowse.js";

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

// US-02: browse approved events, filter them and open one
function Browse({ onOpenEvent }) {
    const { filters, setFilters, result, error, search, clear } = useBrowse();
    return (
        <section className="page">
            <h2>Browse events</h2>
            <FilterBar filters={filters} onChange={setFilters} onSearch={search} onClear={clear} />
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {!result && !error && <p>Loading…</p>}
            {result && result.events.length > 0 && (
                <EventGrid events={result.events} onOpen={onOpenEvent} />
            )}
            {result && result.events.length === 0 && (
                <NoResults upcoming={result.upcoming} onOpen={onOpenEvent} />
            )}
        </section>
    );
}

export default Browse;
