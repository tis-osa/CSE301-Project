import { useEffect, useState } from "react";
import { api } from "../api.js";
import EventCard from "../components/EventCard.jsx";

// Approve (with a confirmation popup) or reject with a reason the organizer will see (FR-08)
function ReviewButtons({ event, onDone }) {
    const [isRejecting, setIsRejecting] = useState(false);
    const [comment, setComment] = useState("");
    const [error, setError] = useState("");
    const send = (call) =>
        call()
            .then(onDone)
            .catch((err) => setError(err.message));
    const approve = () => {
        if (window.confirm(`Approve "${event.title}"? Students will see it straight away.`)) {
            send(() => api.approveEvent(event.id));
        }
    };
    return (
        <div className="actions">
            {isRejecting ? (
                <>
                    <textarea
                        aria-label="Reason for rejecting"
                        placeholder="Reason for rejecting (the organizer sees this)"
                        value={comment}
                        onChange={(e) => setComment(e.target.value)}
                        maxLength={500}
                    />
                    <button
                        className="btn danger"
                        onClick={() => send(() => api.rejectEvent(event.id, comment))}
                    >
                        Reject event
                    </button>
                    <button className="btn ghost" onClick={() => setIsRejecting(false)}>
                        Back
                    </button>
                </>
            ) : (
                <>
                    <button className="btn primary" onClick={approve}>
                        Approve
                    </button>
                    <button className="btn ghost" onClick={() => setIsRejecting(true)}>
                        Reject…
                    </button>
                </>
            )}
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
        </div>
    );
}

// PB-01 (T5): events waiting for the admin, soonest first
function Approvals() {
    const [events, setEvents] = useState(null);
    const [error, setError] = useState("");
    const load = () =>
        api
            .approvals()
            .then(setEvents)
            .catch((err) => setError(err.message));
    useEffect(() => {
        load();
    }, []);
    return (
        <section className="page">
            <h2>Approvals</h2>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {events && events.length === 0 && (
                <p className="notice">Nothing is waiting for approval.</p>
            )}
            <div className="grid">
                {(events || []).map((event) => (
                    <EventCard key={event.id} event={event}>
                        <p>{event.description}</p>
                        <p className="meta">By {event.organizerName}</p>
                        <ReviewButtons event={event} onDone={load} />
                    </EventCard>
                ))}
            </div>
        </section>
    );
}

export default Approvals;
