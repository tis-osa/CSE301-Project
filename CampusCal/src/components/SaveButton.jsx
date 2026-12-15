import { useState } from "react";
import { api } from "../api.js";
import { formatWhen, isFull } from "../format.js";

// What a student sees for their own save: a place (Saved) or a place in line (T7)
function SavedState({ status, position, onRemove }) {
    if (status === "WAITLIST") {
        return (
            <>
                <span className="pill PENDING_APPROVAL">On the waitlist, number {position}</span>
                <button className="btn ghost" onClick={onRemove}>
                    Leave the waitlist
                </button>
            </>
        );
    }
    return (
        <>
            <span className="pill OPEN">✓ Saved</span>
            <button className="btn ghost" onClick={onRemove}>
                Remove from my calendar
            </button>
        </>
    );
}

// US-04: Save to my calendar (AC1), shows Saved once saved (AC2), Remove from my calendar (AC3).
// T7: when every place is taken the button says Join waitlist instead (FR-13)
function SaveButton({ event }) {
    const [mine, setMine] = useState({
        status: event.savedStatus,
        position: event.waitlistPosition,
    });
    const [message, setMessage] = useState("");
    const [error, setError] = useState("");
    const change = (call) =>
        call(event.id)
            .then((result) => {
                setMine({ status: result.savedStatus, position: result.waitlistPosition });
                const isPlace = result.savedStatus === "CONFIRMED";
                setMessage(isPlace ? `${result.message}: ${formatWhen(event)}` : result.message);
                setError("");
            })
            .catch((err) => setError(err.message));
    return (
        <div className="actions">
            {mine.status ? (
                <SavedState
                    status={mine.status}
                    position={mine.position}
                    onRemove={() => change(api.removeSaved)}
                />
            ) : (
                <button className="btn primary" onClick={() => change(api.saveEvent)}>
                    {isFull(event) ? "Join waitlist" : "Save to my calendar"}
                </button>
            )}
            {message && (
                <p className="notice" role="status">
                    {message}
                </p>
            )}
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
        </div>
    );
}

export default SaveButton;
