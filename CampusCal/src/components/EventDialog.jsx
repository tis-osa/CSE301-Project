import { useEffect, useRef, useState } from "react";
import { api } from "../api.js";
import { categoryStyle, formatDate } from "../format.js";
import ManageButtons from "./ManageButtons.jsx";
import SaveButton from "./SaveButton.jsx";
import StatusPill from "./StatusPill.jsx";

function EventFacts({ event }) {
    return (
        <dl>
            <dt>Date</dt>
            <dd>{formatDate(event.date)}</dd>
            <dt>Time</dt>
            <dd>
                {event.startTime}–{event.endTime}
            </dd>
            <dt>Venue</dt>
            <dd>{event.venueName}</dd>
            <dt>Category</dt>
            <dd>{event.category}</dd>
            <dt>Organizer</dt>
            <dd>{event.organizerName}</dd>
            <dt>Status</dt>
            <dd>
                <StatusPill status={event.status} />
            </dd>
            {event.capacity !== null && (
                <>
                    <dt>Places</dt>
                    <dd>
                        {event.confirmed} of {event.capacity} taken
                    </dd>
                </>
            )}
        </dl>
    );
}

// US-02 AC3: one event's details in a pop-up, with the header in its category's colour.
// Students get Save (T6) or Join waitlist (T7); its organizer or an admin gets Edit and Cancel.
// onClose(true) means something changed, so the page reloads its events
function EventDialog({ eventId, user, onClose, onEdit }) {
    const dialog = useRef(null);
    const [event, setEvent] = useState(null);
    const [error, setError] = useState("");
    useEffect(() => {
        dialog.current.showModal();
        api.getEvent(eventId)
            .then(setEvent)
            .catch((err) => setError(err.message));
    }, [eventId]);
    const canManage = event && (user.role === "admin" || Number(event.organizerId) === user.id);
    const edit = (e) => {
        onClose(false);
        onEdit(e);
    };
    return (
        <dialog
            ref={dialog}
            className="event-dialog"
            onCancel={() => onClose(true)}
            onClick={(e) => e.target === dialog.current && onClose(true)}
        >
            <div className="dh" style={event ? categoryStyle(event.category) : {}}>
                <h2>{event ? event.title : error ? "Event" : "Loading…"}</h2>
            </div>
            <div className="db details">
                {error && <p className="error">{error}</p>}
                {event && <EventFacts event={event} />}
                {event && <p>{event.description}</p>}
                {event && user.role === "student" && <SaveButton event={event} />}
                {canManage && (
                    <ManageButtons
                        event={event}
                        role={user.role}
                        onEdit={edit}
                        onChanged={() => onClose(true)}
                    />
                )}
                <div className="actions">
                    <button className="btn" onClick={() => onClose(true)} autoFocus>
                        Close
                    </button>
                </div>
            </div>
        </dialog>
    );
}

export default EventDialog;
