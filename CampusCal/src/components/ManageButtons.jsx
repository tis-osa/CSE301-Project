import { useState } from "react";
import { api } from "../api.js";
import { todayIso } from "../format.js";

const CHANGEABLE = ["OPEN", "PENDING_APPROVAL"];

// Edit and Cancel for one event. Cancelling needs a second click to confirm (FR-19)
function ManageButtons({ event, onEdit, onCancelled }) {
    const [confirming, setConfirming] = useState(false);
    const [error, setError] = useState("");
    if (!CHANGEABLE.includes(event.status)) {
        return null;
    }
    if (event.date < todayIso()) {
        return <p className="meta">Past events cannot be edited.</p>; // FR-16
    }
    const cancel = () =>
        api
            .cancelEvent(event.id)
            .then(onCancelled)
            .catch((err) => setError(err.message));
    return (
        <div className="actions">
            <button className="btn ghost" onClick={() => onEdit(event)}>
                Edit
            </button>
            {confirming ? (
                <>
                    <button className="btn danger" onClick={cancel}>
                        Yes, cancel it
                    </button>
                    <button className="btn ghost" onClick={() => setConfirming(false)}>
                        Keep it
                    </button>
                </>
            ) : (
                <button className="btn ghost" onClick={() => setConfirming(true)}>
                    Cancel event
                </button>
            )}
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
        </div>
    );
}

export default ManageButtons;
