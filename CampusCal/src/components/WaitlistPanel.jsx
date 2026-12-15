import { useState } from "react";
import { api } from "../api.js";

// FR-14 (T7): Manage waitlist. The card already shows how many have a place; this lists who is waiting, in order
// Names only, never email addresses (FR-18). Moving students up is automatic (FR-15)
function WaitlistPanel({ eventId }) {
    const [list, setList] = useState(null);
    const [error, setError] = useState("");
    const toggle = () => {
        if (list) {
            setList(null);
            return;
        }
        api.eventWaitlist(eventId)
            .then(setList)
            .catch((err) => setError(err.message));
    };
    return (
        <div className="waitlist">
            <button className="btn ghost" onClick={toggle} aria-expanded={Boolean(list)}>
                {list ? "Hide waitlist" : "Manage waitlist"}
            </button>
            {list && (
                <>
                    <p>
                        <b>{list.waiting.length}</b> waiting
                    </p>
                    {list.waiting.length === 0 ? (
                        <p className="meta">Nobody is waiting.</p>
                    ) : (
                        <ol>
                            {list.waiting.map((student) => (
                                <li key={student.position}>{student.name}</li>
                            ))}
                        </ol>
                    )}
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

export default WaitlistPanel;
