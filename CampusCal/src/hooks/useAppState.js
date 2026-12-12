import { useEffect, useState } from "react";
import { api } from "../api.js";

/**
 * Who is logged in and which page is showing. user is undefined while the session is being
 * checked, null for a visitor, or the user object.
 */
export function useAppState() {
    const [user, setUser] = useState(undefined);
    const [page, setPage] = useState("welcome");
    const [eventId, setEventId] = useState(null);
    const [editing, setEditing] = useState(null); // the event being edited, null = new event
    useEffect(() => {
        api.me()
            .then((result) => setUser(result.user))
            .catch(() => setUser(null));
    }, []);
    const login = (loggedIn) => {
        setUser(loggedIn);
        setPage("home");
    };
    const logout = async () => {
        await api.logout();
        setUser(null);
        setPage("welcome");
    };
    const openEvent = (id) => {
        setEventId(id);
        setPage("event");
    };
    const editEvent = (event) => {
        setEditing(event);
        setPage("event-form");
    };
    return { user, page, setPage, eventId, editing, login, logout, openEvent, editEvent };
}
