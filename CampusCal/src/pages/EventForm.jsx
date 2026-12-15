import Field from "../components/Field.jsx";
import { useEventForm } from "../hooks/useEventForm.js";
import { todayIso } from "../format.js";

function Options({ items }) {
    return items.map((item) => (
        <option key={item.id ?? item} value={item.id ?? item}>
            {item.name ?? item}
        </option>
    ));
}

function WhenFields({ form }) {
    return (
        <div className="row">
            <Field label="Date">
                <input
                    type="date"
                    min={todayIso()}
                    value={form.values.date}
                    onChange={form.set("date")}
                />
            </Field>
            <Field label="Start time">
                <input type="time" value={form.values.startTime} onChange={form.set("startTime")} />
            </Field>
            <Field label="End time">
                <input type="time" value={form.values.endTime} onChange={form.set("endTime")} />
            </Field>
        </div>
    );
}

function WhereFields({ form }) {
    return (
        <div className="row">
            <Field label="Venue">
                <select value={form.values.venueId} onChange={form.set("venueId")}>
                    <option value="">Choose a venue</option>
                    <Options items={form.lists.venues} />
                </select>
            </Field>
            <Field label="Category">
                <select value={form.values.category} onChange={form.set("category")}>
                    <Options items={form.lists.categories} />
                </select>
            </Field>
            <Field label="Places (empty = no limit)">
                <input
                    type="number"
                    min="1"
                    value={form.values.capacity}
                    onChange={form.set("capacity")}
                />
            </Field>
        </div>
    );
}

// US-06: create a new event (event = null) or edit an existing one
function EventForm({ event, onDone }) {
    const form = useEventForm(event, onDone);
    return (
        <section className="page narrow-left">
            <button className="btn ghost" onClick={onDone}>
                ← Back
            </button>
            <form className="card event-form details" onSubmit={form.submit} noValidate>
                <h2>{event ? "Edit event" : "Create event"}</h2>
                <Field label="Title">
                    <input value={form.values.title} onChange={form.set("title")} maxLength={150} />
                </Field>
                <WhenFields form={form} />
                <WhereFields form={form} />
                <Field label="Description">
                    <textarea
                        value={form.values.description}
                        onChange={form.set("description")}
                        maxLength={2000}
                    />
                </Field>
                {form.error && (
                    <p className="error" role="alert">
                        {form.error}
                    </p>
                )}
                <button className="btn primary" disabled={form.isBusy}>
                    {form.isBusy ? "Saving…" : event ? "Save changes" : "Publish event"}
                </button>
            </form>
        </section>
    );
}

export default EventForm;
