import { formatWhen } from "../format.js";
import StatusPill from "./StatusPill.jsx";

// One event in the results grid. Clicking "View details" opens the event (US-02 AC3)
function EventCard({ event, onOpen }) {
    return (
        <article className="card event">
            <h3>{event.title}</h3>
            <p className="meta">{formatWhen(event)}</p>
            <p>
                <span className="tag">{event.category}</span> <StatusPill status={event.status} />
            </p>
            <button className="btn ghost" onClick={() => onOpen(event.id)}>
                View details
            </button>
        </article>
    );
}

export default EventCard;
