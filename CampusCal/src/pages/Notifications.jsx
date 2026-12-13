import { useEffect, useState } from "react";
import { api } from "../api.js";

// US-05: reminders and change or cancel notices, newest first. Opening the page marks them read,
// then onCount(0) clears the number next to the Notifications link
function Notifications({ onCount }) {
    const [list, setList] = useState(null);
    const [error, setError] = useState("");
    useEffect(() => {
        api.notifications()
            .then((result) => {
                setList(result.notifications);
                return api.readNotifications();
            })
            .then(() => onCount(0))
            .catch((err) => setError(err.message));
    }, [onCount]);
    return (
        <section className="page narrow">
            <h2>Notifications</h2>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {list && list.length === 0 && (
                <p className="notice">
                    Nothing yet. You will be notified 24 hours before each saved event, and when one
                    changes or is cancelled.
                </p>
            )}
            {(list || []).map((note) => (
                <article key={note.id} className={note.unread ? "card note unread" : "card note"}>
                    <p>{note.message}</p>
                    <p className="meta">{note.createdAt.slice(0, 16)}</p>
                </article>
            ))}
        </section>
    );
}

export default Notifications;
