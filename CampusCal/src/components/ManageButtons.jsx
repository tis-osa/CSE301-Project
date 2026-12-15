import { useState } from "react";
import { api } from "../api.js";
import { todayIso } from "../format.js";

// Runs an API call, first asking in a confirmation popup when there is a question (FR-19)
function useAction(onDone) {
    const [error, setError] = useState("");
    const run = (call, question) => {
        if (question && !window.confirm(question)) {
            return;
        }
        call()
            .then(onDone)
            .catch((err) => setError(err.message));
    };
    return { run, error };
}

function CancelButton({ event, run }) {
    const question = `Cancel "${event.title}"? This cannot be undone.`;
    return (
        <button
            className="btn ghost"
            onClick={() => run(() => api.cancelEvent(event.id), question)}
        >
            Cancel event
        </button>
    );
}

// T5: drafts and rejected events can be edited, published or cancelled; a waiting one withdrawn
function OrganizerButtons({ event, onEdit, run }) {
    if (event.status === "PENDING_APPROVAL") {
        return (
            <>
                <span className="meta">Waiting for the admin.</span>
                <button
                    className="btn ghost"
                    onClick={() => run(() => api.withdrawEvent(event.id))}
                >
                    Withdraw to draft
                </button>
            </>
        );
    }
    if (event.status === "OPEN") {
        return <span className="meta">Approved. Only an admin can change it now.</span>;
    }
    const publish = `Publish "${event.title}"? It goes to the admin for approval, and you can't edit it while it waits.`;
    return (
        <>
            {event.rejectionComment && <p className="error">Rejected: {event.rejectionComment}</p>}
            <button className="btn ghost" onClick={() => onEdit(event)}>
                Edit
            </button>
            <button
                className="btn primary"
                onClick={() => run(() => api.submitEvent(event.id), publish)}
            >
                Publish
            </button>
            <CancelButton event={event} run={run} />
        </>
    );
}

// What the organizer or an admin can do with one event right now (T3, changed in T5).
// After approval only an admin can edit or cancel it
function ManageButtons({ event, role, onEdit, onChanged }) {
    const { run, error } = useAction(onChanged);
    const isActive = ["DRAFT", "REJECTED", "PENDING_APPROVAL", "OPEN"].includes(event.status);
    if (!isActive || (role === "admin" && event.status !== "OPEN")) {
        return null;
    }
    if (event.date < todayIso()) {
        return <p className="meta">Past events cannot be edited.</p>; // FR-16
    }
    return (
        <div className="actions">
            {role === "admin" ? (
                <>
                    <button className="btn ghost" onClick={() => onEdit(event)}>
                        Edit
                    </button>
                    <CancelButton event={event} run={run} />
                </>
            ) : (
                <OrganizerButtons event={event} onEdit={onEdit} run={run} />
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
