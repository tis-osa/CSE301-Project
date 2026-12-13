import { useState } from "react";
import { api } from "../api.js";
import { formatWhen } from "../format.js";

// US-04: Save to my calendar (AC1), shows Saved once saved (AC2), Remove from my calendar (AC3)
function SaveButton({ event }) {
    const [saved, setSaved] = useState(event.saved);
    const [message, setMessage] = useState("");
    const [error, setError] = useState("");
    const change = (call) =>
        call(event.id)
            .then((result) => {
                setSaved(result.saved);
                setMessage(
                    result.saved ? `${result.message}: ${formatWhen(event)}` : result.message,
                );
                setError("");
            })
            .catch((err) => setError(err.message));
    return (
        <div className="actions">
            {saved ? (
                <>
                    <span className="pill OPEN">✓ Saved</span>
                    <button className="btn ghost" onClick={() => change(api.removeSaved)}>
                        Remove from my calendar
                    </button>
                </>
            ) : (
                <button className="btn primary" onClick={() => change(api.saveEvent)}>
                    Save to my calendar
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
