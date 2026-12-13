import { useEffect, useState } from "react";
import { api } from "../api.js";

/**
 * Who is logged in and which page is showing. user is undefined while the session is being
 * checked, null for a visitor, or the user object. T6 adds the unread notification count.
 */
export function useAppState() {
    const [user, setUser] = useState(undefined);
    const [page, setPage] = useState("welcome");
    const [eventId, setEventId] = useState(null);
    const [editing, setEditing] = useState(null); // the event being edited, null = new event
    const [backTo, setBackTo] = useState("browse"); // where "Back" on an event goes
    const [unread, setUnread] = useState(0);
    useEffect(() => {
        api.me()
            .then((result) => setUser(result.user))
            .catch(() => setUser(null));
    }, []);
    // T6: refresh the count on the Notifications link whenever the page changes
    useEffect(() => {
        if (user) {
            api.notifications()
                .then((result) => setUnread(result.unread))
                .catch(() => setUnread(0));
        }
    }, [user, page]);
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
        setBackTo(page);
        setEventId(id);
        setPage("event");
    };
    const editEvent = (event) => {
        setEditing(event);
        setPage("event-form");
    };
    return {
        user,
        page,
        setPage,
        eventId,
        editing,
        backTo,
        unread,
        setUnread,
        login,
        logout,
        openEvent,
        editEvent,
    };
}
