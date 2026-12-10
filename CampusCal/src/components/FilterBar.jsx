import { useEffect, useState } from "react";
import { api } from "../api.js";
import Field from "./Field.jsx";

function CategorySelect({ value, onChange }) {
    const [categories, setCategories] = useState([]);
    useEffect(() => {
        api.categories().then(setCategories);
    }, []);
    return (
        <select value={value} onChange={onChange}>
            <option value="">All</option>
            {categories.map((name) => (
                <option key={name}>{name}</option>
            ))}
        </select>
    );
}

function FilterButtons({ onClear }) {
    return (
        <>
            <button className="btn primary">Search</button>
            <button type="button" className="btn ghost" onClick={onClear}>
                Clear
            </button>
        </>
    );
}

// US-02: date range, category and keyword. Calls onSearch when the form is sent
function FilterBar({ filters, onChange, onSearch, onClear }) {
    const set = (key) => (e) => onChange({ ...filters, [key]: e.target.value });
    const submit = (e) => {
        e.preventDefault();
        onSearch();
    };
    return (
        <form className="filters card" onSubmit={submit}>
            <Field label="From">
                <input type="date" value={filters.from} onChange={set("from")} />
            </Field>
            <Field label="To">
                <input type="date" value={filters.to} onChange={set("to")} />
            </Field>
            <Field label="Category">
                <CategorySelect value={filters.category} onChange={set("category")} />
            </Field>
            <Field label="Keyword" className="grow">
                <input
                    value={filters.q}
                    onChange={set("q")}
                    placeholder="e.g. chess"
                    maxLength={100}
                />
            </Field>
            <FilterButtons onClear={onClear} />
        </form>
    );
}

export default FilterBar;
