import { useEffect, useState } from "react";
import { api } from "../api.js";

export const NO_FILTERS = { from: "", to: "", category: "", q: "" };

// Filters, results and errors for the browse page. Loads all upcoming events at first.
export function useBrowse() {
    const [filters, setFilters] = useState(NO_FILTERS);
    const [result, setResult] = useState(null); // { events, upcoming } from the API
    const [error, setError] = useState("");
    const run = (values) => {
        setError("");
        api.searchEvents(values)
            .then(setResult)
            .catch((err) => setError(err.message));
    };
    useEffect(() => {
        api.searchEvents(NO_FILTERS)
            .then(setResult)
            .catch((err) => setError(err.message));
    }, []);
    const clear = () => {
        setFilters(NO_FILTERS);
        run(NO_FILTERS);
    };
    return { filters, setFilters, result, error, search: () => run(filters), clear };
}
