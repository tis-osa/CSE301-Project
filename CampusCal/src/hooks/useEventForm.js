import { useEffect, useState } from "react";
import { api } from "../api.js";

const EMPTY = {
    title: "",
    category: "Other",
    date: "",
    startTime: "",
    endTime: "",
    venueId: "",
    description: "",
    capacity: "", // T7: empty = no limit
};

// Form values, the venue and category lists, and saving for a new or edited event (US-06)
export function useEventForm(event, onDone) {
    const [values, setValues] = useState(() =>
        event
            ? Object.fromEntries(Object.keys(EMPTY).map((key) => [key, event[key] ?? ""]))
            : EMPTY,
    );
    const [lists, setLists] = useState({ venues: [], categories: [] });
    const [error, setError] = useState("");
    const [isBusy, setIsBusy] = useState(false);
    useEffect(() => {
        Promise.all([api.venues(), api.categories()])
            .then(([venues, categories]) => setLists({ venues, categories }))
            .catch((err) => setError(err.message));
    }, []);
    const set = (key) => (e) => setValues({ ...values, [key]: e.target.value });
    // AC2: the server names any missing field, and the message is shown above the button
    const submit = async (e) => {
        e.preventDefault();
        setIsBusy(true);
        setError("");
        try {
            await (event ? api.updateEvent(event.id, values) : api.createEvent(values));
            onDone();
        } catch (err) {
            setError(err.message);
            setIsBusy(false);
        }
    };
    return { values, set, lists, error, isBusy, submit };
}
