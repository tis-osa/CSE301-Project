import { useEffect, useState } from "react";
import { api } from "../api.js";
import { formatDate } from "../format.js";
import ManageButtons from "../components/ManageButtons.jsx";
import SaveButton from "../components/SaveButton.jsx";
import StatusPill from "../components/StatusPill.jsx";

function DetailRow({ label, children }) {
    return (
        <>
            <dt>{label}</dt>
            <dd>{children}</dd>
        </>
    );
}

function EventInfo({ event }) {
    return (
        <article className="card details">
            <h2>{event.title}</h2>
            <dl>
                <DetailRow label="Date">{formatDate(event.date)}</DetailRow>
                <DetailRow label="Time">
                    {event.startTime}–{event.endTime}
                </DetailRow>
                <DetailRow label="Venue">{event.venueName}</DetailRow>
                <DetailRow label="Category">{event.category}</DetailRow>
                <DetailRow label="Organizer">{event.organizerName}</DetailRow>
                <DetailRow label="Status">
                    <StatusPill status={event.status} />
                </DetailRow>
            </dl>
            <p>{event.description}</p>
        </article>
    );
}

// US-02 AC3: the date, time, venue, description and status of one event.
// T3: its organizer or an admin also gets Edit and Cancel. T6: students get Save (US-04)
function EventDetails({ eventId, user, onBack, onEdit }) {
    const [event, setEvent] = useState(null);
    const [error, setError] = useState("");
    useEffect(() => {
        api.getEvent(eventId)
            .then(setEvent)
            .catch((err) => setError(err.message));
    }, [eventId]);
    return (
        <section className="page narrow-left">
            <button className="btn ghost" onClick={onBack}>
                ← Back
            </button>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {!event && !error && <p>Loading…</p>}
            {event && <EventInfo event={event} />}
            {event && user.role === "student" && <SaveButton event={event} />}
            {event && (user.role === "admin" || Number(event.organizerId) === user.id) && (
                <ManageButtons event={event} role={user.role} onEdit={onEdit} onChanged={onBack} />
            )}
        </section>
    );
}

export default EventDetails;
