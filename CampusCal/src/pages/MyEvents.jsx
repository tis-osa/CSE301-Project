import { useEffect, useState } from "react";
import { api } from "../api.js";
import EventCard from "../components/EventCard.jsx";
import ManageButtons from "../components/ManageButtons.jsx";
import WaitlistPanel from "../components/WaitlistPanel.jsx";
import { isFull } from "../format.js";

// US-06: the organizer's own events, any status, with Create, Edit and Cancel.
// T5: drafts are published from here and wait for the admin
function MyEvents({ onEdit }) {
    const [events, setEvents] = useState(null);
    const [error, setError] = useState("");
    const load = () =>
        api
            .myEvents()
            .then(setEvents)
            .catch((err) => setError(err.message));
    useEffect(() => {
        load();
    }, []);
    return (
        <section className="page">
            <div className="page-head">
                <h2>My events</h2>
                <button className="btn primary" onClick={() => onEdit(null)}>
                    Create event
                </button>
            </div>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {!events && !error && <p>Loading…</p>}
            {events && events.length === 0 && <p className="notice">You have no events yet.</p>}
            <div className="grid">
                {(events || []).map((event) => (
                    <EventCard key={event.id} event={event}>
                        <ManageButtons event={event} onEdit={onEdit} onCancelled={load} />
                        {isFull(event) && <WaitlistPanel eventId={event.id} />}
                        <ManageButtons
                            event={event}
                            role="organizer"
                            onEdit={onEdit}
                            onChanged={load}
                        />
                    </EventCard>
                ))}
            </div>
        </section>
    );
}

export default MyEvents;
